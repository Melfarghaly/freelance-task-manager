<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'hourly_rate',
        'avatar', 'phone', 'fcm_token', 'show_hours_to_client',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'hourly_rate' => 'decimal:2',
        'show_hours_to_client' => 'boolean',
    ];

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isClient(): bool { return $this->role === 'client'; }

    public function client(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function timeLogs(): HasMany { return $this->hasMany(TimeLog::class); }
    public function notes(): HasMany { return $this->hasMany(Note::class); }
    public function dailyLogs(): HasMany { return $this->hasMany(DailyLog::class); }
    public function comments(): HasMany { return $this->hasMany(Comment::class); }
}
