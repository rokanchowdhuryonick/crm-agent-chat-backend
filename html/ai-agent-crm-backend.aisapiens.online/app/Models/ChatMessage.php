<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ChatMessage extends Model
{
    use HasFactory;
    protected $fillable = ['chat_session_id', 'sender_id', 'message', 'attachment', 'type'];

    public function session()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
    public function chatSessionId()
    {
        return $this->belongsTo(ChatSession::class, 'chat_session_id');
    }
}
