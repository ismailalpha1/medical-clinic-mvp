<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutboundLead extends Model
{
    public const STATUSES = [
        'new',
        'attempting',
        'contacted',
        'connected',
        'follow-up',
        'qualified',
        'proposal',
        'won',
        'lost',
        'disqualified',
        'nurture',
        'not-interested',
    ];

    public const SOURCES = ['website', 'referral', 'cold-list', 'campaign', 'social', 'partner', 'other'];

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
        'source',
        'duplicate_of_id',
        'follow_up_at',
        'qualified_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_at' => 'datetime',
            'qualified_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(OutboundLeadActivity::class, 'lead_id')->latest('occurred_at');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(OutboundLeadAssignment::class, 'lead_id')->latest();
    }

    public function sales(): HasMany
    {
        return $this->hasMany(OutboundSale::class, 'lead_id');
    }

    public function priorityScore(): int
    {
        $score = match ($this->status) {
            'proposal' => 25,
            'qualified' => 20,
            'new' => 15,
            default => 0,
        };
        $now = CarbonImmutable::now();
        $followUpAt = $this->follow_up_at;
        if ($followUpAt && $followUpAt <= $now) {
            $score += 35;
        } elseif ($followUpAt && $followUpAt <= $now->addHours(48)) {
            $score += 25;
        }

        $lastTouch = $this->last_activity_at ?? $this->created_at;
        if ($lastTouch && $lastTouch->lte($now->subDays(14))) {
            $score += 15;
        } elseif ($lastTouch && $lastTouch->lte($now->subDays(7))) {
            $score += 10;
        }

        return min(100, $score);
    }
}
