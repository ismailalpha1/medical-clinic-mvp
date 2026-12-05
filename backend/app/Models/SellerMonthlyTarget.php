<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerMonthlyTarget extends Model
{
    protected $fillable = [
        'seller_id',
        'month',
        'calls_target',
        'connections_target',
        'qualified_target',
        'sales_target',
        'net_revenue_target_cents',
        'follow_up_target_percent',
        'weight_sales',
        'weight_revenue',
        'weight_qualified',
        'weight_follow_up',
    ];

    protected function casts(): array
    {
        return ['month' => 'date'];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
