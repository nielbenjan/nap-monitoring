<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasUlids;
    use SoftDeletes;

    protected $primaryKey = 'invoice_id';

    protected $fillable = ['subscriber_id', 'invoice_number', 'invoice_date', 'billing_period_start', 'billing_period_end', 'due_date', 'subtotal', 'tax', 'discount', 'total', 'amount_paid', 'balance_due', 'package_name', 'package_speed', 'status', 'emailed_at', 'notes', 'user_id', 'updated_by'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'billing_period_start' => 'date', 'billing_period_end' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'tax' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'balance_due' => 'decimal:2', 'emailed_at' => 'datetime'];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class, 'subscriber_id', 'subscriber_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id', 'invoice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id');
    }
}
