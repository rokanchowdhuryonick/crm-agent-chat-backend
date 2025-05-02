<?php

namespace App\Http\Controllers;

use App\Events\NewMessage;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Log;

class WebhookController extends Controller
{
    public function handleTranscoder(Request $request)
    {
        // --- Optional: Verify Secret ---
        $secret = config('services.google.pubsub_webhook_secret');
        if ($secret && $request->input('secret') !== $secret) { // Assuming secret is passed as query param
            Log::warning('Invalid secret for Transcoder webhook.');
            return response('Unauthorized.', 401);
        }
        // Log::info('Received Transcoder webhook.', ['payload' => $request->all()]);
        // --- OR: Verify JWT (More complex, involves Google public keys) ---
        // Decode the Pub/Sub message
        $message = $request->input('message'); // $request->json()->get('message');
        Log::info('Received Pub/Sub message for Transcoder webhook.', ['message' => $message]);

        if (!$message || !isset($message['data'])) {
            Log::error('Invalid Pub/Sub message format received for Transcoder webhook.', ['payload' => $request->all()]);
            return response('Invalid payload.', 400);
        }

        $data = json_decode(base64_decode($message['data']), true);

        // Check if it's a Transcoder job notification
        if (!isset($data['job'])) {
            Log::info('Received non-job Pub/Sub message, ignoring.', ['data' => $data]);
            return response('Notification processed.', 200); // Acknowledge to prevent retries
        }

        $jobName = $data['job']['name']; // e.g., projects/PROJECT_ID/locations/LOCATION/jobs/JOB_ID
        $jobStatus = $data['job']['state']; // e.g., 'SUCCEEDED', 'FAILED'
        $jobError = $jobStatus === 'FAILED' ? ($data['job']['error']['message'] ?? 'Unknown error') : null;

        Log::info("Transcoder webhook received for job: {$jobName}, Status: {$jobStatus}");

        // --- Find the corresponding ChatMessage ---
        // Strategy 1: Infer from output path (if predictable)
        // Example: Extract session_id and message_id from job outputUriPrefix if it was set like gs://bucket/chat_attachments/processed/{session_id}/{message_id}/...
        $outputUri = $data['job']['outputUri'] ?? null; // e.g., gs://ai-agent-chat-files/chat_attachments/processed/session_id/message_id/hls/
        $chatMessage = null;
        if ($outputUri && Str::contains($outputUri, '/chat_attachments/processed/')) {
            // Attempt to parse session_id and message_id from the path
            // This regex needs careful adjustment based on your exact path structure
            if (preg_match('#/chat_attachments/processed/([^/]+)/(\d+)/#', $outputUri, $matches)) {
                $sessionId = $matches[1]; // This might be UUID or ID depending on what you store
                $messageId = $matches[2];
                Log::info("Extracted message ID {$messageId} from output URI {$outputUri}");
                $chatMessage = ChatMessage::find($messageId);
            } else {
                 Log::warning("Could not parse message ID from Transcoder output URI: {$outputUri}");
            }
        } else {
             Log::warning("Transcoder job notification missing or has unexpected outputUri.", ['jobName' => $jobName]);
        }

        // Strategy 2: Store jobName in ChatMessage (Requires DB migration and update in ProcessMediaJob)
        $chatMessage = ChatMessage::where('transcoder_job_name', $jobName)->first();

        if (!$chatMessage) {
            Log::error("Could not find ChatMessage for completed Transcoder job: {$jobName}");
            // Acknowledge to prevent Pub/Sub retries for this message
            return response('ChatMessage not found, acknowledging.', 200);
        }

        // Update ChatMessage status
        if ($jobStatus === 'SUCCEEDED') {
            $chatMessage->processing_status = 'completed';
            $chatMessage->processing_error = null;
            Log::info("Marking ChatMessage {$chatMessage->id} as completed.");
        } elseif ($jobStatus === 'FAILED') {
            $chatMessage->processing_status = 'failed';
            $chatMessage->processing_error = substr("Transcoder Error: " . $jobError, 0, 1000);
            Log::error("Marking ChatMessage {$chatMessage->id} as failed. Error: {$jobError}");
        } else {
            // Ignore other states like 'PENDING', 'RUNNING'
            Log::info("Ignoring Transcoder job state '{$jobStatus}' for message {$chatMessage->id}.");
            return response('Ignoring intermediate state.', 200);
        }

        $chatMessage->save();

        // Broadcast an update event so the frontend knows processing is done
        // Option A: Broadcast the updated message again
        broadcast(new NewMessage($chatMessage->load('sender')))->toOthers();

        // Option B: Broadcast a dedicated event (if frontend needs specific handling)
        // event(new MediaProcessed($chatMessage));

        return response('Webhook processed successfully.', 200); // MUST return 2xx to acknowledge
    }
}
