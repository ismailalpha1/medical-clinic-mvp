@extends('admin.layout')

@section('title', __('admin.outbound_leads'))

@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">{{ __('admin.cold_caller_workspace') }}</span>
            <h1>{{ __('admin.outbound_leads') }}</h1>
            <p>{{ __('admin.outbound_leads_description') }}</p>
        </div>
        <a class="button" href="{{ route('admin.outbound-leads.create') }}">{{ __('admin.add_outbound_lead') }}</a>
    </section>

    <form action="{{ route('admin.outbound-leads.index') }}" method="get" class="lead-filters">
        <label class="form-field">
            <span>{{ __('admin.search_leads') }}</span>
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('admin.search_leads_placeholder') }}">
        </label>
        <label class="form-field">
            <span>{{ __('admin.status') }}</span>
            <select name="status">
                <option value="">{{ __('admin.all_statuses') }}</option>
                @foreach (\App\Models\OutboundLead::STATUSES as $leadStatus)
                    <option value="{{ $leadStatus }}" @selected(($filters['status'] ?? '') === $leadStatus)>{{ __('admin.outbound_status_'.$leadStatus) }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-field">
            <span>{{ __('admin.lead_source') }}</span>
            <select name="source">
                <option value="">{{ __('admin.all_sources') }}</option>
                @foreach (\App\Models\OutboundLead::SOURCES as $source)
                    <option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ __('admin.source_'.$source) }}</option>
                @endforeach
            </select>
        </label>
        @if (auth()->user()->hasAnyRole(['super-admin', 'sales-manager']))
            <label class="form-field">
                <span>{{ __('admin.lead_owner') }}</span>
                <select name="owner_id">
                    <option value="">{{ __('admin.all_sellers') }}</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}" @selected((string) ($filters['owner_id'] ?? '') === (string) $owner->id)>{{ $owner->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="form-field">
            <span>{{ __('admin.sort_by') }}</span>
            <select name="sort">
                @foreach (['priority', 'last_activity_at', 'follow_up_at', 'created_at', 'organization'] as $sort)
                    <option value="{{ $sort }}" @selected(($filters['sort'] ?? 'priority') === $sort)>{{ __('admin.sort_'.$sort) }}</option>
                @endforeach
            </select>
        </label>
        <label class="form-field">
            <span>{{ __('admin.sort_direction') }}</span>
            <select name="direction">
                <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>{{ __('admin.newest_first') }}</option>
                <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>{{ __('admin.oldest_first') }}</option>
            </select>
        </label>
        <label class="form-field">
            <span>{{ __('admin.inactive_leads') }}</span>
            <select name="inactive">
                <option value="0" @selected(($filters['inactive'] ?? '0') === '0')>{{ __('admin.include_active') }}</option>
                <option value="1" @selected(($filters['inactive'] ?? '') === '1')>{{ __('admin.inactive_14_days') }}</option>
            </select>
        </label>
        <div class="analytics-filter-actions">
            <button class="button" type="submit">{{ __('admin.apply_filters') }}</button>
            <a class="text-action" href="{{ route('admin.outbound-leads.index') }}">{{ __('admin.reset_filters') }}</a>
        </div>
    </form>

    <nav class="pipeline-strip" aria-label="{{ __('admin.lead_pipeline') }}">
        @foreach (\App\Models\OutboundLead::STATUSES as $pipelineStatus)
            <a @class(['pipeline-stage', 'active' => ($filters['status'] ?? '') === $pipelineStatus])
                href="{{ route('admin.outbound-leads.index', ['status' => $pipelineStatus]) }}">
                <span>{{ __('admin.outbound_status_'.$pipelineStatus) }}</span>
                <strong>{{ $pipelineCounts->get($pipelineStatus, 0) }}</strong>
            </a>
        @endforeach
    </nav>

    @can('outbound-leads.assign')
        <form id="bulk-form" action="{{ route('admin.outbound-leads.bulk') }}" method="post" class="lead-bulk-actions">
            @csrf
            <strong>{{ __('admin.bulk_actions') }}</strong>
            <label class="form-field">
                <span>{{ __('admin.change_status') }}</span>
                <select name="status">
                    <option value="">{{ __('admin.keep_current') }}</option>
                    @foreach (array_diff(\App\Models\OutboundLead::STATUSES, ['won']) as $leadStatus)
                        <option value="{{ $leadStatus }}">{{ __('admin.outbound_status_'.$leadStatus) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-field">
                <span>{{ __('admin.reassign_to') }}</span>
                <select name="owner_id">
                    <option value="">{{ __('admin.keep_current') }}</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="check-field"><input type="checkbox" name="recycle" value="1"><span>{{ __('admin.recycle_round_robin') }}</span></label>
            <button class="button" type="submit">{{ __('admin.apply_bulk_action') }}</button>
        </form>
    @endcan
    <p class="analytics-note">{{ __('admin.inactive_priority_note') }}</p>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    @can('outbound-leads.assign') <th><span class="sr-only">{{ __('admin.select') }}</span></th> @endcan
                    <th>{{ __('admin.contact_name') }}</th>
                    <th>{{ __('admin.organization') }}</th>
                    <th>{{ __('admin.phone') }}</th>
                    <th>{{ __('admin.lead_owner') }}</th>
                    <th>{{ __('admin.status') }}</th>
                    <th>{{ __('admin.lead_priority') }}</th>
                    <th>{{ __('admin.created_at') }}</th>
                    <th>{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr>
                        @can('outbound-leads.assign')
                            <td data-label="{{ __('admin.select') }}"><input form="bulk-form" type="checkbox" name="lead_ids[]" value="{{ $lead->id }}" aria-label="{{ __('admin.select_lead', ['name' => $lead->organization]) }}"></td>
                        @endcan
                        <td data-label="{{ __('admin.contact_name') }}">{{ $lead->contact_name }}</td>
                        <td data-label="{{ __('admin.organization') }}">{{ $lead->organization }}</td>
                        <td data-label="{{ __('admin.phone') }}">{{ $lead->phone }}</td>
                        <td data-label="{{ __('admin.lead_owner') }}">{{ $lead->owner->name }}</td>
                        <td data-label="{{ __('admin.status') }}"><span class="status-pill lead-status-{{ str_replace('-', '', $lead->status) }}">{{ __('admin.outbound_status_'.$lead->status) }}</span></td>
                        <td data-label="{{ __('admin.lead_priority') }}">
                            @php($priorityScore = $lead->priorityScore())
                            <span class="status-pill priority-{{ $priorityScore >= 50 ? 'high' : ($priorityScore >= 25 ? 'medium' : 'low') }}">{{ __('admin.priority_'.($priorityScore >= 50 ? 'high' : ($priorityScore >= 25 ? 'medium' : 'low'))) }} · {{ $priorityScore }}</span>
                            @if ($lead->duplicateOf)<small class="table-subtext">{{ __('admin.duplicate_of', ['id' => $lead->duplicate_of_id]) }}</small>@endif
                        </td>
                        <td data-label="{{ __('admin.created_at') }}">{{ $lead->last_activity_at?->format('Y-m-d') ?? $lead->created_at->format('Y-m-d') }}</td>
                        <td data-label="{{ __('admin.actions') }}"><a class="text-action" href="{{ route('admin.outbound-leads.show', $lead) }}">{{ __('admin.view') }}</a></td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="{{ auth()->user()->can('outbound-leads.assign') ? 9 : 8 }}">{{ __('admin.no_outbound_leads') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($leads->hasPages())
        <nav class="pagination" aria-label="{{ __('admin.outbound_leads') }}">
            @if ($leads->previousPageUrl()) <a href="{{ $leads->previousPageUrl() }}">{{ __('admin.previous') }}</a> @endif
            <span>{{ __('admin.page', ['current' => $leads->currentPage(), 'last' => $leads->lastPage()]) }}</span>
            @if ($leads->nextPageUrl()) <a href="{{ $leads->nextPageUrl() }}">{{ __('admin.next') }}</a> @endif
        </nav>
    @endif
@endsection
