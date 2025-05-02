<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ChatMessage extends Model
{
    use HasFactory;
    protected $fillable = [
        'chat_session_id', 
        'sender_id', 
        'message', 
        'attachment', 
        'transcoder_job_name', // Optional: if you want to track transcoding jobs
        'type',
        'attachment_original_path',
        'attachment_processed_path',
        'attachment_thumbnail_path',
        'processing_status',
        'processing_error',
    ];

    // Add accessors to generate CDN URLs (replace with your actual CDN base URL)
    protected $appends = ['attachment_url', 'thumbnail_url']; // Add URLs to JSON output
    
    // Define your CDN base URL (fetch from config/env)
    protected function getCdnBaseUrl(): string {
        return rtrim(config('services.cdn.url'), '/') . '/'; // Example: Fetch from config
        // return 'https://cdn.yourdomain.com/'; // Or hardcode temporarily
    }
    public function getAttachmentUrlAttribute(): ?string
    {
        if ($this->attachment_processed_path) {
            return $this->getCdnBaseUrl() . ltrim($this->attachment_processed_path, '/');
        }
        // Fallback or return null if not processed
        return null;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->attachment_thumbnail_path) {
            return $this->getCdnBaseUrl() . ltrim($this->attachment_thumbnail_path, '/');
        }
        return null;
    }

    public function session()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
    public function chatSessionId()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
