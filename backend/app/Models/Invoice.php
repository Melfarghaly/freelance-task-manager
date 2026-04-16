<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id', 'invoice_number', 'issue_date', 'due_date',
        'status', 'subtotal', 'tax_rate', 'tax_amount', 'total', 'notes',
        'sent_at', 'paid_at',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function client() { return $this->belongsTo(Client::class); }
    public function items() { return $this->hasMany(InvoiceItem::class)->orderBy('sort_order'); }

    public function recalculate(): void
    {
        $this->subtotal = $this->items->sum('total');
        $this->tax_amount = round($this->subtotal * ($this->tax_rate / 100), 2);
        $this->total = $this->subtotal + $this->tax_amount;
        $this->save();
    }

    public static function generateNumber(): string
    {
        $prefix = 'INV-' . date('Y');
        $last = self::where('invoice_number', 'like', $prefix . '-%')
            ->orderByDesc('id')->first();
        $seq = $last ? (intval(substr($last->invoice_number, -4)) + 1) : 1;
        return $prefix . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
