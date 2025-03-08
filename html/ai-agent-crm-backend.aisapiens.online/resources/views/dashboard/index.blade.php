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
                <div class="bg-gray-200 p-4 rounded shadow mb-4">
                    <h3 class="font-semibold">{{ $session->name }}</h3>
                    <p>Customer: {{ $session->customer->name }}</p>
                    <form method="POST" action="/chat/{{ $session->uuid }}/accept">
                        @csrf
                        <button type="submit" class="bg-green-500 text-white p-2 rounded">Accept</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
    
    
@endsection