<?php

namespace App\Http\Controllers;

use App\Events\NewChatSession;
use App\Events\NewMessage;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Stage;
use App\Models\Task;
use App\Models\TaskStage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage; // Add Storage facade
use Illuminate\Support\Str;


class ChatController extends Controller
{
    public function acceptChat(Request $request, $sessionUuid)
    {
        $user = auth()->guard('web')->user(); // Ensure using 'web' guard
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        $session->update(['agent_id' => $user->id, 'status' => 'accepted']);

        // Reassign all system messages (those with null sender_id) to the accepting agent
        ChatMessage::where('chat_session_id', $session->id)
        ->whereNull('sender_id')
        ->update(['sender_id' => $user->id]);

        // Also assign the task to this agent
        Task::where('chat_session_id', $session->id)
        ->whereNull('agent_id')
        ->update(['agent_id' => $user->id]);

        return redirect()->route('chat.view', ['sessionUuid' => $sessionUuid])->with('success', 'Chat request accepted');

        // return response()->json(['message' => 'Chat accepted', 'session' => $session]);
    }

    public function startSession(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:users,id,role,customer',
            'agent_id' => 'nullable|exists:users,id,role,agent',
        ]);

        $session = ChatSession::create([
            'customer_id' => $request->customer_id,
            'agent_id' => $request->agent_id,
            'status' => 'pending',
        ]);

        // Dispatch event to notify agents of new session
        event(new NewChatSession($session));

        return response()->json(['session' => $session]);
    }

    public function sendMessage(Request $request, $sessionUuid)
    {
        $user = auth('api')->user() ?? auth('web')->user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->validate([
            'message'    => 'required_without:attachment|string',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4,mov,avi,mkv,webm|max:1048576',
            'type'       => 'required|in:text,image,video,link,stage',
        ]);

        $chatSession = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        $attachmentPath = $attachmentUrl = null;

        if ($file = $request->file('attachment')) {
            // Use original filename format
            $fileName = time() . '_' . md5($file->getClientOriginalName()).'.' . $file->getClientOriginalExtension();
            // Store under chat_attachments/images/{chatSessionId} or chat_attachments/videos/{chatSessionId}
            $dir = 'chat_attachments/' . (Str::startsWith($file->getMimeType(), 'image/') ? 'images' : 'videos')
            . "/{$chatSession->id}";
            
            Log::info("Attachment Found", [
                'file_name' => $fileName,
                'mime_type' => $file->getMimeType(),
                'directory' => $dir,
            ]);
            // Store the file in GCS
            try {
                Log::info("Inside try block");
                $attachmentPath = $file->storePubliclyAs($dir, $fileName, 'gcs');
                Log::info("Attachment Path", [
                    'attachment_path' => $attachmentPath,
                    'env' => env('FILESYSTEM_DRIVER'),
                    'disk' => config('filesystems.disks.gcs.bucket'),
                    'bucket' => config('filesystems.disks.gcs.bucket'),
                    'project_id' => config('filesystems.disks.gcs.project_id'),
                ]);
                // $attachmentUrl  = Storage::disk('gcs')->url($attachmentPath);
                
                // Generate backend-served URL
                $attachmentUrl = url('/public-files/' . $attachmentPath);
            } catch (\Exception $e) {
                Log::error('GCS Upload Exception', [
                    'message' => $e->getMessage(),
                    'trace'   => $e->getTraceAsString(),
                ]);
            }
        }

        $message = ChatMessage::create([
            'chat_session_id' => $chatSession->id,
            'sender_id'       => $user->id,
            'message'         => $request->input('message'),
            'attachment'      => $attachmentPath,
            'type'            => $request->input('type', $attachmentPath ? (Str::startsWith($file->getMimeType() ?? '', 'image/') ? 'image' : 'video') : 'text'),
        ]);

        broadcast(new NewMessage($message->load('sender')))->toOthers();

        if ($user->role === 'customer') {
            $this->handleCustomerAutoReply($chatSession);
        }

        return response()->json([
            'message'        => 'Message sent!',
            'data'           => $message->load('sender'),
            'attachment_url' => $attachmentUrl,
        ]);
    }

    /**
     * Handle auto-replies for customer messages
     * 
     * @param ChatSession $chatSession The current chat session
     * @return void
     */
    private function handleCustomerAutoReply(ChatSession $chatSession)
    {
        // Check if there are any tasks for this chat session
        $existingTask = Task::where('chat_session_id', $chatSession->id)->first();
        
        if (!$existingTask) {
            // Create a new task named "Initial Task"
            $task = Task::create([
                'chat_session_id' => $chatSession->id,
                'agent_id' => null, // Will be assigned later
                'name' => 'Initial Task',
                'status' => 'ongoing',
            ]);
            
            // Create the "Product Analyzing" stage with Product Manager role
            $taskStage = TaskStage::create([
                'task_id' => $task->id,
                'name' => 'Product Analyzing',
                'stage_role' => 'Product Manager',
                'is_completed' => false,
                'position' => 1,
            ]);

            
            // Send automated response
            $stageMessage = ChatMessage::create([
                'chat_session_id' => $chatSession->id,
                'sender_id' => null,
                'message' => "Assigned to [".$taskStage->stage_role."]. ➡️ Stage: ".$taskStage->name,
                'type' => 'stage',
            ]);
            
            
            $autoreplyMessage = ChatMessage::create([
                'chat_session_id' => $chatSession->id,
                'sender_id' => null,
                'message' => "Hello! Please give some time, working on your task.",
                'type' => 'text',
            ]);
            broadcast(new NewMessage($stageMessage))->toOthers();
            
            broadcast(new NewMessage($autoreplyMessage))->toOthers();
        }
    }

    public function getChats()
    {
        $chats = ChatSession::all();
        return response()->json($chats);
    }

    public function getCustomerChatSessions()
    {
        $user = auth('api')->user();
        $chats = ChatSession::where('customer_id', $user->id)->get();
        return response()->json($chats);
    }

    public function getChat($id)
    {
        $chat = ChatSession::findOrFail($id);
        return response()->json($chat);
    }

    public function getChatMessages($sessionUuid)
    {
        // Retrieve the chat session to get the customer_id
        
        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();

        // Get messages for the chat session
        $messages = ChatMessage::where('chat_session_id', $session->id)
            ->orderBy('created_at', 'asc')
            ->with(['sender' => function ($query) {
                $query->select('id', 'name'); // Select only id and name
            }]) // Eager load the sender relationship
            ->get();

        // Add the full attachment URL if an attachment exists
        $messages->each(function ($message) {
            if ($message->attachment && $message->attachment !== '0') { // Check if path exists and is not "0"
                try {
                    // Ensure the path doesn't start with a slash if using url()
                    // $path = ltrim($message->attachment, '/'); 
                    // $message->attachment_url = Storage::disk('gcs')->url($path);
                    $message->attachment_url = url('/public-files/' . ltrim($message->attachment, '/'));
                } catch (\Exception $e) {
                    Log::error('Error generating GCS URL for message attachment', [
                        'message_id' => $message->id,
                        'attachment_path' => $message->attachment,
                        'error' => $e->getMessage()
                    ]);
                    $message->attachment_url = null; // Set to null on error
                }
            } else {
                $message->attachment_url = null; // Ensure it's null if no valid attachment path
            }
        });

        // Add customer_id to the response
        return response()->json([
            'messages' => $messages,
            'customer_id' => $session->customer_id,
            'session_name' => $session->name,
        ]);
    }

    public function getChatMessagesByUser($id)
    {
        $messages = ChatMessage::where('chat_session_id', $id)->where('sender_id', $id)->get();
        return response()->json($messages);
    }

    public function getChatMessagesByUserAndChat($userId, $chatId)
    {
        $messages = ChatMessage::where('chat_session_id', $chatId)->where('sender_id', $userId)->get();
        return response()->json($messages);
    }

    public function getAllPendingChats()
    {
        $chats = ChatSession::where('status', 'pending')->get();
        return response()->json($chats);
    } 

    public function getTasks($sessionId)
    {
        $tasks = Task::where('chat_session_id', $sessionId)->with('stages')->get();
        return response()->json($tasks);
    }

    public function getChatSessionDetails($sessionUuid)
    {
        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        return response()->json($session);
    }

    public function updateChatSessionName(Request $request, $sessionUuid)
    {
        $session = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        $session->update(['name' => $request->name]);
        return response()->json(['session' => $session]);
    }


}
