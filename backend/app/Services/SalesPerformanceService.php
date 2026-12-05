<?php

namespace App\Services;

use App\Models\OutboundLead;
use App\Models\OutboundLeadActivity;
use App\Models\OutboundSale;
use App\Models\OutboundSaleTransaction;
use App\Models\SellerMonthlyTarget;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class SalesPerformanceService
{
    public function report(User $seller, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $periodStart = $start->startOfDay();
        $periodEnd = $end->endOfDay();
        $activities = OutboundLeadActivity::query()
            ->where('user_id', $seller->id)
            ->whereBetween('occurred_at', [$periodStart, $periodEnd])
            ->get(['lead_id', 'type', 'outcome', 'occurred_at', 'follow_up_due_at', 'completed_at']);
        $calls = $activities->where('type', 'call');
        $connections = $calls->whereIn('outcome', ['connected', 'qualified'])->count();
        $qualifiedLeadIds = $activities->where('outcome', 'qualified')->pluck('lead_id')
            ->merge(OutboundLead::query()
                ->where('owner_id', $seller->id)
                ->whereBetween('qualified_at', [$periodStart, $periodEnd])
                ->whereDoesntHave('activities', fn ($query) => $query->where('outcome', 'qualified'))
                ->pluck('id'));
        $qualified = $qualifiedLeadIds->unique()->count();
        $followUps = OutboundLeadActivity::query()
            ->where(function ($query) use ($seller): void {
                $query->where('follow_up_owner_id', $seller->id)
                    ->orWhere(function ($query) use ($seller): void {
                        $query->whereNull('follow_up_owner_id')->where('user_id', $seller->id);
                    });
            })
            ->whereNotNull('follow_up_due_at')
            ->whereNull('cancelled_at')
            ->whereBetween('follow_up_due_at', [$periodStart, $periodEnd])
            ->get(['follow_up_due_at', 'completed_at', 'completed_by_id']);
        $completedFollowUps = $followUps
            ->filter(fn (OutboundLeadActivity $activity) => (int) $activity->completed_by_id === (int) $seller->id)
            ->count();

        $wonSales = OutboundSale::query()
            ->where('seller_id', $seller->id)
            ->where('status', 'won')
            ->whereBetween('closed_at', [$periodStart, $periodEnd])
            ->with('transactions')
            ->get();
        $closedSales = OutboundSale::query()
            ->where('seller_id', $seller->id)
            ->whereNotNull('closed_at')
            ->whereBetween('closed_at', [$periodStart, $periodEnd])
            ->get(['id', 'direct_cost_cents']);
        $saleIds = OutboundSale::query()
            ->where('seller_id', $seller->id)
            ->pluck('id');
        $transactions = OutboundSaleTransaction::query()
            ->whereIn('sale_id', $saleIds)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->get(['sale_id', 'type', 'amount_cents']);
        $salesById = OutboundSale::query()->whereIn('id', $saleIds)->get()->keyBy('id');
        $payments = (int) $transactions->where('type', 'payment')->sum('amount_cents');
        $refunds = (int) $transactions->where('type', 'refund')->sum('amount_cents');
        $netRevenue = $payments - $refunds;

        $commission = 0;
        foreach ($transactions->groupBy('sale_id') as $saleId => $saleTransactions) {
            $sale = $salesById->get($saleId);
            if ($sale && $sale->closed_at) {
                $saleNet = (int) $saleTransactions->where('type', 'payment')->sum('amount_cents')
                    - (int) $saleTransactions->where('type', 'refund')->sum('amount_cents');
                $commission += (int) round($saleNet * $sale->commission_rate_basis_points / 10000);
            }
        }

        $wonCount = $wonSales->count();
        $cancelledSales = OutboundSale::query()
            ->where('seller_id', $seller->id)
            ->where('status', 'cancelled')
            ->whereBetween('cancelled_at', [$periodStart, $periodEnd])
            ->count();
        $averageDeal = $wonCount > 0
            ? (int) round($wonSales->sum('contract_value_cents') / $wonCount)
            : 0;
        $followUpRate = $followUps->isNotEmpty()
            ? ($completedFollowUps / $followUps->count()) * 100
            : null;
        $responseTimes = OutboundLead::query()
            ->where('owner_id', $seller->id)
            ->whereBetween('outbound_leads.created_at', [$periodStart, $periodEnd])
            ->whereHas('activities', fn ($query) => $query->whereIn('type', ['call', 'email', 'meeting', 'note']))
            ->with(['activities' => fn ($query) => $query->whereIn('type', ['call', 'email', 'meeting', 'note'])
                ->reorder('occurred_at')->limit(1)])
            ->get(['id', 'created_at'])
            ->map(fn (OutboundLead $lead) => $lead->activities->first()
                ? max(0, $lead->created_at->diffInSeconds($lead->activities->first()->occurred_at))
                : null)
            ->filter(fn ($seconds) => $seconds !== null);
        $averageResponseMinutes = $responseTimes->isNotEmpty()
            ? (int) round($responseTimes->avg() / 60)
            : null;

        $target = SellerMonthlyTarget::query()
            ->where('seller_id', $seller->id)
            ->whereDate('month', $start->toDateString())
            ->first();
        $score = $this->weightedScore($target, [
            'sales' => $wonCount,
            'revenue' => max(0, $netRevenue),
            'qualified' => $qualified,
            'follow_up' => $followUpRate ?? 0,
        ]);

        return [
            'seller' => $seller,
            'calls' => $calls->count(),
            'connections' => $connections,
            'qualified' => $qualified,
            'sales' => $wonCount,
            'cancelled_sales' => $cancelledSales,
            'conversion_rate' => $qualified > 0 ? ($wonCount / $qualified) * 100 : 0,
            'gross_sales_cents' => (int) $wonSales->sum('contract_value_cents'),
            'average_deal_cents' => $averageDeal,
            'payments_cents' => $payments,
            'refunds_cents' => $refunds,
            'net_revenue_cents' => $netRevenue,
            'revenue_per_call_cents' => $calls->isNotEmpty() ? (int) round($netRevenue / $calls->count()) : 0,
            'commission_cents' => $commission,
            'net_contribution_cents' => $netRevenue - $commission - (int) $closedSales->sum('direct_cost_cents'),
            'follow_up_rate' => $followUpRate,
            'follow_ups_due' => $followUps->count(),
            'follow_ups_completed' => $completedFollowUps,
            'average_response_minutes' => $averageResponseMinutes,
            'target' => $target,
            'score' => $score,
        ];
    }

    public function team(Collection $sellers, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $sellers->map(fn (User $seller) => $this->report($seller, $start, $end));
    }

    private function weightedScore(?SellerMonthlyTarget $target, array $actual): ?int
    {
        if (! $target) {
            return null;
        }

        $definitions = [
            'sales' => ['target' => $target->sales_target, 'weight' => $target->weight_sales],
            'revenue' => ['target' => $target->net_revenue_target_cents, 'weight' => $target->weight_revenue],
            'qualified' => ['target' => $target->qualified_target, 'weight' => $target->weight_qualified],
            'follow_up' => ['target' => $target->follow_up_target_percent, 'weight' => $target->weight_follow_up],
        ];
        $configured = collect($definitions)->filter(fn (array $definition) => $definition['target'] > 0);
        if ($configured->isEmpty()) {
            return null;
        }

        $weightTotal = $configured->sum('weight');
        if ($weightTotal <= 0) {
            return null;
        }

        $score = $configured->sum(function (array $definition, string $key) use ($actual): float {
            $attainment = min(1, $actual[$key] / $definition['target']);

            return $attainment * $definition['weight'];
        });

        return (int) round($score * 100 / $weightTotal);
    }
}
