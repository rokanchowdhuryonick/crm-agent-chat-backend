<!DOCTYPE html>
<html>
<head>
    <title>Stage Change Notification</title>
</head>
<body>
    <h1>Stage Status Changed</h1>
    <p>The stage '{{ $taskStage->name }}' has been {{ $isCompleted ? 'completed' : 'reopened' }}.</p>
    <p>Task: {{ $task->name }}</p>
    <p><a href="{{ url('/chat/' . $chatSession->uuid) }}">View Chat Session</a></p>
    <p>Thank you,<br>AI Agent CRM Team</p>
</body>
</html>