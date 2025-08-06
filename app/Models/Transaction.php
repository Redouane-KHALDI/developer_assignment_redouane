<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'customer_id',
        'last4',
        'currency',
        'amount',
        'type',
        'status',
        'transaction_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'datetime',
        'type' => TransactionType::class,
        'status' => TransactionStatus::class,
        'currency' => Currency::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->whereHas('customer', function ($q) use ($search) {
            $q->where('customer_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    public function scopeByType($query, TransactionType|string $type)
    {
        $typeValue = $type instanceof TransactionType ? $type->value : $type;
        return $query->where('type', $typeValue);
    }

    public function scopeByStatus($query, TransactionStatus|string $status)
    {
        $statusValue = $status instanceof TransactionStatus ? $status->value : $status;
        return $query->where('status', $statusValue);
    }

    public function getFormattedAmountAttribute(): string
    {
        return $this->currency->symbol() . ' ' . number_format($this->amount, 2);
    }
}
