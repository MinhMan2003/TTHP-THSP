<?php

namespace App\Http\Controllers;

use App\Mail\ProfilePasswordVerificationCodeMail;
use App\Models\Student;
use App\Models\User;
use App\Services\ParentPortalService;
use App\Support\AuthPassword;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class ProfileController extends Controller
{
    protected const PROFILE_EMAIL_CODE_EXPIRE_MINUTES = 10;
    protected const PROFILE_EMAIL_CODE_SEND_MAX_ATTEMPTS = 3;
    protected const PROFILE_EMAIL_CODE_SEND_DECAY_SECONDS = 600;
    protected const PROFILE_EMAIL_CODE_VERIFY_MAX_ATTEMPTS = 5;
    protected const PROFILE_EMAIL_CODE_VERIFY_DECAY_SECONDS = 600;
    protected const PASSWORD_EMAIL_CODE_EXPIRE_MINUTES = 10;
    protected const PASSWORD_EMAIL_CODE_SEND_MAX_ATTEMPTS = 3;
    protected const PASSWORD_EMAIL_CODE_SEND_DECAY_SECONDS = 600;
    protected const PASSWORD_EMAIL_CODE_VERIFY_MAX_ATTEMPTS = 5;
    protected const PASSWORD_EMAIL_CODE_VERIFY_DECAY_SECONDS = 600;

    protected ParentPortalService $parentPortalService;

    public function __construct(ParentPortalService $parentPortalService)
    {
        $this->parentPortalService = $parentPortalService;
    }

    public function show(Request $request)
    {
        $authUser = $request->user();
        $portalStudent = $this->resolvePortalStudent($request);
        $parentStudents = $authUser?->isParent()
            ? $this->parentPortalService->studentsForUser($authUser)
            : collect();
        $student = $authUser?->isParent()
            ? $this->parentPortalService->resolveActiveStudent(
                $authUser,
                $request->session()->get(ParentPortalService::ACTIVE_STUDENT_SESSION_KEY)
            )
            : ($authUser?->student ?: $portalStudent);
        $passwordVerificationEmailMask = $authUser?->canAccessAdminPanel()
            ? $this->maskEmail($this->resolvePasswordVerificationEmail($authUser))
            : null;

        if ($authUser?->isParent()) {
            $activeStudentSessionKey = ParentPortalService::ACTIVE_STUDENT_SESSION_KEY;
            $currentActiveStudentId = (int) $request->session()->get($activeStudentSessionKey, 0);

            if ($student) {
                if ($currentActiveStudentId !== (int) $student->id) {
                    $request->session()->put($activeStudentSessionKey, $student->id);
                }
            } elseif ($request->session()->has($activeStudentSessionKey)) {
                $request->session()->forget($activeStudentSessionKey);
            }
        }

        return view('profile.show', compact(
            'authUser',
            'portalStudent',
            'student',
            'parentStudents',
            'passwordVerificationEmailMask'
        ));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 403);

        $rules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+(?:@[A-Za-z0-9.-]+\.[A-Za-z]{2,})?$/', 'unique:users,email,' . $user->id],
            'recovery_email' => 'nullable|email|max:255|unique:users,recovery_email,' . $user->id,
        ];
        $messages = [];
        $verifyThrottleKey = null;
        $verificationDestinationEmail = null;

        if ($user->canAccessAdminPanel()) {
            $verifyThrottleKey = $this->profileVerificationVerifyThrottleKey($request, $user->id);

            if ($response = $this->profileRateLimitResponse(
                $verifyThrottleKey,
                self::PROFILE_EMAIL_CODE_VERIFY_MAX_ATTEMPTS,
                $this->profileSecurityText('profile_code_verify_rate_limited'),
                'profile_verification_code'
            )) {
                return redirect()->back()
                    ->withErrors($response)
                    ->withInput($request->except('profile_verification_code'));
            }

            $rules['profile_verification_code'] = ['required', 'digits:6'];
            $messages['profile_verification_code.required'] = $this->profileSecurityText('profile_code_required');
            $messages['profile_verification_code.digits'] = $this->profileSecurityText('profile_code_digits');
        }

        $request->validate($rules, $messages);

        if ($user->canAccessAdminPanel()) {
            $verificationDestinationEmail = $this->resolveProfileUpdateVerificationEmail($user, $request);

            if (!$this->profileVerificationCodeMatches(
                $user,
                (string) $request->input('profile_verification_code'),
                $verificationDestinationEmail
            )) {
                RateLimiter::hit($verifyThrottleKey, self::PROFILE_EMAIL_CODE_VERIFY_DECAY_SECONDS);

                return redirect()->back()
                    ->withErrors([
                        'profile_verification_code' => $this->profileSecurityText('profile_code_invalid'),
                    ])
                    ->withInput($request->except('profile_verification_code'));
            }
        }

        $user->update([
            'name' => $request->name,
            'email' => trim(mb_strtolower((string) $request->email)),
            'recovery_email' => filled($request->recovery_email)
                ? trim(mb_strtolower((string) $request->recovery_email))
                : null,
        ]);

        $this->clearProfileVerificationCode($user);
        $this->clearPasswordVerificationCode($user);

        if ($verifyThrottleKey) {
            RateLimiter::clear($verifyThrottleKey);
        }

        $this->bumpHtmlMicrocacheVersion($request);

        return redirect()->back()->with('success_modal', $this->buildSuccessModal(__('profile.messages.profile_updated')));
    }

    public function sendProfileUpdateVerificationCode(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->canAccessAdminPanel(), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+(?:@[A-Za-z0-9.-]+\.[A-Za-z]{2,})?$/', 'unique:users,email,' . $user->id],
            'recovery_email' => 'nullable|email|max:255|unique:users,recovery_email,' . $user->id,
        ]);

        $destinationEmail = $this->resolveProfileUpdateVerificationEmail($user, $request);

        if (!$destinationEmail) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->profileSecurityText('profile_code_missing_email'),
                ], 422);
            }

            return redirect()->back()->withErrors([
                'profile_verification_code' => $this->profileSecurityText('profile_code_missing_email'),
            ]);
        }

        $sendThrottleKey = $this->profileVerificationSendThrottleKey($request, $user->id);

        if ($response = $this->profileRateLimitResponse(
            $sendThrottleKey,
            self::PROFILE_EMAIL_CODE_SEND_MAX_ATTEMPTS,
            $this->profileSecurityText('profile_code_send_rate_limited'),
            'profile_verification_code'
        )) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $response['profile_verification_code'] ?? $this->profileSecurityText('profile_code_send_rate_limited'),
                    'errors' => $response,
                ], 429);
            }

            return redirect()->back()->withErrors($response);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($destinationEmail)->send(
                new ProfilePasswordVerificationCodeMail(
                    userName: (string) $user->name,
                    verificationCode: $code,
                    expireMinutes: self::PROFILE_EMAIL_CODE_EXPIRE_MINUTES
                )
            );
        } catch (Throwable $exception) {
            Log::error('Unable to send profile update verification code.', [
                'user_id' => $user->id,
                'destination_email' => $destinationEmail,
                'exception' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->profileSecurityText('profile_code_send_failed'),
                ], 500);
            }

            return redirect()->back()->withErrors([
                'profile_verification_code' => $this->profileSecurityText('profile_code_send_failed'),
            ]);
        }

        Cache::put($this->profileVerificationCodeCacheKey($user->id), [
            'hash' => Hash::make($code),
            'email' => $destinationEmail,
        ], now()->addMinutes(self::PROFILE_EMAIL_CODE_EXPIRE_MINUTES));

        RateLimiter::hit($sendThrottleKey, self::PROFILE_EMAIL_CODE_SEND_DECAY_SECONDS);
        RateLimiter::clear($this->profileVerificationVerifyThrottleKey($request, $user->id));

        $maskedEmail = $this->maskEmail($destinationEmail) ?? $destinationEmail;
        $successMessage = $this->profileSecurityText('profile_code_sent', [
            ':email' => $maskedEmail,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'masked_email' => $maskedEmail,
            ]);
        }

        return redirect()->back()->with('success_modal', $this->buildSuccessModal($successMessage));
    }

    public function sendPasswordVerificationCode(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->canAccessAdminPanel(), 403);

        if ($request->expectsJson()) {
            $request->validate([
                'current_password' => 'required|current_password',
                'password' => ['required', 'confirmed', AuthPassword::rule()],
            ], [
                'current_password.required' => __('profile.validation.current_password_required'),
                'current_password.current_password' => __('profile.validation.current_password_invalid'),
                'password.required' => __('profile.validation.new_password_required'),
                'password.confirmed' => __('profile.validation.password_confirmation'),
                'password.min' => AuthPassword::description(),
                'password.letters' => AuthPassword::description(),
                'password.mixed' => AuthPassword::description(),
                'password.numbers' => AuthPassword::description(),
            ]);
        }

        $destinationEmail = $this->resolvePasswordVerificationEmail($user);

        if (!$destinationEmail) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->profileSecurityText('password_code_missing_email'),
                ], 422);
            }

            return redirect()->back()->withErrors([
                'password_verification_code' => $this->profileSecurityText('password_code_missing_email'),
            ]);
        }

        $sendThrottleKey = $this->passwordVerificationSendThrottleKey($request, $user->id);

        if ($response = $this->profileRateLimitResponse(
            $sendThrottleKey,
            self::PASSWORD_EMAIL_CODE_SEND_MAX_ATTEMPTS,
            $this->profileSecurityText('password_code_send_rate_limited'),
            'password_verification_code'
        )) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $response['password_verification_code'] ?? $this->profileSecurityText('password_code_send_rate_limited'),
                    'errors' => $response,
                ], 429);
            }

            return redirect()->back()->withErrors($response);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($destinationEmail)->send(
                new ProfilePasswordVerificationCodeMail(
                    userName: (string) $user->name,
                    verificationCode: $code,
                    expireMinutes: self::PASSWORD_EMAIL_CODE_EXPIRE_MINUTES
                )
            );
        } catch (Throwable $exception) {
            Log::error('Unable to send profile password verification code.', [
                'user_id' => $user->id,
                'destination_email' => $destinationEmail,
                'exception' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $this->profileSecurityText('password_code_send_failed'),
                ], 500);
            }

            return redirect()->back()->withErrors([
                'password_verification_code' => $this->profileSecurityText('password_code_send_failed'),
            ]);
        }

        Cache::put($this->passwordVerificationCodeCacheKey($user->id), [
            'hash' => Hash::make($code),
            'email' => $destinationEmail,
        ], now()->addMinutes(self::PASSWORD_EMAIL_CODE_EXPIRE_MINUTES));

        RateLimiter::hit($sendThrottleKey, self::PASSWORD_EMAIL_CODE_SEND_DECAY_SECONDS);
        RateLimiter::clear($this->passwordVerificationVerifyThrottleKey($request, $user->id));

        $maskedEmail = $this->maskEmail($destinationEmail) ?? $destinationEmail;
        $successMessage = $this->profileSecurityText('password_code_sent', [
            ':email' => $maskedEmail,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'masked_email' => $maskedEmail,
            ]);
        }

        return redirect()->back()->with('success_modal', $this->buildSuccessModal($successMessage));
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $rules = [
                'current_password' => 'required|current_password',
                'password' => ['required', 'confirmed', AuthPassword::rule()],
            ];
            $messages = [
                'current_password.required' => __('profile.validation.current_password_required'),
                'current_password.current_password' => __('profile.validation.current_password_invalid'),
                'password.required' => __('profile.validation.new_password_required'),
                'password.confirmed' => __('profile.validation.password_confirmation'),
                'password.min' => AuthPassword::description(),
                'password.letters' => AuthPassword::description(),
                'password.mixed' => AuthPassword::description(),
                'password.numbers' => AuthPassword::description(),
            ];
            $verifyThrottleKey = null;

            if ($user->canAccessAdminPanel()) {
                $verifyThrottleKey = $this->passwordVerificationVerifyThrottleKey($request, $user->id);

                if ($response = $this->profileRateLimitResponse(
                    $verifyThrottleKey,
                    self::PASSWORD_EMAIL_CODE_VERIFY_MAX_ATTEMPTS,
                    $this->profileSecurityText('password_code_verify_rate_limited'),
                    'password_verification_code'
                )) {
                    return redirect()->back()
                        ->withErrors($response)
                        ->withInput($request->except('current_password', 'password', 'password_confirmation', 'password_verification_code'));
                }

                $rules['password_verification_code'] = ['required', 'digits:6'];
                $messages['password_verification_code.required'] = $this->profileSecurityText('password_code_required');
                $messages['password_verification_code.digits'] = $this->profileSecurityText('password_code_digits');
            }

            $request->validate($rules, $messages);

            if ($user->canAccessAdminPanel() && !$this->passwordVerificationCodeMatches($user, (string) $request->input('password_verification_code'))) {
                RateLimiter::hit($verifyThrottleKey, self::PASSWORD_EMAIL_CODE_VERIFY_DECAY_SECONDS);

                return redirect()->back()
                    ->withErrors([
                        'password_verification_code' => $this->profileSecurityText('password_code_invalid'),
                    ])
                    ->withInput($request->except('current_password', 'password', 'password_confirmation', 'password_verification_code'));
            }

            $user->forceFill([
                'password' => Hash::make($request->password),
                'remember_token' => Str::random(60),
            ])->save();

            $this->clearPasswordVerificationCode($user);

            if ($verifyThrottleKey) {
                RateLimiter::clear($verifyThrottleKey);
            }

            $successMessage = __('profile.messages.password_updated');
            $this->bumpHtmlMicrocacheVersion($request);

            return redirect()->back()->with('success_modal', $this->buildSuccessModal($successMessage));
        }

        $student = $this->resolvePortalStudentOrFail($request);

        $request->validate([
            'current_password' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail) use ($student) {
                    if (!$this->studentPortalPasswordMatches($student, (string) $value)) {
                        $fail(__('profile.validation.current_password_invalid'));
                    }
                },
            ],
            'password' => ['required', 'confirmed', AuthPassword::rule()],
        ], [
            'current_password.required' => __('profile.validation.current_password_required'),
            'password.required' => __('profile.validation.new_password_required'),
            'password.confirmed' => __('profile.validation.password_confirmation'),
            'password.min' => AuthPassword::description(),
            'password.letters' => AuthPassword::description(),
            'password.mixed' => AuthPassword::description(),
            'password.numbers' => AuthPassword::description(),
        ]);

        $student->update([
            'portal_password' => Hash::make($request->password),
        ]);

        $successMessage = __('profile.messages.portal_password_updated');
        $this->parentPortalService->forgetStudentsForEmail($student->parent_email);
        $this->bumpHtmlMicrocacheVersion($request);

        return redirect()->back()->with('success_modal', $this->buildSuccessModal($successMessage));
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], [
            'avatar.required' => __('profile.validation.avatar_required'),
            'avatar.uploaded' => __('profile.validation.avatar_uploaded'),
            'avatar.image' => __('profile.validation.avatar_image'),
            'avatar.mimes' => __('profile.validation.avatar_mimes'),
            'avatar.max' => __('profile.validation.avatar_max'),
        ]);

        $avatarPath = $this->storeAvatarFile($request->file('avatar'));
        $user = $request->user();

        if ($user) {
            $this->deleteAvatarFile($user->avatar);

            $user->update([
                'avatar' => $avatarPath,
            ]);

            $this->bumpHtmlMicrocacheVersion($request);

            return redirect()->back()->with('success_modal', $this->buildSuccessModal(__('profile.messages.avatar_updated')));
        }

        $student = $this->resolvePortalStudentOrFail($request);
        $this->deleteAvatarFile($student->avatar);

        $student->update([
            'avatar' => $avatarPath,
        ]);

        if ((string) $request->session()->get('portal_student_avatar', '') !== $avatarPath) {
            $request->session()->put('portal_student_avatar', $avatarPath);
        }

        $this->parentPortalService->forgetStudentsForEmail($student->parent_email);
        $this->bumpHtmlMicrocacheVersion($request);

        return redirect()->back()->with('success_modal', $this->buildSuccessModal(__('profile.messages.student_avatar_updated')));
    }

    protected function resolvePortalStudent(Request $request): ?Student
    {
        if ($request->user()) {
            return null;
        }

        $studentId = $request->session()->get('portal_student_id');

        return $studentId ? Student::find((int) $studentId) : null;
    }

    protected function resolvePortalStudentOrFail(Request $request): Student
    {
        $student = $this->resolvePortalStudent($request);

        abort_unless($student, 403);

        return $student;
    }

    protected function bumpHtmlMicrocacheVersion(Request $request): void
    {
        $request->session()->put(
            'html_microcache_version',
            (int) $request->session()->get('html_microcache_version', 0) + 1
        );
    }

    protected function studentPortalPasswordMatches(Student $student, string $password): bool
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

    protected function resolveStudentDefaultPassword(Student $student): string
    {
        return $student->birthdate?->format('dmY') ?: (string) $student->student_code;
    }

    protected function resolveProfileUpdateVerificationEmail(User $user, Request $request): ?string
    {
        $candidates = [
            $request->input('recovery_email'),
            $user->recovery_email,
            $request->input('email'),
            $user->email,
        ];

        foreach ($candidates as $candidate) {
            $candidate = trim(mb_strtolower((string) $candidate));

            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function resolvePasswordVerificationEmail(User $user): ?string
    {
        foreach ([$user->recovery_email, $user->email] as $candidate) {
            $candidate = trim(mb_strtolower((string) $candidate));

            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function profileVerificationCodeMatches(User $user, string $code, ?string $destinationEmail): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        $payload = Cache::get($this->profileVerificationCodeCacheKey($user->id));

        if (!is_array($payload) || !is_string($payload['hash'] ?? null) || !is_string($payload['email'] ?? null)) {
            return false;
        }

        if (!$destinationEmail || !hash_equals($payload['email'], $destinationEmail)) {
            $this->clearProfileVerificationCode($user);

            return false;
        }

        return Hash::check($code, $payload['hash']);
    }

    protected function passwordVerificationCodeMatches(User $user, string $code): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        $payload = Cache::get($this->passwordVerificationCodeCacheKey($user->id));

        if (!is_array($payload) || !is_string($payload['hash'] ?? null) || !is_string($payload['email'] ?? null)) {
            return false;
        }

        $destinationEmail = $this->resolvePasswordVerificationEmail($user);

        if (!$destinationEmail || !hash_equals($payload['email'], $destinationEmail)) {
            $this->clearPasswordVerificationCode($user);

            return false;
        }

        return Hash::check($code, $payload['hash']);
    }

    protected function clearPasswordVerificationCode(User $user): void
    {
        Cache::forget($this->passwordVerificationCodeCacheKey($user->id));
    }

    protected function clearProfileVerificationCode(User $user): void
    {
        Cache::forget($this->profileVerificationCodeCacheKey($user->id));
    }

    protected function profileVerificationCodeCacheKey(int $userId): string
    {
        return 'profile-update-code:' . $userId;
    }

    protected function profileVerificationSendThrottleKey(Request $request, int $userId): string
    {
        return 'profile-update-code-send|' . $userId . '|' . $request->ip();
    }

    protected function profileVerificationVerifyThrottleKey(Request $request, int $userId): string
    {
        return 'profile-update-code-verify|' . $userId . '|' . $request->ip();
    }

    protected function passwordVerificationCodeCacheKey(int $userId): string
    {
        return 'profile-password-code:' . $userId;
    }

    protected function passwordVerificationSendThrottleKey(Request $request, int $userId): string
    {
        return 'profile-password-code-send|' . $userId . '|' . $request->ip();
    }

    protected function passwordVerificationVerifyThrottleKey(Request $request, int $userId): string
    {
        return 'profile-password-code-verify|' . $userId . '|' . $request->ip();
    }

    protected function profileRateLimitResponse(string $key, int $maxAttempts, string $message, string $field): ?array
    {
        if (!RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return null;
        }

        $seconds = RateLimiter::availableIn($key);

        return [
            $field => str_replace(':seconds', (string) $seconds, $message),
        ];
    }

    protected function profileSecurityText(string $key, array $replacements = []): string
    {
        $isEnglishLocale = app()->getLocale() === 'en';
        $decode = static fn (string $value): string => html_entity_decode($value, ENT_QUOTES, 'UTF-8');

        $messages = [
            'profile_code_missing_email' => $isEnglishLocale
                ? 'Add a valid email before saving profile changes.'
                : $decode('Vui l&ograve;ng th&ecirc;m email h&#7907;p l&#7879; tr&#432;&#7899;c khi l&#432;u thay &#273;&#7893;i h&#7891; s&#417;.'),
            'profile_code_send_failed' => $isEnglishLocale
                ? 'Unable to send the profile verification code right now. Please try again later.'
                : $decode('Kh&ocirc;ng th&#7875; g&#7917;i m&atilde; x&aacute;c th&#7921;c l&#432;u h&#7891; s&#417; l&uacute;c n&agrave;y. Vui l&ograve;ng th&#7917; l&#7841;i sau.'),
            'profile_code_sent' => $isEnglishLocale
                ? 'A verification code was sent to :email. Enter the code to save your profile changes.'
                : $decode('M&atilde; x&aacute;c th&#7921;c &#273;&atilde; &#273;&#432;&#7907;c g&#7917;i t&#7899;i :email. H&atilde;y nh&#7853;p m&atilde; &#273;&#7875; l&#432;u thay &#273;&#7893;i h&#7891; s&#417;.'),
            'profile_code_send_rate_limited' => $isEnglishLocale
                ? 'Too many profile verification code requests. Please try again in :seconds seconds.'
                : $decode('B&#7841;n &#273;&atilde; y&ecirc;u c&#7847;u m&atilde; l&#432;u h&#7891; s&#417; qu&aacute; nhi&#7873;u l&#7847;n. Vui l&ograve;ng th&#7917; l&#7841;i sau :seconds gi&acirc;y.'),
            'profile_code_verify_rate_limited' => $isEnglishLocale
                ? 'Too many incorrect profile verification attempts. Please try again in :seconds seconds.'
                : $decode('B&#7841;n &#273;&atilde; nh&#7853;p sai m&atilde; l&#432;u h&#7891; s&#417; qu&aacute; nhi&#7873;u l&#7847;n. Vui l&ograve;ng th&#7917; l&#7841;i sau :seconds gi&acirc;y.'),
            'profile_code_required' => $isEnglishLocale
                ? 'Please enter the verification code sent to your email before saving.'
                : $decode('Vui l&ograve;ng nh&#7853;p m&atilde; x&aacute;c th&#7921;c &#273;&atilde; nh&#7853;n qua email tr&#432;&#7899;c khi l&#432;u.'),
            'profile_code_digits' => $isEnglishLocale
                ? 'The profile verification code must contain exactly 6 digits.'
                : $decode('M&atilde; x&aacute;c th&#7921;c l&#432;u h&#7891; s&#417; ph&#7843;i g&#7891;m &#273;&uacute;ng 6 ch&#7919; s&#7889;.'),
            'profile_code_invalid' => $isEnglishLocale
                ? 'The profile verification code is invalid or has expired. Request a new code and try again.'
                : $decode('M&atilde; x&aacute;c th&#7921;c l&#432;u h&#7891; s&#417; kh&ocirc;ng h&#7907;p l&#7879; ho&#7863;c &#273;&atilde; h&#7871;t h&#7841;n. Vui l&ograve;ng g&#7917;i m&atilde; m&#7899;i v&agrave; th&#7917; l&#7841;i.'),
            'password_code_missing_email' => $isEnglishLocale
                ? 'Add a valid recovery email before changing the password.'
                : $decode('Vui l&ograve;ng th&ecirc;m email kh&ocirc;i ph&#7909;c h&#7907;p l&#7879; tr&#432;&#7899;c khi &#273;&#7893;i m&#7853;t kh&#7849;u.'),
            'password_code_send_failed' => $isEnglishLocale
                ? 'Unable to send the verification code right now. Please try again later.'
                : $decode('Kh&ocirc;ng th&#7875; g&#7917;i m&atilde; x&aacute;c th&#7921;c l&uacute;c n&agrave;y. Vui l&ograve;ng th&#7917; l&#7841;i sau.'),
            'password_code_sent' => $isEnglishLocale
                ? 'A verification code was sent to :email. The code expires in 10 minutes.'
                : $decode('M&atilde; x&aacute;c th&#7921;c &#273;&atilde; &#273;&#432;&#7907;c g&#7917;i t&#7899;i :email. M&atilde; c&oacute; hi&#7879;u l&#7921;c trong 10 ph&uacute;t.'),
            'password_code_send_rate_limited' => $isEnglishLocale
                ? 'Too many verification code requests. Please try again in :seconds seconds.'
                : $decode('B&#7841;n &#273;&atilde; y&ecirc;u c&#7847;u m&atilde; x&aacute;c th&#7921;c qu&aacute; nhi&#7873;u l&#7847;n. Vui l&ograve;ng th&#7917; l&#7841;i sau :seconds gi&acirc;y.'),
            'password_code_verify_rate_limited' => $isEnglishLocale
                ? 'Too many incorrect verification attempts. Please try again in :seconds seconds.'
                : $decode('B&#7841;n &#273;&atilde; nh&#7853;p sai m&atilde; x&aacute;c th&#7921;c qu&aacute; nhi&#7873;u l&#7847;n. Vui l&ograve;ng th&#7917; l&#7841;i sau :seconds gi&acirc;y.'),
            'password_code_required' => $isEnglishLocale
                ? 'Please enter the verification code sent to your email.'
                : $decode('Vui l&ograve;ng nh&#7853;p m&atilde; x&aacute;c th&#7921;c &#273;&atilde; nh&#7853;n qua email.'),
            'password_code_digits' => $isEnglishLocale
                ? 'The verification code must contain exactly 6 digits.'
                : $decode('M&atilde; x&aacute;c th&#7921;c ph&#7843;i g&#7891;m &#273;&uacute;ng 6 ch&#7919; s&#7889;.'),
            'password_code_invalid' => $isEnglishLocale
                ? 'The verification code is invalid or has expired. Request a new code and try again.'
                : $decode('M&atilde; x&aacute;c th&#7921;c kh&ocirc;ng h&#7907;p l&#7879; ho&#7863;c &#273;&atilde; h&#7871;t h&#7841;n. Vui l&ograve;ng g&#7917;i m&atilde; m&#7899;i v&agrave; th&#7917; l&#7841;i.'),
        ];

        $message = $messages[$key] ?? $key;

        return strtr($message, $replacements);
    }

    protected function maskEmail(?string $email): ?string
    {
        if (!filled($email) || !str_contains((string) $email, '@')) {
            return null;
        }

        [$localPart, $domainPart] = explode('@', (string) $email, 2);
        $localLength = mb_strlen($localPart);
        $visiblePrefix = mb_substr($localPart, 0, 1);
        $visibleSuffix = $localLength > 1 ? mb_substr($localPart, -1) : '';
        $maskedLocal = $visiblePrefix . str_repeat('*', max($localLength - 2, 1)) . $visibleSuffix;

        return $maskedLocal . '@' . $domainPart;
    }

    protected function buildSuccessModal(string $message): array
    {
        return [
            'icon' => 'success',
            'title' => app()->getLocale() === 'en' ? 'Success' : html_entity_decode('Th&#224;nh c&#244;ng', ENT_QUOTES, 'UTF-8'),
            'text' => $message,
            'confirmButtonText' => 'OK',
            'confirmButtonColor' => '#6d5efc',
        ];
    }

    protected function deleteAvatarFile(?string $avatarPath): void
    {
        if (!filled($avatarPath)) {
            return;
        }

        foreach ([
            public_path('storage/' . $avatarPath),
            storage_path('app/public/' . $avatarPath),
        ] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    protected function storeAvatarFile(UploadedFile $avatar): string
    {
        $avatarPath = $avatar->hashName('avatars');

        $publicAvatarPath = public_path('storage/' . $avatarPath);
        $publicAvatarDirectory = dirname($publicAvatarPath);
        if (!is_dir($publicAvatarDirectory)) {
            mkdir($publicAvatarDirectory, 0775, true);
        }

        $avatar->move($publicAvatarDirectory, basename($avatarPath));

        $storageAvatarPath = storage_path('app/public/' . $avatarPath);
        $storageAvatarDirectory = dirname($storageAvatarPath);
        if (!is_dir($storageAvatarDirectory)) {
            mkdir($storageAvatarDirectory, 0775, true);
        }

        @copy($publicAvatarPath, $storageAvatarPath);

        return $avatarPath;
    }
}
