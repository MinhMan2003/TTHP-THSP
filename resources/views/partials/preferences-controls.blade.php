@php
    $containerClass = $containerClass ?? 'preferences-bar';
    $formClass = $formClass ?? 'preferences-form';
    $labelClass = $labelClass ?? 'preferences-label';
    $selectClass = $selectClass ?? 'preferences-select';
    $redirectTarget = request()->getRequestUri();
    $currentLocale = ui_current_locale();
    $currentLocaleLabel = ui_locale_label($currentLocale);
    $currentLocaleShort = ui_locale_short($currentLocale);
    $localeOptions = array_values(ui_locale_options());
    $currentLocaleIndex = array_search($currentLocale, $localeOptions, true);
    $nextLocale = $currentLocale;

    if ($currentLocaleIndex !== false && count($localeOptions) > 1) {
        $nextLocale = $localeOptions[($currentLocaleIndex + 1) % count($localeOptions)];
    }

    $currentThemePreference = ui_theme_preference();
    $currentThemeLabel = ui_theme_label($currentThemePreference);
    $nextThemePreference = $currentThemePreference === 'dark' ? 'light' : 'dark';
    $nextThemeLabel = ui_theme_label($nextThemePreference);
@endphp

<div class="{{ $containerClass }} preferences-bar--compact preferences-controls-toggle" data-preferences-controls>
    <form method="POST" action="{{ route('preferences.update') }}" class="{{ $formClass }} preferences-form--compact preferences-form--toggle" data-preference-kind="locale">
        @csrf
        <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
        <button
            type="submit"
            class="{{ $labelClass }} preferences-label--compact preferences-chip preferences-chip--locale"
            title="{{ __('ui.language') }}: {{ $currentLocaleLabel }}"
            aria-label="{{ __('ui.language') }}: {{ $currentLocaleLabel }}"
        >
            <span class="preferences-chip__icon" aria-hidden="true"><i class="fas fa-globe"></i></span>
            <span class="preferences-chip__text">{{ $currentLocaleShort }}</span>
        </button>
        <select name="locale" class="{{ $selectClass }} preferences-select--compact preferences-select--ghost" tabindex="-1" aria-hidden="true">
            @foreach($localeOptions as $localeOption)
                <option value="{{ $localeOption }}" @selected($nextLocale === $localeOption)>{{ ui_locale_label($localeOption) }}</option>
            @endforeach
        </select>
    </form>

    <form method="POST" action="{{ route('preferences.update') }}" class="{{ $formClass }} preferences-form--compact preferences-form--toggle" data-preference-kind="theme" data-theme-toggle-form>
        @csrf
        <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
        <button
            type="submit"
            class="{{ $labelClass }} preferences-label--compact preferences-chip preferences-chip--theme"
            title="{{ __('ui.theme') }}: {{ $currentThemeLabel }}"
            aria-label="{{ __('ui.theme') }}: {{ $currentThemeLabel }}"
            data-theme-toggle
            data-next-theme="{{ $nextThemePreference }}"
        >
            <span class="preferences-chip__glow" aria-hidden="true"></span>
            <span class="preferences-theme-stack" aria-hidden="true">
                <i class="fas fa-sun preferences-theme-icon preferences-theme-icon--sun"></i>
                <i class="fas fa-moon preferences-theme-icon preferences-theme-icon--moon"></i>
            </span>
            <span class="visually-hidden">{{ __('ui.theme') }}: {{ $currentThemeLabel }}</span>
        </button>
        <select name="theme" class="{{ $selectClass }} preferences-select--compact preferences-select--ghost" tabindex="-1" aria-hidden="true">
            @foreach(ui_theme_options() as $themeOption)
                <option value="{{ $themeOption }}" @selected($nextThemePreference === $themeOption)>{{ ui_theme_label($themeOption) }}</option>
            @endforeach
        </select>
    </form>
</div>
