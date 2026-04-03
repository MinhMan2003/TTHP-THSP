<?php

namespace App\Http\Middleware;

use App\Support\SiteMaintenance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceModeMiddleware
{
    public function __construct(private readonly SiteMaintenance $siteMaintenance)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->siteMaintenance->isEnabled() || $this->shouldBypass($request)) {
            return $next($request);
        }

        $state = $this->siteMaintenance->state();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $state['message'],
                'maintenance' => [
                    'enabled' => true,
                    'title' => $state['title'],
                    'estimated_back_at' => $state['estimated_back_at'],
                ],
            ], 503);
        }

        return response()->view('system.maintenance', [
            'maintenanceState' => $state,
            'currentPath' => $request->fullUrl(),
        ], 503);
    }

    private function shouldBypass(Request $request): bool
    {
        $patterns = (array) config('site_maintenance.except_routes', []);

        if (!empty($patterns) && $request->routeIs(...$patterns)) {
            return true;
        }

        $user = $request->user();

        return $user !== null
            && method_exists($user, 'canAccessAdminPanel')
            && $user->canAccessAdminPanel();
    }
}
