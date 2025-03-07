@extends('layouts.app')

@section('title', 'Stages')
@section('content')
    <div class="max-w-7xl mx-auto p-6 bg-white rounded-lg shadow-md">
        <h1 class="text-2xl font-bold mb-4">Stages</h1>
        <div class="mb-4">
            <a href="{{ route('stages.create') }}" class="inline-block bg-green-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-green-600 transition duration-200">Add Stage</a>
        </div>
        <table class="min-w-full bg-white border border-gray-300 rounded-lg">
            <thead>
                <tr class="bg-gray-100">
                    <th class="py-2 px-4 border-b text-left text-sm font-medium text-gray-700">ID</th>
                    <th class="py-2 px-4 border-b text-left text-sm font-medium text-gray-700">Name</th>
                    <th class="py-2 px-4 border-b text-left text-sm font-medium text-gray-700">Role</th>
                    <th class="py-2 px-4 border-b text-left text-sm font-medium text-gray-700">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stages as $stage)
                    <tr class="hover:bg-gray-50">
                        <td class="py-2 px-4 border-b text-sm text-gray-600">{{ $stage->id }}</td>
                        <td class="py-2 px-4 border-b text-sm text-gray-600">{{ $stage->name }}</td>
                        <td class="py-2 px-4 border-b text-sm text-gray-600">{{ $stage->stage_role }}</td>
                        <td class="py-2 px-4 border-b text-sm text-gray-600">
                            <a href="{{ route('stages.edit', $stage) }}" class="text-blue-500 hover:underline">Edit</a>
                            <form action="{{ route('stages.destroy', $stage) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:underline ml-2">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection