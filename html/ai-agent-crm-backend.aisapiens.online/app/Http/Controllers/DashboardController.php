<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // List chat sessions (pending, accepted, etc.)
    public function index()
    {
        $pendingSessions = ChatSession::where('status', 'pending')->get();
        // For agents/admin, fetch chats relevant to them
        $chats = ChatSession::orderBy('created_at', 'desc')->get();
        return view('dashboard.index', compact('chats', 'pendingSessions'));
    }

    // Chat conversation view
    public function chatView($sessionUuid)
    {
        $chatSession = ChatSession::where('uuid', $sessionUuid)->firstOrFail();
        return view('dashboard.chat', compact('chatSession'));
    }

    public function activeChats()
    {
        $activeSessions = ChatSession::where('status', 'accepted')->get();
        return view('dashboard.active_chats', compact('activeSessions'));
    }
}
