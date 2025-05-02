<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\FilesController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Broadcast;


// Broadcast::routes(['middleware' => ['auth:web,api']]);

Route::get('/', function () {
    return 'What you want here?';   
});


// ✅ CUSTOMER JWT API Routes
Route::prefix('api')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        Route::post('/chat/start', [ChatController::class, 'startSession']);
        Route::post('/chat/{sessionUuid}/send', [ChatController::class, 'sendMessage']);
        Route::post('/chat/{sessionUuid}/upload-chunk', [ChatController::class, 'uploadChunk']);

        Route::get('/chat/sessions', [ChatController::class, 'getCustomerChatSessions']);
        Route::get('/chat/{sessionUuid}/messages', [ChatController::class, 'getChatMessages']);
        Route::get('/chat/{sessionUuid}/details', [ChatController::class, 'getChatSessionDetails']);
        Route::put('/chat/{sessionUuid}/details', action: [ChatController::class, 'updateChatSessionName']);
    });
});

// Webhook for Google Cloud Transcoder completion
Route::post('/webhooks/transcoder-complete', [WebhookController::class, 'handleTranscoder']);

// ✅ ADMIN/AGENT Web Authentication
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'adminAgentLogin']);

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'adminAgentLogout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/chat/{sessionUuid}', [DashboardController::class, 'chatView'])->name('chat.view');
    Route::post('/chat/{sessionUuid}/send', [ChatController::class, 'sendMessage']);
    Route::post('/chat/{sessionUuid}/upload-chunk', [ChatController::class, 'uploadChunk']);

    Route::post('/chat/{sessionUuid}/accept', [ChatController::class, 'acceptChat']);
    // Route::post('/chat/{sessionId}/update-status', [ChatController::class, 'updateTaskStatus']);
    Route::get('/chat/{sessionUuid}/messages', [ChatController::class, 'getChatMessages']);
    Route::post('/chat/{sessionUuid}/tasks', [TaskController::class, 'createTask']);
    Route::get('/chat/{sessionUuid}/tasks', [TaskController::class, 'getTasks']);
    Route::post('/tasks/{taskId}/update-status', [TaskController::class, 'updateTaskStatus']);
    Route::post('/chat/{taskId}/stages', [TaskController::class, 'addStageToTask']);
    Route::get('/chat/{taskId}/stages', [TaskController::class, 'getTaskStages']);
    Route::post('/chat/stages/{stageId}/update-status', [TaskController::class, 'updateStageStatus']);
    Route::post('/chat/stages/{stageId}/update-position', [TaskController::class, 'updateStagePosition']);


    
    Route::middleware('admin')->group(function () {
        Route::get('/create-agent', function () {
            return view('auth.create-agent');
        });
    
        Route::post('/create-agent', [AuthController::class, 'createAgent']);
        Route::resource('stages', StageController::class);
    });

    Route::post('/stages', [StageController::class, 'storeFromAgent'])->name('stages.store');


    Route::get('/get-stages', [StageController::class, 'getStages'])->name('stages.get');
    Route::get('/get-stages/{id}', [StageController::class, 'getStage'])->name('stages.get.id');

    Route::get('/active-chats', [DashboardController::class, 'activeChats'])->name('active.chats');

    Route::get('/agents', [AuthController::class, 'listAgents'])->name('agents.list');
    Route::get('/agents/{id}', [AuthController::class, 'showAgent'])->name('agents.show');
    Route::get('/agents/{id}/edit', [AuthController::class, 'editAgent'])->name('agents.edit');
    Route::put('/agents/{id}', [AuthController::class, 'updateAgent'])->name('agents.update');
    Route::delete('/agents/{id}', [AuthController::class, 'deleteAgent'])->name('agents.delete');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
});



// Route::get('/test-broadcast/{chatSessionId}', function ($chatSessionId) {
//     $message = new \App\Models\ChatMessage([
//         'chat_session_id' => $chatSessionId,
//         'sender_id' => auth('web')->user()->id ?? 1,
//         'message' => 'Test message at ' . now(),
//         'type' => 'text'
//     ]);
//     $message->save();

//     event(new \App\Events\NewMessage($message));
//     return 'Event broadcasted! Check your console.';
// })->middleware('auth'); 

Route::get('public-files/{path}', [FilesController::class, 'serveWithCache'])
     ->where('path', '.*')
     ->name('cached.storage');