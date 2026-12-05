<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundLeadActivity extends Model
{
    public const TYPES = ['call', 'email', 'meeting', 'note', 'follow-up'];

    public const OUTCOMES = ['connected', 'no-answer', 'voicemail', 'callback', 'qualified', 'not-interested'];

    protected $fillable = [
        'lead_id',
        'user_id',
        'follow_up_owner_id',
        'completed_by_id',
        'type',
        'outcome',
        'notes',
        'duration_seconds',
        'occurred_at',
        'follow_up_due_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'follow_up_due_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(OutboundLead::class, 'lead_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function followUpOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follow_up_owner_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }
}
