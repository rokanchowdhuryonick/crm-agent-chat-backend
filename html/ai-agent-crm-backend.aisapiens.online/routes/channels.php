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
    return true;
});
