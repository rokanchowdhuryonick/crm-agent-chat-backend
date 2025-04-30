<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Stage extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'stage_role'];
}
