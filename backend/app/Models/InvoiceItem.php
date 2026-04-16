<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id', 'task_id', 'description',
        'hours', 'hourly_rate', 'total', 'sort_order',
    ];

    protected $casts = [
        'hours' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function task() { return $this->belongsTo(Task::class); }

    protected static function boot()
    {
        parent::boot();
        static::saving(function ($item) {
            $item->total = round($item->hours * $item->hourly_rate, 2);
        });
    }
}
