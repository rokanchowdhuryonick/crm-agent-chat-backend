@extends('layouts.app')

@section('title', 'Edit Stage')
@section('content')
    <div class="max-w-lg mx-auto p-6 bg-white rounded-lg shadow-md">
        <h1 class="text-2xl font-bold mb-4">Edit Stage</h1>
        <form action="{{ route('stages.update', $stage) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-4">
                <label for="name" class="block text-sm font-medium text-gray-700">Stage Name</label>
                <input type="text" name="name" id="name" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" value="{{ $stage->name }}" required>
            </div>
            <div class="mb-4">
                <label for="stage_role" class="block text-sm font-medium text-gray-700">Role Required</label>
                <input type="text" name="stage_role" id="stage_role" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" value="{{ $stage->stage_role }}" required>
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white font-semibold py-2 rounded-md hover:bg-blue-600 transition duration-200">Update Stage</button>
        </form>
    </div>
@endsection