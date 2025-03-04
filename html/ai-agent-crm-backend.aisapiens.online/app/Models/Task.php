<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Task extends Model
{
    use HasFactory;
    protected $fillable = ['chat_session_id', 'agent_id', 'name', 'status'];

    public function chatSession()
    {
        return $this->belongsTo(ChatSession::class);
    }

    public function agent()
    {
        return $this->belongsTo(User::class);
    }

    public function stages()
    {
        return $this->hasMany(TaskStage::class);
    }

}
