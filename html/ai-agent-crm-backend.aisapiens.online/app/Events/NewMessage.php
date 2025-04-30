<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NewMessage implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    
    /**
     * Create a new event instance.
     */
    public function __construct(ChatMessage $message)
    {
        // Log::info('NewMessage event triggered', ['data' => $message->session]);
        $this->message = $message;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {   
        // Try to get the channel ID through the session relationship first
        try {
            // Attempt to load the relationship if not already loaded
            if (!$this->message->relationLoaded('session')) {
                $this->message->load('session');
            }
            
            // If session relationship is loaded successfully, use the UUID
            if ($this->message->session) {
                \Log::info('Broadcasting to chat session', ['session_uuid' => $this->message->session->uuid]);
                return [
                    new PrivateChannel('chat.' . $this->message->session->uuid),
                ];
            }
        } catch (\Exception $e) {
            \Log::error('Error loading session for broadcast', ['message_id' => $this->message->id, 'error' => $e->getMessage()]);
        }
        
        // Fallback to using chat_session_id directly if session relationship failed
        return [
            new PrivateChannel('chat.' . $this->message->chat_session_id),
        ];
    }
    
    /**
     * Get the event name.
     *
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'NewMessage';
    }

    public function broadcastWith()
    {
        // Load sender relationship if not null
        if ($this->message->sender_id !== null) {
            $this->message->load(['sender' => function($query) {
                $query->select('id', 'name', 'email'); // Only select these columns
            }]);
        }
        
        // Build the message data
        $messageData = [
            'message' => $this->message
        ];
        
        // Try to add session_uuid if available
        try {
            if (!$this->message->relationLoaded('session')) {
                $this->message->load('session');
            }
            
            if ($this->message->session) {
                $messageData['session_uuid'] = $this->message->session->uuid;
            }
        } catch (\Exception $e) {
            // Just log and continue if there's an issue with the session
            \Log::error('Error loading session for broadcast data', ['message_id' => $this->message->id]);
        }
        
        return $messageData;
    }
}
