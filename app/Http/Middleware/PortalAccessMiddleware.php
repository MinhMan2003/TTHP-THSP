<?php

namespace App\Http\Middleware;

use App\Support\PortalPublicRedirector;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PortalAccessMiddleware
{
    public function __construct(
        protected PortalPublicRedirector $portalPublicRedirector
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check() || Auth::guard('parent')->check() || $request->session()->has('portal_student_id')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng đăng nhập để tiếp tục truy cập cổng học phí.',
            ], 401);
        }

        if ($publicRedirect = $this->portalPublicRedirector->fromRelativeTarget($request->getRequestUri())) {
            return redirect()->to($publicRedirect);
        }

        return redirect()
            ->route('login', ['redirect' => $request->getRequestUri()])
            ->with('info', 'Vui lòng đăng nhập để tiếp tục truy cập cổng học phí.');
    }
}
