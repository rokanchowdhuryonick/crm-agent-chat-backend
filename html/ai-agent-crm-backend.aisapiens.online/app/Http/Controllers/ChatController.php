<?php

namespace App\Http\Controllers;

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
        try {
            
            $user = auth('api')->user() ?? auth('web')->user();
            
            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            // Validate request
            $request->validate([
                // 'chat_session_id' => 'required|exists:chat_sessions,id',
                'message' => 'required_without:attachment|string',
                'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4,mov,avi|max:1048576', // 4MB limit 4096
                'type' => 'required|in:text,image,video,link,stage',
            ]);

            // Get the chat session
            // $chatSession = ChatSession::findOrFail($request->chat_session_id);
            $chatSession = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
            $request->merge(['chat_session_id' => $chatSession->id]);

            // Handle file upload if present
            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $fileName = time() . '_' . $file->getClientOriginalName();
                
                // Determine file type for proper directory
                $fileType = strpos($file->getMimeType(), 'image') !== false ? 'images' : 'videos';
                
                // Store in public storage
                $attachmentPath = $file->storeAs(
                    "chat_attachments/{$fileType}/{$chatSession->id}", 
                    $fileName, 
                    'public'
                );
            }


            // Create the message
            $message = ChatMessage::create([
                'chat_session_id' => $request->chat_session_id,
                'sender_id' => $user->id,
                'message' => $request->message,
                'attachment' => $attachmentPath,
                'type' => $request->input('type', $attachmentPath ? ($fileType ?? 'image') : 'text'),
            ]);
    
            Log::info('Attempting to broadcast message', ['message_id' => $message->id]);
            
            broadcast(new NewMessage($message))->toOthers();
            
            Log::info('Message broadcasted successfully');

            // If the sender is a customer, handle auto-reply
            if ($user->role === 'customer') {
                $this->handleCustomerAutoReply($chatSession);
            }
    
            return response()->json([
                'message' => 'Message sent!', 
                'data' => $message,
                'attachment_url' => $attachmentPath ? asset('public-files/' . $attachmentPath) : null
            ]);
        } catch (\Exception $e) {
            Log::error('Error in sendMessage', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // Return detailed error for validation exceptions
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json([
                    'error' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return response()->json(['error' => 'Failed to send message'], 500);
        }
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
