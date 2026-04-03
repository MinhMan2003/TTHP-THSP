<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserPreferences
{
    private const SESSION_LOCALE = 'ui_locale';
    private const SESSION_THEME = 'ui_theme';
    private const SESSION_OWNER = 'ui_preferences_owner';
    private const SESSION_GUEST_LOCALE_PERSISTED = 'ui_guest_locale_persisted';
    private const COOKIE_LOCALE = 'ui_locale';
    private const COOKIE_THEME = 'ui_theme';
    private const COOKIE_GUEST_LOCALE_PERSISTED = 'ui_guest_locale_persisted';
    private const COOKIE_MINUTES = 525600;

    public function handle(Request $request, Closure $next): Response
    {
        [$locale, $theme, $ownerId] = $this->resolvePreferences($request);

        app()->setLocale($locale);
        app()->instance('ui.theme.preference', $theme);
        Carbon::setLocale($locale);

        if ($request->hasSession()) {
            $session = $request->session();

            if ($session->get(self::SESSION_LOCALE) !== $locale) {
                $session->put(self::SESSION_LOCALE, $locale);
            }

            if ($session->get(self::SESSION_THEME) !== $theme) {
                $session->put(self::SESSION_THEME, $theme);
            }

            $currentOwnerId = $session->get(self::SESSION_OWNER);

            if ($ownerId) {
                if ($currentOwnerId !== $ownerId) {
                    $session->put(self::SESSION_OWNER, $ownerId);
                }
            } elseif ($currentOwnerId !== null) {
                $session->forget(self::SESSION_OWNER);
            }
        }

        $this->queueCookieIfChanged($request, self::COOKIE_LOCALE, $locale);
        $this->queueCookieIfChanged($request, self::COOKIE_THEME, $theme);

        return $next($request);
    }

    /**
     * @return array{0:string,1:string,2:string|null}
     */
    private function resolvePreferences(Request $request): array
    {
        $user = $request->user();
        $userId = $user?->getAuthIdentifier();
        $userOwnerKey = $user ? $this->resolveOwnerKey($user) : null;
        $sessionOwnerId = $request->session()->get(self::SESSION_OWNER);

        $sessionLocale = $this->normalizeLocale($request->session()->get(self::SESSION_LOCALE));
        $cookieLocale = $this->normalizeLocale($request->cookie(self::COOKIE_LOCALE));
        $userLocale = $this->normalizeLocale($user?->locale);

        $sessionTheme = $this->normalizeTheme($request->session()->get(self::SESSION_THEME));
        $cookieTheme = $this->normalizeTheme($request->cookie(self::COOKIE_THEME));
        $userTheme = $this->normalizeTheme($user?->theme);

        if ($userId) {
            $locale = $sessionOwnerId === $userOwnerKey
                ? ($sessionLocale ?? $userLocale ?? $cookieLocale ?? $this->defaultLocale())
                : ($userLocale ?? $sessionLocale ?? $cookieLocale ?? $this->defaultLocale());

            $theme = $sessionOwnerId === $userOwnerKey
                ? ($sessionTheme ?? $userTheme ?? $cookieTheme ?? $this->defaultTheme())
                : ($userTheme ?? $sessionTheme ?? $cookieTheme ?? $this->defaultTheme());

            return [$locale, $theme, $userOwnerKey];
        }

        $locale = $this->guestLocaleIsPersisted($request)
            ? ($sessionLocale ?? $cookieLocale ?? $this->defaultLocale())
            : $this->defaultLocale();
        $theme = $sessionTheme ?? $cookieTheme ?? $this->defaultTheme();

        return [$locale, $theme, null];
    }

    private function resolveOwnerKey(object $user): string
    {
        $table = method_exists($user, 'getTable') ? $user->getTable() : 'users';
        $id = method_exists($user, 'getAuthIdentifier') ? $user->getAuthIdentifier() : null;

        return $table . ':' . $id;
    }

    private function guestLocaleIsPersisted(Request $request): bool
    {
        return filter_var($request->session()->get(self::SESSION_GUEST_LOCALE_PERSISTED), FILTER_VALIDATE_BOOLEAN)
            || $request->cookie(self::COOKIE_GUEST_LOCALE_PERSISTED) === '1';
    }

    private function normalizeLocale(mixed $locale): ?string
    {
        return is_string($locale) && in_array($locale, ui_locale_options(), true)
            ? $locale
            : null;
    }

    private function normalizeTheme(mixed $theme): ?string
    {
        return ui_normalize_theme($theme);
    }

    private function defaultLocale(): string
    {
        return (string) config('app.locale', 'vi');
    }

    private function defaultTheme(): string
    {
        return ui_default_theme();
    }

    private function queueCookieIfChanged(Request $request, string $name, string $value): void
    {
        if ($request->cookie($name) === $value) {
            return;
        }

        Cookie::queue(cookie($name, $value, self::COOKIE_MINUTES));
    }
}
