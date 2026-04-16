<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id', 'user_id', 'start_time', 'end_time',
        'duration', 'hourly_rate', 'notes', 'is_manual',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'hourly_rate' => 'decimal:2',
        'is_manual' => 'boolean',
    ];

    public function task() { return $this->belongsTo(Task::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function getEarningsAttribute(): float
    {
        return round(($this->duration / 60) * $this->hourly_rate, 2);
    }

    public function getFormattedDurationAttribute(): string
    {
        $hours = intdiv($this->duration, 60);
        $minutes = $this->duration % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
}
