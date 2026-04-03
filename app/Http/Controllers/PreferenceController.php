<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    private const COOKIE_MINUTES = 525600;
    private const GUEST_LOCALE_PERSISTED = 'ui_guest_locale_persisted';

    public function update(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['nullable', Rule::in(ui_locale_options())],
            'theme' => ['nullable', Rule::in([...ui_theme_options(), 'system'])],
            'redirect_to' => ['nullable', 'string'],
        ]);

        $locale = $validated['locale'] ?? ui_current_locale();
        $theme = ui_normalize_theme($validated['theme'] ?? ui_theme_preference()) ?? ui_default_theme();

        $request->session()->put('ui_locale', $locale);
        $request->session()->put('ui_theme', $theme);

        $user = $request->user();
        if ($user) {
            $persistableAttributes = $this->resolvePersistableUserPreferences($user, $locale, $theme);

            if ($persistableAttributes !== []) {
                $user->fill($persistableAttributes);

                if ($user->isDirty(array_keys($persistableAttributes))) {
                    $user->save();
                }
            } else {
                Log::warning('Skipping user preference persistence because locale/theme columns are unavailable.', [
                    'user_id' => $user->getAuthIdentifier(),
                ]);
            }

            $request->session()->put('ui_preferences_owner', $this->resolvePreferenceOwnerKey($user));
        } else {
            $request->session()->forget('ui_preferences_owner');
            $request->session()->put(self::GUEST_LOCALE_PERSISTED, true);
            Cookie::queue(cookie(self::GUEST_LOCALE_PERSISTED, '1', self::COOKIE_MINUTES));
        }

        Cookie::queue(cookie('ui_locale', $locale, self::COOKIE_MINUTES));
        Cookie::queue(cookie('ui_theme', $theme, self::COOKIE_MINUTES));

        app()->setLocale($locale);

        $redirectTo = $this->sanitizeRedirectTarget($validated['redirect_to'] ?? null)
            ?: url()->previous()
            ?: route('home');

        return redirect($redirectTo)->with('success', __('ui.preferences_updated'));
    }

    private function sanitizeRedirectTarget(mixed $target): ?string
    {
        if (!is_string($target)) {
            return null;
        }

        $target = trim($target);

        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        return $target;
    }

    /**
     * @return array<string, string>
     */
    private function resolvePersistableUserPreferences(object $user, string $locale, string $theme): array
    {
        static $availableColumns = [];

        $table = method_exists($user, 'getTable') ? $user->getTable() : 'users';

        if (!isset($availableColumns[$table])) {
            $availableColumns[$table] = [
                'locale' => Schema::hasColumn($table, 'locale'),
                'theme' => Schema::hasColumn($table, 'theme'),
            ];
        }

        $attributes = [];

        if ($availableColumns[$table]['locale']) {
            $attributes['locale'] = $locale;
        }

        if ($availableColumns[$table]['theme']) {
            $attributes['theme'] = $theme;
        }

        return $attributes;
    }

    private function resolvePreferenceOwnerKey(object $user): string
    {
        $table = method_exists($user, 'getTable') ? $user->getTable() : 'users';
        $id = method_exists($user, 'getAuthIdentifier') ? $user->getAuthIdentifier() : null;

        return $table . ':' . $id;
    }
}
