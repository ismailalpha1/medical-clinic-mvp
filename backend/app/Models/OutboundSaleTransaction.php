<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundSaleTransaction extends Model
{
    protected $fillable = [
        'sale_id',
        'entered_by',
        'type',
        'amount_cents',
        'transaction_date',
        'reference',
        'notes',
    ];

    protected function casts(): array
    {
        return ['transaction_date' => 'date'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(OutboundSale::class, 'sale_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }
}
