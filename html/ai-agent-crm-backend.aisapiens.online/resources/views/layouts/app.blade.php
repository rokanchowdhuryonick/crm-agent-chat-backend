<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
    {{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css"> --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css'])
    {{-- <script src="{{ mix('/js/app.js') }}"></script> --}}
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-4">
        <nav class="bg-white p-4 rounded shadow mb-4">
            <a href="/dashboard" class="mr-4">Dashboard</a>
            <a href="/active-chats" class="mr-4">Active Chats</a>
            @if(Auth::user()->role === 'admin')
                <a href="/create-agent" class="mr-4">Create Agent/Admin</a>
                <a href="/agents" class="mr-4">Agents/Admins List</a>
                <a href="/stages" class="mr-4">Stages</a>
            @endif
            <a href="/profile" class="mr-4">Profile</a>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="text-red-500">Logout</button>
            </form>
        </nav>

        @yield('content')
    </div>
    <footer class="text-center text-gray-400 text-xs mt-8">
        Version: {{ $app_version ?? 'dev-release' }}
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.3/dist/echo.iife.js"></script>

    
    <script>
        Pusher.logToConsole = true; // Enable logging for debugging

        // Debug: Check if libraries are loaded
        console.log('Pusher available:', typeof Pusher);
        console.log('Echo available:', typeof Echo);
        
        // Additional debugging for Echo constructor
        if (typeof Echo !== 'undefined') {
            console.log('Echo constructor:', Echo);
        } else {
            console.error('Echo is not defined! Check if the script loaded properly.');
        }

        // Add any additional JavaScript code here
    </script>
    <!-- This site is developed by Rokan Chowdhury Onick -->
    @yield('scripts')
</body>
</html>