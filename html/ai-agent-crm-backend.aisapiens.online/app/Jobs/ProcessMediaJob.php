<?php

namespace App\Jobs;

use App\Events\NewMessage;
use App\Models\ChatMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Google\Cloud\Video\Transcoder\V1\Client\TranscoderServiceClient;
use Google\Cloud\Video\Transcoder\V1\CreateJobRequest;
use Google\Cloud\Video\Transcoder\V1\Job;
use Google\Cloud\Video\Transcoder\V1\JobConfig;
use Google\Cloud\Transcoder\V1\Output;
use Google\Cloud\Video\Transcoder\V1\ElementaryStream;
use Google\Cloud\Video\Transcoder\V1\MuxStream;
use Google\Cloud\Video\Transcoder\V1\VideoStream;
use Google\Cloud\Video\Transcoder\V1\AudioStream;
use Google\Cloud\Video\Transcoder\V1\Manifest;
use Google\Cloud\Video\Transcoder\V1\SegmentSettings;
use Google\Protobuf\Duration;
use Google\Cloud\Transcoder\V1\Input;
use Google\Cloud\Video\Transcoder\V1\SpriteSheet; // Import SpriteSheet
use Throwable;

class ProcessMediaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 minutes timeout for transcoding
    public $failOnTimeout = true;
    public $tries = 3; // Retry 3 times on failure

    protected ChatMessage $chatMessage;

    public function __construct(ChatMessage $chatMessage)
    {
        $this->chatMessage = $chatMessage->withoutRelations(); // Avoid serializing relations
    }

    public function handle(): void
    {
        // Reload the model to ensure freshness, especially after potential retries
        $this->chatMessage = $this->chatMessage->fresh();

        if (!$this->chatMessage || !$this->chatMessage->attachment_original_path || !in_array($this->chatMessage->processing_status, ['pending', 'failed'])) {
            Log::info("Skipping media processing for message {$this->chatMessage->id}. Invalid state.", [
                'status' => $this->chatMessage->processing_status ?? 'N/A',
                'path' => $this->chatMessage->attachment_original_path ?? 'N/A'
            ]);
            return;
        }

        $this->chatMessage->update(['processing_status' => 'processing', 'processing_error' => null]);
        Log::info("Starting media processing for message {$this->chatMessage->id}");

        try {
            if ($this->chatMessage->type === 'video') {
                $this->transcodeVideo();
                // Status update to 'completed' should happen via webhook/polling
                // For now, we leave it as 'processing' after dispatching the job
                Log::info("Transcoder job dispatched for message {$this->chatMessage->id}. Status remains 'processing'.");

            } elseif ($this->chatMessage->type === 'image') {
                $this->processImage(); // This includes thumbnail generation
                // Image processing is synchronous here, so update status
                $this->chatMessage->update(['processing_status' => 'completed']);
                Log::info("Image processing completed for message {$this->chatMessage->id}.");
                // TODO: Broadcast an update event if needed (e.g., MediaProcessed)
                broadcast(new NewMessage($this->chatMessage->fresh()->load('sender')))->toOthers(); // ADDED BROADCAST
            } else {
                throw new \Exception("Unsupported type '{$this->chatMessage->type}' for processing.");
            }

        } catch (Throwable $e) {
            Log::error("Media processing failed for message {$this->chatMessage->id}: " . $e->getMessage(), ['exception' => $e]);
            $this->fail($e); // Use the fail method to handle job failure logic
        }
    }

    protected function transcodeVideo(): void
    {
        $gcsInputPath = $this->chatMessage->attachment_original_path; // e.g., chat_attachments/originals/videos/uuid/file.mp4
        // Output paths using the defined structure, nested under chat_attachments
        $baseProcessedPath = "chat_attachments/processed/{$this->chatMessage->session->uuid}/{$this->chatMessage->id}";
        $hlsOutputDir = "{$baseProcessedPath}/hls/";
        $thumbnailDir = "{$baseProcessedPath}/thumbnails/";
        $hlsManifestFilename = 'master.m3u8';
        $thumbnailFilenamePattern = 'thumbnail-{interval}.jpg'; // Pattern for sprite sheet

        $keyFile = config('services.google.key_file');
        $projectId = config('filesystems.disks.gcs.project_id');
        $location = config('services.google.transcoder.location', 'us-central1'); // Get location from config
        $pubsubTopicName = config('services.google.transcoder.pubsub_topic'); // Get topic from config
        $gcsBucket = config('filesystems.disks.gcs.bucket');
        $gcsInputUri = "gs://{$gcsBucket}/{$gcsInputPath}";
        $gcsOutputUriPrefix = "gs://{$gcsBucket}/{$hlsOutputDir}";
        $gcsThumbnailUriPrefix = "gs://{$gcsBucket}/{$thumbnailDir}"; // Separate prefix for thumbnails

        $transcoderServiceClient = new TranscoderServiceClient([
            'credentials' => $keyFile,
        ]);
        $job = new Job();
        $job->setInputUri($gcsInputUri);
        $job->setOutputUri($gcsOutputUriPrefix); // HLS segments go here

        // Define HLS output configuration (Example: 360p, 720p)
        $config = new JobConfig([
            'elementary_streams' => [
                // Video Streams
                new ElementaryStream(['key' => 'vs_360p', 'video_stream' => new VideoStream([
                    'h264' => new \Google\Cloud\Video\Transcoder\V1\VideoStream\H264CodecSettings([
                        'height_pixels' => 360,
                        'width_pixels' => 640,
                        'bitrate_bps' => 800000,
                        'frame_rate' => 30
                    ])
                ])]),
                new ElementaryStream(['key' => 'vs_720p', 'video_stream' => 
                    new VideoStream(['h264' => new \Google\Cloud\Video\Transcoder\V1\VideoStream\H264CodecSettings([
                        'height_pixels' => 720,
                        'width_pixels' => 1280,
                        'bitrate_bps' => 2500000,
                        'frame_rate' => 30
                    ])])
                ]),
                // Audio Stream
                new ElementaryStream(['key' => 'as_128k', 'audio_stream' => new AudioStream(['codec' => 'aac', 'bitrate_bps' => 128000])])
            ],
            'mux_streams' => [
                new MuxStream(['key' => 'mux_360p', 'container' => 'ts', 'elementary_streams' => ['vs_360p', 'as_128k'], 
                    'segment_settings' => new SegmentSettings([
                        'segment_duration' => new Duration(['seconds' => 6])
                    ])
                ]),
                new MuxStream([
                    'key' => 'mux_720p',
                    'container' => 'ts',
                    'elementary_streams' => ['vs_720p', 'as_128k'],
                    'segment_settings' => new SegmentSettings([
                        'segment_duration' => new Duration(['seconds' => 6])
                    ])
                ])
            ],
            'manifests' => [
                new Manifest([
                    'file_name' => $hlsManifestFilename, // Output manifest filename (master.m3u8)
                    'type' => Manifest\ManifestType::HLS,
                    'mux_streams' => ['mux_360p', 'mux_720p'] // Include the mux streams in the manifest
                ])
            ],
            // Add Sprite Sheet configuration for thumbnails
            'sprite_sheets' => [
                new SpriteSheet([
                    'file_prefix' => 'thumbnail', // Base name for sprite sheet files
                    'sprite_height_pixels' => 72, // Height of each thumbnail sprite
                    'sprite_width_pixels' => 128, // Width of each thumbnail sprite
                    'column_count' => 10,         // Number of columns in the sheet
                    'row_count' => 10,            // Number of rows in the sheet
                    'interval' => new Duration(['seconds' => 5]), // Capture frame every 5 seconds
                    'quality' => 85,              // JPEG quality
                    // Specify output format if needed (defaults to JPEG)
                    'format' => 'jpeg'
                    // Output location for sprite sheets (separate from HLS segments)
                    // 'output_uri_prefix' => $gcsThumbnailUriPrefix
                ])
            ],
            // Optional: Pub/Sub Notification (Requires setting up topic/subscription/endpoint)
            'pubsub_destination' => $pubsubTopicName ? new \Google\Cloud\Video\Transcoder\V1\PubsubDestination([
                'topic' => "projects/{$projectId}/topics/{$pubsubTopicName}"
            ]) : null, // Only add if topic is configured
        ]);
        $job->setConfig($config);
        // Set the outputUri to the correct directory (where all outputs go)
        // $job->setOutputUri("gs://{$gcsBucket}/{$baseProcessedPath}/");

        $parent = $transcoderServiceClient->locationName($projectId, $location);
        $createJobRequest = (new CreateJobRequest())
            ->setParent($parent)
            ->setJob($job);

        try {
            $response = $transcoderServiceClient->createJob($createJobRequest);
            Log::info("Transcoder job created for message {$this->chatMessage->id}: " . $response->getName());
            $this->chatMessage->transcoder_job_name = $response->getName(); // Store job name for tracking
            // Store the *expected* paths optimistically.
            // The actual thumbnail path might vary slightly based on sprite sheet generation.
            // We store the manifest path. The thumbnail path might need updating upon job completion.
            $this->chatMessage->attachment_processed_path = $hlsOutputDir . $hlsManifestFilename;
            // Store the *prefix* or a representative path for the thumbnail. The frontend might need logic to find the actual sprite sheet.
            $this->chatMessage->attachment_thumbnail_path = $hlsOutputDir . 'thumbnail0000000000.jpeg'; // Example: first sprite sheet file
            $this->chatMessage->save();

        } catch (Throwable $e) {
             Log::error("Failed to create Transcoder job for message {$this->chatMessage->id}: " . $e->getMessage());
             throw $e; // Re-throw to let the main handler catch and mark as failed
        } finally {
            $transcoderServiceClient->close();
        }
    }

    protected function processImage(): void
    {
        // For images: Generate thumbnail, optionally optimize original.
        Log::info("Processing image for message {$this->chatMessage->id}...");
        $originalPath = $this->chatMessage->attachment_original_path; // e.g., chat_attachments/originals/images/uuid/file.jpg
        // Get the chat session UUID for obfuscated path
        // $chatSessionUuid = $this->chatMessage->session->uuid;
        
        // Output paths nested under chat_attachments
        $baseProcessedPath = "chat_attachments/processed/{$this->chatMessage->session->uuid}/{$this->chatMessage->id}";
        $thumbnailDir = "{$baseProcessedPath}/thumbnails/";
        $thumbnailFilename = 'thumb.jpg';
        $thumbnailGcsPath = $thumbnailDir . $thumbnailFilename;

        // For images, the 'processed' path could be an optimized version or same as original.
        // Let's assume we just use the original for now unless optimization is added.
        $processedGcsPath = $originalPath; // Or path to an optimized image if you implement that

        try {
            // --- Thumbnail Generation using GD (Example) ---
            $imageContent = Storage::disk('gcs')->get($originalPath);
            if (!$imageContent) {
                throw new \Exception("Failed to read original image from GCS: {$originalPath}");
            }

            $sourceImage = imagecreatefromstring($imageContent);
            if (!$sourceImage) {
                throw new \Exception("Failed to create image resource from string.");
            }

            $originalWidth = imagesx($sourceImage);
            $originalHeight = imagesy($sourceImage);
            $thumbWidth = 320; // Max width for thumbnail
            $thumbHeight = floor($originalHeight * ($thumbWidth / $originalWidth));

            $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);

            // Handle transparency for PNG/GIF
            if (in_array(strtolower(pathinfo($originalPath, PATHINFO_EXTENSION)), ['png', 'gif'])) {
                imagealphablending($thumbImage, false);
                imagesavealpha($thumbImage, true);
                $transparent = imagecolorallocatealpha($thumbImage, 255, 255, 255, 127);
                imagefilledrectangle($thumbImage, 0, 0, $thumbWidth, $thumbHeight, $transparent);
            }

            imagecopyresampled($thumbImage, $sourceImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $originalWidth, $originalHeight);

            // Save thumbnail to buffer
            ob_start();
            imagejpeg($thumbImage, null, 85); // Output JPEG thumbnail with quality 85
            $thumbnailContent = ob_get_clean();

            imagedestroy($sourceImage);
            imagedestroy($thumbImage);

            if (!$thumbnailContent) {
                 throw new \Exception("Failed to generate thumbnail content.");
            }
            // --- End Thumbnail Generation ---

            // Upload thumbnail to GCS
            Storage::disk('gcs')->put($thumbnailGcsPath, $thumbnailContent, 'public');

            // Update message record
            $this->chatMessage->attachment_thumbnail_path = $thumbnailGcsPath;
            $this->chatMessage->attachment_processed_path = $processedGcsPath; // Store path to main image (original or optimized)
            // $this->chatMessage->save();

            Log::info("Image thumbnail generated and paths updated for message {$this->chatMessage->id}");

        } catch (Throwable $e) {
             Log::error("Image processing/thumbnail failed for message {$this->chatMessage->id}: " . $e->getMessage());
             throw $e; // Re-throw
        }
    }

    /**
     * Handle a job failure.
     *
     * @param  \Throwable  $exception
     * @return void
     */
    public function failed(Throwable $exception): void
    {
        // This method is called if the job fails after all retries, due to timeout, or manually called
        Log::critical("ProcessMediaJob FAILED permanently for message {$this->chatMessage->id}", ['exception' => $exception]);

        // Ensure message exists before updating
        $message = ChatMessage::find($this->chatMessage->id);
        if ($message) {
            $message->update([
                'processing_status' => 'failed',
                'processing_error' => 'Job failed: ' . substr($exception->getMessage(), 0, 1000) // Limit error message length
            ]);
            // TODO: Broadcast a failure event if needed
            // Broadcast the failure update
            broadcast(new NewMessage($message->fresh()->load('sender')))->toOthers(); // ADDED BROADCAST
        }
    }
}