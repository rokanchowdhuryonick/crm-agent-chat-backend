@extends('layouts.app')

@section('title', 'Active Chats')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Active Chats</h1>
    <div class="grid grid-cols-1 gap-4">
        @foreach($activeSessions as $session)
            <div class="bg-white p-4 rounded shadow">
                <h2 class="text-xl font-semibold">{{ $session->name }}</h2>
                <p>Status: {{ ucfirst($session->status) }}</p>
                <p>Started: {{ $session->created_at->diffForHumans() }}</p>
                <div class="bg-gray-100 p-4 rounded mt-4 mb-4">
                    <p>Customer: {{ $session->customer->name }}</p>
                    <p>Messages: {{ $session->messages->count() }}</p>
                    <p>Last Message: {{ $session->messages->last()->message }}</p>
                    <p>Last Message at: {{ $session->messages->last()->created_at->diffForHumans() }}</p>
                </div>

                <a href="{{ route('chat.view', $session->uuid) }}" class="bg-green-500 text-white px-4 py-2 rounded mt-4 hover:bg-green-600 text-blue-500">View Chat</a>
            </div>
        @endforeach
    </div>
@endsection