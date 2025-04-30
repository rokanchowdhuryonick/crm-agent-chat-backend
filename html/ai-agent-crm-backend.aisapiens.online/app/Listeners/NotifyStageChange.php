<?php

namespace App\Listeners;

use App\Events\StageStatusChanged;
use App\Notifications\StageChangeNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class NotifyStageChange implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(StageStatusChanged $event): void
    {
        try {
            // Get the customer associated with this chat session
            $customer = $event->chatSession->customer;
            
            // Notify the customer about stage change
            $customer->notify(new StageChangeNotification(
                $event->taskStage,
                $event->isCompleted,
                $event->task,
                $event->chatSession
            ));
            
            // If the stage is completed and there's an assigned agent for the task, notify them as well
            if ($event->isCompleted && $event->task->agent_id) {
                $agent = $event->task->agent;
                $agent->notify(new StageChangeNotification(
                    $event->taskStage,
                    $event->isCompleted,
                    $event->task, 
                    $event->chatSession
                ));
            }
            
            Log::info('Stage status change notification sent', [
                'stage_id' => $event->taskStage->id,
                'stage_name' => $event->taskStage->name,
                'is_completed' => $event->isCompleted,
                'task_id' => $event->task->id,
                'session_id' => $event->chatSession->id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send stage status change notification', [
                'stage_id' => $event->taskStage->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
