<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundLead;
use App\Models\OutboundLeadActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OutboundLeadActivityController extends Controller
{
    public function store(Request $request, OutboundLead $lead): RedirectResponse
    {
        $this->authorizeLead($request, $lead);
        $validated = $request->validate([
            'type' => ['required', Rule::in(['call', 'email', 'meeting', 'note', 'follow-up'])],
            'outcome' => [
                'nullable',
                Rule::requiredIf($request->input('type') === 'call'),
                Rule::prohibitedIf($request->input('type') !== 'call'),
                Rule::in(OutboundLeadActivity::OUTCOMES),
            ],
            'notes' => ['nullable', 'string', 'max:6000'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'occurred_at' => ['required', 'date'],
            'follow_up_due_at' => ['nullable', 'date', 'after:occurred_at'],
        ]);

        DB::transaction(function () use ($validated, $request, $lead): void {
            $occurredAt = CarbonImmutable::parse($validated['occurred_at']);
            $durationSeconds = isset($validated['duration_minutes'])
                ? (int) $validated['duration_minutes'] * 60
                : null;
            unset($validated['duration_minutes']);
            OutboundLeadActivity::query()
                ->where('lead_id', $lead->id)
                ->whereNull('completed_at')
                ->whereNull('cancelled_at')
                ->whereNotNull('follow_up_due_at')
                ->where('follow_up_due_at', '<=', $occurredAt)
                ->update([
                    'completed_at' => $occurredAt,
                    'completed_by_id' => $request->user()->id,
                    'updated_at' => now(),
                ]);

            OutboundLeadActivity::create([
                ...$validated,
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id,
                'follow_up_owner_id' => ! empty($validated['follow_up_due_at']) ? $lead->owner_id : null,
                'occurred_at' => $occurredAt,
                'duration_seconds' => $durationSeconds,
                'completed_at' => null,
            ]);

            if (! empty($validated['follow_up_due_at'])) {
                $lead->follow_up_at = $validated['follow_up_due_at'];
            } elseif ($lead->follow_up_at && $lead->follow_up_at <= $occurredAt) {
                $lead->follow_up_at = OutboundLeadActivity::query()
                    ->where('lead_id', $lead->id)
                    ->whereNull('completed_at')
                    ->whereNull('cancelled_at')
                    ->where('follow_up_due_at', '>', $occurredAt)
                    ->min('follow_up_due_at');
            }

            $newStatus = match ($validated['outcome'] ?? null) {
                'no-answer', 'voicemail' => 'attempting',
                'connected' => 'connected',
                'callback' => 'follow-up',
                'qualified' => 'qualified',
                'not-interested' => 'not-interested',
                default => $lead->status,
            };
            if ($newStatus === 'qualified' && ! $lead->qualified_at) {
                $lead->qualified_at = $occurredAt;
            }
            $lead->status = $newStatus;
            $lead->last_activity_at = $occurredAt;
            $lead->save();
        });

        return redirect()->route('admin.outbound-leads.show', $lead)
            ->with('status', __('admin.activity_logged'));
    }

    private function authorizeLead(Request $request, OutboundLead $lead): void
    {
        abort_unless(
            $request->user()->hasAnyRole(['super-admin', 'sales-manager'])
                || (int) $lead->owner_id === (int) $request->user()->id,
            403,
        );
    }
}
