<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-preference="{{ ui_theme_preference() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('layout.browser_title'))</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="preload" href="{{ asset('vendor/fontawesome/css/all.min.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}"></noscript>
    <link rel="stylesheet" href="{{ asset('css/preferences-controls.css') }}?v=1">
    <style>
        @supports (content-visibility: auto) {
            .content-body > *,
            .content-wrapper > *,
            .page-wrap > section,
            .section-stack > section,
            .card-grid > *,
            .split-grid > * {
                content-visibility: auto;
                contain-intrinsic-size: auto 520px;
            }
        }

        @media (prefers-reduced-motion: reduce), (max-width: 767px) {
            body::before,
            .auth-brand::before {
                animation: none !important;
            }
        }

        @media (max-width: 767px) {
            .auth-wrapper,
            .brand-features li,
            .back-home a,
            .preferences-label {
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
            }
        }
    </style>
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
    <link rel="stylesheet" href="{{ asset('css/app-layout.css') }}?v=1">
    @stack('styles')
</head>
<body class="@yield('body_class')">
    @php
        $authUser = Auth::user();
        $portalStudent = null;

        if (!$authUser && session()->has('portal_student_id')) {
            $portalStudentName = trim((string) session('portal_student_name', ''));
            $portalStudentCode = trim((string) session('portal_student_code', ''));
            $portalStudentAvatar = trim((string) session('portal_student_avatar', ''));

            if ($portalStudentName !== '' || $portalStudentCode !== '' || $portalStudentAvatar !== '') {
                $portalStudentAvatarUrl = null;

                if ($portalStudentAvatar !== '') {
                    $normalizedPortalAvatar = ltrim($portalStudentAvatar, '/');
                    $publicAvatarPath = public_path('storage/' . $normalizedPortalAvatar);
                    $storageAvatarPath = storage_path('app/public/' . $normalizedPortalAvatar);

                    if (!is_file($publicAvatarPath) && is_file($storageAvatarPath)) {
                        $publicAvatarDirectory = dirname($publicAvatarPath);

                        if (!is_dir($publicAvatarDirectory)) {
                            mkdir($publicAvatarDirectory, 0775, true);
                        }

                        @copy($storageAvatarPath, $publicAvatarPath);
                    }

                    $portalStudentAvatarUrl = asset('storage/' . $normalizedPortalAvatar);
                }

                $portalStudentInitials = collect(preg_split('/\s+/u', $portalStudentName) ?: [])
                    ->filter(fn ($word) => trim((string) $word) !== '')
                    ->map(fn ($word) => mb_strtoupper(mb_substr((string) $word, 0, 1)))
                    ->implode('');

                $portalStudent = (object) [
                    'fullname' => $portalStudentName,
                    'student_code' => $portalStudentCode,
                    'avatar_url' => $portalStudentAvatarUrl,
                    'avatar_initials' => mb_substr($portalStudentInitials ?: 'HS', 0, 2),
                ];
            } else {
                $portalStudent = \App\Models\Student::query()
                    ->select(['id', 'fullname', 'student_code', 'avatar'])
                    ->find(session('portal_student_id'));
            }
        }

        $isPortalStudent = $portalStudent !== null;
        $isSignedIn = $authUser !== null || $isPortalStudent;
        $canOpenProfile = $authUser !== null || $portalStudent !== null;
        $pageTitleFallback = __('layout.page_title_fallback');
        $accountName = $authUser?->name ?: $portalStudent?->fullname;
        $accountEmail = $authUser?->email ?: ($portalStudent ? __('layout.student_code_prefix') . ' ' . $portalStudent->student_code : null);
        $accountAvatarUrl = $authUser?->avatar_url ?: $portalStudent?->avatar_url;
        $accountInitials = $authUser?->avatar_initials ?: $portalStudent?->avatar_initials;
        $accountInitials = $accountInitials ?: 'HS';
        $accountRoleKey = $authUser?->isParent()
            ? 'parent'
            : (($isPortalStudent || ($authUser?->isStudent() ?? false))
                ? 'student'
                : (($authUser?->canAccessAdminPanel() ?? false) ? 'staff' : null));
        $accountRoleLabel = $accountRoleKey ? __('layout.account_badges.' . $accountRoleKey) : null;
        $accountRoleBadgeClass = $accountRoleKey ? 'account-role-badge account-role-badge--' . $accountRoleKey : '';
        $navLinks = [
            ['label' => __('layout.nav.home.label'), 'hint' => __('layout.nav.home.hint'), 'icon' => 'fa-house', 'route' => 'home', 'active' => request()->routeIs('home')],
            ['label' => __('layout.nav.tuition.label'), 'hint' => __('layout.nav.tuition.hint'), 'icon' => 'fa-wallet', 'route' => 'tuition.lookup', 'active' => request()->routeIs('tuition.lookup') || request()->routeIs('tuition.payment') || request()->routeIs('tuition.history')],
            ['label' => __('layout.nav.blog.label'), 'hint' => __('layout.nav.blog.hint'), 'icon' => 'fa-newspaper', 'route' => 'blog.index', 'active' => request()->routeIs('blog.*')],
            ['label' => __('layout.nav.about.label'), 'hint' => __('layout.nav.about.hint'), 'icon' => 'fa-circle-info', 'route' => 'about', 'active' => request()->routeIs('about')],
            ['label' => __('layout.nav.contact.label'), 'hint' => __('layout.nav.contact.hint'), 'icon' => 'fa-envelope', 'route' => 'contact', 'active' => request()->routeIs('contact')],
        ];
        if ($canOpenProfile) {
            array_splice($navLinks, 2, 0, [[
                'label' => __('layout.nav.profile.label'),
                'hint' => __('layout.nav.profile.hint'),
                'icon' => 'fa-user-gear',
                'route' => 'profile.show',
                'active' => request()->routeIs('profile.*'),
            ]]);
        }
        $pageHeading = trim((string) \Illuminate\Support\Str::of($__env->yieldContent('title', $pageTitleFallback))->before(' -'));
    @endphp

    <div class="site-shell">
        <aside class="sidebar" id="appSidebar">
            <a href="{{ route('home') }}" class="sidebar-brand text-decoration-none">
                <span class="brand-mark">
                    <img src="{{ asset('images/logothsp-web.png') }}" alt="{{ __('layout.brand_alt') }}" width="256" height="256" decoding="async">
                </span>
                <span class="brand-copy">
                    <strong>{{ __('layout.brand_name') }}</strong>
                </span>
            </a>

            <div class="sidebar-section-label">{{ __('layout.navigation') }}</div>
            <nav class="sidebar-nav">
                @foreach($navLinks as $item)
                    <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}">
                        <i class="fas {{ $item['icon'] }}"></i>
                        <div>
                            <span>{{ $item['label'] }}</span>
                            <small>{{ $item['hint'] }}</small>
                        </div>
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="main-panel">
            <div class="mobile-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="sidebar-toggle" type="button" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <strong>{{ $pageHeading ?: $pageTitleFallback }}</strong>
                    </div>
                </div>
                <button class="mobile-topbar-menu" type="button" id="mobileTopbarMenuToggle" onclick="toggleMobileTopbarPanel(event)" aria-label="{{ __('layout.quick_tools') }}">
                    <i class="fas fa-sliders"></i>
                </button>
            </div>

            <div class="mobile-topbar-panel" id="mobileTopbarPanel">
                @if(!$isSignedIn)
                    <div class="account-card">
                        <div class="account-row">
                            <span class="avatar-badge"><i class="fas fa-user"></i></span>
                            <div>
                                <div class="account-name">{{ __('layout.guest_name') }}</div>
                                <div class="account-email">{{ __('layout.guest_description') }}</div>
                            </div>
                        </div>

                        <div class="account-links">
                            <a href="{{ route('login') }}">
                                <i class="fas fa-right-to-bracket"></i>
                                {{ __('layout.login') }}
                            </a>
                        </div>
                    </div>
                @else
                    <div class="account-card">
                        <div class="account-row">
                            <span class="avatar-badge">
                                @if($accountAvatarUrl)
                                    <img src="{{ $accountAvatarUrl }}" alt="{{ $accountName }}" width="46" height="46" loading="lazy" decoding="async">
                                @else
                                    {{ $accountInitials }}
                                @endif
                            </span>
                            <div class="account-copy">
                                <div class="account-name-line">
                                    <div class="account-name">{{ $accountName }}</div>
                                    @if($accountRoleLabel)
                                        <span class="{{ $accountRoleBadgeClass }}">{{ $accountRoleLabel }}</span>
                                    @endif
                                </div>
                                <div class="account-email">{{ $accountEmail }}</div>
                            </div>
                        </div>

                        <div class="account-links">
                            @if($canOpenProfile)
                                <a href="{{ route('profile.show') }}">
                                    <i class="fas fa-user"></i>
                                    {{ __('layout.profile') }}
                                </a>
                            @endif
                            <a href="{{ route('tuition.history') }}">
                                <i class="fas fa-clock-rotate-left"></i>
                                {{ __('layout.payment_history') }}
                            </a>
                            @if($authUser?->canAccessAdminPanel())
                                <a href="{{ route('admin.dashboard') }}">
                                    <i class="fas fa-shield-halved"></i>
                                    {{ $authUser->isAdmin() ? __('layout.admin_panel') : __('layout.tuition_management') }}
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">
                                    <i class="fas fa-right-from-bracket"></i>
                                    {{ __('layout.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="mobile-topbar-panel__actions">
                    @include('partials.preferences-controls', [
                        'containerClass' => 'preferences-bar',
                        'formClass' => 'preferences-form',
                        'labelClass' => 'preferences-label',
                        'selectClass' => 'preferences-select',
                    ])
                </div>
            </div>

            <div class="content-stage">
                <div class="content-topbar-shell" id="contentTopbarShell">
                    <div class="content-topbar" id="contentTopbar">
                        <div>
                            <h1>{{ $pageHeading ?: $pageTitleFallback }}</h1>
                            <p>{{ __('layout.header_description') }}</p>
                        </div>
                        <div class="topbar-side">
                            <div class="content-actions">
                                @if(!$isSignedIn)
                                    <a href="{{ route('login') }}" class="btn-outline-custom">
                                        <i class="fas fa-right-to-bracket"></i>
                                        {{ __('layout.login') }}
                                    </a>
                                @endif
                                @include('partials.preferences-controls', [
                                    'containerClass' => 'preferences-bar',
                                    'formClass' => 'preferences-form',
                                    'labelClass' => 'preferences-label',
                                    'selectClass' => 'preferences-select',
                                ])
                            </div>

                            <div class="top-user-wrap">
                                <button type="button" class="top-user-toggle" id="topUserToggle" onclick="toggleTopUserPanel(event)">
                                    @if($isSignedIn)
                                        <span class="avatar-badge">
                                            @if($accountAvatarUrl)
                                                <img src="{{ $accountAvatarUrl }}" alt="{{ $accountName }}" width="46" height="46" decoding="async">
                                            @else
                                                {{ $accountInitials }}
                                            @endif
                                        </span>
                                        <span class="top-user-toggle__text">
                                            <span class="top-user-toggle__heading">
                                                <strong>{{ $accountName }}</strong>
                                                @if($accountRoleLabel)
                                                    <span class="{{ $accountRoleBadgeClass }}">{{ $accountRoleLabel }}</span>
                                                @endif
                                            </span>
                                            <span>{{ $accountEmail }}</span>
                                        </span>
                                    @else
                                        <span class="avatar-badge"><i class="fas fa-user"></i></span>
                                        <span class="top-user-toggle__text">
                                            <strong>{{ __('layout.guest_name') }}</strong>
                                            <span>{{ __('layout.guest_options') }}</span>
                                        </span>
                                    @endif
                                    <i class="fas fa-chevron-down"></i>
                                </button>

                                <div class="top-user-panel" id="topUserPanel">
                                    @if(!$isSignedIn)
                                        <div class="account-card">
                                            <div class="account-row">
                                                <span class="avatar-badge"><i class="fas fa-user"></i></span>
                                                <div>
                                                    <div class="account-name">{{ __('layout.guest_name') }}</div>
                                                    <div class="account-email">{{ __('layout.guest_description') }}</div>
                                                </div>
                                            </div>
                                            <div class="account-links">
                                                <a href="{{ route('login') }}">
                                                    <i class="fas fa-right-to-bracket"></i>
                                                    {{ __('layout.login') }}
                                                </a>
                                                <a href="{{ route('login') }}">
                                                    <i class="fas fa-magnifying-glass-dollar"></i>
                                                    {{ __('layout.open_lookup') }}
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <div class="account-card">
                                            <div class="account-row">
                                                <span class="avatar-badge">
                                                    @if($accountAvatarUrl)
                                                        <img src="{{ $accountAvatarUrl }}" alt="{{ $accountName }}" width="46" height="46" loading="lazy" decoding="async">
                                                    @else
                                                        {{ $accountInitials }}
                                                    @endif
                                                </span>
                                                <div class="account-copy">
                                                    <div class="account-name-line">
                                                        <div class="account-name">{{ $accountName }}</div>
                                                        @if($accountRoleLabel)
                                                            <span class="{{ $accountRoleBadgeClass }}">{{ $accountRoleLabel }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="account-email">{{ $accountEmail }}</div>
                                                </div>
                                            </div>

                                            <div class="account-links">
                                                @if($canOpenProfile)
                                                    <a href="{{ route('profile.show') }}">
                                                        <i class="fas fa-user"></i>
                                                        {{ __('layout.profile') }}
                                                    </a>
                                                @endif
                                                <a href="{{ route('tuition.history') }}">
                                                    <i class="fas fa-clock-rotate-left"></i>
                                                    {{ __('layout.payment_history') }}
                                                </a>
                                                @if($authUser?->canAccessAdminPanel())
                                                    <a href="{{ route('admin.dashboard') }}">
                                                        <i class="fas fa-shield-halved"></i>
                                                        {{ $authUser->isAdmin() ? __('layout.admin_panel') : __('layout.tuition_management') }}
                                                    </a>
                                                @endif
                                                <form method="POST" action="{{ route('logout') }}">
                                                    @csrf
                                                    <button type="submit">
                                                        <i class="fas fa-right-from-bracket"></i>
                                                        {{ __('layout.logout') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="content-body">
                    @if(session('show_welcome_screen') && session('welcome_message'))
                        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" data-auto-dismiss="5000">
                            {{ session('welcome_message') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @yield('content')
                </div>

                <div class="content-footer">
                    {{ __('layout.footer', ['year' => now()->year]) }}
                </div>
            </div>
        </div>
    </div>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <button type="button" class="scroll-top-button" id="scrollTopButton" aria-label="{{ __('layout.scroll_top') }}">
        <i class="fas fa-arrow-up"></i>
    </button>

    @php
        $renderSweetAlertHelper = session()->has('alert.config') || session()->has('alert.delete');
        $loadSweetAlertRuntime = session()->has('success_modal') || session()->has('show_welcome_screen');
    @endphp

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
    @if($loadSweetAlertRuntime && !$renderSweetAlertHelper)
        <script src="{{ asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
    @endif
    @if($renderSweetAlertHelper)
        @include('sweetalert::alert')
    @endif
    {{-- Legacy inline app layout script moved to public/js/app-layout.js.
    <script>
        function toggleTopUserPanel(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            const panel = document.getElementById('topUserPanel');
            if (!panel) {
                return;
            }

            panel.classList.toggle('show');
        }

        function toggleMobileTopbarPanel(event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }

            const panel = document.getElementById('mobileTopbarPanel');
            if (!panel || window.innerWidth > 991) {
                return;
            }

            panel.classList.toggle('show');
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('appSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (!sidebar || !overlay || window.innerWidth > 991) {
                return;
            }

            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        document.addEventListener('click', function (event) {
            const topUserWrap = document.querySelector('.top-user-wrap');
            const topUserPanel = document.getElementById('topUserPanel');
            if (topUserWrap && topUserPanel && !topUserWrap.contains(event.target)) {
                topUserPanel.classList.remove('show');
            }

            const mobileTopbarPanel = document.getElementById('mobileTopbarPanel');
            const mobileTopbarMenuToggle = document.getElementById('mobileTopbarMenuToggle');
            if (
                mobileTopbarPanel &&
                mobileTopbarMenuToggle &&
                !mobileTopbarPanel.contains(event.target) &&
                !mobileTopbarMenuToggle.contains(event.target)
            ) {
                mobileTopbarPanel.classList.remove('show');
            }

            if (window.innerWidth > 991) {
                return;
            }

            const sidebar = document.getElementById('appSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleButton = document.querySelector('.sidebar-toggle');

            if (!sidebar || !overlay || !sidebar.classList.contains('show')) {
                return;
            }

            const clickedInsideSidebar = sidebar.contains(event.target);
            const clickedToggle = toggleButton && toggleButton.contains(event.target);

            if (!clickedInsideSidebar && !clickedToggle) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        });

        (function () {
            const scrollTopButton = document.getElementById('scrollTopButton');
            if (!scrollTopButton) {
                return;
            }
            let frameId = 0;

            const toggleScrollTopButton = () => {
                scrollTopButton.classList.toggle('is-visible', window.scrollY > 280);
            };

            const scheduleToggleScrollTopButton = () => {
                if (frameId !== 0) {
                    return;
                }

                frameId = window.requestAnimationFrame(() => {
                    frameId = 0;
                    toggleScrollTopButton();
                });
            };

            scrollTopButton.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            window.addEventListener('scroll', scheduleToggleScrollTopButton, { passive: true });
            toggleScrollTopButton();
        })();

        (function () {
            const contentTopbar = document.getElementById('contentTopbar');
            const contentTopbarShell = document.getElementById('contentTopbarShell');
            if (!contentTopbar || !contentTopbarShell) {
                return;
            }

            let lastScrollY = window.scrollY;
            let downDistance = 0;
            let upDistance = 0;
            const desktopBreakpoint = 991;
            const floatOffset = 16;
            const hideThreshold = 56;
            const revealThreshold = 28;
            let frameId = 0;

            const resetDesktopTopbar = () => {
                contentTopbar.classList.remove('is-floating', 'is-hidden');
                contentTopbar.style.removeProperty('width');
                contentTopbar.style.removeProperty('left');
                contentTopbar.style.removeProperty('top');
                contentTopbarShell.style.removeProperty('--content-topbar-height');
                lastScrollY = window.scrollY;
                downDistance = 0;
                upDistance = 0;
            };

            const syncDesktopTopbar = () => {
                if (window.innerWidth <= desktopBreakpoint) {
                    resetDesktopTopbar();
                    return;
                }

                const shellRect = contentTopbarShell.getBoundingClientRect();
                const topbarHeight = contentTopbar.offsetHeight;
                const currentScrollY = window.scrollY;
                const delta = currentScrollY - lastScrollY;
                const shouldFloat = shellRect.top <= floatOffset;

                contentTopbarShell.style.setProperty('--content-topbar-height', `${topbarHeight}px`);

                if (!shouldFloat) {
                    contentTopbar.classList.remove('is-floating', 'is-hidden');
                    contentTopbar.style.removeProperty('width');
                    contentTopbar.style.removeProperty('left');
                    contentTopbar.style.removeProperty('top');
                    downDistance = 0;
                    upDistance = 0;
                    lastScrollY = currentScrollY;
                    return;
                }

                contentTopbar.classList.add('is-floating');
                contentTopbar.style.width = `${shellRect.width}px`;
                contentTopbar.style.left = `${shellRect.left}px`;
                contentTopbar.style.top = `${floatOffset}px`;

                if (currentScrollY <= 40) {
                    contentTopbar.classList.remove('is-hidden');
                    downDistance = 0;
                    upDistance = 0;
                } else if (delta > 0) {
                    downDistance += delta;
                    upDistance = 0;

                    if (downDistance >= hideThreshold) {
                        contentTopbar.classList.add('is-hidden');
                        downDistance = 0;
                    }
                } else if (delta < 0) {
                    upDistance += Math.abs(delta);
                    downDistance = 0;

                    if (upDistance >= revealThreshold) {
                        contentTopbar.classList.remove('is-hidden');
                        upDistance = 0;
                    }
                }

                lastScrollY = currentScrollY;
            };

            const scheduleDesktopTopbarSync = () => {
                if (frameId !== 0) {
                    return;
                }

                frameId = window.requestAnimationFrame(() => {
                    frameId = 0;
                    syncDesktopTopbar();
                });
            };

            window.addEventListener('scroll', scheduleDesktopTopbarSync, { passive: true });
            window.addEventListener('resize', syncDesktopTopbar);
            syncDesktopTopbar();
        })();

        (function () {
            const mobileTopbar = document.querySelector('.mobile-topbar');
            if (!mobileTopbar) {
                return;
            }

            const mobileTopbarPanel = document.getElementById('mobileTopbarPanel');

            let lastScrollY = window.scrollY;
            let frameId = 0;

            const syncMobileTopbar = () => {
                if (window.innerWidth > 991) {
                    mobileTopbar.classList.remove('is-hidden');
                    if (mobileTopbarPanel) {
                        mobileTopbarPanel.classList.remove('show');
                    }
                    lastScrollY = window.scrollY;
                    return;
                }

                const currentScrollY = window.scrollY;

                if (currentScrollY <= 24 || currentScrollY < lastScrollY) {
                    mobileTopbar.classList.remove('is-hidden');
                } else if (currentScrollY > lastScrollY) {
                    mobileTopbar.classList.add('is-hidden');
                    if (mobileTopbarPanel) {
                        mobileTopbarPanel.classList.remove('show');
                    }
                }

                lastScrollY = currentScrollY;
            };

            const scheduleMobileTopbarSync = () => {
                if (frameId !== 0) {
                    return;
                }

                frameId = window.requestAnimationFrame(() => {
                    frameId = 0;
                    syncMobileTopbar();
                });
            };

            window.addEventListener('scroll', scheduleMobileTopbarSync, { passive: true });
            window.addEventListener('resize', syncMobileTopbar);
            syncMobileTopbar();
        })();

        const resolveToastContainer = () => {
            let container = document.getElementById('toast-container');
            if (container) {
                return container;
            }

            container = document.createElement('div');
            container.id = 'toast-container';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'true');
            document.body.appendChild(container);

            return container;
        };

        const dismissAppToast = (toast) => {
            if (!toast || toast.dataset.closing === '1') {
                return;
            }

            toast.dataset.closing = '1';
            toast.classList.remove('is-visible');

            window.setTimeout(() => {
                toast.remove();
            }, 220);
        };

        const showAppToast = (level, message) => {
            if (!message) {
                return;
            }

            const toastContainer = resolveToastContainer();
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

            toast.className = `app-toast app-toast--${level}`;
            icon.className = 'app-toast__icon';
            icon.innerHTML = `<i class="fas ${icons[level] || icons.info}" aria-hidden="true"></i>`;

            content.className = 'app-toast__content';
            title.className = 'app-toast__title';
            title.textContent = labels[level] || labels.info;
            messageNode.className = 'app-toast__message';
            messageNode.textContent = message;

            closeButton.type = 'button';
            closeButton.className = 'app-toast__close';
            closeButton.setAttribute('aria-label', 'Đóng thông báo');
            closeButton.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
            closeButton.addEventListener('click', () => dismissAppToast(toast));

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
                dismissAppToast(toast);
            }, 5000);
        };

        @if(Session::has('success_modal'))
            if (window.Swal) {
                window.Swal.fire(@json(Session::get('success_modal')));
            }
        @elseif(Session::has('success'))
            showAppToast('success', @json(Session::get('success')));
        @endif
        @if(Session::has('error'))
            showAppToast('error', @json(Session::get('error')));
        @endif
        @if(Session::has('warning'))
            showAppToast('warning', @json(Session::get('warning')));
        @endif
        @if(Session::has('info'))
            showAppToast('info', @json(Session::get('info')));
        @endif
    </script>
    --}}
    <script>
        window.appLayoutConfig = {
            mobileBreakpoint: 991,
            toast: {
                labels: {
                    success: @json('Thành công'),
                    error: @json('Lỗi'),
                    warning: @json('Lưu ý'),
                    info: @json('Thông tin'),
                },
                closeLabel: @json('Đóng thông báo'),
            },
            flash: {
                showWelcomeScreen: @json((bool) Session::get('show_welcome_screen', false)),
                welcomeMessage: @json(Session::get('welcome_message')),
                successModal: @json(Session::get('success_modal')),
                success: @json(Session::get('success')),
                error: @json(Session::get('error')),
                warning: @json(Session::get('warning')),
                info: @json(Session::get('info')),
            },
        };
    </script>
    <script src="{{ asset('js/app-layout.js') }}?v=3" defer></script>
    <script src="{{ asset('js/preferences-controls.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>
