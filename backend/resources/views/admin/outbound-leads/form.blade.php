@extends('admin.layout')

@section('title', $lead ? __('admin.edit_outbound_lead') : __('admin.add_outbound_lead'))

@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">{{ __('admin.cold_caller_workspace') }}</span>
            <h1>{{ $lead ? __('admin.edit_outbound_lead') : __('admin.add_outbound_lead') }}</h1>
        </div>
    </section>
    <form action="{{ $lead ? route('admin.outbound-leads.update', $lead) : route('admin.outbound-leads.store') }}" method="post" class="admin-form card">
        @csrf
        @if ($lead) @method('put') @endif
        <div class="form-grid">
            @foreach ([
                'contact_name' => ['type' => 'text', 'required' => true],
                'organization' => ['type' => 'text', 'required' => true],
                'phone' => ['type' => 'tel', 'required' => true],
                'email' => ['type' => 'email', 'required' => false],
                'country' => ['type' => 'text', 'required' => false],
                'city' => ['type' => 'text', 'required' => false],
            ] as $field => $settings)
                <label class="form-field">
                    <span>{{ __('admin.'.$field) }}{{ $settings['required'] ? ' *' : '' }}</span>
                    <input type="{{ $settings['type'] }}" name="{{ $field }}" value="{{ old($field, $lead?->{$field} ?? '') }}" @required($settings['required'])>
                    @error($field) <small>{{ __('admin.correct_errors') }}</small> @enderror
                </label>
            @endforeach
            <label class="form-field">
                <span>{{ __('admin.status') }}</span>
                <select name="status" required>
                    @foreach (\App\Models\OutboundLead::STATUSES as $leadStatus)
                        <option value="{{ $leadStatus }}" @selected(old('status', $lead?->status ?? 'new') === $leadStatus)>{{ __('admin.outbound_status_'.$leadStatus) }}</option>
                    @endforeach
                </select>
                @error('status') <small>{{ __('admin.correct_errors') }}</small> @enderror
            </label>
            @if ($lead && auth()->user()->hasRole('super-admin'))
                <label class="form-field">
                    <span>{{ __('admin.lead_owner') }}</span>
                    <select name="owner_id" required>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((string) old('owner_id', $lead->owner_id) === (string) $owner->id)>{{ $owner->name }}</option>
                        @endforeach
                    </select>
                    @error('owner_id') <small>{{ __('admin.correct_errors') }}</small> @enderror
                </label>
            @endif
            <label class="form-field form-field-wide">
                <span>{{ __('admin.call_notes') }}</span>
                <textarea name="call_notes" rows="5">{{ old('call_notes', $lead?->call_notes ?? '') }}</textarea>
                @error('call_notes') <small>{{ __('admin.correct_errors') }}</small> @enderror
            </label>
        </div>
        @if (!$lead)
            <p class="analytics-note">{{ __('admin.lead_owner_assignment_note') }}</p>
        @endif
        <div class="form-actions">
            <a class="button button-muted" href="{{ $lead ? route('admin.outbound-leads.show', $lead) : route('admin.outbound-leads.index') }}">{{ __('admin.cancel') }}</a>
            <button class="button" type="submit">{{ __('admin.save') }}</button>
        </div>
    </form>
@endsection
