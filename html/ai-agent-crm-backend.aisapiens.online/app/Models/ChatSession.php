<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\ChatMessage;



class ChatSession extends Model
{
    use HasFactory;
    protected $fillable = ['customer_id', 'agent_id', 'status', 'uuid', 'name'];

    protected static function booted()
    {
        static::creating(function ($session) {
            $session->uuid = (string) Str::uuid();
            
            // Set default name if not provided
            if (!$session->name) {
                $session->name = 'AI Agent Chat - ' . now()->format('M j, Y g:i A');
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class);
    }
}
