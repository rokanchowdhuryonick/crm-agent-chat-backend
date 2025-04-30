<?php

namespace App\Events;

use App\Models\TaskStage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StageStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $taskStage;
    public $isCompleted;
    public $task;
    public $chatSession;

    /**
     * Create a new event instance.
     */
    public function __construct(TaskStage $taskStage, bool $isCompleted)
    {
        $this->taskStage = $taskStage;
        $this->isCompleted = $isCompleted;
        $this->task = $taskStage->task;
        $this->chatSession = $taskStage->task->chatSession;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.' . $this->chatSession->uuid),
        ];
    }
}
