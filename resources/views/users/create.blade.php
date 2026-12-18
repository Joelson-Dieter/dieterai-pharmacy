@extends('layouts.app')

@section('content')

<div class="pharmacy-page">

    {{-- Page Header --}}
    <div class="pharmacy-page-header">
        <div class="pharmacy-page-heading">
            <h1 class="pharmacy-page-title">Add Staff Member</h1>
            <p class="pharmacy-page-subtitle">
                Create a pharmacy staff account and assign system access.
            </p>
        </div>

        <div class="pharmacy-page-actions">
            <a href="{{ route('users.index') }}" class="pharmacy-btn pharmacy-btn-outline">
                <i data-lucide="arrow-left"></i>
                Back to Staff
            </a>
        </div>
    </div>

    {{-- Validation Summary --}}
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

    <form action="{{ route('users.store') }}" method="POST">
        @csrf

        {{-- Staff Information --}}
        <div class="pharmacy-card pharmacy-section">

            <div class="pharmacy-card-header">
                <div>
                    <h2 class="pharmacy-card-title">Staff Information</h2>
                    <p class="pharmacy-card-subtitle">
                        Enter the personal and account details of the staff member.
                    </p>
                </div>

                <span class="pharmacy-badge pharmacy-badge-info">
                    New Account
                </span>
            </div>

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
                        value="{{ old('name') }}"
                        class="pharmacy-input @error('name') pharmacy-input-error @enderror"
                        placeholder="Enter staff member's full name"
                        maxlength="255"
                        required
                        autofocus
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
                        value="{{ old('email') }}"
                        class="pharmacy-input @error('email') pharmacy-input-error @enderror"
                        placeholder="example@pharmacy.com"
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
                                @selected(old('role') === $role->name)
                            >
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('role')
                        <span class="pharmacy-error">{{ $message }}</span>
                    @enderror

                    <span class="pharmacy-help">
                        The selected role determines the staff member's access level.
                    </span>
                </div>

            </div>
        </div>

        {{-- Account Security --}}
        <div class="pharmacy-card pharmacy-section">

            <div class="pharmacy-card-header">
                <div>
                    <h2 class="pharmacy-card-title">Account Security</h2>
                    <p class="pharmacy-card-subtitle">
                        Set a secure password for the new staff account.
                    </p>
                </div>

                <span class="pharmacy-badge pharmacy-badge-success">
                    <i data-lucide="shield-check" style="width: 12px; height: 12px; margin-right: 4px;"></i>
                    Secure Account
                </span>
            </div>

            <div class="pharmacy-form-grid">

                {{-- Password --}}
                <div class="pharmacy-form-group">
                    <label for="password" class="pharmacy-label">
                        Password <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="pharmacy-input @error('password') pharmacy-input-error @enderror"
                        placeholder="Enter a secure password"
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
                        Confirm Password <span class="pharmacy-required">*</span>
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="pharmacy-input"
                        placeholder="Re-enter the password"
                        minlength="10"
                        autocomplete="new-password"
                        required
                    >
                </div>

            </div>

            <div class="pharmacy-divider"></div>

            <div class="pharmacy-flex pharmacy-gap-2" style="align-items: flex-start;">
                <i data-lucide="info"
                   style="width: 18px; height: 18px; color: #1034A6; flex-shrink: 0; margin-top: 2px;">
                </i>

                <p class="pharmacy-muted" style="font-size: 12px; margin: 0;">
                    The staff account will be activated automatically after successful creation.
                    The staff member can use their registered email address and password to sign in.
                </p>
            </div>

        </div>

        {{-- Form Actions --}}
        <div class="pharmacy-form-actions">

            <a href="{{ route('users.index') }}"
               class="pharmacy-btn pharmacy-btn-outline">
                Cancel
            </a>

            <button type="submit" class="pharmacy-btn pharmacy-btn-primary">
                <i data-lucide="user-plus"></i>
                Create Staff Account
            </button>

        </div>

    </form>

</div>

@endsection
