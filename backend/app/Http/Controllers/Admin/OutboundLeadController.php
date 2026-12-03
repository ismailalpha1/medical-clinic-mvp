<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OutboundLeadController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(OutboundLead::STATUSES)],
        ]);
        $query = OutboundLead::query()->with('owner')->latest();

        if (! $request->user()->hasRole('super-admin')) {
            $query->where('owner_id', $request->user()->id);
        }

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('organization', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return view('admin.outbound-leads.index', [
            'leads' => $query->paginate(20)->withQueryString(),
            'filters' => $validated,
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
        $lead = OutboundLead::create([
            ...$validated,
            'owner_id' => $request->user()->id,
        ]);

        return redirect()->route('admin.outbound-leads.show', $lead)
            ->with('status', __('admin.outbound_lead_created'));
    }

    public function show(Request $request, OutboundLead $lead): View
    {
        $this->authorizeLead($request, $lead);

        return view('admin.outbound-leads.show', ['lead' => $lead->load('owner')]);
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

        if ($request->user()->hasRole('super-admin')) {
            $validated['owner_id'] = $request->validate([
                'owner_id' => [
                    'required',
                    Rule::exists('users', 'id')->where(
                        fn ($query) => $query->where('is_active', true)
                            ->whereIn('id', User::role(['cold-caller', 'super-admin'])->select('users.id')),
                    ),
                ],
            ])['owner_id'];
        }

        $lead->update($validated);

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

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'contact_name' => ['required', 'string', 'max:160'],
            'organization' => ['required', 'string', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'call_notes' => ['nullable', 'string', 'max:6000'],
            'status' => ['required', Rule::in(OutboundLead::STATUSES)],
        ]);
    }

    private function authorizeLead(Request $request, OutboundLead $lead): void
    {
        abort_unless(
            $request->user()->hasRole('super-admin') || (int) $lead->owner_id === (int) $request->user()->id,
            403,
        );
    }

    private function owners(Request $request): Collection
    {
        return $request->user()->hasRole('super-admin')
            ? User::role(['cold-caller', 'super-admin'])->where('is_active', true)->orderBy('name')->get()
            : collect();
    }
}
