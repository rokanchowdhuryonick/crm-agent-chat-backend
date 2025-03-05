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
        // Log::info('NewMessage event triggered', ['data' => $message]);
        $this->message = $message;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {   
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
        if ($this->message->sender_id !== null) {
            $this->message->load('sender');
        }

        return [
            'message' => $this->message,
        ];
    }
}
