<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundLead extends Model
{
    public const STATUSES = ['new', 'contacted', 'follow-up', 'qualified', 'not-interested'];

    protected $fillable = [
        'owner_id',
        'contact_name',
        'organization',
        'phone',
        'email',
        'country',
        'city',
        'call_notes',
        'status',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
