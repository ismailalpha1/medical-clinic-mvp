<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundLeadAssignment extends Model
{
    protected $fillable = ['lead_id', 'assigned_by', 'from_owner_id', 'to_owner_id', 'reason'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(OutboundLead::class, 'lead_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_owner_id');
    }
}
