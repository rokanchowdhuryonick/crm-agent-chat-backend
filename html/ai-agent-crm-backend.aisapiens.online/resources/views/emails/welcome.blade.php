<!DOCTYPE html>
<html>
<head>
    <title>Welcome to AI Agent Chat</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #0056b3;
            color: white;
            padding: 15px;
            text-align: center;
        }
        .content {
            padding: 20px;
            background: #f9f9f9;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.8em;
            color: #666;
        }
        .button {
            display: inline-block;
            background-color: #0056b3;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome to AI Agent Chat</h1>
    </div>
    
    <div class="content">
        <h2>Hello, {{ $user->name }}!</h2>
        <p>Thank you for joining our AI Agent Chatting platform.</p>
        
        @if($user->role == 'customer')
            <p>As a client, you now have access to our chat system where you can communicate with our ai agent and create support requests.</p>
        @elseif($user->role == 'agent')
            <p>As an agent, you now have access to manage client requests, handle tasks, and collaborate with other team members.</p>
        @elseif($user->role == 'admin')
            <p>As an administrator, you have full access to manage users, stages, and monitor all activities within the system.</p>
        @endif
        
        <p>If you have any questions or need assistance, please don't hesitate to contact our support team.</p>
        
        @if($user->role == 'customer')
            <a href="https://crm-agent-chat.rokanchowdhuryonick.com/" class="button">Login to Your Account</a>             
        @else
            <a href="{{ url('/login') }}" class="button">Login to Your Account</a>             
        @endif
    </div>
    
    <div class="footer">
        <p>&copy; {{ date('Y') }} AI Agent Chat. All rights reserved.</p>
    </div>
</body>
</html>