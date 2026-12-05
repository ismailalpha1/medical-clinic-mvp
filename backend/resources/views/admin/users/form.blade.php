@extends('admin.layout')

@section('title', $adminUser ? __('admin.edit_admin_account') : __('admin.new_admin_account'))

@section('content')
    <section class="page-heading">
        <div>
            <span class="eyebrow">{{ __('admin.team_members') }}</span>
            <h1>{{ $adminUser ? __('admin.edit_admin_account') : __('admin.new_admin_account') }}</h1>
        </div>
    </section>
    <form action="{{ $adminUser ? route('admin.users.update', $adminUser) : route('admin.users.store') }}" method="post" class="admin-form card">
        @csrf
        @if ($adminUser) @method('put') @endif
        <label class="form-field">
            <span>{{ __('admin.name') }}</span>
            <input type="text" name="name" value="{{ old('name', $adminUser?->name ?? '') }}" required>
            @error('name') <small>{{ __('admin.correct_errors') }}</small> @enderror
        </label>
        <label class="form-field">
            <span>{{ __('admin.email') }}</span>
            <input type="email" name="email" value="{{ old('email', $adminUser?->email ?? '') }}" required>
            @error('email') <small>{{ __('admin.correct_errors') }}</small> @enderror
        </label>
        <label class="form-field">
            <span>{{ __('admin.role') }}</span>
            @php($selectedRole = old('role', $adminUser ? ($adminUser->hasRole('super-admin') ? 'super-admin' : ($adminUser->hasRole('sales-manager') ? 'sales-manager' : ($adminUser->hasRole('cold-caller') ? 'cold-caller' : 'admin'))) : 'admin'))
            <select name="role" required>
                <option value="admin" @selected($selectedRole === 'admin')>{{ __('admin.role_admin') }}</option>
                <option value="super-admin" @selected($selectedRole === 'super-admin')>{{ __('admin.role_super_admin') }}</option>
                <option value="sales-manager" @selected($selectedRole === 'sales-manager')>{{ __('admin.role_sales_manager') }}</option>
                <option value="cold-caller" @selected($selectedRole === 'cold-caller')>{{ __('admin.role_cold_caller') }}</option>
            </select>
            @error('role') <small>{{ __('admin.correct_errors') }}</small> @enderror
        </label>
        <label class="form-field">
            <span>{{ __('admin.commission_rate_percent') }}</span>
            <input type="number" name="commission_rate" min="0" max="100" step="0.01"
                value="{{ old('commission_rate', number_format(($adminUser?->commission_rate_basis_points ?? 0) / 100, 2, '.', '')) }}">
            @error('commission_rate') <small>{{ __('admin.correct_errors') }}</small> @enderror
        </label>
        @if ($adminUser)
            <label class="form-field">
                <span>{{ __('admin.account_status') }}</span>
                <select name="is_active" required>
                    <option value="1" @selected((string) old('is_active', (int) $adminUser->is_active) === '1')>{{ __('admin.active') }}</option>
                    <option value="0" @selected((string) old('is_active', (int) $adminUser->is_active) === '0')>{{ __('admin.disabled') }}</option>
                </select>
                @error('is_active') <small>{{ __('admin.correct_errors') }}</small> @enderror
            </label>
        @endif
        <div class="form-actions">
            <a class="button button-muted" href="{{ route('admin.users.index') }}">{{ __('admin.cancel') }}</a>
            <button class="button" type="submit">{{ $adminUser ? __('admin.save') : __('admin.create_account') }}</button>
        </div>
    </form>

    @if ($adminUser)
        <form action="{{ route('admin.users.reset-password', $adminUser) }}" method="post" class="card reset-password-form" onsubmit="return confirm(@js(__('admin.reset_password_confirm')))">
            @csrf
            <h2>{{ __('admin.change_password') }}</h2>
            <p>{{ __('admin.copy_and_share') }}</p>
            <button class="button button-muted" type="submit">{{ __('admin.reset_password') }}</button>
        </form>
    @endif
@endsection
