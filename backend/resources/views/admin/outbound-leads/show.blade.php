@extends('admin.layout')

@section('title', $lead->organization)

@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">{{ __('admin.outbound_leads') }}</span>
            <h1>{{ $lead->organization }}</h1>
            <p>{{ $lead->contact_name }}</p>
        </div>
        <div class="heading-actions">
            <a class="button button-muted" href="{{ route('admin.outbound-leads.edit', $lead) }}">{{ __('admin.edit') }}</a>
            @role('super-admin')
                <form action="{{ route('admin.outbound-leads.destroy', $lead) }}" method="post" onsubmit="return confirm(@js(__('admin.delete_confirm')))">
                    @csrf
                    @method('delete')
                    <button class="button button-danger" type="submit">{{ __('admin.delete') }}</button>
                </form>
            @endrole
        </div>
    </section>
    <section class="card">
        <h2>{{ __('admin.lead_details') }}</h2>
        <dl class="details-grid">
            @foreach ([
                'contact_name' => $lead->contact_name,
                'organization' => $lead->organization,
                'phone' => $lead->phone,
                'email' => $lead->email,
                'country' => $lead->country,
                'city' => $lead->city,
                'lead_source' => $lead->source ? __('admin.source_'.$lead->source) : null,
                'lead_owner' => $lead->owner->name,
                'status' => __('admin.outbound_status_'.$lead->status),
                'next_follow_up' => $lead->follow_up_at?->format('Y-m-d H:i'),
                'created_at' => $lead->created_at->format('Y-m-d H:i'),
            ] as $field => $value)
                <div>
                    <dt>{{ __('admin.'.$field) }}</dt>
                    <dd>{{ $value ?: __('admin.not_provided') }}</dd>
                </div>
            @endforeach
            <div class="detail-wide">
                <dt>{{ __('admin.call_notes') }}</dt>
                <dd class="preserve-lines">{{ $lead->call_notes ?: __('admin.not_provided') }}</dd>
            </div>
        </dl>
    </section>

    @can('outbound-activities.view')
        <section class="card crm-section">
            <div class="analytics-heading">
                <div>
                    <h2>{{ __('admin.interaction_history') }}</h2>
                    <p>{{ __('admin.interaction_history_description') }}</p>
                </div>
            </div>
            @can('outbound-activities.create')
                <form action="{{ route('admin.outbound-leads.activities.store', $lead) }}" method="post" class="activity-form">
                    @csrf
                    <label class="form-field">
                        <span>{{ __('admin.activity_type') }}</span>
                        <select name="type" required>
                            @foreach (\App\Models\OutboundLeadActivity::TYPES as $type)
                                <option value="{{ $type }}">{{ __('admin.activity_'.$type) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-field">
                        <span>{{ __('admin.activity_outcome') }}</span>
                        <select name="outcome">
                            <option value="">{{ __('admin.not_provided') }}</option>
                            @foreach (\App\Models\OutboundLeadActivity::OUTCOMES as $outcome)
                                <option value="{{ $outcome }}">{{ __('admin.outcome_'.$outcome) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-field">
                        <span>{{ __('admin.occurred_at') }}</span>
                        <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required>
                    </label>
                    <label class="form-field">
                        <span>{{ __('admin.duration_minutes') }}</span>
                        <input type="number" name="duration_minutes" min="0" max="1440" step="1">
                    </label>
                    <label class="form-field">
                        <span>{{ __('admin.schedule_follow_up') }}</span>
                        <input type="datetime-local" name="follow_up_due_at">
                    </label>
                    <label class="form-field form-field-wide">
                        <span>{{ __('admin.activity_notes') }}</span>
                        <textarea name="notes" rows="3" maxlength="6000"></textarea>
                    </label>
                    <div class="form-actions"><button class="button" type="submit">{{ __('admin.log_activity') }}</button></div>
                </form>
            @endcan
            <ol class="activity-timeline">
                @forelse ($lead->activities as $activity)
                    <li>
                        <div class="timeline-marker" aria-hidden="true"></div>
                        <div class="timeline-entry">
                            <div class="timeline-heading">
                                <strong>{{ __('admin.activity_'.$activity->type) }}</strong>
                                <time datetime="{{ $activity->occurred_at->toIso8601String() }}">{{ $activity->occurred_at->format('Y-m-d H:i') }}</time>
                            </div>
                            <p>{{ __('admin.logged_by', ['name' => $activity->user->name]) }}</p>
                            @if ($activity->outcome)
                                <span class="status-pill lead-status-{{ str_replace('-', '', $activity->outcome) }}">{{ __('admin.outcome_'.$activity->outcome) }}</span>
                            @endif
                            @if ($activity->notes)<p class="preserve-lines">{{ $activity->notes }}</p>@endif
                            @if ($activity->duration_seconds)<small>{{ __('admin.duration_minutes_value', ['minutes' => (int) ceil($activity->duration_seconds / 60)]) }}</small>@endif
                            @if ($activity->follow_up_due_at)
                                <small>{{ __('admin.follow_up_due', ['date' => $activity->follow_up_due_at->format('Y-m-d H:i')]) }}</small>
                                <span class="status-pill {{ $activity->completed_at ? 'status-active' : 'status-pending' }}">
                                    {{ $activity->completed_at ? __('admin.follow_up_completed') : __('admin.follow_up_open') }}
                                </span>
                                @if ($activity->completedBy)<small>{{ __('admin.completed_by', ['name' => $activity->completedBy->name]) }}</small>@endif
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="analytics-note">{{ __('admin.no_interactions') }}</li>
                @endforelse
            </ol>
        </section>
    @endcan

    @can('outbound-sales.view')
        <section class="card crm-section">
            <div class="analytics-heading">
                <div>
                    <h2>{{ __('admin.sales_opportunities') }}</h2>
                    <p>{{ __('admin.sales_revenue_definition') }}</p>
                </div>
            </div>
            @can('outbound-sales.create')
                <form action="{{ route('admin.outbound-leads.sales.store', $lead) }}" method="post" class="sale-form">
                    @csrf
                    <label class="form-field">
                        <span>{{ __('admin.sale_name') }}</span>
                        <input type="text" name="name" maxlength="180" required>
                    </label>
                    <label class="form-field">
                        <span>{{ __('admin.contract_value_eur') }}</span>
                        <input type="number" name="contract_value" min="0.01" max="999999999.99" step="0.01" required>
                    </label>
                    @can('outbound-sales.transactions')
                        <label class="form-field">
                            <span>{{ __('admin.direct_cost_eur') }}</span>
                            <input type="number" name="direct_cost" min="0" max="999999999.99" step="0.01" value="0">
                        </label>
                    @endcan
                    <button class="button" type="submit">{{ __('admin.add_sale_opportunity') }}</button>
                </form>
            @endcan
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.sale_name') }}</th>
                            <th>{{ __('admin.sale_status') }}</th>
                            <th>{{ __('admin.contract_value_eur') }}</th>
                            <th>{{ __('admin.net_collected_eur') }}</th>
                            <th>{{ __('admin.commission_earned_eur') }}</th>
                            <th>{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lead->sales as $sale)
                            @php($salePayments = $sale->transactions->where('type', 'payment')->sum('amount_cents'))
                            @php($saleRefunds = $sale->transactions->where('type', 'refund')->sum('amount_cents'))
                            @php($saleCommission = (int) round(($salePayments - $saleRefunds) * $sale->commission_rate_basis_points / 10000))
                            @php($saleStatuses = auth()->user()->hasAnyRole(['super-admin', 'sales-manager']) ? ['open', 'won', 'lost', 'cancelled'] : ['open', 'lost'])
                            <tr>
                                <td data-label="{{ __('admin.sale_name') }}">{{ $sale->name }}<small class="table-subtext">{{ $sale->seller->name }}</small></td>
                                <td data-label="{{ __('admin.sale_status') }}">{{ __('admin.sale_status_'.$sale->status) }}</td>
                                <td data-label="{{ __('admin.contract_value_eur') }}">€{{ number_format($sale->contract_value_cents / 100, 2) }}</td>
                                <td data-label="{{ __('admin.net_collected_eur') }}">€{{ number_format(($salePayments - $saleRefunds) / 100, 2) }}</td>
                                <td data-label="{{ __('admin.commission_earned_eur') }}">€{{ number_format($saleCommission / 100, 2) }}</td>
                                <td data-label="{{ __('admin.actions') }}">
                                    @can('outbound-sales.update')
                                        <form action="{{ route('admin.outbound-sales.update', $sale) }}" method="post" class="inline-action">
                                            @csrf @method('put')
                                            <select name="status" aria-label="{{ __('admin.sale_status') }}">
                                                @foreach ($saleStatuses as $saleStatus)
                                                    <option value="{{ $saleStatus }}" @selected($sale->status === $saleStatus)>{{ __('admin.sale_status_'.$saleStatus) }}</option>
                                                @endforeach
                                            </select>
                                            @if (auth()->user()->hasAnyRole(['super-admin', 'sales-manager']))
                                                <input type="number" name="direct_cost" aria-label="{{ __('admin.direct_cost_eur') }}"
                                                    min="0" max="999999999.99" step="0.01"
                                                    value="{{ number_format($sale->direct_cost_cents / 100, 2, '.', '') }}">
                                            @endif
                                            <button class="text-action" type="submit">{{ __('admin.save_status') }}</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                            @can('outbound-sales.transactions')
                                <tr>
                                    <td colspan="6">
                                        <form action="{{ route('admin.outbound-sales.transactions.store', $sale) }}" method="post" class="transaction-form">
                                            @csrf
                                            <label class="form-field">
                                                <span>{{ __('admin.transaction_type') }}</span>
                                                <select name="type">
                                                    <option value="payment">{{ __('admin.payment') }}</option>
                                                    <option value="refund">{{ __('admin.refund') }}</option>
                                                </select>
                                            </label>
                                            <label class="form-field">
                                                <span>{{ __('admin.amount_eur') }}</span>
                                                <input type="number" name="amount" min="0.01" step="0.01" required>
                                            </label>
                                            <label class="form-field">
                                                <span>{{ __('admin.transaction_date') }}</span>
                                                <input type="date" name="transaction_date" value="{{ now()->toDateString() }}" required>
                                            </label>
                                            <label class="form-field">
                                                <span>{{ __('admin.reference') }}</span>
                                                <input type="text" name="reference" maxlength="120">
                                            </label>
                                            <label class="form-field">
                                                <span>{{ __('admin.transaction_notes') }}</span>
                                                <input type="text" name="notes" maxlength="2000">
                                            </label>
                                            <button class="button button-muted" type="submit">{{ __('admin.record_transaction') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endcan
                            @if ($sale->transactions->isNotEmpty())
                                <tr>
                                    <td colspan="6">
                                        <strong>{{ __('admin.transaction_history') }}</strong>
                                        <ul class="transaction-history">
                                            @foreach ($sale->transactions as $transaction)
                                                <li>
                                                    {{ $transaction->transaction_date->format('Y-m-d') }} —
                                                    {{ __('admin.'.$transaction->type) }}:
                                                    €{{ number_format($transaction->amount_cents / 100, 2) }}
                                                    @if($transaction->reference) ({{ $transaction->reference }}) @endif
                                                    <small>{{ __('admin.logged_by', ['name' => $transaction->enteredBy->name]) }}</small>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td class="empty-state" colspan="6">{{ __('admin.no_sales') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endcan

    @if ($lead->assignments->count() > 1)
        <section class="card crm-section">
            <h2>{{ __('admin.assignment_history') }}</h2>
            <ul class="assignment-list">
                @foreach ($lead->assignments as $assignment)
                    <li>{{ $assignment->created_at->format('Y-m-d H:i') }} — {{ $assignment->owner->name }} @if($assignment->assignedBy)({{ __('admin.assigned_by', ['name' => $assignment->assignedBy->name]) }})@endif</li>
                @endforeach
            </ul>
        </section>
    @endif
    <a class="text-action back-link" href="{{ route('admin.outbound-leads.index') }}">← {{ __('admin.back_to_list') }}</a>
@endsection
