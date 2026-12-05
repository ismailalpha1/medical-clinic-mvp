<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicSubmission;
use App\Models\ContactInquiry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $customRange = $request->input('range') === 'custom';
        $filters = $request->validate([
            'range' => ['nullable', Rule::in(['7d', '30d', '90d', '6m', '12m', 'custom'])],
            'period' => ['nullable', Rule::in(['day', 'week', 'month'])],
            'start_date' => array_merge(
                [$customRange ? 'required' : 'nullable', 'date_format:Y-m-d'],
                $customRange ? ['before_or_equal:end_date'] : [],
            ),
            'end_date' => array_merge(
                [$customRange ? 'required' : 'nullable', 'date_format:Y-m-d'],
                $customRange ? ['after_or_equal:start_date'] : [],
            ),
        ]);
        $range = $filters['range'] ?? '6m';
        $period = $filters['period'] ?? 'month';
        [$start, $end] = $this->dateRange($range, $filters);
        $monthlyStart = CarbonImmutable::today()->startOfMonth()->subMonths(5);
        $monthlyEnd = CarbonImmutable::today()->addDay();
        $monthlyAverages = $this->trend($monthlyStart, $monthlyEnd, 'month');
        $activityTrend = $this->trend($start, $end->addDay(), $period);
        $statusCounts = ClinicSubmission::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $statusCounts = collect(['pending', 'accepted', 'refused', 'meeting'])
            ->mapWithKeys(fn (string $status) => [$status => (int) $statusCounts->get($status, 0)]);
        $submissionCount = ClinicSubmission::count();

        return view('admin.dashboard', [
            'clinicSubmissionCount' => $submissionCount,
            'contactInquiryCount' => ContactInquiry::count(),
            'adminAccountCount' => auth()->user()->can('admin-users.manage')
                ? User::whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'super-admin']))->count()
                : null,
            'statusCounts' => $statusCounts,
            'acceptedRate' => $submissionCount === 0
                ? 0
                : ($statusCounts->get('accepted') / $submissionCount) * 100,
            'meetingRate' => $submissionCount === 0
                ? 0
                : ($statusCounts->get('meeting') / $submissionCount) * 100,
            'monthlyTrend' => $activityTrend,
            'averageSubmissionsPerMonth' => $monthlyAverages->avg('submissions'),
            'averageInquiriesPerMonth' => $monthlyAverages->avg('inquiries'),
            'filters' => [
                'range' => $range,
                'period' => $period,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'topCountries' => ClinicSubmission::query()
                ->selectRaw('country, COUNT(*) as aggregate')
                ->groupBy('country')
                ->orderByDesc('aggregate')
                ->limit(5)
                ->get(),
        ]);
    }

    private function dateRange(string $range, array $filters): array
    {
        $today = CarbonImmutable::today();

        return match ($range) {
            '7d' => [$today->subDays(6), $today],
            '30d' => [$today->subDays(29), $today],
            '90d' => [$today->subDays(89), $today],
            '12m' => [$today->startOfMonth()->subMonths(11), $today],
            'custom' => $this->customDateRange($filters),
            default => [$today->startOfMonth()->subMonths(5), $today],
        };
    }

    private function customDateRange(array $filters): array
    {
        $start = CarbonImmutable::parse($filters['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($filters['end_date'])->startOfDay();
        if ($start->diffInDays($end) > 365) {
            throw ValidationException::withMessages([
                'end_date' => __('admin.analytics_range_too_large'),
            ]);
        }

        return [$start, $end];
    }

    private function trend(CarbonImmutable $start, CarbonImmutable $endExclusive, string $period): Collection
    {
        $bucketStart = match ($period) {
            'day' => $start->startOfDay(),
            'week' => $start->startOfWeek(),
            default => $start->startOfMonth(),
        };
        $buckets = [];

        while ($bucketStart < $endExclusive) {
            $key = $this->bucketKey($bucketStart, $period);
            $buckets[$key] = [
                'label' => $this->bucketLabel($bucketStart, $period),
                'submissions' => 0,
                'inquiries' => 0,
            ];
            $bucketStart = match ($period) {
                'day' => $bucketStart->addDay(),
                'week' => $bucketStart->addWeek(),
                default => $bucketStart->addMonth(),
            };
        }

        foreach (ClinicSubmission::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $endExclusive)
            ->cursor(['created_at']) as $submission) {
            $this->incrementBucket($buckets, $submission->created_at, $period, 'submissions');
        }

        foreach (ContactInquiry::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $endExclusive)
            ->cursor(['created_at']) as $inquiry) {
            $this->incrementBucket($buckets, $inquiry->created_at, $period, 'inquiries');
        }

        return collect(array_values($buckets));
    }

    private function incrementBucket(array &$buckets, mixed $date, string $period, string $metric): void
    {
        $date = CarbonImmutable::parse($date);
        $bucketStart = match ($period) {
            'day' => $date->startOfDay(),
            'week' => $date->startOfWeek(),
            default => $date->startOfMonth(),
        };
        $key = $this->bucketKey($bucketStart, $period);

        if (array_key_exists($key, $buckets)) {
            $buckets[$key][$metric]++;
        }
    }

    private function bucketKey(CarbonImmutable $date, string $period): string
    {
        return $date->format($period === 'month' ? 'Y-m' : 'Y-m-d');
    }

    private function bucketLabel(CarbonImmutable $date, string $period): string
    {
        return $date->locale(app()->getLocale())->translatedFormat(
            match ($period) {
                'day' => 'M j',
                'week' => 'M j',
                default => 'M Y',
            },
        );
    }
}
