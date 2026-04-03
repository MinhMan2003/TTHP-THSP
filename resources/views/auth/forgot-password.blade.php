@extends('layouts.auth')

@section('title', __('ui.auth.forgot_password.page_title'))

@php
    $isStaffSource = ($passwordResetSource ?? 'portal') === 'staff';
    $loginTab = $isStaffSource ? 'staff' : 'portal';
@endphp

@section('content')
<div class="auth-content">
    <div class="auth-brand">
        <div class="brand-logo">
            <img src="{{ asset('images/logothsp-web.png') }}" alt="{{ __('ui.auth.brand_alt') }}" width="256" height="256" decoding="async">
        </div>

        <h1 class="brand-title">{{ __('ui.auth.forgot_password.brand_title') }}</h1>
        <p class="brand-subtitle">
            {{ $isStaffSource
                ? __('ui.auth.forgot_password.staff_brand_subtitle')
                : __('ui.auth.forgot_password.portal_brand_subtitle') }}
        </p>

        <ul class="brand-features">
            @if ($isStaffSource)
                <li><i class="fas fa-envelope-open-text"></i>{{ __('ui.auth.forgot_password.staff_feature_email') }}</li>
                <li><i class="fas fa-clock"></i>{{ __('ui.auth.forgot_password.feature_expiry') }}</li>
                <li><i class="fas fa-shield-halved"></i>{{ __('ui.auth.forgot_password.staff_feature_login_again') }}</li>
            @else
                <li><i class="fas fa-envelope-open-text"></i>{{ __('ui.auth.forgot_password.portal_feature_email') }}</li>
                <li><i class="fas fa-clock"></i>{{ __('ui.auth.forgot_password.feature_expiry') }}</li>
                <li><i class="fas fa-user-shield"></i>{{ __('ui.auth.forgot_password.portal_feature_support') }}</li>
            @endif
        </ul>
    </div>

    <div class="auth-form">
        @if ($isStaffSource)
            <div class="form-header">
                <h2 class="form-title">{{ __('ui.auth.forgot_password.staff_form_title') }}</h2>
                <p class="form-subtitle">{{ __('ui.auth.forgot_password.staff_form_subtitle') }}</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success">
                    <i class="fas fa-circle-check me-2"></i>{{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong><i class="fas fa-exclamation-triangle me-2"></i>{{ __('ui.auth.forgot_password.error_heading') }}</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <input type="hidden" name="source" value="staff">

                <div class="form-group">
                    <label for="email" class="form-label">{{ __('ui.auth.forgot_password.staff_email_label') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="{{ __('ui.auth.forgot_password.staff_email_placeholder') }}"
                            autocomplete="email"
                            required
                        >
                    </div>
                </div>

                <div class="auth-note mb-4">
                    <strong>{{ __('ui.auth.forgot_password.staff_note_title') }}</strong>
                    <p class="mb-0">{{ __('ui.auth.forgot_password.staff_note_body') }}</p>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-paper-plane me-2"></i>
                    {{ __('ui.auth.forgot_password.submit') }}
                </button>

                <a href="{{ route('login', ['tab' => $loginTab]) }}" class="btn-auth-secondary">
                    <i class="fas fa-arrow-left"></i>
                    {{ __('ui.auth.forgot_password.back_to_login') }}
                </a>
            </form>
        @else
            <div class="form-header">
                <h2 class="form-title">{{ __('ui.auth.forgot_password.portal_form_title') }}</h2>
                <p class="form-subtitle">{{ __('ui.auth.forgot_password.portal_form_subtitle') }}</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success">
                    <i class="fas fa-circle-check me-2"></i>{{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong><i class="fas fa-exclamation-triangle me-2"></i>{{ __('ui.auth.forgot_password.error_heading') }}</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <input type="hidden" name="source" value="portal">

                <div class="form-group">
                    <label for="email" class="form-label">{{ __('ui.auth.forgot_password.portal_email_label') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input
                            type="email"
                            class="form-control @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="{{ __('ui.auth.forgot_password.portal_email_placeholder') }}"
                            autocomplete="email"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="student_code" class="form-label">{{ __('ui.auth.forgot_password.student_code_label') }} {{ __('ui.auth.forgot_password.student_code_optional') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                        <input
                            type="text"
                            class="form-control @error('student_code') is-invalid @enderror"
                            id="student_code"
                            name="student_code"
                            value="{{ old('student_code') }}"
                            placeholder="{{ __('ui.auth.forgot_password.student_code_placeholder') }}"
                            maxlength="50"
                            autocomplete="off"
                        >
                    </div>
                </div>

                <div class="auth-note mb-4">
                    <strong>{{ __('ui.auth.forgot_password.portal_note_title') }}</strong>
                    <p class="mb-0">{{ __('ui.auth.forgot_password.portal_note_body') }}</p>
                </div>

                <button type="submit" class="btn-auth">
                    <i class="fas fa-paper-plane me-2"></i>
                    {{ __('ui.auth.forgot_password.submit') }}
                </button>

                <a href="{{ route('login', ['tab' => $loginTab]) }}" class="btn-auth-secondary">
                    <i class="fas fa-arrow-left"></i>
                    {{ __('ui.auth.forgot_password.back_to_portal_login') }}
                </a>
            </form>
        @endif
    </div>
</div>
@endsection
