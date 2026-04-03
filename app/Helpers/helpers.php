<?php

if (!function_exists('format_price')) {
    function format_price($value)
    {
        return number_format((float) $value, 0, ',', '.') . ' đ';
    }
}

if (!function_exists('ui_locale_options')) {
    function ui_locale_options(): array
    {
        return array_keys(config('ui.locales', []));
    }
}

if (!function_exists('ui_theme_options')) {
    function ui_theme_options(): array
    {
        return array_keys(config('ui.themes', []));
    }
}

if (!function_exists('ui_default_theme')) {
    function ui_default_theme(): string
    {
        $defaultTheme = (string) config('ui.default_theme', 'light');

        return in_array($defaultTheme, ui_theme_options(), true)
            ? $defaultTheme
            : 'light';
    }
}

if (!function_exists('ui_normalize_theme')) {
    function ui_normalize_theme(mixed $theme): ?string
    {
        if (!is_string($theme) || $theme === '') {
            return null;
        }

        if ($theme === 'system') {
            return ui_default_theme();
        }

        return in_array($theme, ui_theme_options(), true) ? $theme : null;
    }
}

if (!function_exists('ui_current_locale')) {
    function ui_current_locale(): string
    {
        $locale = app()->getLocale();

        return in_array($locale, ui_locale_options(), true)
            ? $locale
            : (string) config('app.fallback_locale', 'vi');
    }
}

if (!function_exists('ui_theme_preference')) {
    function ui_theme_preference(): string
    {
        if (app()->bound('ui.theme.preference')) {
            return (string) app('ui.theme.preference');
        }

        $theme = session('ui_theme', config('ui.default_theme', 'light'));

        return ui_normalize_theme($theme) ?? ui_default_theme();
    }
}

if (!function_exists('ui_locale_label')) {
    function ui_locale_label(?string $locale = null): string
    {
        $locale = $locale ?: ui_current_locale();

        return trans('ui.locales.' . $locale);
    }
}

if (!function_exists('ui_locale_short')) {
    function ui_locale_short(?string $locale = null): string
    {
        $locale = $locale ?: ui_current_locale();

        return (string) config('ui.locales.' . $locale . '.short', strtoupper($locale));
    }
}

if (!function_exists('ui_theme_label')) {
    function ui_theme_label(?string $theme = null): string
    {
        $theme = $theme ?: ui_theme_preference();

        return trans('ui.themes.' . $theme);
    }
}

if (!function_exists('ui_theme_icon')) {
    function ui_theme_icon(?string $theme = null): string
    {
        $theme = $theme ?: ui_theme_preference();

        return (string) config('ui.themes.' . $theme . '.icon', 'fa-sun');
    }
}

if (!function_exists('generate_order_code')) {
    function generate_order_code()
    {
        $timestamp = now()->format('ymdHis');
        $suffix = str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT);

        return (int) ($timestamp . $suffix);
    }
}

if (!function_exists('number_to_vietnamese_words')) {
    function number_to_vietnamese_words($number)
    {
        $number = (int) round((float) $number);

        if ($number === 0) {
            return 'không đồng';
        }

        $digits = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
        $units = ['', ' nghìn', ' triệu', ' tỷ'];

        $readThreeDigits = function (int $value, bool $full = false) use ($digits): string {
            $hundreds = intdiv($value, 100);
            $tens = intdiv($value % 100, 10);
            $ones = $value % 10;
            $parts = [];

            if ($hundreds > 0 || $full) {
                $parts[] = $digits[$hundreds] . ' trăm';
            }

            if ($tens > 1) {
                $parts[] = $digits[$tens] . ' mươi';

                if ($ones === 1) {
                    $parts[] = 'mốt';
                } elseif ($ones === 4) {
                    $parts[] = 'tư';
                } elseif ($ones === 5) {
                    $parts[] = 'lăm';
                } elseif ($ones > 0) {
                    $parts[] = $digits[$ones];
                }
            } elseif ($tens === 1) {
                $parts[] = 'mười';

                if ($ones === 5) {
                    $parts[] = 'lăm';
                } elseif ($ones > 0) {
                    $parts[] = $digits[$ones];
                }
            } elseif ($ones > 0) {
                if ($hundreds > 0 || $full) {
                    $parts[] = 'lẻ';
                }

                if ($ones === 5 && ($hundreds > 0 || $full)) {
                    $parts[] = 'năm';
                } else {
                    $parts[] = $digits[$ones];
                }
            }

            return trim(implode(' ', $parts));
        };

        $groups = [];
        while ($number > 0) {
            $groups[] = $number % 1000;
            $number = intdiv($number, 1000);
        }

        $words = [];
        $groupCount = count($groups);

        for ($i = $groupCount - 1; $i >= 0; $i--) {
            $groupValue = $groups[$i];

            if ($groupValue === 0) {
                continue;
            }

            $full = $i < $groupCount - 1 && $groupValue < 100;
            $chunk = $readThreeDigits($groupValue, $full);
            $unit = $units[$i] ?? '';
            $words[] = trim($chunk . $unit);
        }

        return trim(implode(' ', $words)) . ' đồng';
    }
}
