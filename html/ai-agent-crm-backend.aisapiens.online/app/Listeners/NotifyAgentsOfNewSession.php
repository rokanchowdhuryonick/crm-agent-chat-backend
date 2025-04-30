<?php

namespace App\Listeners;

use App\Events\NewChatSession;
use App\Models\User;
use App\Notifications\NewChatSessionNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class NotifyAgentsOfNewSession implements ShouldQueue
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
    public function handle(NewChatSession $event): void
    {
        try {
            // Get all agents
            $agents = User::where('role', 'agent')->orWhere('role', 'admin')->get();
            
            // Notify each agent about the new chat session
            foreach ($agents as $agent) {
                $agent->notify(new NewChatSessionNotification($event->chatSession));
            }
            
            Log::info('Agents notified of new chat session', [
                'session_id' => $event->chatSession->id,
                'session_uuid' => $event->chatSession->uuid,
                'agent_count' => $agents->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to notify agents of new chat session', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
