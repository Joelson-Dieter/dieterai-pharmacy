@extends('layouts.app')

@section('content')

<div class="pharmacy-page">

    {{-- Page Header --}}
    <div class="pharmacy-page-header">
        <div class="pharmacy-page-heading">
            <h1 class="pharmacy-page-title">Edit Staff Member</h1>
            <p class="pharmacy-page-subtitle">
                Update staff information, system role and account security.
            </p>
        </div>

        <div class="pharmacy-page-actions">
            <a href="{{ route('users.index') }}"
               class="pharmacy-btn pharmacy-btn-outline">
                <i data-lucide="arrow-left"></i>
                Back to Staff
            </a>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="pharmacy-alert pharmacy-alert-danger">
            <strong>Please correct the following errors:</strong>

            <ul style="margin: 8px 0 0 18px; list-style: disc;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Account Overview --}}
    <div class="pharmacy-stats-grid pharmacy-stats-grid-3">

        <div class="pharmacy-stat-card">
            <div class="pharmacy-stat-top">
                <span class="pharmacy-stat-label">Staff Member</span>
                <div class="pharmacy-stat-icon">
                    <i data-lucide="user"></i>
                </div>
            </div>
            <div class="pharmacy-stat-value" style="font-size: 17px;">
                {{ $user->name }}
            </div>
            <div class="pharmacy-stat-description">
                Registered staff account
            </div>
        </div>

        <div class="pharmacy-stat-card">
            <div class="pharmacy-stat-top">
                <span class="pharmacy-stat-label">Account Status</span>
                <div class="pharmacy-stat-icon">
                    <i data-lucide="activity"></i>
                </div>
            </div>
            <div style="margin-top: 12px;">
                @if ($user->is_active)
                    <span class="pharmacy-badge pharmacy-badge-success">Active</span>
                @else
                    <span class="pharmacy-badge pharmacy-badge-danger">Inactive</span>
                @endif
            </div>
            <div class="pharmacy-stat-description">
                Current account availability
            </div>
        </div>

        <div class="pharmacy-stat-card">
            <div class="pharmacy-stat-top">
                <span class="pharmacy-stat-label">Date Registered</span>
                <div class="pharmacy-stat-icon">
                    <i data-lucide="calendar"></i>
                </div>
            </div>
            <div class="pharmacy-stat-value" style="font-size: 17px;">
                {{ $user->created_at?->format('d M Y') ?? 'N/A' }}
            </div>
            <div class="pharmacy-stat-description">
                Account creation date
            </div>
        </div>

    </div>

    {{-- Update Staff Information --}}
    <div class="pharmacy-card pharmacy-section">

        <div class="pharmacy-card-header">
            <div>
                <h2 class="pharmacy-card-title">Staff Information</h2>
                <p class="pharmacy-card-subtitle">
                    Update the staff member's registered details and role.
                </p>
            </div>

            <span class="pharmacy-badge pharmacy-badge-info">
                Edit Account
            </span>
        </div>

        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="pharmacy-form-grid">

                {{-- Full Name --}}
                <div class="pharmacy-form-group">
                    <label for="name" class="pharmacy-label">
                        Full Name <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="pharmacy-input @error('name') pharmacy-input-error @enderror"
                        maxlength="255"
                        required
                    >

                    @error('name')
                        <span class="pharmacy-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Email --}}
                <div class="pharmacy-form-group">
                    <label for="email" class="pharmacy-label">
                        Email Address <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        class="pharmacy-input @error('email') pharmacy-input-error @enderror"
                        maxlength="255"
                        required
                    >

                    @error('email')
                        <span class="pharmacy-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Role --}}
                <div class="pharmacy-form-group">
                    <label for="role" class="pharmacy-label">
                        Staff Role <span class="pharmacy-required">*</span>
                    </label>

                    <select
                        id="role"
                        name="role"
                        class="pharmacy-select @error('role') pharmacy-input-error @enderror"
                        required
                    >
                        <option value="">Select staff role</option>

                        @foreach ($roles as $role)
                            <option
                                value="{{ $role->name }}"
                                @selected(old('role', $currentRole) === $role->name)
                            >
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('role')
                        <span class="pharmacy-error">{{ $message }}</span>
                    @enderror

                    <span class="pharmacy-help">
                        Changing the role changes the staff member's assigned access level.
                    </span>
                </div>

            </div>

            <div class="pharmacy-form-actions">

                <a href="{{ route('users.index') }}"
                   class="pharmacy-btn pharmacy-btn-outline">
                    Cancel
                </a>

                <button type="submit" class="pharmacy-btn pharmacy-btn-primary">
                    <i data-lucide="save"></i>
                    Save Changes
                </button>

            </div>

        </form>

    </div>

    {{-- Password Reset --}}
    <div class="pharmacy-card pharmacy-section">

        <div class="pharmacy-card-header">
            <div>
                <h2 class="pharmacy-card-title">Reset Staff Password</h2>
                <p class="pharmacy-card-subtitle">
                    Set a new password for this staff account.
                </p>
            </div>

            <div class="pharmacy-stat-icon">
                <i data-lucide="shield-check"></i>
            </div>
        </div>

        <form action="{{ route('users.reset-password', $user) }}" method="POST">
            @csrf
            @method('PATCH')

            <div class="pharmacy-form-grid">

                {{-- New Password --}}
                <div class="pharmacy-form-group">
                    <label for="password" class="pharmacy-label">
                        New Password <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="pharmacy-input @error('password') pharmacy-input-error @enderror"
                        placeholder="Enter new password"
                        minlength="10"
                        autocomplete="new-password"
                        required
                    >

                    @error('password')
                        <span class="pharmacy-error">{{ $message }}</span>
                    @enderror

                    <span class="pharmacy-help">
                        Use at least 10 characters.
                    </span>
                </div>

                {{-- Confirm Password --}}
                <div class="pharmacy-form-group">
                    <label for="password_confirmation" class="pharmacy-label">
                        Confirm New Password <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="pharmacy-input"
                        placeholder="Confirm new password"
                        minlength="10"
                        autocomplete="new-password"
                        required
                    >
                </div>

            </div>

            <div class="pharmacy-form-actions">
                <button type="submit" class="pharmacy-btn pharmacy-btn-secondary">
                    <i data-lucide="key-round"></i>
                    Reset Password
                </button>
            </div>

        </form>

    </div>

    {{-- Account Status Information --}}
    <div class="pharmacy-alert pharmacy-alert-info">
        <div class="pharmacy-flex pharmacy-gap-2" style="align-items: flex-start;">
            <i data-lucide="info"
               style="width: 18px; height: 18px; flex-shrink: 0;">
            </i>

            <div>
                <strong>Account Status</strong>
                <p style="margin: 4px 0 0;">
                    To activate or deactivate this staff account, use the account status
                    action on the Pharmacy Staff management page.
                </p>
            </div>
        </div>
    </div>

</div>

@endsection
