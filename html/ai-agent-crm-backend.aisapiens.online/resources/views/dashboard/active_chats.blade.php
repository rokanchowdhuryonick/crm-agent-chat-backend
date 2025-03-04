@extends('layouts.app')

@section('title', 'Active Chats')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Active Chats</h1>
    <div class="grid grid-cols-1 gap-4">
        @foreach($activeSessions as $session)
            <div class="bg-white p-4 rounded shadow">
                <h2 class="text-xl font-semibold">Chat with {{ $session->customer->name }}</h2>
                <p>Status: {{ ucfirst($session->status) }}</p>
                <a href="{{ route('chat.view', $session->id) }}" class="text-blue-500">View Chat</a>
            </div>
        @endforeach
    </div>
@endsection