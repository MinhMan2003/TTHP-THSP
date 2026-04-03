<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HtmlResponseMicroCache
{
    protected const CACHE_TTL_SECONDS = 10;

    /**
     * @var list<string>
     */
    protected const ROUTE_NAMES = [
        'home',
        'about',
        'contact',
        'blog.index',
        'blog.show',
        'admin.tuition.students.index',
        'profile.show',
        'tuition.lookup',
        'tuition.payment',
        'tuition.history',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->shouldUseCache($request)) {
            return $next($request);
        }

        $cacheKey = $this->cacheKey($request);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && isset($cached['content'], $cached['content_type'])) {
            $response = response($cached['content'], 200, [
                'Content-Type' => (string) $cached['content_type'],
            ]);
            $response->headers->set('X-Microcache', 'HIT');

            return $response;
        }

        $response = $next($request);

        if ($this->shouldStoreResponse($request, $response)) {
            Cache::put($cacheKey, [
                'content' => $response->getContent(),
                'content_type' => $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
            ], now()->addSeconds(self::CACHE_TTL_SECONDS));
            $response->headers->set('X-Microcache', 'MISS');
        }

        return $response;
    }

    protected function shouldUseCache(Request $request): bool
    {
        if (app()->environment('testing')) {
            return false;
        }

        if (!$request->isMethodCacheable()) {
            return false;
        }

        if ($request->expectsJson() || $request->ajax()) {
            return false;
        }

        $routeName = $request->route()?->getName();

        if (!is_string($routeName) || !in_array($routeName, self::ROUTE_NAMES, true)) {
            return false;
        }

        if (!$request->hasSession() || $this->hasSessionFeedback($request)) {
            return false;
        }

        return str_contains((string) $request->header('Accept', 'text/html'), 'text/html');
    }

    protected function shouldStoreResponse(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if ($this->hasSessionFeedback($request)) {
            return false;
        }

        return str_contains((string) $response->headers->get('Content-Type', ''), 'text/html');
    }

    protected function hasSessionFeedback(Request $request): bool
    {
        $session = $request->session();

        if ($session->get('errors') || $session->hasOldInput()) {
            return true;
        }

        foreach (['success', 'error', 'info', 'warning', 'status', 'success_modal'] as $key) {
            if ($session->has($key)) {
                return true;
            }
        }

        return false;
    }

    protected function cacheKey(Request $request): string
    {
        return implode(':', [
            'html-microcache',
            (string) $request->route()?->getName(),
            sha1((string) $request->fullUrl()),
            (string) app()->getLocale(),
            (string) ($request->session()->getId() ?: 'guest'),
            (string) ($request->user()?->getAuthIdentifier() ?? 0),
            (string) $request->session()->get('portal_student_id', 0),
            (string) $request->session()->get('portal_parent_student_id', 0),
            (string) $request->session()->get('html_microcache_version', 0),
            (string) ui_theme_preference(),
        ]);
    }
}
