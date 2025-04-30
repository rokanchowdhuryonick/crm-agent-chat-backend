<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewUserNotification extends Notification
{
    use Queueable;

    protected $newUser;

    /**
     * Create a new notification instance.
     */
    public function __construct(User $newUser)
    {
        $this->newUser = $newUser;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $roleDisplay = ucfirst($this->newUser->role);

        // Use appropriate URL based on user role
        if ($this->newUser->role === 'agent' || $this->newUser->role === 'admin') {
            $viewUrl = route('agents.show', $this->newUser->id);
        } else {
            // For customers, link to dashboard or another relevant page
            $viewUrl = route('dashboard'); 
        }

        return (new MailMessage)
        ->subject('New ' . $roleDisplay . ' Registration')
        ->greeting('Hello ' . $notifiable->name . ',')
        ->line('A new user has registered on the AI Agent Chatting platform.')
        ->line('**User Details:**')
        ->line('- **Name:** ' . $this->newUser->name)
        ->line('- **Email:** ' . $this->newUser->email)
        ->line('- **Role:** ' . $roleDisplay)
        ->line('- **Registration Time:** ' . $this->newUser->created_at->format('Y-m-d H:i:s'))
        ->action('View Details', $viewUrl)
        ->line('Please review this account and take any necessary actions.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
