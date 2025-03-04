@extends('layouts.app')

@section('title', 'Agent/Admin Details')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Agent/Admin Details</h1>
    <div class="bg-white p-4 rounded shadow">
        <p><strong>Name:</strong> {{ $agent->name }}</p>
        <p><strong>Email:</strong> {{ $agent->email }}</p>
        <p><strong>Role:</strong> {{ ucfirst($agent->role) }}</p>
        <a href="{{ route('agents.edit', $agent->id) }}" class="text-yellow-500">Edit</a>
    </div>
@endsection