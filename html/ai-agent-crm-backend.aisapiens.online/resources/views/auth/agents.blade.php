@extends('layouts.app')

@section('title', 'Agents/Admins List')

@section('content')
    <h1 class="text-2xl font-bold mb-4">Agents/Admins List</h1>
    <table class="min-w-full bg-white">
        <thead>
            <tr>
                <th class="py-2">Name</th>
                <th class="py-2">Email</th>
                <th class="py-2">Role</th>
                <th class="py-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($agents as $agent)
            <tr>
                <td class="py-2">{{ $agent->name }}</td>
                <td class="py-2">{{ $agent->email }}</td>
                <td class="py-2">{{ ucfirst($agent->role) }}</td>
                <td class="py-2">
                    <a href="{{ route('agents.show', $agent->id) }}" class="text-blue-500">View</a>
                    <a href="{{ route('agents.edit', $agent->id) }}" class="text-yellow-500 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
@endsection