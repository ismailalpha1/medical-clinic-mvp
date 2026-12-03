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
        <div class="analytics-filter-actions">
            <button class="button" type="submit">{{ __('admin.apply_filters') }}</button>
            <a class="text-action" href="{{ route('admin.outbound-leads.index') }}">{{ __('admin.reset_filters') }}</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>{{ __('admin.contact_name') }}</th>
                    <th>{{ __('admin.organization') }}</th>
                    <th>{{ __('admin.phone') }}</th>
                    <th>{{ __('admin.lead_owner') }}</th>
                    <th>{{ __('admin.status') }}</th>
                    <th>{{ __('admin.created_at') }}</th>
                    <th>{{ __('admin.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr>
                        <td data-label="{{ __('admin.contact_name') }}">{{ $lead->contact_name }}</td>
                        <td data-label="{{ __('admin.organization') }}">{{ $lead->organization }}</td>
                        <td data-label="{{ __('admin.phone') }}">{{ $lead->phone }}</td>
                        <td data-label="{{ __('admin.lead_owner') }}">{{ $lead->owner->name }}</td>
                        <td data-label="{{ __('admin.status') }}"><span class="status-pill lead-status-{{ str_replace('-', '', $lead->status) }}">{{ __('admin.outbound_status_'.$lead->status) }}</span></td>
                        <td data-label="{{ __('admin.created_at') }}">{{ $lead->created_at->format('Y-m-d') }}</td>
                        <td data-label="{{ __('admin.actions') }}"><a class="text-action" href="{{ route('admin.outbound-leads.show', $lead) }}">{{ __('admin.view') }}</a></td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="7">{{ __('admin.no_outbound_leads') }}</td></tr>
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
