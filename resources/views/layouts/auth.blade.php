<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-preference="{{ ui_theme_preference() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('ui.app_name'))</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">

    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/frontend-performance.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/preferences-controls.css') }}?v=1">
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

    <link rel="stylesheet" href="{{ asset('css/auth-layout.css') }}?v=1">
    @stack('styles')
</head>
<body>
    <div class="auth-utility-bar">
        <div class="back-home">
            <a href="{{ route('home') }}">
                <i class="fas fa-arrow-left"></i>
                {{ __('ui.auth.back_home') }}
            </a>
        </div>

        <div class="auth-preferences">
            @include('partials.preferences-controls', [
                'containerClass' => 'preferences-bar preferences-bar--compact',
                'formClass' => 'preferences-form preferences-form--compact',
                'labelClass' => 'preferences-label preferences-label--compact',
                'selectClass' => 'preferences-select preferences-select--compact',
            ])
        </div>
    </div>

    <div class="auth-container">
        <div class="auth-wrapper">
            @yield('content')
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        const processingLabel = @json(__('ui.auth.processing'));

        // Refresh auth pages restored from browser cache so forms always carry a fresh CSRF token.
        window.addEventListener('pageshow', function (event) {
            const navigationEntries = typeof performance.getEntriesByType === 'function'
                ? performance.getEntriesByType('navigation')
                : [];
            const navigation = navigationEntries.length > 0 ? navigationEntries[0] : null;

            if (event.persisted || navigation?.type === 'back_forward') {
                window.location.reload();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<span class="loading"></span> ' + processingLabel;
                        submitBtn.disabled = true;
                        setTimeout(() => {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }, 5000);
                    }
                });
            });
        });
    </script>
    <script src="{{ asset('js/preferences-controls.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>
