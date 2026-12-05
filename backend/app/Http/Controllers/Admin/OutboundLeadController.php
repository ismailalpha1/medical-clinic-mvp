<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundLead;
use App\Models\OutboundLeadActivity;
use App\Models\User;
use App\Services\OutboundLeadAssigner;
use App\Services\OutboundLeadIdentity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutboundLeadController extends Controller
{
    public function __construct(
        private readonly OutboundLeadAssigner $assigner,
        private readonly OutboundLeadIdentity $identity,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($this->editableLeadStatuses())],
            'source' => ['nullable', Rule::in(OutboundLead::SOURCES)],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'inactive' => ['nullable', Rule::in(['0', '1'])],
            'sort' => ['nullable', Rule::in(['priority', 'created_at', 'last_activity_at', 'follow_up_at', 'organization'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $query = OutboundLead::query()->with('owner', 'duplicateOf');

        if (! $this->canManageTeam($request->user())) {
            $query->where('owner_id', $request->user()->id);
        } elseif (! empty($validated['owner_id'])) {
            $query->where('owner_id', $validated['owner_id']);
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('organization', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('country', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%');
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['source'])) {
            $query->where('source', $validated['source']);
        }
        if (($validated['inactive'] ?? '0') === '1') {
            $cutoff = now()->subDays(14);
            $query->whereNotIn('status', ['won', 'lost', 'disqualified', 'not-interested'])
                ->where(function (Builder $query) use ($cutoff): void {
                    $query->where('last_activity_at', '<=', $cutoff)
                        ->orWhere(function (Builder $query) use ($cutoff): void {
                            $query->whereNull('last_activity_at')->where('created_at', '<=', $cutoff);
                        });
                });
        }

        $sort = $validated['sort'] ?? 'priority';
        $direction = $validated['direction'] ?? 'asc';
        if ($sort === 'priority') {
            $query->orderByRaw(
                "(CASE WHEN follow_up_at IS NOT NULL AND follow_up_at <= ? THEN 35 WHEN follow_up_at IS NOT NULL AND follow_up_at <= ? THEN 25 ELSE 0 END + CASE status WHEN 'proposal' THEN 25 WHEN 'qualified' THEN 20 WHEN 'new' THEN 15 ELSE 0 END + CASE WHEN COALESCE(last_activity_at, created_at) <= ? THEN 15 WHEN COALESCE(last_activity_at, created_at) <= ? THEN 10 ELSE 0 END) DESC",
                [now(), now()->addHours(48), now()->subDays(14), now()->subDays(7)],
            )
                ->orderBy('follow_up_at')
                ->orderBy('last_activity_at');
        } else {
            $query->orderBy($sort, $direction);
        }

        $pipelineQuery = OutboundLead::query();
        if (! $this->canManageTeam($request->user())) {
            $pipelineQuery->where('owner_id', $request->user()->id);
        } elseif (! empty($validated['owner_id'])) {
            $pipelineQuery->where('owner_id', $validated['owner_id']);
        }
        $pipelineCounts = $pipelineQuery
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.outbound-leads.index', [
            'leads' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'filters' => $validated,
            'owners' => $this->canManageTeam($request->user()) ? $this->assigner->eligibleSellers() : collect(),
            'pipelineCounts' => $pipelineCounts,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.outbound-leads.form', [
            'lead' => null,
            'owners' => $this->owners($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $lead = DB::transaction(function () use ($validated, $request): OutboundLead {
            $this->identity->assertAvailable($validated);
            $owner = $this->resolveOwner($request, $validated['owner_id'] ?? null);
            $lead = OutboundLead::create([
                ...$validated,
                'owner_id' => $owner->id,
            ]);
            $this->identity->sync($lead);
            $lead->assignments()->create([
                'assigned_by' => $request->user()->id,
                'from_owner_id' => null,
                'to_owner_id' => $owner->id,
                'reason' => 'Initial assignment',
            ]);
            if ($lead->follow_up_at) {
                $this->recordFollowUpTask($lead, $request->user(), $lead->follow_up_at);
            }

            return $lead;
        });

        return redirect()->route('admin.outbound-leads.show', $lead)
            ->with('status', __('admin.outbound_lead_created'));
    }

    public function show(Request $request, OutboundLead $lead): View
    {
        $this->authorizeLead($request, $lead);

        return view('admin.outbound-leads.show', [
            'lead' => $lead->load([
                'owner',
                'activities.user',
                'activities.completedBy',
                'assignments.owner',
                'sales.seller',
                'sales.transactions.enteredBy',
            ]),
        ]);
    }

    public function edit(Request $request, OutboundLead $lead): View
    {
        $this->authorizeLead($request, $lead);

        return view('admin.outbound-leads.form', [
            'lead' => $lead,
            'owners' => $this->owners($request),
        ]);
    }

    public function update(Request $request, OutboundLead $lead): RedirectResponse
    {
        $this->authorizeLead($request, $lead);
        $validated = $this->validatedData($request);
        if ($lead->sales()->whereIn('status', ['open', 'won'])->exists()
            && $validated['status'] !== $lead->status) {
            throw ValidationException::withMessages([
                'status' => __('admin.active_deal_controls_lead_stage'),
            ]);
        }

        DB::transaction(function () use ($request, $lead, $validated): void {
            $identityChanged = $this->identity->hasChanged($lead, $validated);
            if ($identityChanged) {
                $this->identity->assertAvailable($validated, $lead);
            }
            $previousStatus = $lead->status;
            $followUpChanged = array_key_exists('follow_up_at', $validated)
                && $lead->follow_up_at?->toDateTimeString() !== ($validated['follow_up_at']
                    ? CarbonImmutable::parse($validated['follow_up_at'])->toDateTimeString()
                    : null);
            $owner = $this->canManageTeam($request->user()) && isset($validated['owner_id'])
                ? $this->validOwner($validated['owner_id'])
                : null;
            unset($validated['owner_id']);

            $lead->update($validated);
            if ($identityChanged) {
                $lead->duplicate_of_id = null;
                $lead->save();
                $this->identity->sync($lead);
            }
            if ($followUpChanged) {
                OutboundLeadActivity::query()
                    ->where('lead_id', $lead->id)
                    ->whereNotNull('follow_up_due_at')
                    ->whereNull('completed_at')
                    ->whereNull('cancelled_at')
                    ->update(['cancelled_at' => now(), 'updated_at' => now()]);
                if ($lead->follow_up_at) {
                    $this->recordFollowUpTask($lead, $request->user(), $lead->follow_up_at);
                }
            }

            if ($owner && (int) $owner->id !== (int) $lead->owner_id) {
                $this->assigner->assign($lead, $owner, $request->user(), 'Manager reassignment');
            }

            if ($previousStatus !== $lead->status) {
                if ($lead->status === 'qualified' && ! $lead->qualified_at) {
                    $lead->qualified_at = now();
                    $lead->save();
                }
                $this->recordStageChange($lead, $request->user(), $previousStatus);
            }
        });

        return redirect()->route('admin.outbound-leads.show', $lead)
            ->with('status', __('admin.outbound_lead_updated'));
    }

    public function destroy(Request $request, OutboundLead $lead): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin'), 403);
        $lead->delete();

        return redirect()->route('admin.outbound-leads.index')
            ->with('status', __('admin.outbound_lead_deleted'));
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        abort_unless($this->canManageTeam($request->user()), 403);
        $validated = $request->validate([
            'lead_ids' => ['required', 'array', 'min:1', 'max:100'],
            'lead_ids.*' => ['required', 'integer', 'distinct', 'exists:outbound_leads,id'],
            'status' => ['nullable', Rule::in($this->editableLeadStatuses())],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'recycle' => ['nullable', 'boolean'],
        ]);
        if (! empty($validated['owner_id']) && ! empty($validated['recycle'])) {
            throw ValidationException::withMessages([
                'owner_id' => __('admin.choose_one_assignment_action'),
            ]);
        }
        if (empty($validated['status']) && empty($validated['owner_id']) && empty($validated['recycle'])) {
            throw ValidationException::withMessages([
                'lead_ids' => __('admin.choose_bulk_action'),
            ]);
        }

        DB::transaction(function () use ($validated, $request): void {
            $leads = OutboundLead::query()
                ->whereIn('id', $validated['lead_ids'])
                ->lockForUpdate()
                ->get();
            if ($leads->count() !== count($validated['lead_ids'])) {
                throw ValidationException::withMessages([
                    'lead_ids' => __('admin.bulk_leads_changed'),
                ]);
            }

            $owner = ! empty($validated['owner_id']) ? $this->validOwner($validated['owner_id']) : null;
            foreach ($leads as $lead) {
                if (! empty($validated['status']) && $validated['status'] !== $lead->status) {
                    if ($lead->sales()->whereIn('status', ['open', 'won'])->exists()) {
                        throw ValidationException::withMessages([
                            'status' => __('admin.active_deal_controls_lead_stage'),
                        ]);
                    }
                    $previousStatus = $lead->status;
                    $lead->status = $validated['status'];
                    if ($lead->status === 'qualified' && ! $lead->qualified_at) {
                        $lead->qualified_at = now();
                    }
                    $lead->save();
                    $this->recordStageChange($lead, $request->user(), $previousStatus);
                }
                $nextOwner = $owner;
                if (! $nextOwner && ! empty($validated['recycle'])) {
                    $nextOwner = $this->assigner->nextSeller((int) $lead->owner_id);
                    if (! $nextOwner) {
                        throw ValidationException::withMessages([
                            'owner_id' => __('admin.no_active_sellers'),
                        ]);
                    }
                }
                if ($nextOwner && (int) $nextOwner->id !== (int) $lead->owner_id) {
                    $this->assigner->assign(
                        $lead,
                        $nextOwner,
                        $request->user(),
                        ! empty($validated['recycle']) ? 'Inactive lead recycled' : 'Bulk reassignment',
                    );
                }
            }
        });

        return redirect()->route('admin.outbound-leads.index')
            ->with('status', __('admin.bulk_leads_updated'));
    }

    private function validatedData(Request $request): array
    {
        $rules = [
            'contact_name' => ['required', 'string', 'max:160'],
            'organization' => ['required', 'string', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::in(OutboundLead::SOURCES)],
            'call_notes' => ['nullable', 'string', 'max:6000'],
            'status' => ['required', Rule::in($this->editableLeadStatuses())],
            'follow_up_at' => ['nullable', 'date'],
        ];
        if ($this->canManageTeam($request->user())) {
            $rules['owner_id'] = ['nullable', 'integer', 'exists:users,id'];
        }

        return $request->validate($rules);
    }

    private function authorizeLead(Request $request, OutboundLead $lead): void
    {
        abort_unless(
            $this->canManageTeam($request->user()) || (int) $lead->owner_id === (int) $request->user()->id,
            403,
        );
    }

    private function canManageTeam(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'sales-manager']);
    }

    private function editableLeadStatuses(): array
    {
        return array_values(array_diff(OutboundLead::STATUSES, ['won']));
    }

    private function resolveOwner(Request $request, ?int $ownerId): User
    {
        if (! $this->canManageTeam($request->user())) {
            return $request->user();
        }

        $owner = $ownerId ? $this->validOwner($ownerId) : $this->assigner->nextSeller();
        if (! $owner) {
            throw ValidationException::withMessages([
                'owner_id' => __('admin.no_active_sellers'),
            ]);
        }

        return $owner;
    }

    private function validOwner(int $ownerId): User
    {
        $owner = User::role('cold-caller')->where('is_active', true)->find($ownerId);
        if (! $owner) {
            throw ValidationException::withMessages([
                'owner_id' => __('admin.invalid_lead_owner'),
            ]);
        }

        return $owner;
    }

    private function recordStageChange(OutboundLead $lead, User $user, string $previousStatus): void
    {
        OutboundLeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $user->id,
            'type' => 'stage',
            'outcome' => $lead->status,
            'notes' => __('admin.stage_changed_from_to', [
                'from' => $previousStatus,
                'to' => $lead->status,
            ]),
            'occurred_at' => now(),
        ]);
        $lead->forceFill(['last_activity_at' => now()])->save();
    }

    private function recordFollowUpTask(OutboundLead $lead, User $user, CarbonInterface $dueAt): void
    {
        OutboundLeadActivity::create([
            'lead_id' => $lead->id,
            'user_id' => $user->id,
            'follow_up_owner_id' => $lead->owner_id,
            'type' => 'follow-up',
            'notes' => __('admin.follow_up_scheduled'),
            'occurred_at' => now(),
            'follow_up_due_at' => $dueAt,
        ]);
    }

    private function owners(Request $request): Collection
    {
        return $this->canManageTeam($request->user())
            ? $this->assigner->eligibleSellers()
            : collect();
    }
}
