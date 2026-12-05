@extends('admin.layout')

@section('title', __('admin.sales_performance'))

@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">{{ __('admin.sales_management') }}</span>
            <h1>{{ __('admin.sales_performance') }}</h1>
            <p>{{ __('admin.sales_performance_description') }}</p>
        </div>
    </section>

    <form action="{{ route('admin.sales-performance.index') }}" method="get" class="lead-filters performance-filters">
        <label class="form-field">
            <span>{{ __('admin.reporting_month') }}</span>
            <input type="month" name="month" value="{{ $month }}">
        </label>
        <button class="button" type="submit">{{ __('admin.apply_filters') }}</button>
    </form>

    @if (!$canManage)
        <div class="analytics-note">{{ __('admin.performance_score_note') }}</div>
    @endif

    <div class="performance-grid">
        @forelse ($reports as $report)
            @php($seller = $report['seller'])
            @php($target = $targets->get($seller->id))
            <section class="card performance-card">
                <header class="performance-card-heading">
                    <div>
                        <span class="eyebrow">{{ __('admin.seller') }}</span>
                        <h2>{{ $seller->name }}</h2>
                        <p>{{ $seller->email }}</p>
                    </div>
                    <div class="performance-score">
                        <strong>{{ $report['score'] === null ? __('admin.not_available') : $report['score'].'%' }}</strong>
                        <span>{{ __('admin.weighted_score') }}</span>
                    </div>
                </header>
                <div class="performance-metrics">
                    <div><span>{{ __('admin.calls_made') }}</span><strong>{{ $report['calls'] }}</strong></div>
                    <div><span>{{ __('admin.successful_connections') }}</span><strong>{{ $report['connections'] }}</strong></div>
                    <div><span>{{ __('admin.qualified_leads') }}</span><strong>{{ $report['qualified'] }}</strong></div>
                    <div><span>{{ __('admin.sales_closed') }}</span><strong>{{ $report['sales'] }}</strong></div>
                    <div><span>{{ __('admin.performance_conversion_rate') }}</span><strong>{{ number_format($report['conversion_rate'], 1) }}%</strong></div>
                    <div><span>{{ __('admin.gross_sales') }}</span><strong>€{{ number_format($report['gross_sales_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.average_deal_value') }}</span><strong>€{{ number_format($report['average_deal_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.net_revenue') }}</span><strong>€{{ number_format($report['net_revenue_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.revenue_per_call') }}</span><strong>€{{ number_format($report['revenue_per_call_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.refunds') }}</span><strong>€{{ number_format($report['refunds_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.cancellations') }}</span><strong>{{ $report['cancelled_sales'] }}</strong></div>
                    <div><span>{{ __('admin.commission_earned') }}</span><strong>€{{ number_format($report['commission_cents'] / 100, 2) }}</strong></div>
                    <div><span>{{ __('admin.net_contribution') }}</span><strong>€{{ number_format($report['net_contribution_cents'] / 100, 2) }}</strong><small>{{ __('admin.net_contribution_note') }}</small></div>
                    <div>
                        <span>{{ __('admin.follow_up_completion') }}</span>
                        <strong>{{ $report['follow_up_rate'] === null ? __('admin.not_available') : number_format($report['follow_up_rate'], 1).'%' }}</strong>
                        <small>{{ __('admin.follow_ups_count', ['completed' => $report['follow_ups_completed'], 'due' => $report['follow_ups_due']]) }}</small>
                    </div>
                    <div><span>{{ __('admin.average_response_time') }}</span><strong>{{ $report['average_response_minutes'] === null ? __('admin.not_available') : __('admin.response_minutes', ['minutes' => $report['average_response_minutes']]) }}</strong></div>
                </div>
                @if ($target)
                    <div class="target-progress">
                        <h3>{{ __('admin.target_progress') }}</h3>
                        <div class="target-row"><span>{{ __('admin.target_sales') }}</span><strong>{{ $report['sales'] }} / {{ $target->sales_target }}</strong></div>
                        <div class="target-row"><span>{{ __('admin.target_net_revenue') }}</span><strong>€{{ number_format($report['net_revenue_cents'] / 100, 2) }} / €{{ number_format($target->net_revenue_target_cents / 100, 2) }}</strong></div>
                    </div>
                @elseif ($canManage)
                    <p class="analytics-note">{{ __('admin.no_targets_configured') }}</p>
                @endif
                @if ($canManage && $seller->is_active)
                    <details class="target-editor">
                        <summary>{{ __('admin.configure_target_and_commission') }}</summary>
                        <form action="{{ route('admin.sales-performance.target', $seller) }}" method="post" class="target-form">
                            @csrf @method('put')
                            <input type="hidden" name="month" value="{{ $month }}">
                            <label class="form-field">
                                <span>{{ __('admin.commission_rate_percent') }}</span>
                                <input type="number" name="commission_rate" min="0" max="100" step="0.01"
                                    value="{{ old('commission_rate', number_format(($seller->commission_rate_basis_points ?? 0) / 100, 2, '.', '')) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.calls_target') }}</span>
                                <input type="number" name="calls_target" min="0" value="{{ old('calls_target', $target?->calls_target ?? 0) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.connections_target') }}</span>
                                <input type="number" name="connections_target" min="0" value="{{ old('connections_target', $target?->connections_target ?? 0) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.qualified_target') }}</span>
                                <input type="number" name="qualified_target" min="0" value="{{ old('qualified_target', $target?->qualified_target ?? 0) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.sales_target') }}</span>
                                <input type="number" name="sales_target" min="0" value="{{ old('sales_target', $target?->sales_target ?? 0) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.net_revenue_target_eur') }}</span>
                                <input type="number" name="net_revenue_target" min="0" step="0.01" value="{{ old('net_revenue_target', number_format(($target?->net_revenue_target_cents ?? 0) / 100, 2, '.', '')) }}" required>
                            </label>
                            <label class="form-field">
                                <span>{{ __('admin.follow_up_target_percent') }}</span>
                                <input type="number" name="follow_up_target_percent" min="0" max="100" value="{{ old('follow_up_target_percent', $target?->follow_up_target_percent ?? 0) }}" required>
                            </label>
                            <fieldset class="weight-fields">
                                <legend>{{ __('admin.score_weights_must_total_100') }}</legend>
                                @foreach (['sales', 'revenue', 'qualified', 'follow_up'] as $weight)
                                    <label class="form-field">
                                        <span>{{ __('admin.weight_'.$weight) }}</span>
                                        <input type="number" name="weight_{{ $weight }}" min="0" max="100"
                                            value="{{ old('weight_'.$weight, $target?->{'weight_'.$weight} ?? ['sales' => 40, 'revenue' => 40, 'qualified' => 15, 'follow_up' => 5][$weight]) }}" required>
                                    </label>
                                @endforeach
                            </fieldset>
                            <button class="button" type="submit">{{ __('admin.save_target') }}</button>
                        </form>
                    </details>
                @endif
            </section>
        @empty
            <p class="empty-state">{{ __('admin.no_sellers') }}</p>
        @endforelse
    </div>
@endsection
