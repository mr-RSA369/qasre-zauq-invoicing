<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'customer_id', 'invoice_number', 'invoice_date', 'event_date',
        'event_start_time', 'event_end_time', 'event_type', 'event_type_id',
        'session_time', 'hall', 'hall_id', 'guest_count', 'booking_reference',
        'payment_mode', 'subtotal', 'discount', 'discount_percent',
        'discount_amount', 'tax', 'tax_percent', 'service_charges',
        'service_charge_percent', 'service_charge_amount', 'grand_total',
        'advance_paid', 'balance_due', 'status', 'accepted_at', 'terms', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'event_date' => 'date',
            'accepted_at' => 'datetime',
            'guest_count' => 'integer',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'service_charges' => 'decimal:2',
            'service_charge_percent' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'advance_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('sort_order');
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class, 'hall_id');
    }
}
