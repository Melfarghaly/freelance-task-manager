<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'title', 'content', 'color', 'is_pinned'];
    protected $casts = ['is_pinned' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function tasks() { return $this->belongsToMany(Task::class, 'note_task'); }
}
