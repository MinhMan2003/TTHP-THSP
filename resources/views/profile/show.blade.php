@php
    $usesAdminLayout = $authUser?->canAccessAdminPanel() ?? false;
    $profileLayout = $usesAdminLayout ? 'admin.layout' : 'layouts.app';
@endphp

@extends($profileLayout)

@section('title', __('profile.page_title'))
@section('page-title', __('profile.page_title'))
@section('page-description', __('profile.summary_eyebrow'))

@php
    $isPortalStudentSession = !$authUser && $portalStudent;
    $displayName = $authUser?->name ?: $portalStudent?->fullname ?: __('profile.default_account');
    $student = $student ?? ($authUser?->student ?: $portalStudent);
    $todayLabel = ucfirst(now()->locale(app()->getLocale())->translatedFormat('d/m/Y'));
    $defaultText = __('profile.default_text');
    $avatarUrl = $authUser?->avatar_url ?: $portalStudent?->avatar_url;
    $avatarInitials = $authUser?->avatar_initials ?: $portalStudent?->avatar_initials ?: 'HS';
    $roleLabel = $isPortalStudentSession
        ? __('profile.roles.student')
        : match ($authUser?->role) {
            \App\Models\User::ROLE_ADMIN => __('profile.roles.admin'),
            \App\Models\User::ROLE_ACCOUNTANT => __('profile.roles.accountant'),
            \App\Models\User::ROLE_PARENT => __('profile.roles.parent'),
            \App\Models\User::ROLE_STUDENT => __('profile.roles.student'),
            default => __('profile.roles.user'),
        };
    $identifierLabel = $student ? __('profile.labels.student_code') : __('profile.labels.account');
    $identifierValue = $student?->student_code ?: ($authUser?->email ?? $defaultText);
    $statusLabel = $student
        ? match ($student->enrollment_status) {
            'on_leave' => __('profile.enrollment_statuses.on_leave'),
            'graduated' => __('profile.enrollment_statuses.graduated'),
            'dropped_out' => __('profile.enrollment_statuses.dropped_out'),
            default => __('profile.enrollment_statuses.studying'),
        }
        : ($authUser?->canAccessAdminPanel() ? __('profile.statuses.active') : __('profile.statuses.ready'));
    $genderLabel = match (mb_strtolower(trim((string) ($student?->gender ?? '')))) {
        'male', 'nam', 'm' => __('profile.genders.male'),
        'female', 'nữ', 'nu', 'f' => __('profile.genders.female'),
        'other', 'khác', 'khac' => __('profile.genders.other'),
        default => $student?->gender ?: $defaultText,
    };
    $schoolLevelLabel = $student
        ? match ($student->school_level) {
            'mam_non' => __('profile.school_levels.mam_non'),
            'tieu_hoc' => __('profile.school_levels.tieu_hoc'),
            'thcs' => __('profile.school_levels.thcs'),
            'thpt' => __('profile.school_levels.thpt'),
            default => $defaultText,
        }
        : $defaultText;
    $tuitionPolicyLabel = $student
        ? match ($student->tuition_policy) {
            'discount' => __('profile.tuition.discount'),
            'scholarship' => __('profile.tuition.scholarship'),
            'exempt' => __('profile.tuition.exempt'),
            default => __('profile.tuition.standard'),
        }
        : __('profile.tuition.standard');
    $localizedTuitionCategory = $student && filled($student->tuition_exemption_category)
        ? match (\Illuminate\Support\Str::of($student->tuition_exemption_category)->ascii()->lower()->squish()->value()) {
            'ho can ngheo', 'can ngheo' => __('profile.tuition.categories.near_poor_household'),
            'ho ngheo', 'ngheo' => __('profile.tuition.categories.poor_household'),
            'khuyen hoc' => __('profile.tuition.categories.merit_scholarship'),
            'con thuong binh' => __('profile.tuition.categories.child_of_war_invalid'),
            default => trim((string) $student->tuition_exemption_category),
        }
        : $defaultText;
    $localizedTuitionPolicyNote = (function () use ($student, $defaultText) {
        if (!$student || !filled($student->tuition_policy_note)) {
            return $defaultText;
        }

        $note = trim((string) $student->tuition_policy_note);
        $normalized = trim(\Illuminate\Support\Str::of($note)->ascii()->lower()->squish()->value(), '. ');

        if (preg_match('/^ap dung muc thu hoc phi tieu chuan cua nam hoc ([0-9]{4}-[0-9]{4})$/', $normalized, $matches) === 1) {
            return __('profile.tuition.notes.standard_for_year', ['year' => $matches[1]]);
        }

        return match ($normalized) {
            'giam hoc phi theo dien ho tro an sinh xa hoi cua dia phuong' => __('profile.tuition.notes.discount_social_support'),
            'hoc bong khuyen hoc danh cho hoc sinh co ket qua ren luyen tot' => __('profile.tuition.notes.scholarship_merit'),
            'mien 100% hoc phi theo ho so ho tro da duoc nha truong xac nhan' => __('profile.tuition.notes.exempt_verified'),
            default => $note,
        };
    })();
    $formatDiscountPercent = function ($value) use ($defaultText) {
        $amount = (float) ($value ?? 0);

        if ($amount <= 0) {
            return $defaultText;
        }

        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.') . '%';
    };
    $formatMoney = function ($value) use ($defaultText) {
        $amount = (float) ($value ?? 0);

        if ($amount <= 0) {
            return $defaultText;
        }

        return number_format($amount, 0, ',', '.') . __('profile.tuition.currency_suffix');
    };
    $buildTuitionPolicySummary = function () use ($student, $defaultText, $formatMoney, $localizedTuitionCategory) {
        if (!$student) {
            return __('profile.tuition.standard_summary');
        }

        $prefix = match ($student->tuition_policy) {
            'discount' => __('profile.tuition.discount_summary'),
            'scholarship' => __('profile.tuition.scholarship_summary'),
            'exempt' => __('profile.tuition.exempt_summary'),
            default => __('profile.tuition.standard_summary'),
        };

        if (!in_array($student->tuition_policy, ['discount', 'scholarship', 'exempt'], true)) {
            return $prefix;
        }

        $parts = [];

        if (filled($student->tuition_exemption_category)) {
            $parts[] = __('profile.tuition.category_prefix') . ' ' . $localizedTuitionCategory;
        }

        if ((float) ($student->tuition_discount_percent ?? 0) > 0) {
            $parts[] = __('profile.tuition.percent_prefix') . ' ' . rtrim(rtrim(number_format((float) $student->tuition_discount_percent, 2, '.', ''), '0'), '.') . '%';
        }

        if ((float) ($student->tuition_discount_amount ?? 0) > 0) {
            $parts[] = __('profile.tuition.amount_prefix') . ' ' . $formatMoney($student->tuition_discount_amount);
        }

        if (empty($parts)) {
            return rtrim($prefix, '.') . '.';
        }

        return rtrim($prefix, '.') . ' (' . implode(', ', $parts) . ').';
    };
    $tuitionPolicySummary = $buildTuitionPolicySummary();
    $primaryEmail = $authUser?->email ?: ($student?->email ?: $defaultText);
    $recoveryEmail = $authUser?->recovery_email;
    $isStaffUser = $authUser?->canAccessAdminPanel() ?? false;
    $isParentUser = $authUser?->isParent() ?? false;
    $isStudentUser = $isPortalStudentSession || ($authUser?->isStudent() ?? false);
    $portalRecoveryEmail = $student?->email ?: ($student?->parent_email ?: null);
    $canUseForgotPassword = $isStaffUser || $isParentUser || $isStudentUser;
    $hasForgotPasswordEmail = $isStaffUser
        ? filled($recoveryEmail ?: ($authUser?->email))
        : ($isParentUser ? filled($authUser?->email) : filled($portalRecoveryEmail));
    $forgotPasswordUrl = $isStaffUser
        ? route('password.request', ['source' => 'staff'])
        : route('password.request', ['source' => 'portal']);
    $forgotPasswordTitle = $isStaffUser
        ? __('profile.forgot_password.staff_title')
        : __('profile.forgot_password.portal_title');
    $forgotPasswordDescription = $isStaffUser
        ? __('profile.forgot_password.staff_description')
        : ($isStudentUser
            ? __('profile.forgot_password.student_description')
            : __('profile.forgot_password.parent_description'));
    $forgotPasswordEmailLabel = $isStaffUser
        ? ($recoveryEmail ?: ($authUser?->email ?: $defaultText))
        : ($isParentUser ? ($authUser?->email ?: $defaultText) : ($portalRecoveryEmail ?: ($authUser?->email ?: $defaultText)));
    $forgotPasswordAvailability = $hasForgotPasswordEmail
        ? __('profile.forgot_password.availability')
        : __('profile.forgot_password.unavailable');

    $profileSections = collect();

    if ($student) {
        $profileSections->push([
            'title' => __('profile.sections.student_profile'),
            'rows' => collect([
                ['label' => __('profile.fields.birthdate'), 'value' => $student->birthdate?->format('d/m/Y') ?? $defaultText],
                ['label' => __('profile.fields.gender'), 'value' => $genderLabel],
                ['label' => __('profile.fields.grade'), 'value' => $student->grade ?? $defaultText],
                ['label' => __('profile.fields.school_level'), 'value' => $schoolLevelLabel],
                ['label' => __('profile.fields.cohort'), 'value' => $student->cohort ?? $defaultText],
                ['label' => __('profile.fields.enrollment_status'), 'value' => $statusLabel],
            ]),
        ]);

        $profileSections->push([
            'title' => __('profile.sections.contact_family'),
            'rows' => collect([
                ['label' => __('profile.fields.parent_name'), 'value' => $student->parent_name ?? $defaultText],
                ['label' => __('profile.fields.student_phone'), 'value' => $student->phone ?? $defaultText],
                ['label' => __('profile.fields.parent_phone'), 'value' => $student->parent_phone ?? $defaultText],
                ['label' => __('profile.fields.parent_email'), 'value' => $student->parent_email ?? $defaultText],
                ['label' => __('profile.fields.address'), 'value' => $student->address ?? $defaultText],
            ]),
        ]);

        $profileSections->push([
            'title' => __('profile.sections.tuition_policy'),
            'rows' => collect([
                ['label' => __('profile.fields.tuition_policy'), 'value' => $tuitionPolicyLabel],
                ['label' => __('profile.fields.exemption_category'), 'value' => $localizedTuitionCategory],
                ['label' => __('profile.fields.discount_rate'), 'value' => $formatDiscountPercent($student->tuition_discount_percent)],
                ['label' => __('profile.fields.direct_discount'), 'value' => $formatMoney($student->tuition_discount_amount)],
                ['label' => __('profile.fields.policy_summary'), 'value' => $tuitionPolicySummary],
                ['label' => __('profile.fields.note'), 'value' => $localizedTuitionPolicyNote],
            ]),
        ]);
    }

    $profileSections = $profileSections
        ->filter(fn ($section) => $section['rows']->isNotEmpty())
        ->values();
    $profileHasDetails = $profileSections->isNotEmpty();
    $profileQuickActions = collect([
        [
            'title' => __('home.quick_cards.0.button'),
            'description' => __('home.quick_cards.0.text'),
            'url' => route('tuition.lookup'),
            'icon' => 'fa-magnifying-glass-dollar',
        ],
        [
            'title' => __('home.quick_cards.1.button'),
            'description' => __('home.quick_cards.1.text'),
            'url' => route('tuition.payment'),
            'icon' => 'fa-credit-card',
        ],
        [
            'title' => __('home.quick_cards.2.button'),
            'description' => __('home.quick_cards.2.text'),
            'url' => route('tuition.history'),
            'icon' => 'fa-clock-rotate-left',
        ],
        [
            'title' => __('profile.password_title'),
            'description' => __('profile.password_subtitle'),
            'url' => '#password',
            'icon' => 'fa-key',
        ],
    ]);
@endphp

@section('content')
@if($usesAdminLayout)
    @include('profile.partials.admin-profile')
@else
<div class="page-wrap profile-page">
    <section class="surface-card profile-summary">
        <div class="profile-summary__top">
            <div class="profile-summary__main">
                <div class="profile-summary__header">
                    <div class="profile-summary__identity">
                        <div class="avatar-badge profile-summary__avatar" data-profile-avatar-preview>
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" width="84" height="84" decoding="async">
                            @else
                                {{ $avatarInitials }}
                            @endif
                        </div>

                        <div class="profile-summary__copy">
                            <span class="eyebrow">{{ __('profile.summary_eyebrow') }}</span>
                            <h1>{{ $displayName }}</h1>
                            <p>
                                <span>{{ $roleLabel }}</span>
                                @if(filled($student?->class_name))
                                    <span class="profile-summary__dot" aria-hidden="true">&middot;</span>
                                    <span>{{ $student->class_name }}</span>
                                @endif
                                @if($student)
                                    <span class="profile-summary__dot" aria-hidden="true">&middot;</span>
                                    <span>{{ $statusLabel }}</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="profile-summary__date">
                        <span>{{ __('profile.summary_update_label') }}</span>
                        <strong>{{ $todayLabel }}</strong>
                    </div>
                </div>

                <div class="profile-summary__meta">
                    <div class="profile-pill">
                        <span>{{ $identifierLabel }}</span>
                        <strong>{{ $identifierValue }}</strong>
                    </div>
                    <div class="profile-pill profile-pill--wide">
                        <span>{{ __('profile.email') }}</span>
                        <strong title="{{ $primaryEmail }}">{{ $primaryEmail }}</strong>
                    </div>
                    <div class="profile-pill">
                        <span>{{ __('profile.status') }}</span>
                        <strong>{{ $statusLabel }}</strong>
                    </div>
                    <div class="profile-pill profile-pill--wide">
                        <span>{{ __('profile.recovery_email') }}</span>
                        <strong title="{{ $forgotPasswordEmailLabel }}">{{ $forgotPasswordEmailLabel }}</strong>
                    </div>
                </div>
            </div>

            <div class="profile-summary__avatar-card">
                <div class="section-head">
                    <div>
                        <h2 class="section-title fs-4">{{ __('profile.avatar_title') }}</h2>
                        <p class="text-muted mb-0">{{ __('profile.avatar_subtitle') }}</p>
                    </div>
                </div>

                <p class="text-muted mb-0">{{ $isPortalStudentSession ? __('profile.avatar_student_hint') : __('profile.avatar_account_hint') }}</p>

                <form
                    method="POST"
                    action="{{ route('profile.avatar.update') }}"
                    enctype="multipart/form-data"
                    class="d-grid gap-3"
                    novalidate
                    data-avatar-upload-form
                    data-avatar-preview-selector="[data-profile-avatar-preview]"
                    data-avatar-max-dimension="640"
                    data-avatar-target-bytes="225280"
                    data-avatar-quality="0.82"
                    data-avatar-processing-text="{{ app()->getLocale() === 'en' ? 'Optimizing image...' : 'Đang tối ưu ảnh...' }}"
                    data-avatar-optimized-suffix="{{ app()->getLocale() === 'en' ? '(optimized)' : '(đã tối ưu)' }}"
                >
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="avatar" class="form-label">{{ __('profile.choose_new_image') }}</label>
                        <div class="profile-file-picker @error('avatar') is-invalid @enderror" data-file-picker>
                            <input type="file" id="avatar" name="avatar" accept="image/*" class="profile-file-picker__input" aria-describedby="avatar-help avatar-file-name">
                            <label for="avatar" class="profile-file-picker__button">{{ __('profile.file_picker.choose') }}</label>
                            <span class="profile-file-picker__name" id="avatar-file-name" aria-live="polite">{{ __('profile.file_picker.empty') }}</span>
                        </div>
                        <div class="text-muted small mt-2" id="avatar-help">{{ __('profile.avatar_support') }}</div>
                        @error('avatar')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary-custom">
                        <i class="fas fa-image"></i>
                        {{ __('profile.update_avatar') }}
                    </button>
                </form>
            </div>
        </div>
    </section>
    @include('tuition.partials.parent-student-switcher', [
        'portalParentStudents' => $parentStudents ?? collect(),
        'portalParentActiveStudent' => $student ?? null,
    ])

    <section class="surface-card profile-quick-panel" aria-label="{{ __('profile.page_title') }}">
        <div class="profile-quick-grid">
            @foreach($profileQuickActions as $action)
                <a href="{{ $action['url'] }}" class="profile-quick-action">
                    <span class="profile-quick-action__icon" aria-hidden="true">
                        <i class="fas {{ $action['icon'] }}"></i>
                    </span>
                    <span class="profile-quick-action__body">
                        <strong>{{ $action['title'] }}</strong>
                        <span>{{ $action['description'] }}</span>
                    </span>
                    <span class="profile-quick-action__arrow" aria-hidden="true">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="profile-layout {{ $profileHasDetails ? '' : 'profile-layout--single' }}">
        @if($profileHasDetails)
        <div class="profile-stack">
            <section class="surface-card">
                <div class="section-head mb-3">
                    <div>
                        <h2 class="section-title fs-4">{{ __('profile.details_title') }}</h2>
                        <p class="text-muted mb-0">{{ __('profile.details_subtitle') }}</p>
                    </div>
                </div>

                <div class="profile-groups">
                    @foreach($profileSections as $section)
                        <section class="profile-group">
                            <h3>{{ $section['title'] }}</h3>
                            <div class="profile-group__table">
                                <div class="profile-grid">
                                    @foreach($section['rows'] as $row)
                                        <article class="profile-item">
                                            <span>{{ $row['label'] }}</span>
                                            <strong>{{ $row['value'] }}</strong>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endforeach
                </div>
            </section>
        </div>
        @endif

        <div class="profile-stack">
            <article class="surface-card" id="password">
                <div class="section-head mb-3">
                    <div>
                        <h2 class="section-title fs-4">{{ __('profile.password_title') }}</h2>
                        <p class="text-muted mb-0">{{ __('profile.password_subtitle') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.password.update') }}" class="d-grid gap-3" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="form-label">{{ __('profile.current_password') }}</label>
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" autocomplete="current-password" required>
                        @error('current_password')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">{{ __('profile.new_password') }}</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" required>
                            @error('password')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">{{ __('profile.confirm_password') }}</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                        </div>
                    </div>

                    <div class="profile-note">
                        <strong>{{ __('profile.direct_change_title') }}</strong>
                        @if($canUseForgotPassword && $hasForgotPasswordEmail)
                            <span>{{ __('profile.direct_change_available') }}</span>
                        @elseif($isStudentUser)
                            <span>{{ __('profile.direct_change_student_unavailable') }}</span>
                        @else
                            <span>{{ __('profile.direct_change_general_unavailable') }}</span>
                        @endif
                    </div>

                    <div class="profile-forgot-card profile-forgot-card--compact">
                        <div class="profile-forgot-card__icon">
                            <i class="fas fa-envelope-open-text"></i>
                        </div>

                        <div class="profile-forgot-card__body">
                            <strong>{{ $forgotPasswordTitle }}</strong>
                            <p>{{ $forgotPasswordEmailLabel }}</p>
                            <span>{{ $canUseForgotPassword && $hasForgotPasswordEmail ? $forgotPasswordAvailability : $forgotPasswordDescription }}</span>
                        </div>
                    </div>

                    <div class="actions-row">
                        <button type="submit" class="btn-primary-custom">
                            <i class="fas fa-key"></i>
                            {{ __('profile.change_password') }}
                        </button>

                        @if($canUseForgotPassword && $hasForgotPasswordEmail)
                            <a href="{{ $forgotPasswordUrl }}" class="btn-outline-custom">
                                <i class="fas fa-unlock-keyhole"></i>
                                {{ $forgotPasswordTitle }}
                            </a>
                        @elseif($isStudentUser || $isParentUser)
                            <a href="{{ route('contact') }}" class="btn-outline-custom">
                                <i class="fas fa-headset"></i>
                                {{ __('profile.support_contact') }}
                            </a>
                        @endif
                    </div>
                </form>
            </article>
        </div>
    </div>
</div>
@endif
@endsection

@push('styles')
<style>
    .profile-page {
        display: grid;
        gap: 1.1rem;
        width: min(100%, 1160px);
        margin: 0 auto;
    }

    .profile-layout,
    .profile-stack {
        display: grid;
        gap: 1rem;
    }

    .profile-layout {
        grid-template-columns: minmax(0, 1.08fr) minmax(320px, 0.92fr);
        align-items: start;
    }

    .profile-layout--single {
        grid-template-columns: minmax(0, 1fr);
    }

    .profile-summary {
        display: grid;
        gap: 0;
    }

    .profile-summary__top {
        display: grid;
        grid-template-columns: minmax(0, 1.18fr) minmax(300px, 0.82fr);
        gap: 1rem;
        align-items: stretch;
    }

    .profile-summary__main {
        display: grid;
        gap: 1rem;
        min-width: 0;
    }

    .profile-summary__header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.85rem;
    }

    .profile-summary__identity {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
    }

    .profile-summary__avatar {
        width: 84px;
        height: 84px;
        border-radius: 24px;
        font-size: 1.4rem;
    }

    .profile-summary__copy {
        min-width: 0;
    }

    .profile-summary__copy h1 {
        margin: 0.55rem 0 0.3rem;
        font-size: clamp(1.7rem, 2.8vw, 2.25rem);
        line-height: 1.1;
        color: var(--content-text);
    }

    .profile-summary__copy p {
        margin: 0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.3rem;
        max-width: 54ch;
        color: var(--content-muted);
        line-height: 1.55;
    }

    .profile-summary__dot {
        color: rgba(47, 128, 195, 0.5);
        font-weight: 800;
    }

    .profile-summary__meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.7rem;
    }

    .profile-quick-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .profile-quick-action {
        position: relative;
        overflow: hidden;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 0.75rem;
        align-items: center;
        min-height: 100%;
        padding: 0.9rem 0.95rem;
        border-radius: 18px;
        border: 1px solid var(--content-border);
        background:
            radial-gradient(circle at top right, rgba(126, 182, 224, 0.16), transparent 34%),
            linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(244, 249, 253, 0.98) 100%);
        box-shadow: 0 16px 34px rgba(41, 74, 104, 0.08);
        text-decoration: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .profile-quick-action:hover {
        transform: translateY(-2px);
        border-color: rgba(47, 128, 195, 0.18);
        box-shadow: 0 22px 42px rgba(41, 74, 104, 0.12);
    }

    .profile-quick-action__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(47, 128, 195, 0.14), rgba(47, 128, 195, 0.06));
        color: var(--primary);
        font-size: 1rem;
        box-shadow: 0 14px 28px rgba(47, 128, 195, 0.12);
    }

    .profile-quick-action__body {
        display: grid;
        gap: 0.2rem;
        min-width: 0;
    }

    .profile-quick-action__body strong {
        color: var(--content-text);
        font-size: 0.96rem;
        line-height: 1.35;
    }

    .profile-quick-action__body span {
        color: var(--content-muted);
        font-size: 0.84rem;
        line-height: 1.55;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .profile-quick-action__arrow {
        color: var(--primary);
        font-size: 0.92rem;
    }

    .profile-summary__avatar-card {
        display: grid;
        align-content: start;
        gap: 0.8rem;
        min-width: 0;
        padding: 1rem;
        border: 1px solid var(--content-border);
        border-radius: 20px;
        background:
            radial-gradient(circle at top right, rgba(126, 182, 224, 0.14), transparent 40%),
            linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, rgba(245, 250, 254, 0.96) 100%);
    }

    .profile-file-picker {
        position: relative;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        align-items: center;
        gap: 0.75rem;
        padding: 0.72rem 0.78rem;
        border: 1px solid var(--content-border);
        border-radius: 16px;
        background: var(--content-surface);
    }

    .profile-file-picker.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.08);
    }

    .profile-file-picker__input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .profile-file-picker__button {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        padding: 0.62rem 0.9rem;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-color-dark) 100%);
        color: #fff;
        font-weight: 800;
        text-decoration: none;
        pointer-events: none;
        white-space: nowrap;
    }

    .profile-file-picker__name {
        position: relative;
        z-index: 1;
        min-width: 0;
        color: var(--content-muted);
        font-weight: 600;
        pointer-events: none;
        word-break: break-word;
    }

    .profile-file-picker:focus-within {
        border-color: rgba(47, 128, 195, 0.32);
        box-shadow: 0 0 0 0.22rem rgba(47, 128, 195, 0.12);
    }

    .profile-pill,
    .profile-summary__date,
    .profile-note,
    .profile-item {
        border: 1px solid var(--content-border);
        background:
            linear-gradient(180deg, rgba(126, 182, 224, 0.12) 0%, rgba(47, 128, 195, 0.04) 100%),
            var(--content-surface);
    }

    .profile-pill {
        padding: 0.75rem 0.9rem;
        border-radius: 16px;
        min-width: 0;
    }

    .profile-pill--wide {
        grid-column: span 2;
    }

    .profile-pill span {
        display: block;
        color: var(--content-muted);
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .profile-pill strong {
        display: block;
        margin-top: 0.24rem;
        color: var(--content-text);
        font-size: 0.94rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .profile-summary__date {
        min-width: 148px;
        padding: 0.8rem 0.95rem;
        border-radius: 18px;
        text-align: right;
    }

    .profile-summary__date span,
    .profile-fact small,
    .profile-detail-item small {
        display: block;
        color: var(--content-muted);
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .profile-summary__date strong,
    .profile-fact strong,
    .profile-detail-item strong {
        display: block;
        margin-top: 0.25rem;
        color: var(--content-text);
        line-height: 1.4;
    }

    .profile-groups {
        display: grid;
        gap: 0.9rem;
    }

    .profile-group {
        display: grid;
        gap: 0.65rem;
    }

    .profile-group h3 {
        margin: 0;
        font-size: 0.94rem;
        font-weight: 800;
        color: var(--content-text);
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .profile-group__table {
        min-width: 0;
    }

    .profile-item {
        display: grid;
        gap: 0.28rem;
        padding: 0.85rem 0.95rem;
        border-radius: 16px;
    }

    .profile-item span {
        color: var(--content-muted);
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .profile-item strong {
        color: var(--content-text);
        font-weight: 600;
        line-height: 1.55;
        word-break: break-word;
    }

    .profile-forgot-card {
        border: 1px solid var(--content-border);
        background:
            radial-gradient(circle at top right, rgba(126, 182, 224, 0.16), transparent 42%),
            linear-gradient(180deg, var(--content-surface) 0%, var(--content-bg) 100%);
    }

    .profile-note {
        display: grid;
        gap: 0.35rem;
        padding: 0.9rem 1rem;
        border-radius: 18px;
    }

    .profile-note strong {
        color: var(--content-text);
    }

    .profile-note span {
        color: var(--content-muted);
        line-height: 1.65;
    }

    .profile-forgot-card--compact {
        padding: 0.85rem 0.95rem;
        border-radius: 18px;
    }

    .profile-forgot-card {
        display: grid;
        grid-template-columns: 64px minmax(0, 1fr);
        gap: 1rem;
        align-items: start;
        padding: 1rem;
        border-radius: 20px;
    }

    .profile-forgot-card__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 64px;
        height: 64px;
        border-radius: 18px;
        background: var(--content-surface);
        border: 1px solid var(--content-border);
        color: var(--primary);
        font-size: 1.35rem;
        box-shadow: 0 14px 28px rgba(47, 128, 195, 0.12);
    }

    .profile-forgot-card__body {
        display: grid;
        gap: 0.35rem;
    }

    .profile-forgot-card__body strong {
        color: var(--content-text);
        font-size: 1rem;
    }

    .profile-forgot-card__body p {
        margin: 0;
        color: var(--content-text);
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.45;
        word-break: break-word;
    }

    .profile-forgot-card__body span {
        color: var(--content-muted);
        line-height: 1.65;
    }

    html[data-theme='dark'] .profile-quick-action {
        background:
            radial-gradient(circle at top right, rgba(106, 176, 234, 0.14), transparent 32%),
            linear-gradient(180deg, rgba(17, 30, 44, 0.98) 0%, rgba(12, 22, 34, 0.98) 100%);
        border-color: rgba(123, 164, 198, 0.16);
        box-shadow: 0 20px 40px rgba(1, 7, 13, 0.28);
    }

    html[data-theme='dark'] .profile-quick-action:hover {
        border-color: rgba(123, 164, 198, 0.22);
        box-shadow: 0 24px 46px rgba(1, 7, 13, 0.34);
    }

    html[data-theme='dark'] .profile-quick-action__icon {
        background: linear-gradient(145deg, rgba(106, 176, 234, 0.22), rgba(47, 128, 195, 0.1));
        color: #d8ecff;
    }

    html[data-theme='dark'] .profile-summary__avatar-card {
        background:
            radial-gradient(circle at top right, rgba(106, 176, 234, 0.16), transparent 42%),
            linear-gradient(180deg, rgba(17, 30, 44, 0.96) 0%, rgba(11, 21, 33, 0.98) 100%);
    }

    @media (max-width: 1199px) {
        .profile-quick-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 991px) {
        .profile-summary__top {
            grid-template-columns: 1fr;
        }

        .profile-summary__header,
        .profile-summary__identity {
            flex-direction: column;
            align-items: flex-start;
        }

        .profile-summary__meta,
        .profile-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .profile-quick-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .profile-summary__date {
            min-width: 0;
            width: 100%;
            text-align: left;
        }

        .profile-summary__avatar-card {
            padding: 0.95rem;
        }

        .profile-layout {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .profile-page {
            gap: 1rem;
        }

        .profile-summary__avatar {
            width: 72px;
            height: 72px;
            border-radius: 20px;
        }

        .profile-summary__meta {
            grid-template-columns: 1fr;
        }

        .profile-quick-grid {
            grid-template-columns: 1fr;
        }

        .profile-forgot-card {
            grid-template-columns: 1fr;
        }

        .profile-group__table {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 0.1rem;
        }

        .profile-grid {
            min-width: 520px;
            grid-template-columns: repeat(2, minmax(220px, 1fr));
        }

        .profile-pill--wide {
            grid-column: auto;
        }

        .profile-summary__avatar-card {
            padding-top: 0.95rem;
        }
    }
</style>
@endpush
@push('scripts')
<script src="{{ asset('js/avatar-upload-optimizer.js') }}?v=1"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-file-picker]').forEach(function (picker) {
            var input = picker.querySelector('.profile-file-picker__input');
            var label = picker.querySelector('.profile-file-picker__name');
            if (!input || !label) {
                return;
            }

            var emptyText = label.textContent.trim();
            input.addEventListener('change', function () {
                var fileName = input.files && input.files.length > 0 ? input.files[0].name : emptyText;
                label.textContent = fileName;
            });
        });
    });
</script>
@endpush
