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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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


// Health check route (alternative to the one in bootstrap/app.php)
// Route::get('/up', function () {
//     return response()->json([
//         'status' => 'ok',
//         'timestamp' => now(),
//         'environment' => app()->environment(),
//         'laravel_version' => app()->version(),
//         'database' => config('database.default'),
//         'message' => 'CRM Agent Chat Backend is running'
//     ]);
// });


// Advanced Health Check with Response Counting
Route::get('/up', function () {
    $startTime = microtime(true);
    
    // Initialize or increment counter
    $cacheKey = 'health_check_count';
    $count = Cache::increment($cacheKey, 1);
    
    // If this is the first time, set expiration (optional)
    if ($count === 1) {
        Cache::put($cacheKey, 1, now()->addDays(30)); // Reset every 30 days
    }
    
    // Health checks
    $checks = [];
    $overallStatus = 'ok';
    
    // 1. Database Check
    try {
        DB::connection()->getPdo();
        $checks['database'] = ['status' => 'ok', 'message' => 'Connected'];
    } catch (\Exception $e) {
        $checks['database'] = ['status' => 'error', 'message' => $e->getMessage()];
        $overallStatus = 'error';
    }
    
    // 2. Cache Check
    try {
        Cache::put('health_test', 'ok', 10);
        $cacheTest = Cache::get('health_test');
        $checks['cache'] = ['status' => $cacheTest === 'ok' ? 'ok' : 'error'];
    } catch (\Exception $e) {
        $checks['cache'] = ['status' => 'error', 'message' => $e->getMessage()];
    }
    
    // 3. Storage Check
    try {
        $storageWritable = is_writable(storage_path());
        $checks['storage'] = ['status' => $storageWritable ? 'ok' : 'error'];
    } catch (\Exception $e) {
        $checks['storage'] = ['status' => 'error', 'message' => $e->getMessage()];
    }
    
    // Calculate response time
    $responseTime = round((microtime(true) - $startTime) * 1000, 2); // in milliseconds
    
    $response = [
        'status' => $overallStatus,
        'message' => $overallStatus === 'ok' ? 'Application up' : 'Application has issues',
        'timestamp' => now()->toISOString(),
        'response_time_ms' => $responseTime,
        'request_count' => $count,
        'environment' => app()->environment(),
        'laravel_version' => app()->version(),
        'php_version' => PHP_VERSION,
        'server_time' => now()->format('Y-m-d H:i:s T'),
        'uptime_since' => Cache::get('app_start_time', now()->subHours(1))->diffForHumans(),
        'checks' => $checks,
        'memory_usage' => [
            'current' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB',
            'peak' => round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB'
        ]
    ];
    
    return response()->json($response, $overallStatus === 'ok' ? 200 : 503);
});