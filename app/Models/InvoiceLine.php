<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id', 'service_description_id', 'description', 'billing_mode',
        'quantity', 'guests', 'rate', 'amount', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'guests' => 'integer',
            'rate' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function serviceDescription(): BelongsTo
    {
        return $this->belongsTo(ServiceDescription::class);
    }
}
