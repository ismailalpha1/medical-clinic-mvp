<?php

namespace App\Services;

use App\Models\OutboundLead;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OutboundLeadIdentity
{
    public function hasChanged(OutboundLead $lead, array $data): bool
    {
        return $this->normalizedPhone($lead->phone) !== $this->normalizedPhone($data['phone'] ?? $lead->phone)
            || $this->normalizedEmail($lead->email) !== $this->normalizedEmail($data['email'] ?? $lead->email);
    }

    public function assertAvailable(array $data, ?OutboundLead $except = null): void
    {
        $identifiers = $this->identifiers($data);
        $query = DB::table('outbound_lead_identifiers')
            ->whereIn('value_hash', array_column($identifiers, 'hash'));

        if ($except) {
            $query->where('lead_id', '!=', $except->id);
        }

        $duplicate = $query->first();
        if ($duplicate) {
            throw ValidationException::withMessages([
                'phone' => __('admin.duplicate_lead', ['id' => $duplicate->lead_id]),
            ]);
        }
    }

    public function sync(OutboundLead $lead): void
    {
        $identifiers = $this->identifiers($lead->getAttributes());
        DB::table('outbound_lead_identifiers')->where('lead_id', $lead->id)->delete();

        foreach ($identifiers as $identifier) {
            DB::table('outbound_lead_identifiers')->insertOrIgnore([
                'lead_id' => $lead->id,
                'type' => $identifier['type'],
                'value_hash' => $identifier['hash'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $duplicate = DB::table('outbound_lead_identifiers')
            ->whereIn('value_hash', array_column($identifiers, 'hash'))
            ->where('lead_id', '!=', $lead->id)
            ->first();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'phone' => __('admin.duplicate_lead', ['id' => $duplicate->lead_id]),
            ]);
        }
    }

    private function identifiers(array $data): array
    {
        $identifiers = [];
        $phone = $this->normalizedPhone($data['phone'] ?? null);
        $email = $this->normalizedEmail($data['email'] ?? null);

        if ($phone !== '') {
            $identifiers[] = ['type' => 'phone', 'hash' => hash('sha256', 'phone:'.$phone)];
        }
        if ($email !== '') {
            $identifiers[] = ['type' => 'email', 'hash' => hash('sha256', 'email:'.$email)];
        }

        return $identifiers;
    }

    private function normalizedPhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone);
    }

    private function normalizedEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }
}
