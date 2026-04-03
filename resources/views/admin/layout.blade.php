<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-preference="{{ ui_theme_preference() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('admin_layout.browser_title_fallback')) - {{ __('admin_layout.browser_title_suffix') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">

    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="preload" href="{{ asset('vendor/fontawesome/css/all.min.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}"></noscript>
    <link rel="stylesheet" href="{{ asset('css/frontend-performance.css') }}?v=1">
    <link rel="preload" href="{{ asset('css/preferences-controls.css') }}?v=1" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ asset('css/preferences-controls.css') }}?v=1"></noscript>
    <script>
        (function () {
            const themePreference = @json(ui_theme_preference());
            const root = document.documentElement;
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

            const resolveTheme = function (preference) {
                return preference === 'system' ? (mediaQuery.matches ? 'dark' : 'light') : preference;
            };

            const applyTheme = function (preference) {
                const resolvedTheme = resolveTheme(preference);

                root.dataset.themePreference = preference;
                root.dataset.theme = resolvedTheme;
                root.style.colorScheme = resolvedTheme;
            };

            applyTheme(themePreference);

            const handleSystemThemeChange = function () {
                if ((root.dataset.themePreference || themePreference) === 'system') {
                    applyTheme('system');
                }
            };

            if (typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', handleSystemThemeChange);
            } else if (typeof mediaQuery.addListener === 'function') {
                mediaQuery.addListener(handleSystemThemeChange);
            }
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/admin-layout.css') }}?v=1">

    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
        $topbarActions = trim($__env->yieldContent('topbar-actions'));
        $adminT = fn (string $key, array $replace = []) => __('admin_layout.' . $key, $replace);
        $brandRoleLabel = match (true) {
            $authUser?->isAccountant() => $adminT('brand_role_accountant'),
            default => $adminT('brand_role_admin'),
        };

        $userMenuRoleLabel = match (true) {
            $authUser?->isAccountant() => $adminT('user_menu.internal_accountant'),
            default => $adminT('user_menu.system_admin'),
        };

        $canViewAdminNotifications = (bool) ($authUser?->canViewFeeNoticeDispatches() || $authUser?->canSendFeeNotices());
        $adminNotificationsEnabled = $canViewAdminNotifications
            && \App\Support\SchemaCache::hasTable('notifications');
        $secondaryAdminLinks = array_values(array_filter([
            $authUser?->canViewFeeNoticeDispatches()
                ? [
                    'label' => $adminT('items.fee_notice_dispatches.label'),
                    'icon' => 'fa-paper-plane',
                    'route' => 'admin.tuition.fee-notice-dispatches.index',
                    'active' => request()->routeIs('admin.tuition.fee-notice-dispatches.*'),
                ]
                : null,
            $authUser?->canViewAuditLogs()
                ? [
                    'label' => $adminT('items.audit_logs.label'),
                    'icon' => 'fa-shield-halved',
                    'route' => 'admin.tuition.audit-logs.index',
                    'active' => request()->routeIs('admin.tuition.audit-logs.*'),
                ]
                : null,
            $authUser?->canViewStatistics()
                ? [
                    'label' => $adminT('items.analytics.label'),
                    'icon' => 'fa-chart-pie',
                    'route' => 'admin.statistics.index',
                    'active' => request()->routeIs('admin.statistics.*'),
                ]
                : null,
            $authUser?->canManageAdminSettings()
                ? [
                    'label' => $adminT('items.settings.label'),
                    'icon' => 'fa-sliders',
                    'route' => 'admin.tuition.settings.index',
                    'active' => request()->routeIs('admin.tuition.settings.*'),
                ]
                : null,
            $authUser?->canManageInternalUsers()
                ? [
                    'label' => $adminT('items.users.label'),
                    'icon' => 'fa-users-cog',
                    'route' => 'admin.users.index',
                    'active' => request()->routeIs('admin.users.*'),
                ]
                : null,
        ]));

        $adminNavGroups = [
            [
                'label' => $adminT('groups.navigation'),
                'items' => [
                    [
                        'label' => $adminT('items.dashboard.label'),
                        'hint' => $adminT('items.dashboard.hint'),
                        'icon' => 'fa-house',
                        'route' => 'admin.tuition.dashboard',
                        'active' => request()->routeIs('admin.dashboard') || request()->routeIs('admin.tuition.dashboard'),
                    ],
                ],
            ],
            [
                'label' => $adminT('groups.tuition'),
                'items' => [
                    [
                        'label' => $adminT('items.students.label'),
                        'hint' => $adminT('items.students.hint'),
                        'icon' => 'fa-user-graduate',
                        'route' => 'admin.tuition.students.index',
                        'active' => request()->routeIs('admin.tuition.students.*'),
                        'disabled' => !$authUser?->canManageStudents(),
                    ],
                    [
                        'label' => $adminT('items.transactions.label'),
                        'hint' => $adminT('items.transactions.hint'),
                        'icon' => 'fa-receipt',
                        'route' => 'admin.tuition.transactions.index',
                        'active' => request()->routeIs('admin.tuition.transactions.*'),
                        'disabled' => !$authUser?->canViewTransactions(),
                    ],
                    [
                        'label' => $adminT('items.collections.label'),
                        'hint' => $adminT('items.collections.hint'),
                        'icon' => 'fa-layer-group',
                        'route' => 'admin.tuition.fee-collections.index',
                        'active' => request()->routeIs('admin.tuition.fee-collections.*'),
                        'disabled' => !$authUser?->canManageFeeCollections(),
                    ],
                    [
                        'label' => $adminT('items.student_fees.label'),
                        'hint' => $adminT('items.student_fees.hint'),
                        'icon' => 'fa-file-invoice-dollar',
                        'route' => 'admin.tuition.student-fees.index',
                        'active' => request()->routeIs('admin.tuition.student-fees.*'),
                        'disabled' => !$authUser?->canViewStudentFees(),
                    ],
                    [
                        'label' => $adminT('items.receipts.label'),
                        'hint' => $adminT('items.receipts.hint'),
                        'icon' => 'fa-scroll',
                        'route' => 'admin.tuition.receipts.index',
                        'active' => request()->routeIs('admin.tuition.receipts.*'),
                        'disabled' => !$authUser?->canViewReceipts(),
                    ],
                    [
                        'label' => $adminT('items.reports.label'),
                        'hint' => $adminT('items.reports.hint'),
                        'icon' => 'fa-chart-line',
                        'route' => 'admin.tuition.reports.index',
                        'active' => request()->routeIs('admin.tuition.reports.*'),
                        'disabled' => !$authUser?->canViewTuitionReports(),
                    ],
                ],
            ],
        ];
    @endphp

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="admin-shell">
        <aside class="sidebar" id="sidebar">
            <a href="{{ route('admin.tuition.dashboard') }}" class="sidebar-brand text-decoration-none">
                <span class="brand-mark">
                    <img src="{{ asset('images/logothsp-web.png') }}" alt="{{ __('layout.brand_alt') }}" width="256" height="256" decoding="async">
                </span>
                <span class="brand-copy">
                    <small>{{ __('admin_layout.brand_area') }}</small>
                    <strong>{{ __('layout.brand_name') }}</strong>
                    <small class="brand-role">{{ $brandRoleLabel }}</small>
                </span>
            </a>

            <div class="sidebar-scroll">
                @foreach($adminNavGroups as $group)
                    @php
                        $hasInteractiveItems = collect($group['items'])->contains(fn ($item) => empty($item['disabled']));
                    @endphp
                    @continue(!$hasInteractiveItems)
                    <section class="sidebar-section">
                        <div class="sidebar-section-label">{{ $group['label'] }}</div>
                        <nav class="sidebar-nav">
                            @foreach($group['items'] as $item)
                                @if(!empty($item['disabled']))
                                    <span class="sidebar-link-static">
                                        <span class="sidebar-link-icon">
                                            <i class="fas {{ $item['icon'] }}"></i>
                                        </span>
                                        <div class="sidebar-link-body">
                                            <span class="sidebar-link-title">{{ $item['label'] }}</span>
                                            <small class="sidebar-link-hint">{{ $item['hint'] }}</small>
                                        </div>
                                    </span>
                                @else
                                    <a href="{{ $item['url'] ?? route($item['route']) }}" class="sidebar-link {{ !empty($item['active']) ? 'active' : '' }}">
                                        <span class="sidebar-link-icon">
                                            <i class="fas {{ $item['icon'] }}"></i>
                                        </span>
                                        <div class="sidebar-link-body">
                                            <span class="sidebar-link-title">{{ $item['label'] }}</span>
                                            <small class="sidebar-link-hint">{{ $item['hint'] }}</small>
                                        </div>
                                        <span class="sidebar-link-arrow"><i class="fas fa-angle-right"></i></span>
                                    </a>
                                @endif
                            @endforeach
                        </nav>
                    </section>
                @endforeach
            </div>
        </aside>

        <main class="main">
        <div class="topbar">
            <div class="topbar-row d-flex align-items-center flex-grow-1 min-w-0">
                <div class="topbar-main">
                    <div class="d-flex align-items-start gap-3 flex-grow-1">
                        <button class="topbar-sidebar-toggle d-lg-none" type="button" onclick="toggleSidebar()" aria-label="Mở menu quản trị">
                            <i class="fas fa-bars"></i>
                        </button>
                        <div class="topbar-heading">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="flex-grow-1 min-w-0">
                                    <h1 class="topbar-title">@yield('page-title', __('admin_layout.page_title_fallback'))</h1>
                                    <p class="topbar-subtitle">@yield('page-description', __('admin_layout.page_description_fallback'))</p>
                                </div>
                                @if($topbarActions !== '')
                                    <button class="topbar-mobile-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#adminTopbarMobilePanel" aria-expanded="false" aria-controls="adminTopbarMobilePanel" aria-label="Mở nhanh thao tác trang">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="topbar-right d-flex align-items-center gap-3">
                @if($topbarActions !== '')
                    <div class="topbar-actions-desktop d-none d-lg-flex align-items-center gap-3">
                        {!! $topbarActions !!}
                    </div>
                @endif
                <div class="d-none d-lg-flex align-items-center">
                    @include('partials.preferences-controls', [
                        'containerClass' => 'preferences-bar',
                        'formClass' => 'preferences-form',
                        'labelClass' => 'preferences-label',
                        'selectClass' => 'preferences-select',
                    ])
                </div>
                @if($canViewAdminNotifications)
                    <div class="dropdown" id="adminNotificationDropdown">
                        <button
                            id="adminNotificationDropdownToggle"
                            class="btn btn-light position-relative rounded-4 border-0 shadow-sm px-3 py-2"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Thông báo quản trị"
                        >
                            <i class="fas fa-bell"></i>
                            <span id="adminNotificationBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">
                                0
                            </span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-4 p-0 admin-notification-menu">
                            <div id="adminNotificationMenuContent">
                                <div class="p-3 text-muted small">Đang tải thông báo quản trị...</div>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="dropdown">
                    <button class="btn p-0 border-0 bg-transparent" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ $authUser->name }} ({{ $authUser->role_label }})">
                        <span class="user-chip user-chip--round">
                            @if($authUser->avatar)
                                <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}" class="rounded-circle" width="40" height="40" decoding="async" style="object-fit: cover;">
                            @else
                                <span class="user-avatar">{{ $authUser->avatar_initials }}</span>
                            @endif
                        </span>
                    </button>
                                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-4 admin-user-menu">
                        <li class="dropdown-header admin-user-menu-header">
                            <span class="admin-user-menu-avatar">
                                @if($authUser->avatar)
                                    <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}" width="44" height="44" loading="lazy" decoding="async">
                                @else
                                    {{ $authUser->avatar_initials }}
                                @endif
                            </span>
                            <span class="d-block min-w-0">
                                <span class="admin-user-menu-name d-block">{{ $authUser->name }}</span>
                                <span class="admin-user-menu-meta d-block">
                                    {{ str_contains((string) $authUser->email, '@') ? __('admin_layout.user_menu.account', ['email' => $authUser->email]) : __('admin_layout.user_menu.internal_account') }}
                                </span>
                                <span class="admin-user-menu-meta d-block">{{ $userMenuRoleLabel }}</span>
                            </span>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3" href="{{ route('profile.show') }}">
                                <i class="fas fa-user me-2"></i>{{ __('admin_layout.user_menu.profile') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3" href="{{ url('/') }}">
                                <i class="fas fa-house me-2"></i>{{ __('admin_layout.user_menu.user_portal') }}
                            </a>
                        </li>
                        @if(count($secondaryAdminLinks) > 0)
                            <li><hr class="dropdown-divider my-2"></li>
                            @foreach($secondaryAdminLinks as $item)
                                <li>
                                    <a class="dropdown-item rounded-3 {{ !empty($item['active']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                                        <i class="fas {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        @endif
                        <li><hr class="dropdown-divider my-2"></li>
                        <li class="px-2 py-1 d-lg-none">
                            @include('partials.preferences-controls', [
                                'containerClass' => 'preferences-bar',
                                'formClass' => 'preferences-form',
                                'labelClass' => 'preferences-label',
                                'selectClass' => 'preferences-select',
                            ])
                        </li>
                        <li><hr class="dropdown-divider my-2"></li>
                        <li>
                            <a class="dropdown-item rounded-3 text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form-topbar').submit();">
                                <i class="fas fa-right-from-bracket me-2"></i>{{ __('admin_layout.user_menu.logout') }}
                            </a>
                        </li>
                    </ul>
                    <form id="logout-form-topbar" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </div>
                </div>
            </div>

            @if($topbarActions !== '')
                <div class="collapse topbar-mobile-panel d-lg-none" id="adminTopbarMobilePanel">
                    <div class="topbar-mobile-grid">
                        <div class="topbar-mobile-actions">
                            {!! $topbarActions !!}
                        </div>
                        <div class="topbar-mobile-preferences">
                            @include('partials.preferences-controls', [
                                'containerClass' => 'preferences-bar',
                                'formClass' => 'preferences-form',
                                'labelClass' => 'preferences-label',
                                'selectClass' => 'preferences-select',
                            ])
                        </div>
                    </div>
                </div>
            @endif
        </div>
        <div class="content-wrapper">
            @if(session('show_welcome_screen') && session('welcome_message'))
                <div class="alert alert-success alert-dismissible fade show" role="alert" data-auto-dismiss="5000">
                    {{ session('welcome_message') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>{{ __('admin_layout.alerts.error_heading') }}</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
        </main>
    </div>

    @php
        $requiresSweetAlert = trim((string) $__env->yieldPushContent('requires-swal')) !== ''
            || session()->has('success_modal')
            || session()->has('warning_modal')
            || session()->has('error_modal')
            || session()->has('show_welcome_screen')
            || session()->has('swal_success')
            || session()->has('swal_error');
        $renderSweetAlertHelper = session()->has('alert.config') || session()->has('alert.delete');
    @endphp

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
    @if($requiresSweetAlert && !$renderSweetAlertHelper)
        <script src="{{ asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
    @endif
    @if($renderSweetAlertHelper)
        @include('sweetalert::alert')
    @endif

    {{-- Legacy inline admin layout script moved to public/js/admin-layout.js.
    <script>
        const resolveAdminToastContainer = () => {
            let container = document.getElementById('admin-toast-container');
            if (container) {
                return container;
            }

            container = document.createElement('div');
            container.id = 'admin-toast-container';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'true');
            document.body.appendChild(container);

            return container;
        };

        const dismissAdminToast = (toast) => {
            if (!toast || toast.dataset.closing === '1') {
                return;
            }

            toast.dataset.closing = '1';
            toast.classList.remove('is-visible');

            window.setTimeout(() => {
                toast.remove();
            }, 220);
        };

        const showAdminToast = (level, message, titleOverride = null) => {
            if (!message) {
                return;
            }

            const toastContainer = resolveAdminToastContainer();
            const toast = document.createElement('div');
            const icon = document.createElement('span');
            const content = document.createElement('div');
            const title = document.createElement('strong');
            const messageNode = document.createElement('div');
            const closeButton = document.createElement('button');
            const icons = {
                success: 'fa-circle-check',
                error: 'fa-circle-exclamation',
                warning: 'fa-triangle-exclamation',
                info: 'fa-circle-info',
            };
            const labels = {
                success: 'Thành công',
                error: 'Lỗi',
                warning: 'Lưu ý',
                info: 'Thông tin',
            };

            toast.className = `admin-toast admin-toast--${level}`;
            icon.className = 'admin-toast__icon';
            icon.innerHTML = `<i class="fas ${icons[level] || icons.info}" aria-hidden="true"></i>`;

            content.className = 'admin-toast__content';
            title.className = 'admin-toast__title';
            title.textContent = titleOverride || labels[level] || labels.info;
            messageNode.className = 'admin-toast__message';
            messageNode.textContent = message;

            closeButton.type = 'button';
            closeButton.className = 'admin-toast__close';
            closeButton.setAttribute('aria-label', 'Đóng thông báo');
            closeButton.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
            closeButton.addEventListener('click', () => dismissAdminToast(toast));

            content.appendChild(title);
            content.appendChild(messageNode);
            toast.appendChild(icon);
            toast.appendChild(content);
            toast.appendChild(closeButton);
            toastContainer.appendChild(toast);

            window.requestAnimationFrame(() => {
                toast.classList.add('is-visible');
            });

            window.setTimeout(() => {
                dismissAdminToast(toast);
            }, 6000);
        };

        @if(session('success_modal'))
            if (window.Swal) {
                Swal.fire(@json(session('success_modal')));
            }
        @elseif(session('warning_modal'))
            if (window.Swal) {
                Swal.fire(@json(session('warning_modal')));
            }
        @elseif(session('error_modal'))
            if (window.Swal) {
                Swal.fire(@json(session('error_modal')));
            }
        @elseif(session('success'))
            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: @json(__('admin_layout.alerts.success_title')),
                    text: @json(session('success')),
                    confirmButtonText: @json(__('admin_layout.alerts.confirm')),
                    confirmButtonColor: '#6d5efc'
                });
            }
        @endif

        @if(session('error'))
            if (window.Swal) {
                Swal.fire({
                    icon: 'error',
                    title: @json(__('admin_layout.alerts.error_title')),
                    text: @json(session('error')),
                    confirmButtonText: @json(__('admin_layout.alerts.confirm')),
                    confirmButtonColor: '#ef4444'
                });
            } else {
                showAdminToast('error', @json(session('error')), @json(__('admin_layout.alerts.error_title')));
            }
        @endif

        @if(session('warning'))
            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: @json(__('admin_layout.alerts.notice_title')),
                    text: @json(session('warning')),
                    confirmButtonText: @json(__('admin_layout.alerts.confirm')),
                    confirmButtonColor: '#f59e0b'
                });
            } else {
                showAdminToast('warning', @json(session('warning')), @json(__('admin_layout.alerts.notice_title')));
            }
        @endif

        function toggleSidebar() {
            if (window.innerWidth > 991.98) {
                return;
            }

            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');

            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        @if($adminNotificationsEnabled)
        (function () {
            const pollUrl = @json(route('admin.tuition.notifications.poll'));
            const bootTimestamp = Date.now();
            const badge = document.getElementById('adminNotificationBadge');
            const seenStorageKey = 'admin-notification-toast-seen';
            let seenIds = new Set();
            let pollInFlight = false;

            try {
                const stored = JSON.parse(sessionStorage.getItem(seenStorageKey) || '[]');
                if (Array.isArray(stored)) {
                    seenIds = new Set(stored);
                }
            } catch (error) {
                seenIds = new Set();
            }

            function persistSeenIds() {
                try {
                    sessionStorage.setItem(seenStorageKey, JSON.stringify(Array.from(seenIds).slice(-120)));
                } catch (error) {
                    // Ignore storage errors.
                }
            }

            function updateBadge(count) {
                if (!badge) {
                    return;
                }

                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.classList.remove('d-none');
                } else {
                    badge.textContent = '0';
                    badge.classList.add('d-none');
                }
            }

            function resolveToastLevel(severity) {
                switch (severity) {
                    case 'success':
                        return 'success';
                    case 'error':
                        return 'error';
                    case 'warning':
                        return 'warning';
                    default:
                        return 'info';
                }
            }

            function showToast(title, message, severity) {
                const level = resolveToastLevel(severity);
                showAdminToast(level, message, title);
            }

            function collectFreshNotifications(items) {
                return (Array.isArray(items) ? items : []).filter((item) => {
                    if (!item || !item.id || !item.created_at) {
                        return false;
                    }

                    const createdAt = Date.parse(item.created_at);

                    if (Number.isNaN(createdAt) || createdAt < (bootTimestamp - 5000) || seenIds.has(item.id)) {
                        return false;
                    }

                    return ['fee_notice_dispatch', 'payment_transfer'].includes(item.notification_type);
                });
            }

            function announceNotifications(items) {
                if (!items.length) {
                    return;
                }

                items.forEach((item) => seenIds.add(item.id));
                persistSeenIds();

                const paymentTransfers = items.filter((item) => item.notification_type === 'payment_transfer');
                const feeNoticeItems = items.filter((item) => item.notification_type === 'fee_notice_dispatch');
                const otherItems = items.filter((item) => !['payment_transfer', 'fee_notice_dispatch'].includes(item.notification_type));

                if (paymentTransfers.length > 1) {
                    showToast(
                        'Có ' + paymentTransfers.length + ' giao dịch chuyển khoản mới',
                        'Mở chuông thông báo hoặc trang giao dịch để kiểm tra và đối soát.',
                        'success'
                    );
                } else if (paymentTransfers.length === 1) {
                    const item = paymentTransfers[0];
                    showToast(
                        item.title || 'Có giao dịch chuyển khoản mới',
                        item.summary || 'Hệ thống vừa ghi nhận một giao dịch chuyển khoản mới.',
                        item.severity || 'success'
                    );
                }

                if (feeNoticeItems.length > 3) {
                    const sentCount = feeNoticeItems.filter((item) => item.status === 'sent').length;
                    const failedCount = feeNoticeItems.filter((item) => item.status === 'failed').length;
                    const skippedCount = feeNoticeItems.filter((item) => item.status === 'skipped').length;
                    const summaryParts = [];

                    if (sentCount > 0) {
                        summaryParts.push(sentCount + ' email gửi thành công');
                    }
                    if (failedCount > 0) {
                        summaryParts.push(failedCount + ' email gửi thất bại');
                    }
                    if (skippedCount > 0) {
                        summaryParts.push(skippedCount + ' email bị bỏ qua');
                    }

                    showToast('Kết quả gửi email đã cập nhật', summaryParts.join(', '), failedCount > 0 ? 'warning' : 'success');
                } else {
                    feeNoticeItems
                        .sort((left, right) => Date.parse(left.created_at) - Date.parse(right.created_at))
                        .forEach((item) => showToast(item.title || 'Thông báo quản trị', item.summary || 'Bạn có một thông báo mới.', item.severity || 'info'));
                }

                otherItems
                    .sort((left, right) => Date.parse(left.created_at) - Date.parse(right.created_at))
                    .forEach((item) => showToast(item.title || 'Thông báo quản trị', item.summary || 'Bạn có một thông báo mới.', item.severity || 'info'));
            }

            async function pollAdminNotifications() {
                if (pollInFlight || document.hidden) {
                    return;
                }

                pollInFlight = true;

                try {
                    const response = await fetch(pollUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        return;
                    }

                    const payload = await response.json();
                    updateBadge(Number(payload.unread_count || 0));
                    announceNotifications(collectFreshNotifications(payload.notifications || []));
                } catch (error) {
                    // Ignore polling errors on the UI.
                } finally {
                    pollInFlight = false;
                }
            }

            setTimeout(pollAdminNotifications, 4000);
            setInterval(pollAdminNotifications, 45000);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    pollAdminNotifications();
                }
            });
        })();
        @endif    </script>
    --}}

    <script>
        window.adminLayoutConfig = {
            sidebarBreakpoint: 991.98,
            toast: {
                labels: {
                    success: @json('Thành công'),
                    error: @json('Lỗi'),
                    warning: @json('Lưu ý'),
                    info: @json('Thông tin'),
                },
                closeLabel: @json('Đóng thông báo'),
            },
            alerts: {
                showWelcomeScreen: @json((bool) session('show_welcome_screen', false)),
                welcomeMessage: @json(session('welcome_message')),
                successModal: @json(session('success_modal')),
                warningModal: @json(session('warning_modal')),
                errorModal: @json(session('error_modal')),
                successMessage: @json(session('success')),
                errorMessage: @json(session('error')),
                warningMessage: @json(session('warning')),
                successTitle: @json(__('admin_layout.alerts.success_title')),
                errorTitle: @json(__('admin_layout.alerts.error_title')),
                noticeTitle: @json(__('admin_layout.alerts.notice_title')),
                confirmButtonText: @json(__('admin_layout.alerts.confirm')),
            },
            notifications: {
                enabled: @json($adminNotificationsEnabled),
                menuUrl: @json($adminNotificationsEnabled ? route('admin.tuition.notifications.menu') : null),
                pollUrl: @json($adminNotificationsEnabled ? route('admin.tuition.notifications.poll') : null),
                currentUrl: @json(url()->full()),
                initialPollDelayMs: @json(6000),
                pollIntervalMs: @json(90000),
                foregroundPollGraceMs: @json(15000),
                eagerMenuBoot: @json(false),
                menuLoadingLabel: @json('Đang tải thông báo quản trị...'),
                menuErrorLabel: @json('Không tải được danh sách thông báo. Vui lòng mở lại chuông thông báo để thử lại.'),
                messages: {
                    paymentTransferMultipleTitleTemplate: @json('Có {count} giao dịch chuyển khoản mới'),
                    paymentTransferMultipleMessage: @json('Mở chuông thông báo hoặc trang giao dịch để kiểm tra và đối soát.'),
                    paymentTransferSingleTitleFallback: @json('Có giao dịch chuyển khoản mới'),
                    paymentTransferSingleMessageFallback: @json('Hệ thống vừa ghi nhận một giao dịch chuyển khoản mới.'),
                    feeNoticeSummaryTitle: @json('Kết quả gửi email đã cập nhật'),
                    feeNoticeSentLabel: @json('email gửi thành công'),
                    feeNoticeFailedLabel: @json('email gửi thất bại'),
                    feeNoticeSkippedLabel: @json('email bị bỏ qua'),
                    notificationTitleFallback: @json('Thông báo quản trị'),
                    notificationMessageFallback: @json('Bạn có một thông báo mới.'),
                },
            },
        };
    </script>
    <script src="{{ asset('js/admin-layout.js') }}?v=4" defer></script>
    <script src="{{ asset('js/preferences-controls.js') }}?v=1" defer></script>

    @stack('scripts')
</body>
</html>
