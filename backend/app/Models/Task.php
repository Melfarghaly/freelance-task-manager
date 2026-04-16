<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id', 'client_id', 'assigned_to', 'title', 'description',
        'status', 'priority', 'due_date', 'estimated_hours', 'sort_order', 'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'estimated_hours' => 'decimal:2',
    ];

    public function project() { return $this->belongsTo(Project::class); }
    public function client() { return $this->belongsTo(Client::class); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function timeLogs() { return $this->hasMany(TimeLog::class); }
    public function attachments() { return $this->morphMany(Attachment::class, 'attachable'); }
    public function comments() { return $this->morphMany(Comment::class, 'commentable'); }
    public function notes() { return $this->belongsToMany(Note::class, 'note_task'); }
    public function invoiceItems() { return $this->hasMany(InvoiceItem::class); }

    public function getTotalMinutesAttribute(): int
    {
        return $this->timeLogs->sum('duration');
    }

    public function getTotalHoursAttribute(): float
    {
        return round($this->total_minutes / 60, 2);
    }

    public function getTotalEarningsAttribute(): float
    {
        return $this->timeLogs->sum(fn($log) => ($log->duration / 60) * $log->hourly_rate);
    }

    public function scopeStatus($query, $status) { return $query->where('status', $status); }
    public function scopePriority($query, $priority) { return $query->where('priority', $priority); }
}
