<?php

namespace App\Http\Controllers;

use App\Events\StageStatusChanged;
use App\Models\Stage;
use Illuminate\Http\Request;
use App\Models\Task;
use App\Models\TaskStage;
use App\Models\ChatMessage;
use App\Events\NewMessage;
use App\Models\ChatSession;


class TaskController extends Controller
{
    public function createTask(Request $request, $sessionUuid)
    {
        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        $request->merge(['chat_session_id' => $session->id]);

        $request->validate([
            'name' => 'required|string',
            'stages' => 'required|array',
            'stages.*.name' => 'required|string|exists:stages,name', // Validate stage name
            'stages.*.position' => 'required|integer',
        ]);
    
        $user = auth('web')->user();
    
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
    
        $task = Task::create([
            'chat_session_id' => $session->id,
            'agent_id' => $user->id,
            'name' => $request->name,
            'status' => 'ongoing', // Set default status
        ]);
    
        foreach ($request->stages as $stage) {
            // Create the task stage using the stage name and position
            $task->stages()->create([
                'name' => $stage['name'], // Use the stage name
                'position' => $stage['position'],
                'is_completed' => false,
            ]);
        }
    
        return response()->json(['task' => $task->load('stages')]);
    }

    public function updateTaskStatus(Request $request, $taskId)
    {
        $request->validate(['status' => 'required|in:ongoing,completed']);

        $task = Task::findOrFail($taskId);
        $task->update(['status' => $request->status]);

        return response()->json(['task' => $task]);
    }

    public function getTasks($sessionUuid)
    {
        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();

        $tasks = Task::where('chat_session_id', $session->id)
            ->with(['stages' => function ($query) {
                $query->orderBy('position'); // Order stages by position
            }])
            ->get();
        return response()->json($tasks);
    }

    public function addStageToTask(Request $request, $taskId)
    {
        $request->validate([
            'stageId' => 'required|exists:stages,id',
        ]);

        $task = Task::findOrFail($taskId);
        $stage = Stage::findOrFail($request->stageId);

        // Check if the stage already exists for this task
        $existingStage = $task->stages()->where('name', $stage->name)->first();
        if ($existingStage) {
            return response()->json(['error' => 'This stage has already been added to the task.'], 400);
        }

        // Create a new task stage
        $taskStage = $task->stages()->create([
            'name' => $stage->name,
            'position' => 0, // Default position, you can adjust this logic
            'stage_role' => $stage->stage_role,
            'is_completed' => false,
        ]);

        // Create a system message
        $chatMessage = ChatMessage::create([
            'chat_session_id' => $task->chat_session_id,
            'sender_id' => auth()->id(),
            'message' => "🆕 New stage added: [{$stage->name}] and Now [{$stage->stage_role}] is working.",
            'type' => 'stage',
        ]);
        
        // Broadcast the message
        broadcast(new NewMessage($chatMessage));

        return response()->json(['message' => 'Stage added successfully.']);
    }

    public function getTaskStages($taskId)
    {
        $task = Task::findOrFail($taskId);
        return response()->json($task->stages);
    }

    public function updateStageStatus(Request $request, $stageId)
    {
        $request->validate([
            'is_completed' => 'required|boolean',
        ]);

        $stage = TaskStage::findOrFail($stageId);
        $stage->update(['is_completed' => $request->is_completed]);

        // Create a system message
        $chatMessage = ChatMessage::create([
            'chat_session_id' => $stage->task->chat_session_id,
            'sender_id' => auth()->id(), // Current agent or system ID
            'message' => $request->is_completed ? 
                "✅ Stage completed: {$stage->name}" : 
                "🔄 Stage reopened: {$stage->name}",
            'type' => 'stage',
        ]);

        // Broadcast the message
        broadcast(new NewMessage($chatMessage));
        
        // Dispatch the stage status change event
        event(new StageStatusChanged($stage, $request->is_completed));

        // Check if all stages are completed
        $task = $stage->task;
        $allStagesCompleted = $task->stages()->where('is_completed', false)->count() === 0;

        $task->update(['status' => $allStagesCompleted ? 'completed' : 'ongoing']);

        return response()->json(['message' => 'Stage status updated successfully.']);
    }

    public function updateStagePosition(Request $request, $stageId)
    {
        $request->validate([
            'position' => 'required|integer',
        ]);

        $stage = TaskStage::findOrFail($stageId);
        $stage->position = $request->position;
        $stage->save();

        return response()->json(['message' => 'Stage position updated successfully.']);
    }

    



}
