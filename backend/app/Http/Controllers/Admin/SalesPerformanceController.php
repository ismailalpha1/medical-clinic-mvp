<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerMonthlyTarget;
use App\Models\User;
use App\Services\SalesPerformanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesPerformanceController extends Controller
{
    public function __construct(private readonly SalesPerformanceService $performance) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $start = CarbonImmutable::createFromFormat('Y-m', $validated['month'] ?? now()->format('Y-m'))
            ->startOfMonth();
        $end = $start->endOfMonth();
        $canManage = $request->user()->hasAnyRole(['super-admin', 'sales-manager']);
        $sellers = $canManage
            ? User::role('cold-caller')->orderBy('name')->get()
            : collect([$request->user()]);
        $reports = $this->performance->team($sellers, $start, $end);
        $targets = SellerMonthlyTarget::query()
            ->whereIn('seller_id', $sellers->modelKeys())
            ->whereDate('month', $start->toDateString())
            ->get()
            ->keyBy('seller_id');

        return view('admin.sales-performance.index', [
            'reports' => $reports,
            'targets' => $targets,
            'sellers' => $sellers,
            'month' => $start->format('Y-m'),
            'canManage' => $canManage,
        ]);
    }

    public function saveTarget(Request $request, User $seller): RedirectResponse
    {
        abort_unless($request->user()->can('sales-targets.manage'), 403);
        abort_unless($seller->hasRole('cold-caller'), 404);
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'calls_target' => ['required', 'integer', 'min:0', 'max:1000000'],
            'connections_target' => ['required', 'integer', 'min:0', 'max:1000000'],
            'qualified_target' => ['required', 'integer', 'min:0', 'max:1000000'],
            'sales_target' => ['required', 'integer', 'min:0', 'max:1000000'],
            'net_revenue_target' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'follow_up_target_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_sales' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_revenue' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_qualified' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_follow_up' => ['required', 'integer', 'min:0', 'max:100'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $weightTotal = $validated['weight_sales'] + $validated['weight_revenue']
            + $validated['weight_qualified'] + $validated['weight_follow_up'];
        if ($weightTotal !== 100) {
            throw ValidationException::withMessages([
                'weight_sales' => __('admin.performance_weights_must_total_100'),
            ]);
        }

        $month = CarbonImmutable::createFromFormat('Y-m', $validated['month'])->startOfMonth();
        SellerMonthlyTarget::updateOrCreate(
            ['seller_id' => $seller->id, 'month' => $month->toDateString()],
            [
                'calls_target' => $validated['calls_target'],
                'connections_target' => $validated['connections_target'],
                'qualified_target' => $validated['qualified_target'],
                'sales_target' => $validated['sales_target'],
                'net_revenue_target_cents' => (int) round((float) $validated['net_revenue_target'] * 100),
                'follow_up_target_percent' => $validated['follow_up_target_percent'],
                'weight_sales' => $validated['weight_sales'],
                'weight_revenue' => $validated['weight_revenue'],
                'weight_qualified' => $validated['weight_qualified'],
                'weight_follow_up' => $validated['weight_follow_up'],
            ],
        );
        $seller->update([
            'commission_rate_basis_points' => (int) round((float) $validated['commission_rate'] * 100),
        ]);

        return redirect()->route('admin.sales-performance.index', ['month' => $month->format('Y-m')])
            ->with('status', __('admin.sales_target_saved'));
    }
}
