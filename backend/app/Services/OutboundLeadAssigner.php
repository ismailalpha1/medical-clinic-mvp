<?php

namespace App\Services;

use App\Models\OutboundLead;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OutboundLeadAssigner
{
    public function nextSeller(?int $excludeOwnerId = null): ?User
    {
        $sellers = User::role('cold-caller')
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($sellers->isEmpty()) {
            return null;
        }

        $sellerIds = $sellers->modelKeys();
        $lastAssignedId = DB::table('outbound_lead_assignments')
            ->whereIn('to_owner_id', $sellerIds)
            ->orderByDesc('id')
            ->value('to_owner_id');
        if (! $lastAssignedId) {
            return $sellers->first(fn (User $seller) => (int) $seller->id !== $excludeOwnerId)
                ?? $sellers->first();
        }

        $lastIndex = array_search((int) $lastAssignedId, $sellerIds, true);
        $lastIndex = $lastIndex === false ? -1 : $lastIndex;
        for ($offset = 1; $offset <= $sellers->count(); $offset++) {
            $candidate = $sellers->get(($lastIndex + $offset) % $sellers->count());
            if ((int) $candidate->id !== $excludeOwnerId) {
                return $candidate;
            }
        }

        return $sellers->first();
    }

    public function assign(OutboundLead $lead, User $owner, ?User $assignedBy, ?string $reason = null): void
    {
        $previousOwnerId = $lead->owner_id;
        $lead->owner()->associate($owner);
        $lead->save();
        $lead->assignments()->create([
            'assigned_by' => $assignedBy?->id,
            'from_owner_id' => $previousOwnerId,
            'to_owner_id' => $owner->id,
            'reason' => $reason,
        ]);
    }

    public function eligibleSellers(): Collection
    {
        return User::role('cold-caller')->where('is_active', true)->orderBy('name')->get();
    }
}
