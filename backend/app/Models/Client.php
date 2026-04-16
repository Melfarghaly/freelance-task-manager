<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'name', 'email', 'phone', 'company',
        'notes', 'budget_limit', 'avatar', 'color', 'show_hours',
    ];

    protected $casts = [
        'budget_limit' => 'decimal:2',
        'show_hours' => 'boolean',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function projects(): HasMany { return $this->hasMany(Project::class); }
    public function tasks(): HasMany { return $this->hasMany(Task::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }

    public function getTotalUnpaidAttribute(): float
    {
        return $this->invoices()
            ->whereIn('status', ['draft', 'sent'])
            ->sum('total');
    }

    public function isBudgetExceeded(): bool
    {
        return $this->budget_limit > 0 && $this->total_unpaid >= $this->budget_limit;
    }
}
