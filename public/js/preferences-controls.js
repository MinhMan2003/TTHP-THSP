        document.addEventListener('click', function (event) {
            const toggleButton = event.target.closest('[data-theme-toggle]');
            if (!toggleButton) {
                return;
            }

            event.preventDefault();

            const form = toggleButton.closest('form');
            const select = form ? form.querySelector('select[name="theme"]') : null;
            const nextTheme = toggleButton.dataset.nextTheme || 'light';
            const root = document.documentElement;

            if (!form || !select || toggleButton.disabled) {
                return;
            }

            toggleButton.disabled = true;
            toggleButton.classList.add('is-switching');
            select.value = nextTheme;
            root.dataset.themePreference = nextTheme;
            root.dataset.theme = nextTheme;
            root.style.colorScheme = nextTheme;

            window.setTimeout(function () {
                form.submit();
            }, 190);
        });
    
