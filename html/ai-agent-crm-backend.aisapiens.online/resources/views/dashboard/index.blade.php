@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Admin Dashboard</h1>

    @if(session('success'))
        <div class="bg-green-100 text-green-700 p-4 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 text-red-700 p-4 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded shadow">
            <h2 class="text-xl font-semibold">Pending Chat Requests</h2>
            @foreach($pendingSessions as $session)
                <div>
                    <p>Customer: {{ $session->customer->name }}</p>
                    <form method="POST" action="/chat/{{ $session->id }}/accept">
                        @csrf
                        <button type="submit" class="bg-green-500 text-white p-2 rounded">Accept</button>
                    </form>
                </div>
            @endforeach
        </div>
        {{-- <div class="bg-white p-4 rounded shadow col-span-2">
            <h2 class="text-xl font-semibold">Active Chats</h2>
            <div id="chat-window" class="h-64 overflow-y-auto border p-2">
                <!-- Chat messages will appear here -->
            </div>
            <form id="chat-form" class="mt-4">
                <input type="text" id="message" class="border rounded w-full p-2" placeholder="Type your message...">
                <button type="submit" class="bg-blue-500 text-white p-2 rounded mt-2">Send</button>
            </form>
        </div> --}}
    </div>
    
    
@endsection