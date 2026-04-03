@extends('layouts.auth')

@section('title', __('ui.auth.login.page_title'))

@section('content')
@php
    $activeTab = old('login_type', $preferredLoginTab ?? 'portal');
    $portalActive = $activeTab === 'portal';
    $staffActive = $activeTab === 'staff';
    $portalTabLabel = __('ui.auth.login.portal_tab');
    $staffTabLabel = __('ui.auth.login.staff_tab');
    $portalTabCompact = app()->getLocale() === 'vi' ? 'Học sinh / PH' : 'Student / Parent';
    $staffTabCompact = app()->getLocale() === 'vi' ? 'Nội bộ / Admin' : 'Staff / Admin';
@endphp
<div class="auth-content">
    <div class="auth-brand">
        <div class="brand-logo">
            <img src="{{ asset('images/logothsp-web.png') }}" alt="{{ __('ui.auth.brand_alt') }}" width="256" height="256" decoding="async">
        </div>

        <h1 class="brand-title">{{ __('ui.auth.login.brand_title') }}</h1>
        <p class="brand-subtitle">{{ __('ui.auth.login.brand_subtitle') }}</p>

        <ul class="brand-features">
            <li><i class="fas fa-id-card"></i>{{ __('ui.auth.login.feature_portal_lookup') }}</li>
            <li><i class="fas fa-lock"></i>{{ __('ui.auth.login.feature_secure_access') }}</li>
            <li><i class="fas fa-receipt"></i>{{ __('ui.auth.login.feature_receipt_history') }}</li>
        </ul>
    </div>

    <div class="auth-form">
        <div class="form-header">
            <h2 class="form-title">{{ __('ui.auth.login.form_title') }}</h2>
            <p class="form-subtitle">{{ __('ui.auth.login.form_subtitle') }}</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">
                <i class="fas fa-circle-check me-2"></i>{{ session('success') }}
            </div>
        @endif

        @if (session('status'))
            <div class="alert alert-info">
                <i class="fas fa-envelope-open-text me-2"></i>{{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong><i class="fas fa-exclamation-triangle me-2"></i>{{ __('ui.auth.login.error_heading') }}</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <ul class="nav nav-pills auth-tabs mb-3" id="loginTabs" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
                <button class="nav-link {{ $portalActive ? 'active' : '' }} w-100" id="portal-tab" data-bs-toggle="pill" data-bs-target="#portal-login" type="button" role="tab" aria-selected="{{ $portalActive ? 'true' : 'false' }}" aria-label="{{ $portalTabLabel }}" title="{{ $portalTabLabel }}">
                    <span class="auth-tab-label auth-tab-label--full">{{ $portalTabLabel }}</span>
                    <span class="auth-tab-label auth-tab-label--compact">{{ $portalTabCompact }}</span>
                </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
                <button class="nav-link {{ $staffActive ? 'active' : '' }} w-100" id="staff-tab" data-bs-toggle="pill" data-bs-target="#staff-login" type="button" role="tab" aria-selected="{{ $staffActive ? 'true' : 'false' }}" aria-label="{{ $staffTabLabel }}" title="{{ $staffTabLabel }}">
                    <span class="auth-tab-label auth-tab-label--full">{{ $staffTabLabel }}</span>
                    <span class="auth-tab-label auth-tab-label--compact">{{ $staffTabCompact }}</span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade {{ $portalActive ? 'show active' : '' }}" id="portal-login" role="tabpanel">
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="login_type" value="portal">
                    <input type="hidden" name="redirect_to" value="{{ old('redirect_to', $redirectAfterLogin ?? '') }}">

                    <div class="form-group">
                        <label for="identifier" class="form-label">{{ __('ui.auth.login.portal_identifier_label') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                            <input type="text" class="form-control @error('identifier') is-invalid @enderror" id="identifier" name="identifier" value="{{ old('identifier', $prefillStudentCode ?? '') }}" placeholder="{{ __('ui.auth.login.portal_identifier_placeholder') }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="portal_password" class="form-label">{{ __('ui.auth.login.password_label') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="portal_password" name="password" placeholder="{{ __('ui.auth.login.portal_password_placeholder') }}" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('portal_password', 'togglePortalPasswordIcon')">
                                <i class="fas fa-eye" id="togglePortalPasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="auth-actions mb-4">
                        <div class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" id="remember_portal" name="remember" value="1">
                            <label class="form-check-label" for="remember_portal">{{ __('ui.auth.login.remember_portal') }}</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-auth">
                        <i class="fas fa-right-to-bracket me-2"></i>
                        {{ __('ui.auth.login.portal_submit') }}
                    </button>

                    <div class="auth-forgot-wrap">
                        <a href="{{ route('password.request', ['source' => 'portal']) }}" class="auth-link auth-link--forgot">
                            {{ __('ui.auth.login.forgot_password') }}
                        </a>
                        <span class="auth-forgot-note">{{ __('ui.auth.login.portal_forgot_note') }}</span>
                    </div>
                </form>
            </div>

            <div class="tab-pane fade {{ $staffActive ? 'show active' : '' }}" id="staff-login" role="tabpanel">
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="login_type" value="staff">

                    <div class="form-group">
                        <label for="email" class="form-label">{{ __('ui.auth.login.staff_account_label') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user-shield"></i></span>
                            <input type="text" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="{{ __('ui.auth.login.staff_account_placeholder') }}" autocomplete="username" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">{{ __('ui.auth.login.password_label') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="{{ __('ui.auth.login.staff_password_placeholder') }}" autocomplete="current-password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('password', 'togglePasswordIcon')">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="auth-actions mb-4">
                        <div class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" id="remember_staff" name="remember" value="1">
                            <label class="form-check-label" for="remember_staff">{{ __('ui.auth.login.remember_staff') }}</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-auth">
                        <i class="fas fa-user-shield me-2"></i>
                        {{ __('ui.auth.login.staff_submit') }}
                    </button>

                    <div class="auth-forgot-wrap">
                        <a href="{{ route('password.request', ['source' => 'staff']) }}" class="auth-link auth-link--forgot">
                            {{ __('ui.auth.login.forgot_password') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="alert alert-light auth-footnote-panel mt-4 mb-0 small">
            {{ __('ui.auth.login.footnote') }}
        </div>

        @if(!empty($prefillStudentCode))
            <div class="alert alert-success border mt-3 mb-0 small">
                {!! str_replace(':code', '<strong>' . e($prefillStudentCode) . '</strong>', e(__('ui.auth.login.prefilled_student', ['code' => $prefillStudentCode]))) !!}
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/auth-login.css') }}?v=1">
@endpush
