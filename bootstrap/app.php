<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('tuition:backup-database')->dailyAt('02:30');
        $schedule->command('tuition:check-ops-readiness')->hourlyAt(15);
        $schedule->command('tuition:queue-reminders --mode=due --days=3')->dailyAt('07:00');
        $schedule->command('tuition:queue-reminders --mode=overdue')->dailyAt('07:30');
        $schedule->command('tuition:check-mail-queue-health')->everyThirtyMinutes();
        $schedule->command('tuition:prune-mail-failed-jobs --hours=168')->dailyAt('03:30');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\UseParentAuthGuard::class,
            \App\Http\Middleware\ApplyUserPreferences::class,
            \App\Http\Middleware\MaintenanceModeMiddleware::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
            \App\Http\Middleware\HtmlResponseMicroCache::class,
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'portal.access' => \App\Http\Middleware\PortalAccessMiddleware::class,
        ]);

        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                ], 419);
            }

            $referer = $request->headers->get('referer');
            $redirectTarget = is_string($referer) && trim($referer) !== ''
                ? $referer
                : route('home');

            return redirect()
                ->to($redirectTarget)
                ->withErrors([
                    'session' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
                ])
                ->withInput($request->except([
                    '_token',
                    'password',
                    'password_confirmation',
                    'current_password',
                    'password_verification_code',
                ]));
        });

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $exception, \Illuminate\Http\Request $request) {
            if ($request->is('profile/avatar')) {
                return redirect()
                    ->back()
                    ->withErrors([
                        'avatar' => 'Kích thước hình ảnh không được vượt quá 100MB.',
                    ]);
            }

            return null;
        });
    })->create();
