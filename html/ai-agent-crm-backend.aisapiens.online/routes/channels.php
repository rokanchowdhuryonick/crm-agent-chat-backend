<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use App\Models\ChatSession;
// Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
//     return (int) $user->id === (int) $id;
// });

// Broadcast::channel('chat', function ($user) {
//     return Auth::check();
// });

Broadcast::routes();

Broadcast::routes(['middleware' => ['auth:api'], 'prefix' => 'api']);

Broadcast::channel('chat.{chatSessionUuid}', function ($user, $chatSessionUuid) {
    // Check if user is authenticated
    if (!$user) {
        return false;
    }
    
    // For now, allow all authenticated users to access any chat session
    // In a production environment, you might want to add more specific authorization logic
    // such as checking if the user is assigned to this chat session or is an admin
    return true;
});
