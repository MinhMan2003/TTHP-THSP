@php
    $isEnglishLocale = app()->getLocale() === 'en';
    $decodeProfileLabel = static fn (string $value): string => html_entity_decode($value, ENT_QUOTES, 'UTF-8');
    $accountTitle = $isEnglishLocale ? 'Account information' : $decodeProfileLabel('Th&ocirc;ng tin t&agrave;i kho&#7843;n');
    $accountSubtitle = $isEnglishLocale
        ? 'Update the display name and email settings for the internal account.'
        : $decodeProfileLabel('C&#7853;p nh&#7853;t t&ecirc;n hi&#7875;n th&#7883; v&agrave; email cho t&agrave;i kho&#7843;n n&#7897;i b&#7897;.');
    $fullNameLabel = $isEnglishLocale ? 'Full name' : $decodeProfileLabel('H&#7885; v&agrave; t&ecirc;n');
    $loginEmailHint = $isEnglishLocale
        ? 'Email or login used to access the admin workspace.'
        : $decodeProfileLabel('Email ho&#7863;c m&atilde; d&ugrave;ng &#273;&#7875; truy c&#7853;p khu qu&#7843;n tr&#7883;.');
    $recoveryEmailHint = $isEnglishLocale
        ? 'Recovery email used for password reset links.'
        : $decodeProfileLabel('Email kh&ocirc;i ph&#7909;c d&ugrave;ng &#273;&#7875; nh&#7853;n li&ecirc;n k&#7871;t &#273;&#7863;t l&#7841;i m&#7853;t kh&#7849;u.');
    $saveProfileLabel = $isEnglishLocale ? 'Save changes' : $decodeProfileLabel('L&#432;u th&ocirc;ng tin');
    $verificationTitle = $isEnglishLocale ? 'Email verification' : $decodeProfileLabel('X&aacute;c th&#7921;c qua email');
    $verificationCardText = $passwordVerificationEmailMask
        ? ($isEnglishLocale
            ? 'A one-time code will be sent to ' . $passwordVerificationEmailMask . '.'
            : $decodeProfileLabel('M&atilde; x&aacute;c th&#7921;c m&#7897;t l&#7847;n s&#7869; &#273;&#432;&#7907;c g&#7917;i t&#7899;i ') . $passwordVerificationEmailMask . '.')
        : ($isEnglishLocale
            ? 'No valid recovery email is available for this account yet.'
            : $decodeProfileLabel('T&agrave;i kho&#7843;n n&agrave;y ch&#432;a c&oacute; email kh&ocirc;i ph&#7909;c h&#7907;p l&#7879;.'));
    $verificationInlineHint = $passwordVerificationEmailMask
        ? ($isEnglishLocale
            ? 'The verification step opens before the password is changed.'
            : $decodeProfileLabel('B&#432;&#7899;c x&aacute;c minh s&#7869; m&#7903; ra tr&#432;&#7899;c khi &#273;&#7893;i m&#7853;t kh&#7849;u.'))
        : ($isEnglishLocale
            ? 'Update the recovery email before attempting to change the password.'
            : $decodeProfileLabel('H&atilde;y c&#7853;p nh&#7853;t email kh&ocirc;i ph&#7909;c tr&#432;&#7899;c khi th&#7921;c hi&#7879;n &#273;&#7893;i m&#7853;t kh&#7849;u.'));
    $verificationModalTitle = $isEnglishLocale ? 'Verify email code' : $decodeProfileLabel('X&aacute;c minh m&atilde; email');
    $verificationModalInputLabel = $isEnglishLocale ? 'Enter the 6-digit code from your email' : $decodeProfileLabel('Nh&#7853;p m&atilde; 6 ch&#7919; s&#7889; t&#7915; email');
    $verificationModalPlaceholder = $isEnglishLocale ? '6-digit code' : $decodeProfileLabel('M&atilde; g&#7891;m 6 ch&#7919; s&#7889;');
    $verificationModalConfirm = $isEnglishLocale ? 'Verify and change password' : $decodeProfileLabel('X&aacute;c minh v&agrave; &#273;&#7893;i m&#7853;t kh&#7849;u');
    $verificationModalCancel = $isEnglishLocale ? 'Cancel' : $decodeProfileLabel('H&#7911;y');
    $verificationModalDigits = $isEnglishLocale ? 'Please enter exactly 6 digits.' : $decodeProfileLabel('Vui l&ograve;ng nh&#7853;p &#273;&uacute;ng 6 ch&#7919; s&#7889;.');
    $verificationModalSending = $isEnglishLocale ? 'Sending verification code...' : $decodeProfileLabel('&#272;ang g&#7917;i m&atilde; x&aacute;c th&#7921;c...');
    $verificationModalSendError = $isEnglishLocale ? 'Unable to send the verification code right now.' : $decodeProfileLabel('Kh&ocirc;ng th&#7875; g&#7917;i m&atilde; x&aacute;c th&#7921;c l&uacute;c n&agrave;y.');
    $verificationModalUnexpected = $isEnglishLocale ? 'An unexpected error occurred. Please try again.' : $decodeProfileLabel('C&oacute; l&#7895;i kh&ocirc;ng mong mu&#7889;n. Vui l&ograve;ng th&#7917; l&#7841;i.');
    $profileVerificationTitle = $isEnglishLocale ? 'Verify profile update' : $decodeProfileLabel('X&aacute;c minh l&#432;u h&#7891; s&#417;');
    $profileVerificationInputLabel = $isEnglishLocale ? 'Enter the 6-digit code to save your profile changes' : $decodeProfileLabel('Nh&#7853;p m&atilde; 6 ch&#7919; s&#7889; &#273;&#7875; l&#432;u thay &#273;&#7893;i h&#7891; s&#417;');
    $profileVerificationPlaceholder = $verificationModalPlaceholder;
    $profileVerificationConfirm = $isEnglishLocale ? 'Verify and save profile' : $decodeProfileLabel('X&aacute;c minh v&agrave; l&#432;u h&#7891; s&#417;');
    $profileVerificationCancel = $verificationModalCancel;
    $profileVerificationDigits = $isEnglishLocale ? 'Please enter exactly 6 digits.' : $decodeProfileLabel('Vui l&ograve;ng nh&#7853;p &#273;&uacute;ng 6 ch&#7919; s&#7889;.');
    $profileVerificationSending = $isEnglishLocale ? 'Sending profile verification code...' : $decodeProfileLabel('&#272;ang g&#7917;i m&atilde; x&aacute;c th&#7921;c l&#432;u h&#7891; s&#417;...');
    $profileVerificationSendError = $isEnglishLocale ? 'Unable to send the profile verification code right now.' : $decodeProfileLabel('Kh&ocirc;ng th&#7875; g&#7917;i m&atilde; x&aacute;c th&#7921;c l&#432;u h&#7891; s&#417; l&uacute;c n&agrave;y.');
    $profileVerificationUnexpected = $isEnglishLocale ? 'An unexpected error occurred. Please try again.' : $decodeProfileLabel('C&oacute; l&#7895;i kh&ocirc;ng mong mu&#7889;n. Vui l&ograve;ng th&#7917; l&#7841;i.');
    $profileVerificationHint = $isEnglishLocale ? 'Saving email changes requires a verification code from your email.' : $decodeProfileLabel('Vi&#7879;c l&#432;u email c&#7847;n m&atilde; x&aacute;c th&#7921;c g&#7917;i qua email.');
@endphp

@push('requires-swal')
1
@endpush

<div class="admin-profile-page">
    <div class="admin-profile-shell">
        <section class="admin-profile-main">
            <section class="admin-profile-card admin-profile-summary">
                <label for="avatar" class="admin-profile-summary__avatar admin-profile-summary__avatar--button" data-avatar-preview>
                    <span class="admin-profile-summary__avatar-media" data-avatar-preview-media>
                        @if($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" width="108" height="108" decoding="async">
                        @else
                            <span>{{ $avatarInitials }}</span>
                        @endif
                    </span>
                    <span class="admin-profile-summary__avatar-badge">
                        <i class="fas fa-camera"></i>
                    </span>
                </label>

                <div class="admin-profile-summary__body">
                    <span class="admin-profile-eyebrow">{{ __('profile.summary_eyebrow') }}</span>
                    <h2>{{ $displayName }}</h2>
                    <p>{{ $roleLabel }} &middot; {{ __('profile.status') }}: {{ $statusLabel }}</p>

                    <div class="admin-profile-summary__tags">
                        <span class="admin-profile-tag admin-profile-tag--primary">{{ $roleLabel }}</span>
                        <span class="admin-profile-tag">{{ $statusLabel }}</span>
                    </div>

                    <div class="admin-profile-summary__meta">
                        <span>{{ __('profile.summary_update_label') }}</span>
                        <strong>{{ $todayLabel }}</strong>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('profile.avatar.update') }}"
                    enctype="multipart/form-data"
                    class="admin-profile-form admin-profile-form--compact admin-profile-summary__uploader"
                    id="avatar-upload"
                    novalidate
                    data-avatar-upload-form
                    data-avatar-preview-selector="[data-avatar-preview-media]"
                    data-avatar-max-dimension="640"
                    data-avatar-target-bytes="225280"
                    data-avatar-quality="0.82"
                    data-avatar-processing-text="{{ app()->getLocale() === 'en' ? 'Optimizing image...' : 'Đang tối ưu ảnh...' }}"
                    data-avatar-optimized-suffix="{{ app()->getLocale() === 'en' ? '(optimized)' : '(đã tối ưu)' }}"
                >
                    @csrf
                    @method('PUT')

                    <div class="admin-profile-section__head admin-profile-section__head--tight">
                        <h3>{{ __('profile.avatar_title') }}</h3>
                        <p>{{ __('profile.avatar_subtitle') }}</p>
                    </div>

                    <input type="file" id="avatar" name="avatar" accept="image/*" class="profile-file-picker__input" aria-describedby="avatar-help">

                    <div class="admin-profile-upload-note" id="avatar-help">
                        <i class="fas fa-image"></i>
                        <span>{{ __('profile.avatar_support') }}</span>
                    </div>

                    @error('avatar')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror

                    <div class="admin-profile-actions">
                        <button type="submit" class="btn btn-primary admin-profile-button admin-profile-button--compact">
                            <i class="fas fa-image me-2"></i>
                            {{ __('profile.update_avatar') }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="admin-profile-card admin-profile-editor">
                <div class="admin-profile-editor__account" id="account">
                    <div class="admin-profile-section__head">
                        <h3>{{ $accountTitle }}</h3>
                        <p>{{ $accountSubtitle }}</p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('profile.update') }}"
                        class="admin-profile-form"
                        novalidate
                        data-email-verification-form
                        data-send-code-url="{{ route('profile.update.code.send') }}"
                        data-code-dialog-title="{{ $profileVerificationTitle }}"
                        data-code-dialog-label="{{ $profileVerificationInputLabel }}"
                        data-code-dialog-placeholder="{{ $profileVerificationPlaceholder }}"
                        data-code-dialog-confirm="{{ $profileVerificationConfirm }}"
                        data-code-dialog-cancel="{{ $profileVerificationCancel }}"
                        data-code-dialog-digits="{{ $profileVerificationDigits }}"
                        data-code-send-loading="{{ $profileVerificationSending }}"
                        data-code-send-error="{{ $profileVerificationSendError }}"
                        data-code-unexpected-error="{{ $profileVerificationUnexpected }}"
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="profile_verification_code" value="{{ old('profile_verification_code') }}" data-verification-code-input>

                        <div class="admin-profile-form__grid">
                            <div class="admin-profile-field admin-profile-field--full">
                                <label for="name" class="form-label">{{ $fullNameLabel }}</label>
                                <input
                                    type="text"
                                    class="form-control @error('name') is-invalid @enderror"
                                    id="name"
                                    name="name"
                                    value="{{ old('name', $authUser?->name) }}"
                                    maxlength="255"
                                    required
                                >
                                @error('name')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="admin-profile-field">
                                <label for="email" class="form-label">{{ __('profile.email') }}</label>
                                <input
                                    type="text"
                                    class="form-control @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    value="{{ old('email', $authUser?->email) }}"
                                    maxlength="255"
                                    required
                                >
                                <div class="admin-profile-field__hint">{{ $loginEmailHint }}</div>
                                @error('email')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="admin-profile-field">
                                <label for="recovery_email" class="form-label">{{ __('profile.recovery_email') }}</label>
                                <input
                                    type="email"
                                    class="form-control @error('recovery_email') is-invalid @enderror"
                                    id="recovery_email"
                                    name="recovery_email"
                                    value="{{ old('recovery_email', $authUser?->recovery_email) }}"
                                    maxlength="255"
                                    autocomplete="email"
                                >
                                <div class="admin-profile-field__hint">{{ $recoveryEmailHint }}</div>
                                @error('recovery_email')
                                    <div class="text-danger small mt-2">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="admin-profile-note">
                            <i class="fas fa-shield-halved"></i>
                            <span>{{ $profileVerificationHint }}</span>
                        </div>

                        @error('profile_verification_code')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror

                        <div class="admin-profile-actions">
                            <button type="submit" class="btn btn-primary admin-profile-button">
                                <i class="fas fa-floppy-disk me-2"></i>
                                {{ $saveProfileLabel }}
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </section>

        <section class="admin-profile-card admin-profile-security" id="password">
            <div class="admin-profile-section__head">
                <h3>{{ __('profile.password_title') }}</h3>
                <p>{{ __('profile.password_subtitle') }}</p>
            </div>

            <div class="admin-profile-verification-box">
                <div class="admin-profile-verification-box__copy">
                    <strong>{{ $verificationTitle }}</strong>
                    <span>{{ $verificationCardText }}</span>
                    <span class="admin-profile-verification-box__hint">{{ $verificationInlineHint }}</span>
                    @error('password_verification_code')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="admin-profile-security-note">
                <strong>{{ __('profile.direct_change_title') }}</strong>
                <span>{{ $hasForgotPasswordEmail ? __('profile.direct_change_available') : __('profile.direct_change_general_unavailable') }}</span>
            </div>

            <form
                method="POST"
                action="{{ route('profile.password.update') }}"
                class="admin-profile-form"
                novalidate
                data-password-verification-form
                data-send-code-url="{{ route('profile.password.code.send') }}"
                data-code-dialog-title="{{ $verificationModalTitle }}"
                data-code-dialog-label="{{ $verificationModalInputLabel }}"
                data-code-dialog-placeholder="{{ $verificationModalPlaceholder }}"
                data-code-dialog-confirm="{{ $verificationModalConfirm }}"
                data-code-dialog-cancel="{{ $verificationModalCancel }}"
                data-code-dialog-digits="{{ $verificationModalDigits }}"
                data-code-send-loading="{{ $verificationModalSending }}"
                data-code-send-error="{{ $verificationModalSendError }}"
                data-code-unexpected-error="{{ $verificationModalUnexpected }}"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="password_verification_code" value="{{ old('password_verification_code') }}" data-verification-code-input>

                <div class="admin-profile-form__grid admin-profile-form__grid--security">
                    <div class="admin-profile-field">
                        <label for="current_password" class="form-label">{{ __('profile.current_password') }}</label>
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" autocomplete="current-password" required>
                        @error('current_password')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="admin-profile-field">
                        <label for="password" class="form-label">{{ __('profile.new_password') }}</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" required>
                        @error('password')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="admin-profile-field">
                        <label for="password_confirmation" class="form-label">{{ __('profile.confirm_password') }}</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="admin-profile-recovery">
                    <div class="admin-profile-recovery__icon">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>

                    <div class="admin-profile-recovery__body">
                        <strong>{{ $forgotPasswordTitle }}</strong>
                        <p>{{ $forgotPasswordEmailLabel }}</p>
                        <span>{{ $canUseForgotPassword && $hasForgotPasswordEmail ? $forgotPasswordAvailability : $forgotPasswordDescription }}</span>
                    </div>
                </div>

                <div class="admin-profile-actions admin-profile-actions--split">
                    <button type="submit" class="btn btn-primary admin-profile-button">
                        <i class="fas fa-key me-2"></i>
                        {{ __('profile.change_password') }}
                    </button>

                    @if($canUseForgotPassword && $hasForgotPasswordEmail)
                        <a href="{{ $forgotPasswordUrl }}" class="btn btn-outline-secondary admin-profile-button">
                            <i class="fas fa-unlock-keyhole me-2"></i>
                            {{ $forgotPasswordTitle }}
                        </a>
                    @endif
                </div>
            </form>
        </section>
    </div>
</div>

@push('styles')
<style>
    .admin-profile-page {
        width: min(100%, 1180px);
        margin: 0 auto;
    }

    .admin-profile-shell {
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(320px, 0.82fr);
        gap: 1rem;
        align-items: start;
    }

    .admin-profile-main {
        display: grid;
        gap: 1rem;
    }

    .admin-profile-card {
        position: relative;
        overflow: hidden;
        border: 1px solid var(--content-border);
        border-radius: 28px;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(247, 251, 254, 0.98));
        box-shadow: var(--shadow-soft);
    }

    .admin-profile-card::before {
        content: "";
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at top right, rgba(126, 182, 224, 0.16), transparent 34%),
            radial-gradient(circle at bottom left, rgba(47, 128, 195, 0.06), transparent 28%);
        pointer-events: none;
    }

    .admin-profile-summary,
    .admin-profile-editor,
    .admin-profile-security {
        position: relative;
        z-index: 1;
    }

    .admin-profile-summary {
        display: grid;
        grid-template-columns: 108px minmax(0, 1fr) minmax(280px, 0.86fr);
        gap: 1rem;
        align-items: start;
        padding: 1.2rem;
    }

    .admin-profile-summary__avatar {
        width: 108px;
        height: 108px;
        border-radius: 30px;
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        background: linear-gradient(135deg, rgba(47, 128, 195, 0.18), rgba(126, 182, 224, 0.32));
        color: var(--content-text);
        font-size: 2rem;
        font-weight: 800;
        box-shadow: 0 18px 36px rgba(47, 128, 195, 0.14);
    }

    .admin-profile-summary__avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .admin-profile-summary__avatar-media {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
        overflow: hidden;
        border-radius: inherit;
    }

    .admin-profile-summary__avatar-media > span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 100%;
    }

    .admin-profile-summary__avatar--button {
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .admin-profile-summary__avatar--button:hover {
        transform: translateY(-1px);
        box-shadow: 0 22px 40px rgba(47, 128, 195, 0.18);
    }

    .admin-profile-summary__avatar-badge {
        position: absolute;
        right: 0.45rem;
        bottom: 0.45rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.82);
        color: #fff;
        font-size: 0.8rem;
        box-shadow: 0 8px 16px rgba(15, 23, 42, 0.22);
    }

    .admin-profile-summary__body {
        min-width: 0;
        display: grid;
        gap: 0.55rem;
        align-self: center;
    }

    .admin-profile-summary__uploader {
        align-self: stretch;
        padding-left: 1rem;
        border-left: 1px solid var(--content-border);
    }

    .admin-profile-section__head--tight {
        margin-bottom: 0.75rem;
    }

    .admin-profile-eyebrow {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        padding: 0.36rem 0.75rem;
        border-radius: 999px;
        background: rgba(47, 128, 195, 0.1);
        color: var(--primary);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .admin-profile-summary__body h2 {
        margin: 0;
        color: var(--content-text);
        font-size: clamp(1.65rem, 2vw, 2.35rem);
        line-height: 1.1;
    }

    .admin-profile-summary__body p,
    .admin-profile-section__head p,
    .admin-profile-upload-note span,
    .admin-profile-note span,
    .admin-profile-security-note span,
    .admin-profile-verification-box__copy span,
    .admin-profile-recovery__body span,
    .admin-profile-field__hint {
        margin: 0;
        color: var(--content-muted);
        line-height: 1.6;
    }

    .admin-profile-summary__tags,
    .admin-profile-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    .admin-profile-tag {
        display: inline-flex;
        align-items: center;
        min-height: 38px;
        padding: 0.42rem 0.82rem;
        border-radius: 999px;
        border: 1px solid var(--content-border);
        background: rgba(255, 255, 255, 0.88);
        color: var(--content-text);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .admin-profile-tag--primary {
        border-color: transparent;
        background: linear-gradient(135deg, var(--primary), var(--primary-strong));
        color: #fff;
    }

    .admin-profile-summary__meta {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: var(--content-muted);
        font-size: 0.95rem;
    }

    .admin-profile-summary__meta strong {
        color: var(--content-text);
    }

    .admin-profile-editor {
        padding: 1.15rem;
    }

    .admin-profile-section__head {
        margin-bottom: 0.95rem;
    }

    .admin-profile-section__head h3 {
        margin: 0;
        color: var(--content-text);
        font-size: 1.08rem;
        font-weight: 800;
    }

    .admin-profile-form {
        display: grid;
        gap: 1rem;
    }

    .admin-profile-form--compact {
        gap: 0.9rem;
    }

    .admin-profile-form__grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.85rem;
    }

    .admin-profile-form__grid--security {
        grid-template-columns: 1fr;
    }

    .admin-profile-field--full {
        grid-column: 1 / -1;
    }

    .admin-profile-page .form-label {
        margin-bottom: 0.45rem;
        color: var(--content-text);
        font-weight: 700;
    }

    .admin-profile-page .form-control {
        min-height: 50px;
        border-radius: 16px;
        border-color: var(--content-border);
        background: rgba(255, 255, 255, 0.92);
        color: var(--content-text);
        box-shadow: none;
    }

    .admin-profile-page .form-control:focus {
        border-color: rgba(47, 128, 195, 0.3);
        box-shadow: 0 0 0 0.22rem rgba(47, 128, 195, 0.12);
    }

    .admin-profile-note,
    .admin-profile-upload-note,
    .admin-profile-security-note,
    .admin-profile-verification-box,
    .admin-profile-recovery {
        border: 1px solid var(--content-border);
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.84);
    }

    .admin-profile-note,
    .admin-profile-upload-note,
    .admin-profile-security-note,
    .admin-profile-verification-box {
        padding: 0.95rem 1rem;
    }

    .admin-profile-note {
        display: grid;
        grid-template-columns: 20px minmax(0, 1fr);
        gap: 0.65rem;
        align-items: start;
    }

    .admin-profile-note i,
    .admin-profile-upload-note i {
        color: var(--primary);
        margin-top: 0.18rem;
    }

    .admin-profile-upload-note {
        display: grid;
        grid-template-columns: 18px minmax(0, 1fr);
        gap: 0.65rem;
        align-items: start;
    }

    .admin-profile-verification-box__copy {
        display: grid;
        gap: 0.42rem;
    }

    .admin-profile-verification-box__copy strong,
    .admin-profile-security-note strong,
    .admin-profile-recovery__body strong {
        color: var(--content-text);
    }

    .admin-profile-verification-box__hint {
        font-size: 0.92rem;
    }
    .admin-profile-recovery {
        display: grid;
        grid-template-columns: 52px minmax(0, 1fr);
        gap: 0.9rem;
        padding: 0.95rem 1rem;
    }

    .admin-profile-recovery__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 16px;
        background: rgba(47, 128, 195, 0.1);
        color: var(--primary);
        font-size: 1.08rem;
    }

    .admin-profile-recovery__body p {
        margin: 0.24rem 0 0.28rem;
        color: var(--content-text);
        font-weight: 700;
        line-height: 1.45;
        word-break: break-word;
    }

    .admin-profile-button {
        min-height: 46px;
        min-width: 11.5rem;
        padding-inline: 1rem;
        border-radius: 14px;
        font-weight: 700;
    }

    .admin-profile-button--compact {
        min-height: 42px;
    }

    .admin-profile-security {
        padding: 1.15rem;
        display: grid;
        gap: 1rem;
    }

    .admin-profile-actions--split {
        justify-content: flex-start;
        gap: 0.75rem;
    }

    .admin-profile-page .profile-file-picker__input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    html[data-theme='dark'] .admin-profile-card,
    html[data-theme='dark'] .admin-profile-note,
    html[data-theme='dark'] .admin-profile-upload-note,
    html[data-theme='dark'] .admin-profile-security-note,
    html[data-theme='dark'] .admin-profile-verification-box,
    html[data-theme='dark'] .admin-profile-recovery,
    html[data-theme='dark'] .admin-profile-page .form-control,
    html[data-theme='dark'] .admin-profile-tag {
        background: rgba(12, 24, 37, 0.9);
    }

    @media (max-width: 1199px) {
        .admin-profile-shell {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 991px) {
        .admin-profile-summary {
            grid-template-columns: 92px minmax(0, 1fr);
        }

        .admin-profile-summary__body {
            grid-column: 1 / -1;
        }

        .admin-profile-summary__uploader {
            grid-column: 2;
            grid-row: 1;
            padding-left: 0;
            border-left: 0;
            align-self: start;
        }

        .admin-profile-form__grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .admin-profile-summary {
            grid-template-columns: 72px minmax(0, 1fr);
            gap: 0.8rem;
            padding: 0.9rem;
        }

        .admin-profile-summary__avatar {
            width: 72px;
            height: 72px;
            border-radius: 20px;
        }

        .admin-profile-summary__avatar-badge {
            width: 24px;
            height: 24px;
            right: 0.28rem;
            bottom: 0.28rem;
            font-size: 0.72rem;
        }

        .admin-profile-summary__body h2 {
            font-size: 1.5rem;
        }

        .admin-profile-summary__body {
            gap: 0.42rem;
        }

        .admin-profile-summary__body p {
            font-size: 0.92rem;
            line-height: 1.45;
        }

        .admin-profile-summary__tags {
            gap: 0.45rem;
        }

        .admin-profile-tag {
            min-height: 32px;
            padding: 0.32rem 0.65rem;
            font-size: 0.76rem;
        }

        .admin-profile-summary__meta {
            font-size: 0.88rem;
        }

        .admin-profile-summary__uploader {
            gap: 0.5rem;
        }

        .admin-profile-summary__uploader .admin-profile-section__head--tight {
            margin-bottom: 0.35rem;
        }

        .admin-profile-summary__uploader .admin-profile-section__head--tight h3 {
            font-size: 0.95rem;
        }

        .admin-profile-summary__uploader .admin-profile-section__head--tight p {
            display: none;
        }

        .admin-profile-summary__uploader .admin-profile-upload-note {
            padding: 0.58rem 0.7rem;
            gap: 0.42rem;
            font-size: 0.76rem;
        }

        .admin-profile-summary__uploader .admin-profile-upload-note i {
            margin-top: 0.05rem;
        }

        .admin-profile-button--compact {
            min-height: 38px;
            font-size: 0.9rem;
        }

        .admin-profile-security,
        .admin-profile-editor {
            padding: 1rem;
        }

        .admin-profile-actions,
        .admin-profile-actions--split {
            display: grid;
        }

        .admin-profile-button {
            width: 100%;
            min-width: 0;
        }
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/avatar-upload-optimizer.js') }}?v=1"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var avatarInput = document.getElementById('avatar');
        var avatarPreview = document.querySelector('[data-avatar-preview-media]');
        var avatarPreviewAlt = @json($displayName);
        var objectPreviewUrl = null;

        if (avatarInput) {
            avatarInput.addEventListener('change', function () {
                var hasFile = avatarInput.files && avatarInput.files.length > 0;

                if (!avatarPreview) {
                    return;
                }

                if (objectPreviewUrl) {
                    URL.revokeObjectURL(objectPreviewUrl);
                    objectPreviewUrl = null;
                }

                if (!hasFile) {
                    return;
                }

                objectPreviewUrl = URL.createObjectURL(avatarInput.files[0]);
                avatarPreview.innerHTML = '';
                var previewImage = document.createElement('img');
                previewImage.src = objectPreviewUrl;
                previewImage.alt = avatarPreviewAlt;
                avatarPreview.appendChild(previewImage);
            });
        }

        if (typeof window.Swal === 'undefined') {
            return;
        }

        var resolveErrorMessage = function (payload, fallback) {
            if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                return payload.message;
            }

            if (payload && payload.errors && typeof payload.errors === 'object') {
                for (var fieldName in payload.errors) {
                    if (!Object.prototype.hasOwnProperty.call(payload.errors, fieldName)) {
                        continue;
                    }

                    var fieldErrors = payload.errors[fieldName];
                    if (Array.isArray(fieldErrors) && fieldErrors.length > 0 && typeof fieldErrors[0] === 'string') {
                        return fieldErrors[0];
                    }
                }
            }

            return fallback;
        };

        var attachEmailVerificationFlow = function (form) {
            if (!form) {
                return;
            }

            var tokenInput = form.querySelector('input[name="_token"]');
            var verificationCodeInput = form.querySelector('[data-verification-code-input]');
            var submitButton = form.querySelector('button[type="submit"]');
            var submitButtonHtml = submitButton ? submitButton.innerHTML : '';
            var allowNativeSubmit = false;

            if (!tokenInput || !verificationCodeInput || !submitButton) {
                return;
            }

            var setSubmitState = function (isLoading) {
                submitButton.disabled = isLoading;
                submitButton.innerHTML = isLoading
                    ? '<i class="fas fa-spinner fa-spin me-2"></i>' + form.dataset.codeSendLoading
                    : submitButtonHtml;
            };

            form.addEventListener('submit', async function (event) {
                if (allowNativeSubmit) {
                    return;
                }

                event.preventDefault();
                verificationCodeInput.value = '';
                setSubmitState(true);

                var payload = new URLSearchParams();
                payload.append('_token', tokenInput.value);

                new FormData(form).forEach(function (value, key) {
                    if (key === verificationCodeInput.name || key === '_token' || key === '_method' || value instanceof File) {
                        return;
                    }

                    payload.append(key, value);
                });

                try {
                    var response = await fetch(form.dataset.sendCodeUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: payload.toString()
                    });

                    var responsePayload = {};

                    try {
                        responsePayload = await response.json();
                    } catch (error) {
                        responsePayload = {};
                    }

                    if (!response.ok) {
                        await Swal.fire({
                            icon: 'error',
                            title: form.dataset.codeDialogTitle,
                            text: resolveErrorMessage(responsePayload, form.dataset.codeSendError),
                            confirmButtonText: 'OK'
                        });

                        return;
                    }

                    var verificationPrompt = await Swal.fire({
                        icon: 'info',
                        title: form.dataset.codeDialogTitle,
                        text: responsePayload.message || form.dataset.codeDialogLabel,
                        input: 'text',
                        inputLabel: form.dataset.codeDialogLabel,
                        inputPlaceholder: form.dataset.codeDialogPlaceholder,
                        inputAttributes: {
                            inputmode: 'numeric',
                            maxlength: 6,
                            autocomplete: 'one-time-code'
                        },
                        showCancelButton: true,
                        confirmButtonText: form.dataset.codeDialogConfirm,
                        cancelButtonText: form.dataset.codeDialogCancel,
                        inputValidator: function (value) {
                            return /^\d{6}$/.test((value || '').trim()) ? undefined : form.dataset.codeDialogDigits;
                        }
                    });

                    if (!verificationPrompt.isConfirmed) {
                        return;
                    }

                    verificationCodeInput.value = verificationPrompt.value.trim();
                    allowNativeSubmit = true;
                    form.submit();
                } catch (error) {
                    await Swal.fire({
                        icon: 'error',
                        title: form.dataset.codeDialogTitle,
                        text: form.dataset.codeUnexpectedError,
                        confirmButtonText: 'OK'
                    });
                } finally {
                    if (!allowNativeSubmit) {
                        setSubmitState(false);
                    }
                }
            });
        };

        attachEmailVerificationFlow(document.querySelector('[data-email-verification-form]'));
        attachEmailVerificationFlow(document.querySelector('[data-password-verification-form]'));
    });
</script>
@endpush
