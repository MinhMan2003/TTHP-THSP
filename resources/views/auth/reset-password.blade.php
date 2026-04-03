@extends('layouts.auth')

@section('title', __('ui.auth.reset_password.page_title'))

@php
    $passwordResetSource = $passwordResetSource ?? 'portal';
    $loginTab = $passwordResetSource === 'staff' ? 'staff' : 'portal';
    $studentCode = $studentCode ?? null;
@endphp

@section('content')
<div class="auth-content">
    <div class="auth-brand">
        <div class="brand-logo">
            <img src="{{ asset('images/logothsp-web.png') }}" alt="{{ __('ui.auth.brand_alt') }}" width="256" height="256" decoding="async">
        </div>

        <h1 class="brand-title">{{ __('ui.auth.reset_password.brand_title') }}</h1>
        <p class="brand-subtitle">{{ __('ui.auth.reset_password.brand_subtitle') }}</p>

        <ul class="brand-features">
            <li><i class="fas fa-key"></i>{{ __('ui.auth.reset_password.password_rules') }}</li>
            <li><i class="fas fa-link"></i>{{ __('ui.auth.reset_password.feature_expiry') }}</li>
            <li><i class="fas fa-right-to-bracket"></i>{{ __('ui.auth.reset_password.feature_login_again') }}</li>
        </ul>
    </div>

    <div class="auth-form">
        <div class="form-header">
            <h2 class="form-title">{{ __('ui.auth.reset_password.form_title') }}</h2>
            <p class="form-subtitle">{{ __('ui.auth.reset_password.form_subtitle') }}</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong><i class="fas fa-exclamation-triangle me-2"></i>{{ __('ui.auth.reset_password.error_heading') }}</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="source" value="{{ $passwordResetSource }}">
            @if($studentCode)
                <input type="hidden" name="student_code" value="{{ $studentCode }}">
            @endif

            <div class="form-group">
                <label for="email" class="form-label">{{ $passwordResetSource === 'staff' ? __('ui.auth.reset_password.staff_email_label') : __('ui.auth.reset_password.portal_email_label') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        id="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="email"
                        placeholder="{{ __('ui.auth.reset_password.reset_email_placeholder') }}"
                        readonly
                        required
                    >
                </div>
            </div>

            @if($studentCode)
                <div class="auth-note mb-3">
                    <strong>{{ __('ui.auth.reset_password.student_scope_title') }}</strong>
                    <p class="mb-0">{{ __('ui.auth.reset_password.student_scope_body', ['code' => $studentCode]) }}</p>
                </div>
            @endif

            <div class="form-group">
                <label for="password" class="form-label">{{ __('ui.auth.reset_password.new_password_label') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        id="password"
                        name="password"
                        placeholder="{{ __('ui.auth.reset_password.new_password_placeholder') }}"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePassword('password', 'toggleResetPasswordIcon')">
                        <i class="fas fa-eye" id="toggleResetPasswordIcon"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="password_confirmation" class="form-label">{{ __('ui.auth.reset_password.confirm_password_label') }}</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-shield-halved"></i></span>
                    <input
                        type="password"
                        class="form-control"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="{{ __('ui.auth.reset_password.confirm_password_placeholder') }}"
                        autocomplete="new-password"
                        required
                    >
                    <button type="button" class="password-toggle" onclick="togglePassword('password_confirmation', 'toggleResetPasswordConfirmIcon')">
                        <i class="fas fa-eye" id="toggleResetPasswordConfirmIcon"></i>
                    </button>
                </div>
            </div>

            <div class="auth-note mb-4">
                <strong>{{ __('ui.auth.reset_password.security_note_title') }}</strong>
                <p class="mb-0">
                    {{ __('ui.auth.reset_password.security_note_body') }}
                    @if($passwordResetSource === 'staff')
                        {{ __('ui.auth.reset_password.security_note_staff_suffix') }}
                    @endif
                </p>
            </div>

            <button type="submit" class="btn-auth">
                <i class="fas fa-floppy-disk me-2"></i>
                {{ __('ui.auth.reset_password.submit') }}
            </button>

            <a href="{{ route('login', ['tab' => $loginTab]) }}" class="btn-auth-secondary">
                <i class="fas fa-arrow-left"></i>
                {{ __('ui.auth.reset_password.back_to_login') }}
            </a>
        </form>
    </div>
</div>
@endsection
