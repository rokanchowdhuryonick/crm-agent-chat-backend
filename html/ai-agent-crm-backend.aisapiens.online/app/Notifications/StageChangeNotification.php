<?php

namespace App\Notifications;

use App\Models\ChatSession;
use App\Models\Task;
use App\Models\TaskStage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StageChangeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $taskStage;
    protected $isCompleted;
    protected $task;
    protected $chatSession;

    /**
     * Create a new notification instance.
     */
    public function __construct(TaskStage $taskStage, bool $isCompleted, Task $task, ChatSession $chatSession)
    {
        $this->taskStage = $taskStage;
        $this->isCompleted = $isCompleted;
        $this->task = $task;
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
        $status = $this->isCompleted ? 'completed' : 'reopened';
        $url = ''; // Initialize URL variable

        // Check if the notifiable user is an agent
        // Replace 'role' and 'agent' with your actual attribute/value
        // Or use a different check like: if ($notifiable instanceof AgentModel) or if ($notifiable->is_agent)
        if ($notifiable instanceof User && $notifiable->role === 'agent') {
            // Construct the URL for the agent dashboard/view
            // Example: Assumes an agent-specific route exists
            $url = route('chat.view', ['chatSession' => $this->chatSession->uuid]);
    
        }
        // Check if the notifiable user is a customer
        // Replace 'role' and 'customer' with your actual attribute/value
        elseif ($notifiable instanceof User && $notifiable->role === 'customer') {
             // Construct the URL for the customer view
            $url = "https://crm-agent-chat.rokanchowdhuryonick.com/chat/{$this->chatSession->uuid}"; // Example URL for customer
        } else {
            // Fallback URL if role is unknown or not User model (optional)
            $url = url('/'); // Or handle appropriately
        }
        
        return (new MailMessage)
                    ->subject("Task Stage {$status}: {$this->taskStage->name}")
                    ->greeting('Hello ' . $notifiable->name . ',')
                    ->line("The stage '{$this->taskStage->name}' has been marked as {$status}.")
                    ->line("Task: {$this->task->name}")
                    ->line("Role: {$this->taskStage->stage_role}")
                    ->action('View Chat Session', $url)
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_stage_id' => $this->taskStage->id,
            'task_stage_name' => $this->taskStage->name,
            'is_completed' => $this->isCompleted,
            'task_id' => $this->task->id,
            'task_name' => $this->task->name,
            'session_id' => $this->chatSession->id,
            'session_uuid' => $this->chatSession->uuid
        ];
    }
}
