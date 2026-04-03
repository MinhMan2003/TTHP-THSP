<?php

namespace App\Http\Controllers;

use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\User;
use App\Services\ParentPortalService;
use App\Support\PortalPublicRedirector;
use App\Support\AuthPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    protected const LOGIN_MAX_ATTEMPTS = 5;
    protected const LOGIN_DECAY_SECONDS = 60;
    protected const RESET_LINK_MAX_ATTEMPTS = 3;
    protected const RESET_LINK_DECAY_SECONDS = 900;
    protected const RESET_PASSWORD_MAX_ATTEMPTS = 5;
    protected const RESET_PASSWORD_DECAY_SECONDS = 900;

    protected ParentPortalService $parentPortalService;
    protected PortalPublicRedirector $portalPublicRedirector;

    public function __construct(
        ParentPortalService $parentPortalService,
        PortalPublicRedirector $portalPublicRedirector
    )
    {
        $this->parentPortalService = $parentPortalService;
        $this->portalPublicRedirector = $portalPublicRedirector;
    }

    public function showLoginForm(Request $request)
    {
        $prefillStudentCode = trim((string) $request->query('student_code', ''));
        $redirectAfterLogin = $this->sanitizeRedirectTarget($request->query('redirect'));
        $redirectAfterLogin = $this->portalPublicRedirector->fromRelativeTarget($redirectAfterLogin) ?: $redirectAfterLogin;
        $preferredLoginTab = $this->resolveLoginTab($request->query('tab'));

        return view('auth.login', compact('prefillStudentCode', 'redirectAfterLogin', 'preferredLoginTab'));
    }

    public function showForgotPasswordForm(Request $request)
    {
        $passwordResetSource = $this->resolvePasswordResetSource($request->query('source'));

        return view('auth.forgot-password', compact('passwordResetSource'));
    }

    public function sendResetLink(Request $request)
    {
        $passwordResetSource = $this->resolvePasswordResetSource($request->input('source'));

        $validated = $request->validate([
            'email' => 'required|email|max:150',
            'student_code' => 'nullable|string|max:50',
            'source' => 'nullable|string',
        ], [
            'email.required' => 'Vui lòng nhập email để nhận liên kết đặt lại mật khẩu.',
            'email.email' => 'Email không đúng định dạng.',
        ]);

        $email = trim(mb_strtolower((string) $validated['email']));
        $studentCode = $this->normalizeStudentCode($validated['student_code'] ?? null);
        $throttleKey = $this->resetLinkThrottleKey($request, $passwordResetSource, $email, $studentCode);

        if ($response = $this->rateLimitResponse(
            $throttleKey,
            self::RESET_LINK_MAX_ATTEMPTS,
            'Bạn đã gửi quá nhiều yêu cầu khôi phục mật khẩu. Vui lòng thử lại sau :seconds giây.',
            'email'
        )) {
            return back()->withErrors($response)->withInput($request->only('email', 'student_code', 'source'));
        }

        RateLimiter::hit($throttleKey, self::RESET_LINK_DECAY_SECONDS);

        if ($passwordResetSource === 'portal') {
            return $this->sendPortalResetLink($request, $email, $studentCode);
        }

        return $this->sendStaffResetLink($request, $email);
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        $email = trim((string) $request->query('email', ''));
        $passwordResetSource = $this->resolvePasswordResetSourceForEmail($email, $request->query('source'));
        $studentCode = $this->normalizeStudentCode($request->query('student_code'));

        return view('auth.reset-password', compact('token', 'email', 'passwordResetSource', 'studentCode'));
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:150',
            'student_code' => 'nullable|string|max:50',
            'password' => ['required', 'confirmed', AuthPassword::rule()],
            'source' => 'nullable|string',
        ], [
            'email.required' => 'Vui lòng nhập email của tài khoản cần đặt lại mật khẩu.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.confirmed' => 'Xác nhận mật khẩu chưa khớp.',
            'password.min' => AuthPassword::description(),
            'password.letters' => AuthPassword::description(),
            'password.mixed' => AuthPassword::description(),
            'password.numbers' => AuthPassword::description(),
        ]);

        $normalizedEmail = trim(mb_strtolower((string) $validated['email']));
        $studentCode = $this->normalizeStudentCode($validated['student_code'] ?? null);
        $passwordResetSource = $this->resolvePasswordResetSourceForEmail($normalizedEmail, $validated['source'] ?? null);
        $throttleKey = $this->resetPasswordThrottleKey($request, $passwordResetSource, $normalizedEmail, $studentCode);

        if ($response = $this->rateLimitResponse(
            $throttleKey,
            self::RESET_PASSWORD_MAX_ATTEMPTS,
            'Bạn đã thử đặt lại mật khẩu quá nhiều lần. Vui lòng thử lại sau :seconds giây.',
            'email'
        )) {
            return back()->withErrors($response)->withInput($request->only('email', 'student_code', 'source'));
        }

        if ($passwordResetSource === 'portal' && !$studentCode) {
            $parentUser = $this->resolveParentPortalUser($normalizedEmail);

            if ($parentUser) {
                $status = $this->resetParentAccountPassword($normalizedEmail, [
                    'password' => $validated['password'],
                    'password_confirmation' => (string) $request->input('password_confirmation'),
                    'token' => $validated['token'],
                ]);

                if ($status === Password::PASSWORD_RESET) {
                    RateLimiter::clear($throttleKey);

                    return redirect()
                        ->route('login', ['tab' => 'portal'])
                        ->with('success', 'Mật khẩu phụ huynh đã được đặt lại thành công. Bạn có thể đăng nhập lại ngay.');
                }

                RateLimiter::hit($throttleKey, self::RESET_PASSWORD_DECAY_SECONDS);

                return back()
                    ->withErrors([
                        'email' => $this->translatePasswordResetStatus($status),
                    ])
                    ->withInput($request->only('email', 'student_code', 'source'));
            }
        }

        if ($passwordResetSource === 'portal') {
            $status = $this->resetPortalPassword(
                $normalizedEmail,
                (string) $validated['token'],
                (string) $validated['password'],
                $studentCode
            );

            if ($status === Password::PASSWORD_RESET) {
                RateLimiter::clear($throttleKey);

                return redirect()
                    ->route('login', ['tab' => 'portal'])
                    ->with('success', 'Mật khẩu học sinh đã được đặt lại thành công. Bạn có thể đăng nhập lại ngay.');
            }

            RateLimiter::hit($throttleKey, self::RESET_PASSWORD_DECAY_SECONDS);

            return back()
                ->withErrors([
                    'email' => $this->translatePasswordResetStatus($status),
                ])
                ->withInput($request->only('email', 'student_code', 'source'));
        }

        $status = Password::reset(
            [
                'email' => $normalizedEmail,
                'password' => $validated['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            RateLimiter::clear($throttleKey);

            return redirect()
                ->route('login', ['tab' => $passwordResetSource])
                ->with('success', 'Mật khẩu đã được đặt lại thành công. Bạn có thể đăng nhập lại ngay.');
        }

        RateLimiter::hit($throttleKey, self::RESET_PASSWORD_DECAY_SECONDS);

        return back()
            ->withErrors([
                'email' => $this->translatePasswordResetStatus($status),
            ])
            ->withInput($request->only('email', 'student_code', 'source'));
    }

    public function login(Request $request)
    {
        try {
            $loginType = $request->input('login_type', 'portal');

            if ($loginType === 'staff') {
                return $this->loginStaff($request);
            }

            return $this->loginPortal($request);
        } catch (QueryException $exception) {
            Log::error('Login failed because the database is unavailable.', [
                'login_type' => $request->input('login_type', 'portal'),
                'identifier' => $request->input('identifier') ?: $request->input('email'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->databaseUnavailableResponse($request);
        } catch (Throwable $exception) {
            Log::error('Login failed unexpectedly.', [
                'login_type' => $request->input('login_type', 'portal'),
                'identifier' => $request->input('identifier') ?: $request->input('email'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->unexpectedLoginFailureResponse($request);
        }
    }

    protected function loginPortal(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max:150',
            'password' => 'required|string',
        ], [
            'identifier.required' => 'Mã học sinh hoặc email phụ huynh là bắt buộc.',
            'password.required' => 'Mật khẩu là bắt buộc.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('password'));
        }

        $rawIdentifier = trim((string) $request->input('identifier', ''));
        $identifier = str_contains($rawIdentifier, '@')
            ? trim(mb_strtolower($rawIdentifier))
            : mb_strtoupper($rawIdentifier);
        $throttleKey = $this->loginThrottleKey($request, 'portal', $identifier);

        if ($response = $this->rateLimitResponse(
            $throttleKey,
            self::LOGIN_MAX_ATTEMPTS,
            'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau :seconds giây.',
            'identifier'
        )) {
            return back()->withErrors($response)->withInput($request->except('password'));
        }

        if (str_contains($identifier, '@')) {
            if ($parentUser = $this->attemptParentPortalLogin($identifier, (string) $request->input('password'))) {
                RateLimiter::clear($throttleKey);

                return $this->completeParentPortalLogin($request, $parentUser);
            }
        } elseif ($student = $this->attemptStudentPortalLogin($identifier, (string) $request->input('password'))) {
            RateLimiter::clear($throttleKey);

            return $this->completePortalLogin($request, $student);
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        return back()->withErrors([
            'identifier' => 'Thông tin đăng nhập không chính xác.',
        ])->withInput($request->except('password'));
    }

    protected function attemptStudentPortalLogin(string $identifier, string $password): ?Student
    {
        $student = Student::query()
            ->where('student_code', mb_strtoupper($identifier))
            ->where('status', true)
            ->first();

        if (!$student || !$this->studentPasswordMatches($student, $password)) {
            return null;
        }

        return $student;
    }

    protected function attemptParentPortalLogin(string $identifier, string $password): ?ParentAccount
    {
        $parentUser = $this->resolveParentPortalUser($identifier);

        if (!$this->parentPortalService->parentPasswordMatches($parentUser, $password)) {
            return null;
        }

        return $parentUser;
    }

    protected function completePortalLogin(Request $request, Student $student)
    {
        Auth::guard('web')->logout();
        Auth::guard('parent')->logout();

        $this->clearPortalSession($request);
        $request->session()->regenerate();
        $request->session()->put([
            'portal_student_id' => $student->id,
            'portal_student_code' => $student->student_code,
            'portal_student_name' => $student->fullname,
            'portal_student_avatar' => $student->avatar,
        ]);

        return $this->portalRedirectResponse($request);
    }

    protected function completeParentPortalLogin(Request $request, ParentAccount $parentUser)
    {
        Auth::guard('web')->logout();
        Auth::guard('parent')->logout();

        $this->clearPortalSession($request);
        $request->session()->regenerate();
        Auth::guard('parent')->login($parentUser, $request->boolean('remember'));
        Auth::shouldUse('parent');

        $activeStudent = $this->parentPortalService->resolveActiveStudent($parentUser);

        if ($activeStudent) {
            $request->session()->put(ParentPortalService::ACTIVE_STUDENT_SESSION_KEY, $activeStudent->id);
        }

        return $this->portalRedirectResponse($request);
    }

    protected function studentPasswordMatches(Student $student, string $password): bool
    {
        $password = trim($password);

        if ($password === '') {
            return false;
        }

        $storedPassword = trim((string) ($student->portal_password ?? ''));

        if ($storedPassword !== '' && hash_equals($storedPassword, $password)) {
            return true;
        }

        if ($storedPassword !== '' && password_get_info($storedPassword)['algo'] !== null && Hash::check($password, $storedPassword)) {
            return true;
        }

        $defaultPassword = $this->resolveStudentDefaultPassword($student);

        return $defaultPassword !== '' && hash_equals($defaultPassword, $password);
    }

    protected function loginStaff(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'email.required' => 'Tài khoản là bắt buộc.',
            'password.required' => 'Mật khẩu là bắt buộc.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $identifier = trim((string) $request->input('email', ''));
        $remember = $request->boolean('remember');
        $throttleKey = $this->loginThrottleKey($request, 'staff', $identifier);

        if ($response = $this->rateLimitResponse(
            $throttleKey,
            self::LOGIN_MAX_ATTEMPTS,
            'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau :seconds giây.',
            'email'
        )) {
            return back()->withErrors($response)->withInput($request->except('password'));
        }

        $user = $this->resolveStaffUserFromIdentifier($identifier);

        if ($user && Hash::check((string) $request->password, (string) $user->password)) {
            $this->clearPortalSession($request);

            Auth::guard('parent')->logout();
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
            RateLimiter::clear($throttleKey);

            if (Auth::guard('web')->user()?->canAccessAdminPanel()) {
                return redirect()->route('admin.tuition.dashboard')
                    ->with('welcome_message', 'Đăng nhập thành công.')
                    ->with('show_welcome_screen', true);
            }

            Auth::guard('web')->logout();

            return back()->withErrors([
                'email' => 'Tài khoản này không thuộc khu đăng nhập nội bộ.',
            ])->withInput($request->except('password'));
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        return back()->withErrors([
            'email' => 'Thông tin đăng nhập không chính xác.',
        ])->withInput();
    }

    protected function resolveStaffUserFromIdentifier(string $identifier): ?User
    {
        $normalizedIdentifier = mb_strtolower(trim($identifier));

        if ($normalizedIdentifier === '') {
            return null;
        }

        $staffUsers = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->orderByRaw("CASE `role` WHEN 'admin' THEN 0 WHEN 'accountant' THEN 1 ELSE 2 END")
            ->get();

        $exactMatch = $staffUsers->first(function (User $user) use ($normalizedIdentifier) {
            $normalizedEmail = mb_strtolower(trim((string) $user->email));
            $emailLocalPart = Str::before($normalizedEmail, '@');

            return $normalizedEmail === $normalizedIdentifier || $emailLocalPart === $normalizedIdentifier;
        });

        if ($exactMatch) {
            return $exactMatch;
        }

        return $staffUsers->first(function (User $user) use ($normalizedIdentifier) {
            if (in_array($normalizedIdentifier, ['admin', 'administrator'], true) && $user->role === User::ROLE_ADMIN) {
                return true;
            }

            return in_array($normalizedIdentifier, ['ketoan', 'accountant'], true)
                && $user->role === User::ROLE_ACCOUNTANT;
        });
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::guard('parent')->logout();

        $this->clearPortalSession($request);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Đăng xuất thành công.');
    }

    protected function resolveStudentDefaultPassword(Student $student): string
    {
        return $student->birthdate?->format('dmY') ?: $student->student_code;
    }

    protected function clearPortalSession(Request $request): void
    {
        $request->session()->forget([
            'portal_student_id',
            'portal_student_code',
            'portal_student_name',
            'portal_student_avatar',
            ParentPortalService::ACTIVE_STUDENT_SESSION_KEY,
        ]);
    }

    protected function portalRedirectResponse(Request $request)
    {
        $redirectTarget = $this->sanitizeRedirectTarget($request->input('redirect_to'));
        $redirectTarget = $this->portalPublicRedirector->fromRelativeTarget($redirectTarget) ?: $redirectTarget;

        if ($redirectTarget) {
            return redirect()->to($redirectTarget)
                ->with('welcome_message', 'Đăng nhập thành công.')
                ->with('show_welcome_screen', true);
        }

        return redirect()->intended($this->defaultPortalRedirectPath())
            ->with('welcome_message', 'Đăng nhập thành công.')
            ->with('show_welcome_screen', true);
    }

    protected function defaultPortalRedirectPath(): string
    {
        return route('home');
    }

    protected function sanitizeRedirectTarget($target): ?string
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

    protected function resolveLoginTab($tab): string
    {
        return in_array($tab, ['portal', 'staff'], true) ? $tab : 'portal';
    }

    protected function resolvePasswordResetSource($source): string
    {
        return in_array($source, ['portal', 'staff'], true) ? $source : 'portal';
    }

    protected function resolvePasswordResetSourceForEmail(string $email, $source = null): string
    {
        $email = trim(mb_strtolower($email));

        if (in_array($source, ['portal', 'staff'], true)) {
            return $this->resolvePasswordResetSource($source);
        }

        $resolvedSource = $this->resolvePasswordResetSource($source);

        if ($resolvedSource === 'staff' || $email === '') {
            return $resolvedSource;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user?->canAccessAdminPanel()) {
            return 'staff';
        }

        if (ParentAccount::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return 'portal';
        }

        if (!$user) {
            return $resolvedSource;
        }

        return 'portal';
    }

    protected function sendStaffResetLink(Request $request, string $email)
    {
        $user = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->where(function ($query) use ($email) {
                $query->whereRaw('LOWER(recovery_email) = ?', [$email])
                    ->orWhereRaw('LOWER(email) = ?', [$email]);
            })
            ->first();

        if (!$user) {
            return back()->with('status', 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư đến và thư rác.');
        }

        try {
            $token = Password::broker()->createToken($user);
            $user->sendPasswordResetNotification($token);

            return back()->with('status', 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư đến và thư rác.');
        } catch (Throwable $exception) {
            Log::error('Staff password reset link could not be sent.', [
                'account_email' => $user->email,
                'recovery_email' => $user->recovery_email,
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withErrors([
                    'email' => 'Không thể gửi liên kết đặt lại mật khẩu lúc này. Vui lòng thử lại sau.',
                ])
                ->withInput($request->only('email', 'source'));
        }
    }

    protected function sendPortalResetLink(Request $request, string $email, ?string $studentCode = null)
    {
        $parentUser = $studentCode ? null : $this->resolveParentPortalUser($email);

        if ($parentUser) {
            try {
                $token = Password::broker('parents')->createToken($parentUser);
                $parentUser->sendPasswordResetNotification($token);

                return back()->with('status', 'Nếu email tồn tại trong cổng tra cứu, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư đến và thư rác.');
            } catch (Throwable $exception) {
                Log::error('Parent portal password reset link could not be sent.', [
                    'account_email' => $parentUser->email,
                    'exception' => $exception->getMessage(),
                ]);

                return back()
                    ->withErrors([
                        'email' => 'Không thể gửi liên kết đặt lại mật khẩu lúc này. Vui lòng thử lại sau.',
                    ])
                    ->withInput($request->only('email', 'student_code', 'source'));
            }
        }

        $students = $this->resolvePortalStudentsFromRecoveryEmail($email, $studentCode);

        if ($students->isEmpty()) {
            return back()->with('status', 'Nếu email tồn tại trong hồ sơ học sinh, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư đến và thư rác.');
        }

        $expireMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        try {
            foreach ($students as $student) {
                $token = Str::random(64);
                $resetUrl = route('password.reset', [
                    'token' => $token,
                    'email' => $email,
                    'source' => 'portal',
                    'student_code' => $student->student_code,
                ]);

                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $this->portalPasswordResetKey($email, (string) $student->student_code)],
                    [
                        'token' => Hash::make($token),
                        'created_at' => now(),
                    ]
                );

                Mail::send('emails.portal-password-reset', [
                    'student' => $student,
                    'resetUrl' => $resetUrl,
                    'expireMinutes' => $expireMinutes,
                    'recoveryEmail' => $email,
                ], function ($message) use ($email, $student) {
                    $message->to($email, $student->fullname)
                        ->subject('Khôi phục mật khẩu cổng học sinh');
                });
            }

            return back()->with('status', 'Nếu email tồn tại trong hồ sơ học sinh, liên kết đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư đến và thư rác.');
        } catch (Throwable $exception) {
            Log::error('Portal password reset link could not be sent.', [
                'recovery_email' => $email,
                'student_codes' => $students->pluck('student_code')->all(),
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withErrors([
                    'email' => 'Không thể gửi liên kết đặt lại mật khẩu lúc này. Vui lòng thử lại sau.',
                ])
                ->withInput($request->only('email', 'student_code', 'source'));
        }
    }

    protected function resetPortalPassword(string $email, string $token, string $password, ?string $studentCode = null): string
    {
        $student = $this->resolvePortalStudentFromRecoveryEmail($email, $studentCode);
        $candidateKeys = $this->portalPasswordResetCandidateKeys($email, $studentCode, $student);
        $resetToken = DB::table('password_reset_tokens')
            ->whereIn('email', $candidateKeys)
            ->get()
            ->first(function ($entry) use ($token) {
                return is_string($entry->token ?? null) && Hash::check($token, $entry->token);
            });

        if (!$resetToken) {
            return Password::INVALID_TOKEN;
        }

        $expireMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
        $createdAt = $resetToken->created_at ? Carbon::parse($resetToken->created_at) : null;

        if (!$createdAt || $createdAt->addMinutes($expireMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $resetToken->email)->delete();

            return Password::INVALID_TOKEN;
        }

        if (!$student) {
            return Password::INVALID_USER;
        }

        $student->forceFill([
            'portal_password' => Hash::make($password),
        ])->save();

        DB::table('password_reset_tokens')->whereIn('email', $candidateKeys)->delete();

        return Password::PASSWORD_RESET;
    }

    protected function resetParentAccountPassword(string $email, array $credentials): string
    {
        return Password::broker('parents')->reset(
            array_merge($credentials, ['email' => $email]),
            function (ParentAccount $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );
    }

    protected function resolvePortalStudentFromRecoveryEmail(string $email, ?string $studentCode = null): ?Student
    {
        $students = $this->resolvePortalStudentsFromRecoveryEmail($email, $studentCode);

        if ($studentCode) {
            return $students->first();
        }

        return $students->count() === 1 ? $students->first() : null;
    }

    protected function resolvePortalStudentsFromRecoveryEmail(string $email, ?string $studentCode = null)
    {
        $normalizedEmail = trim(mb_strtolower($email));
        $normalizedStudentCode = $this->normalizeStudentCode($studentCode);

        if ($normalizedEmail === '') {
            return collect();
        }

        return Student::query()
            ->where('status', true)
            ->where(function ($query) use ($normalizedEmail) {
                $query->where('email', $normalizedEmail)
                    ->orWhere('parent_email', $normalizedEmail);
            })
            ->when($normalizedStudentCode, function ($query) use ($normalizedStudentCode) {
                $query->where('student_code', $normalizedStudentCode);
            })
            ->get();
    }

    protected function resolveParentPortalUser(string $email): ?ParentAccount
    {
        $normalizedEmail = $this->parentPortalService->normalizeEmail($email);

        if (!$normalizedEmail) {
            return null;
        }

        return ParentAccount::query()
            ->where('email', $normalizedEmail)
            ->first();
    }

    protected function normalizeStudentCode($studentCode): ?string
    {
        $normalizedStudentCode = mb_strtoupper(trim((string) $studentCode));

        return $normalizedStudentCode === '' ? null : mb_substr($normalizedStudentCode, 0, 50);
    }

    protected function portalPasswordResetKey(string $email, string $studentCode): string
    {
        return 'portal::' . trim(mb_strtolower($email)) . '::' . mb_strtoupper(trim($studentCode));
    }

    protected function portalPasswordResetCandidateKeys(string $email, ?string $studentCode = null, ?Student $student = null): array
    {
        $keys = [trim(mb_strtolower($email))];
        $normalizedStudentCode = $this->normalizeStudentCode($studentCode ?: $student?->student_code);

        if ($normalizedStudentCode) {
            $keys[] = $this->portalPasswordResetKey($email, $normalizedStudentCode);
        }

        return array_values(array_unique(array_filter($keys)));
    }

    protected function translatePasswordResetStatus(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.',
            Password::INVALID_USER => 'Không tìm thấy tài khoản phù hợp với email này.',
            default => 'Không thể đặt lại mật khẩu. Vui lòng thử lại.',
        };
    }

    protected function databaseUnavailableResponse(Request $request)
    {
        return back()->withErrors([
            'login' => 'Hệ thống đăng nhập đang tạm thời gián đoạn do không kết nối được dữ liệu. Vui lòng thử lại sau ít phút.',
        ])->withInput($request->except('password'));
    }

    protected function unexpectedLoginFailureResponse(Request $request)
    {
        return back()->withErrors([
            'login' => 'Đăng nhập chưa thể hoàn tất do lỗi hệ thống. Vui lòng thử lại sau.',
        ])->withInput($request->except('password'));
    }

    protected function loginThrottleKey(Request $request, string $type, string $identifier): string
    {
        return strtolower($type) . '|login|' . sha1(mb_strtolower(trim($identifier)) . '|' . $request->ip());
    }

    protected function resetLinkThrottleKey(Request $request, string $source, string $email, ?string $studentCode = null): string
    {
        return strtolower($source) . '|password-link|' . sha1($email . '|' . ($studentCode ?? '-') . '|' . $request->ip());
    }

    protected function resetPasswordThrottleKey(Request $request, string $source, string $email, ?string $studentCode = null): string
    {
        return strtolower($source) . '|password-reset|' . sha1($email . '|' . ($studentCode ?? '-') . '|' . $request->ip());
    }

    protected function rateLimitResponse(string $key, int $maxAttempts, string $message, string $field): ?array
    {
        if (!RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return null;
        }

        $seconds = RateLimiter::availableIn($key);

        return [
            $field => str_replace(':seconds', (string) $seconds, $message),
        ];
    }
}
