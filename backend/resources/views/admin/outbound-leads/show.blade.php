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
                'lead_owner' => $lead->owner->name,
                'status' => __('admin.outbound_status_'.$lead->status),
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
    <a class="text-action back-link" href="{{ route('admin.outbound-leads.index') }}">← {{ __('admin.back_to_list') }}</a>
@endsection
