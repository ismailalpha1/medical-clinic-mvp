<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutboundSale extends Model
{
    protected $fillable = [
        'lead_id',
        'seller_id',
        'name',
        'contract_value_cents',
        'direct_cost_cents',
        'currency',
        'status',
        'commission_rate_basis_points',
        'closed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(OutboundLead::class, 'lead_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(OutboundSaleTransaction::class, 'sale_id')->orderBy('transaction_date');
    }
}
