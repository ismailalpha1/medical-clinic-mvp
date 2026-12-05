<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutboundLead;
use App\Models\OutboundLeadActivity;
use App\Models\OutboundSale;
use App\Models\OutboundSaleTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OutboundSaleController extends Controller
{
    public function store(Request $request, OutboundLead $lead): RedirectResponse
    {
        $this->authorizeLead($request, $lead, 'outbound-sales.create');
        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'contract_value' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
        ];
        if ($request->user()->hasAnyRole(['super-admin', 'sales-manager'])) {
            $rules['direct_cost'] = ['nullable', 'numeric', 'min:0', 'max:999999999.99'];
        }
        $validated = $request->validate($rules);
        $validated['direct_cost'] = $validated['direct_cost'] ?? 0;

        $sale = DB::transaction(function () use ($validated, $request, $lead): OutboundSale {
            $seller = $lead->owner;
            $sale = OutboundSale::create([
                'lead_id' => $lead->id,
                'seller_id' => $seller->id,
                'name' => $validated['name'],
                'contract_value_cents' => $this->toCents($validated['contract_value']),
                'direct_cost_cents' => $this->toCents($validated['direct_cost'] ?? 0),
                'currency' => 'EUR',
                'status' => 'open',
                'commission_rate_basis_points' => 0,
            ]);
            OutboundLeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id,
                'type' => 'stage',
                'outcome' => null,
                'notes' => __('admin.sale_opportunity_created', ['name' => $sale->name]),
                'occurred_at' => now(),
            ]);
            $lead->status = 'proposal';
            $lead->last_activity_at = now();
            $lead->save();

            return $sale;
        });

        return redirect()->route('admin.outbound-leads.show', $lead)
            ->with('status', __('admin.sale_created', ['name' => $sale->name]));
    }

    public function update(Request $request, OutboundSale $sale): RedirectResponse
    {
        $this->authorizeSale($request, $sale);
        $rules = [
            'status' => ['required', Rule::in(['open', 'won', 'lost', 'cancelled'])],
        ];
        if ($request->user()->hasAnyRole(['super-admin', 'sales-manager'])) {
            $rules['direct_cost'] = ['nullable', 'numeric', 'min:0', 'max:999999999.99'];
        }
        $validated = $request->validate($rules);
        if ($sale->status !== $validated['status']
            && ! $request->user()->hasAnyRole(['super-admin', 'sales-manager'])
            && (in_array($validated['status'], ['won', 'cancelled'], true) || $sale->status === 'won')) {
            throw ValidationException::withMessages([
                'status' => __('admin.sale_close_manager_only'),
            ]);
        }
        if ($request->user()->hasAnyRole(['super-admin', 'sales-manager'])) {
            if ($sale->status === 'cancelled' && $validated['status'] !== 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => __('admin.cancelled_sale_is_terminal'),
                ]);
            }
            if ($validated['status'] === 'cancelled' && ! in_array($sale->status, ['won', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => __('admin.only_won_sales_can_be_cancelled'),
                ]);
            }
            if ($sale->status === 'won' && ! in_array($validated['status'], ['won', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => __('admin.won_sale_must_be_cancelled'),
                ]);
            }
        }

        DB::transaction(function () use ($validated, $request, $sale): void {
            $sale->refresh();
            $previousStatus = $sale->status;
            $sale->status = $validated['status'];
            if (array_key_exists('direct_cost', $validated)) {
                $sale->direct_cost_cents = $this->toCents($validated['direct_cost'] ?? 0);
            }
            if ($validated['status'] === 'won' && $previousStatus !== 'won') {
                $sale->closed_at = now();
                $sale->commission_rate_basis_points = (int) ($sale->seller->commission_rate_basis_points ?? 0);
            }
            if ($validated['status'] === 'cancelled') {
                $sale->cancelled_at = now();
            } elseif ($previousStatus === 'cancelled') {
                $sale->cancelled_at = null;
            }
            $sale->save();

            $lead = $sale->lead;
            $statuses = $lead->sales()->pluck('status');
            $lead->status = $statuses->contains('won')
                ? 'won'
                : ($statuses->contains('open')
                    ? 'proposal'
                    : ($statuses->contains('lost') || $statuses->contains('cancelled') ? 'lost' : $lead->status));
            $lead->last_activity_at = now();
            $lead->save();

            OutboundLeadActivity::create([
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id,
                'type' => 'stage',
                'outcome' => $lead->status,
                'notes' => __('admin.sale_status_changed', [
                    'name' => $sale->name,
                    'status' => __('admin.sale_status_'.$sale->status),
                ]),
                'occurred_at' => now(),
            ]);
        });

        return redirect()->route('admin.outbound-leads.show', $sale->lead_id)
            ->with('status', __('admin.sale_updated'));
    }

    public function storeTransaction(Request $request, OutboundSale $sale): RedirectResponse
    {
        abort_unless($request->user()->can('outbound-sales.transactions'), 403);
        $validated = $request->validate([
            'type' => ['required', Rule::in(['payment', 'refund'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'transaction_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated, $request, $sale): void {
            $sale->refresh();
            $sale->load('transactions');
            $amountCents = $this->toCents($validated['amount']);
            if ($validated['type'] === 'payment' && $sale->status !== 'won') {
                throw ValidationException::withMessages([
                    'type' => __('admin.payment_requires_won_sale'),
                ]);
            }
            $paid = $sale->transactions->where('type', 'payment')->sum('amount_cents');
            $refunded = $sale->transactions->where('type', 'refund')->sum('amount_cents');
            $remaining = $validated['type'] === 'payment'
                ? (int) $sale->contract_value_cents - (int) $paid
                : (int) $paid - (int) $refunded;
            if ($amountCents > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => $validated['type'] === 'payment'
                        ? __('admin.payment_exceeds_contract')
                        : __('admin.refund_exceeds_payments'),
                ]);
            }

            OutboundSaleTransaction::create([
                ...$validated,
                'sale_id' => $sale->id,
                'entered_by' => $request->user()->id,
                'amount_cents' => $amountCents,
            ]);
        });

        return redirect()->route('admin.outbound-leads.show', $sale->lead_id)
            ->with('status', __('admin.transaction_recorded'));
    }

    private function authorizeLead(Request $request, OutboundLead $lead, string $permission): void
    {
        abort_unless($request->user()->can($permission), 403);
        abort_unless(
            $request->user()->hasAnyRole(['super-admin', 'sales-manager'])
                || (int) $lead->owner_id === (int) $request->user()->id,
            403,
        );
    }

    private function authorizeSale(Request $request, OutboundSale $sale): void
    {
        abort_unless($request->user()->can('outbound-sales.update'), 403);
        abort_unless(
            $request->user()->hasAnyRole(['super-admin', 'sales-manager'])
                || (int) $sale->seller_id === (int) $request->user()->id,
            403,
        );
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
