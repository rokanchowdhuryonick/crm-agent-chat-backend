<!DOCTYPE html>
<html>
<head>
    <title>New Chat Session Notification</title>
</head>
<body>
    <h1>New Chat Session Started</h1>
    <p>A new chat session has been created and is awaiting your response.</p>
    <p>Session ID: {{ $chatSession->uuid }}</p>
    <p><a href="{{ url('/chat/' . $chatSession->uuid) }}">View Chat Session</a></p>
    <p>Thank you,<br>AI Agent CRM Team</p>
</body>
</html>