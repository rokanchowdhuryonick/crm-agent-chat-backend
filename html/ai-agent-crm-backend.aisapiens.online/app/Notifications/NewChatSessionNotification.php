<?php

namespace App\Notifications;

use App\Models\ChatSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewChatSessionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $chatSession;

    /**
     * Create a new notification instance.
     */
    public function __construct(ChatSession $chatSession)
    {
        $this->chatSession = $chatSession;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/chat/' . $this->chatSession->uuid);
        
        return (new MailMessage)
                    ->subject('New Chat Session Started')
                    ->greeting('Hello ' . $notifiable->name . ',')
                    ->line('A new chat session has been created and is awaiting agent response.')
                    ->line('Session ID: ' . $this->chatSession->uuid)
                    ->action('View Chat Session', $url)
                    ->line('Please respond promptly to provide customer support.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'session_id' => $this->chatSession->id,
            'session_uuid' => $this->chatSession->uuid,
            'customer_id' => $this->chatSession->customer_id,
            'status' => $this->chatSession->status,
            'created_at' => $this->chatSession->created_at,
        ];
    }
}
