<?php

namespace App\Http\Controllers;

use App\Models\PaymentReceipt;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Services\AdminTransferPaymentNotificationService;
use App\Services\PaymentTransferContentService;
use App\Services\ParentPortalService;
use App\Services\PayOSService;
use App\Services\PaymentReceiptEmailService;
use App\Services\ReceiptPdfService;
use App\Services\StudentFeeBalanceService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TuitionController extends Controller
{
    protected const PAYMENT_REVIEW_SESSION_KEY = 'tuition.payment_review.intents';
    protected const PAYMENT_REVIEW_CURRENT_TOKEN_KEY = 'tuition.payment_review.current_token';
    protected const SELF_SERVICE_FEE_MAP_CACHE_SECONDS = 15;

    protected PayOSService $payOSService;
    protected ReceiptPdfService $receiptPdfService;
    protected PaymentReceiptEmailService $paymentReceiptEmailService;
    protected ParentPortalService $parentPortalService;
    protected AdminTransferPaymentNotificationService $adminTransferPaymentNotificationService;
    protected StudentFeeBalanceService $studentFeeBalanceService;
    protected PaymentTransferContentService $paymentTransferContentService;
    protected ?Collection $cachedAccessibleStudents = null;
    protected bool $accessibleStudentsResolved = false;
    protected ?Student $cachedActivePortalStudent = null;
    protected bool $activePortalStudentResolved = false;

    public function __construct(
        PayOSService $payOSService,
        ReceiptPdfService $receiptPdfService,
        PaymentReceiptEmailService $paymentReceiptEmailService,
        ParentPortalService $parentPortalService,
        AdminTransferPaymentNotificationService $adminTransferPaymentNotificationService,
        StudentFeeBalanceService $studentFeeBalanceService,
        PaymentTransferContentService $paymentTransferContentService
    )
    {
        $this->payOSService = $payOSService;
        $this->receiptPdfService = $receiptPdfService;
        $this->paymentReceiptEmailService = $paymentReceiptEmailService;
        $this->parentPortalService = $parentPortalService;
        $this->adminTransferPaymentNotificationService = $adminTransferPaymentNotificationService;
        $this->studentFeeBalanceService = $studentFeeBalanceService;
        $this->paymentTransferContentService = $paymentTransferContentService;
    }

    public function lookup(Request $request)
    {
        try {
            $filters = $this->resolveLookupFilters($request);
            $schoolYears = $this->schoolYearOptions();
            $lookupInputIncomplete = $filters['input_incomplete'];
            $portalParentStudents = $this->resolveAccessibleStudents();
            $portalParentActiveStudent = $this->resolveActivePortalStudent();
            $student = null;
            $studentFees = collect();
            $portalParentPaymentGroups = collect();
            $portalParentCanPayAll = false;
            $completedTermHistory = collect();

            if ($this->isSelfServicePortalUser()) {
                $selfServiceLookupData = $this->buildSelfServiceLookupData(
                    $filters['school_year'],
                    $portalParentStudents,
                    $portalParentActiveStudent
                );

                $student = $selfServiceLookupData['student'];
                $studentFees = $selfServiceLookupData['student_fees'];
                $portalParentPaymentGroups = $selfServiceLookupData['payment_groups'];
                $portalParentCanPayAll = $portalParentPaymentGroups->count() > 1;
                $completedTermHistory = $selfServiceLookupData['completed_term_history'];
            } else {
                [$student, $studentFees] = $this->resolveLookupStudentFees(
                    $filters['student_id'],
                    $filters['fullname'],
                    $filters['school_year']
                );

                if ($student) {
                    $allStudentFees = filled($filters['school_year'])
                        ? $this->deduplicateStudentFees($this->buildStudentFeeQuery($student)->get(), $student)
                        : $studentFees;

                    $completedTermHistory = $this->buildCompletedTermHistory($allStudentFees);
                }
            }

            return view('tuition.lookup', compact(
                'student',
                'studentFees',
                'completedTermHistory',
                'schoolYears',
                'lookupInputIncomplete',
                'portalParentStudents',
                'portalParentActiveStudent',
                'portalParentCanPayAll',
                'portalParentPaymentGroups'
            ));
        } catch (QueryException $exception) {
            Log::error('Tuition lookup is unavailable because the database is unreachable.', [
                'student_id' => $request->get('student_id'),
                'fullname' => $request->get('fullname'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->renderLookupUnavailableView(__('tuition_lookup.system_error.database'));
        } catch (Throwable $exception) {
            Log::error('Tuition lookup failed unexpectedly.', [
                'student_id' => $request->get('student_id'),
                'fullname' => $request->get('fullname'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->renderLookupUnavailableView(__('tuition_lookup.system_error.unexpected'));
        }
    }


    public function exportLookupExcel(Request $request)
    {
        try {
            $filters = $this->resolveLookupFilters($request);
            $schoolYear = $filters['school_year'];
            [$student, $studentFees] = $this->resolveLookupStudentFees(
                $filters['student_id'],
                $filters['fullname'],
                $schoolYear
            );

            if (!$student || $studentFees->isEmpty()) {
                return redirect()->route('tuition.lookup', $request->only(['student_id', 'fullname', 'school_year']))
                    ->with('error', 'Không có dữ liệu học phí để xuất Excel.');
            }

            $rows = $studentFees->values()->map(function (StudentFee $fee, int $index) {
                $standardAmount = (float) ($fee->feeCollection?->effective_amount ?? 0);
                $actualAmount = (float) ($fee->display_amount ?? $fee->amount);
                $paidAmount = (float) ($fee->display_paid_amount ?? $fee->paid_amount);
                $remainingAmount = (float) ($fee->display_remaining_amount ?? $fee->remaining_amount);
                $baseAmount = $standardAmount > 0 ? $standardAmount : $actualAmount;
                $discountAmount = max(0, $baseAmount - $actualAmount);
                $semesterLabel = $fee->feeCollection?->semester_label ?? 'Cả năm';
                $schoolYearLabel = $fee->feeCollection?->schoolYear?->name ?? 'ChÆ°a cÃ³ nÄƒm há»c';
                $detailLabel = $fee->feeCollection?->portal_display_name ?? 'Khoáº£n thu';

                return [
                    'stt' => $index + 1,
                    'term' => $semesterLabel . ' - ' . $schoolYearLabel,
                    'detail' => $detailLabel,
                    'base' => $baseAmount,
                    'discount' => $discountAmount,
                    'due' => $actualAmount,
                    'paid' => $paidAmount,
                    'remaining' => $remainingAmount,
                ];
            });

            $baseTotal = (float) $rows->sum('base');
            $discountTotal = (float) $rows->sum('discount');
            $totalAmount = (float) $rows->sum('due');
            $totalPaid = (float) $rows->sum('paid');
            $totalRemaining = (float) $rows->sum('remaining');
            $schoolYearLabel = $schoolYear ?: 'Tá»•ng há»£p há»c phÃ­ táº¥t cáº£ há»c ká»³';
            $filename = 'hoc-phi-' . ($student->student_code ?: 'hoc-sinh') . ($schoolYear ? '-' . Str::slug($schoolYear) : '') . '.xls';

            $escape = static function (?string $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            };
            $format = static function (float $value): string {
                return number_format($value, 0, ',', '.');
            };

            $bodyRows = $rows->map(function (array $row) use ($escape, $format) {
                return '<tr>'
                    . '<td class="center">' . $escape((string) $row['stt']) . '</td>'
                    . '<td><strong>' . $escape($row['term']) . '</strong><br><span class="sub">' . $escape($row['detail']) . '</span></td>'
                    . '<td class="right">' . $escape($format((float) $row['base'])) . '</td>'
                    . '<td class="right discount">' . $escape($format((float) $row['discount'])) . '</td>'
                    . '<td class="right">' . $escape($format((float) $row['due'])) . '</td>'
                    . '<td class="right paid">' . $escape($format((float) $row['paid'])) . '</td>'
                    . '<td class="right ' . ((float) $row['remaining'] > 0 ? 'remaining' : 'paid') . '">' . $escape($format((float) $row['remaining'])) . '</td>'
                    . '</tr>';
            })->implode('');

            $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">'
                . '<head><meta charset="UTF-8"><meta name="ProgId" content="Excel.Sheet"><style>'
                . 'body{font-family:Arial,sans-serif;color:#20384d}.title{font-size:18px;font-weight:700;margin-bottom:6px}.meta{margin-bottom:14px;color:#4b6480}'
                . 'table{border-collapse:collapse;width:100%}th,td{border:1px solid #8eb8d8;padding:9px 11px;vertical-align:middle}'
                . 'th{background:#f7fbff;font-weight:800}.section td{background:#d7d7d7;font-weight:800}.total td{background:#f4f7fb;color:#2f80c3;font-weight:800}'
                . '.center{text-align:center}.right{text-align:right}.sub{color:#73869a;font-size:12px}.discount{color:#1d4ed8}.paid{color:#166534}.remaining{color:#dc2626}'
                . '</style></head><body>'
                . '<div class="title">Báº£ng kÃª há»c phÃ­ há»c sinh</div>'
                . '<div class="meta">Há»c sinh: ' . $escape($student->fullname) . ' - MÃ£ HS: ' . $escape($student->student_code) . ' - Bá»™ lá»c: ' . $escape($schoolYearLabel) . '</div>'
                . '<table>'
                . '<thead><tr><th>STT</th><th>NiÃªn há»c há»c ká»³</th><th>HP chÆ°a giáº£m</th><th>Miá»…n giáº£m</th><th>Pháº£i thu</th><th>ÄÃ£ thu</th><th>CÃ²n ná»£</th></tr></thead>'
                . '<tbody><tr class="section"><td colspan="7">Thu Há»c PhÃ­</td></tr>' . $bodyRows . '</tbody>'
                . '<tfoot><tr class="total"><td colspan="2">Tá»”NG Cá»˜NG</td><td class="right">' . $escape($format($baseTotal)) . '</td><td class="right">' . $escape($format($discountTotal)) . '</td><td class="right">' . $escape($format($totalAmount)) . '</td><td class="right paid">' . $escape($format($totalPaid)) . '</td><td class="right ' . ($totalRemaining > 0 ? 'remaining' : 'paid') . '">' . $escape($format($totalRemaining)) . '</td></tr></tfoot>'
                . '</table></body></html>';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        } catch (QueryException|Throwable $exception) {
            Log::error('Tuition lookup export failed.', [
                'student_id' => $request->get('student_id'),
                'fullname' => $request->get('fullname'),
                'exception' => $exception->getMessage(),
            ]);

            return redirect()->route('tuition.lookup', $request->only(['student_id', 'fullname', 'school_year']))
                ->with('error', 'Không thể xuất Excel lúc này. Vui lòng thử lại.');
        }
    }
    public function payment(Request $request)
    {
        try {
            $filters = $this->resolveLookupFilters($request);
            [$student, $studentFees, $paymentFeeGroups, $paymentTargetSummary] = $this->buildPaymentPageData(
                $filters['student_id'],
                $filters['fullname'],
                $filters['school_year']
            );

            $schoolYears = $this->schoolYearOptions();
            $lookupInputIncomplete = $filters['input_incomplete'];
            $portalParentStudents = $this->resolveAccessibleStudents();
            $portalParentActiveStudent = $this->resolveActivePortalStudent();

            return view('tuition.payment', compact(
                'student',
                'studentFees',
                'paymentFeeGroups',
                'paymentTargetSummary',
                'schoolYears',
                'lookupInputIncomplete',
                'portalParentStudents',
                'portalParentActiveStudent'
            ));
        } catch (QueryException $exception) {
            Log::error('Tuition payment page is unavailable because the database is unreachable.', [
                'student_id' => $request->get('student_id'),
                'fullname' => $request->get('fullname'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->renderPaymentUnavailableView(
                'Trang thanh toán đang tạm thời gián đoạn do không kết nối được dữ liệu. Vui lòng thử lại sau ít phút.'
            );
        } catch (Throwable $exception) {
            Log::error('Tuition payment page failed unexpectedly.', [
                'student_id' => $request->get('student_id'),
                'fullname' => $request->get('fullname'),
                'exception' => $exception->getMessage(),
            ]);

            return $this->renderPaymentUnavailableView(
                'Trang thanh toán chưa thể tải do lỗi hệ thống. Vui lòng thử lại sau.'
            );
        }
    }

    protected function renderLookupUnavailableView(string $systemError)
    {
        $student = null;
        $studentFees = collect();
        $schoolYears = collect();
        $lookupInputIncomplete = false;

        return view('tuition.lookup', compact('student', 'studentFees', 'schoolYears', 'systemError', 'lookupInputIncomplete'));
    }

    protected function renderPaymentUnavailableView(string $systemError)
    {
        $student = null;
        $studentFees = collect();
        $paymentFeeGroups = collect();
        $paymentTargetSummary = $this->buildPaymentTargetSummary($paymentFeeGroups);
        $schoolYears = collect();
        $lookupInputIncomplete = false;

        return view('tuition.payment', compact(
            'student',
            'studentFees',
            'paymentFeeGroups',
            'paymentTargetSummary',
            'schoolYears',
            'systemError',
            'lookupInputIncomplete'
        ));
    }

    public function payosCheckout(Request $request)
    {
        $transactionId = trim((string) $request->query('transaction', ''));

        if ($transactionId !== '') {
            return $this->renderExistingPayOSCheckout($transactionId);
        }

        $selectedFeeIds = $this->normalizeSelectedFeeIds($request);

        if (count($selectedFeeIds) === 0) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Vui lòng chọn ít nhất 1 khoản học phí trước khi quét QR.');
        }

        $studentFees = StudentFee::payerVisible()
            ->with(['feeCollection.feeType', 'feeCollection.schoolYear', 'student'])
            ->whereIn('id', $selectedFeeIds)
            ->get();

        if ($studentFees->count() !== count($selectedFeeIds)) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Không tìm thấy đầy đủ các khoản học phí đã chọn.');
        }

        $student = $studentFees->first()?->student;
        if (!$student) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Không tìm thấy thông tin học sinh.');
        }

        if (!$this->canSelfServiceAccessStudent($student)) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Không thể tạo mã QR cho hồ sơ khác.');
        }

        $invalidFee = $studentFees->first(function (StudentFee $studentFee) {
            return $this->resolveStudentFeeRemainingAmount($studentFee) <= 0
                || !$this->canSelfServiceAccessStudent($studentFee->student);
        });

        if ($invalidFee) {
            return redirect()->route('tuition.payment', $this->buildPaymentContext($student, $studentFees))
                ->with('error', 'Danh sách khoản thu không hợp lệ hoặc đã được thanh toán.');
        }

        $paymentFeeGroups = $this->buildPaymentFeeGroups($studentFees, $this->resolveActivePortalStudent());
        $paymentTargetSummary = $this->buildPaymentTargetSummary($paymentFeeGroups);
        $backParams = $this->buildPaymentContext($student, $studentFees);
        $backParams['student_fee_ids'] = $selectedFeeIds;
        $totalAmount = (float) $this->sumStudentFeeRemainingAmounts($studentFees);

        $payerName = $this->resolvePayerDisplayName($studentFees);
        $currentPaymentId = null;
        $currentOrderCode = null;
        $checkoutUrl = null;
        $qrCode = null;
        $qrImageUrl = null;
        $expiresAt = null;
        $autoCreateQr = true;

        return view('tuition.payos-checkout', compact(
            'student',
            'studentFees',
            'paymentFeeGroups',
            'paymentTargetSummary',
            'selectedFeeIds',
            'backParams',
            'totalAmount',
            'payerName',
            'currentPaymentId',
            'currentOrderCode',
            'checkoutUrl',
            'qrCode',
            'qrImageUrl',
            'expiresAt',
            'autoCreateQr'
        ));
    }

    public function processPayment(Request $request)
    {
        $validated = $request->validate([
            'review_token' => 'required|string',
        ]);

        $reviewToken = (string) $validated['review_token'];
        $storedIntent = $this->getPaymentReviewIntent($reviewToken);

        if (!$storedIntent) {
            return redirect()
                ->route('tuition.payment')
                ->with('error', 'Phiên xác nhận thanh toán đã hết hạn hoặc không còn hợp lệ. Vui lòng thao tác lại từ đầu.');
        }

        try {
            $resolvedIntent = $this->resolveStoredPaymentIntent($storedIntent);

            if ($resolvedIntent['payment_method'] === 'payos') {
                $paymentResult = $this->createConfirmedPayOSPayment($resolvedIntent, $request);
                $this->forgetPaymentReviewIntent($reviewToken);

                return redirect()->route('tuition.payos.checkout', [
                    'transaction' => $paymentResult['transaction_id'],
                ])->with('info', 'Phiên thanh toán PayOS đã được khởi tạo. Vui lòng kiểm tra lại thông tin và quét mã QR.');
            }

            $createdPayments = $this->createConfirmedCashPayments($resolvedIntent, $request);
            $this->forgetPaymentReviewIntent($reviewToken);

            if ($createdPayments->count() === 1) {
                return redirect()->route('tuition.success', $createdPayments->first()->id)
                    ->with('success', 'Yêu cầu thanh toán tiền mặt đã được ghi nhận.');
            }

            return redirect()->route('tuition.history')
                ->with('success', 'Đã tạo ' . $createdPayments->count() . ' yêu cầu thanh toán tiền mặt.');
        } catch (Throwable $exception) {
            $this->forgetPaymentReviewIntent($reviewToken);

            Log::warning('Tuition payment processing rejected.', [
                'review_token' => $reviewToken,
                'payment_method' => $storedIntent['payment_method'] ?? null,
                'selected_fee_ids' => $storedIntent['selected_fee_ids'] ?? [],
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('tuition.payment', $storedIntent['payment_context'] ?? [])
                ->withInput($this->buildPaymentBackInput($storedIntent))
                ->with('error', $exception->getMessage());
        }
    }

    public function reviewPayment(Request $request)
    {
        try {
            $review = $this->buildPaymentReviewData($request);
            $reviewToken = $this->storePaymentReviewIntent($review['intent']);

            return view('tuition.payment-confirm', [
                'review' => $review['preview'],
                'reviewToken' => $reviewToken,
            ]);
        } catch (QueryException $exception) {
            Log::error('Tuition payment review is unavailable because the database is unreachable.', [
                'selected_fee_ids' => $request->input('student_fee_ids', []),
                'payment_method' => $request->input('payment_method'),
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('tuition.payment', $this->extractPaymentRequestContext($request))
                ->withInput()
                ->with('error', 'Chưa thể xác nhận thanh toán do không kết nối được dữ liệu. Vui lòng thử lại.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Tuition payment review rejected.', [
                'selected_fee_ids' => $request->input('student_fee_ids', []),
                'payment_method' => $request->input('payment_method'),
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('tuition.payment', $this->extractPaymentRequestContext($request))
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    protected function buildPaymentReviewData(Request $request): array
    {
        $allowedPaymentMethods = $this->canUseCashOnPortalPayment()
            ? 'cash,payos'
            : 'payos';

        $request->validate([
            'student_fee_ids' => 'required|array|min:1',
            'student_fee_ids.*' => 'integer|distinct|exists:student_fees,id',
            'payment_method' => 'required|string|in:' . $allowedPaymentMethods,
            'amount' => 'required|numeric|min:1000',
        ]);

        $selectedFeeIds = $this->normalizeSelectedFeeIds($request);

        if (count($selectedFeeIds) === 0) {
            throw new \RuntimeException('Vui lòng chọn ít nhất 1 khoản học phí để tiếp tục.');
        }

        $studentFees = $this->loadSelectedStudentFees($selectedFeeIds);
        $student = $this->resolvePaymentStudent($studentFees);
        $studentIds = $this->resolvePaymentStudentIds($studentFees);
        $studentGroups = $this->buildPaymentFeeGroups($studentFees, $this->resolveActivePortalStudent());
        $paymentTargetSummary = $this->buildPaymentTargetSummary($studentGroups);
        $paymentMethod = (string) $request->input('payment_method');
        $requestedAmount = (int) round((float) $request->input('amount'));
        $totalRemaining = $this->sumStudentFeeRemainingAmounts($studentFees);

        $this->validateResolvedPaymentIntent($student, $studentFees, $paymentMethod, $requestedAmount, $totalRemaining);

        $expiresAt = now()->addMinutes(15);
        $paymentContext = array_merge(
            $this->extractPaymentRequestContext($request),
            [
                'student_fee_ids' => $selectedFeeIds,
                'payment_method' => $paymentMethod,
                'amount' => $requestedAmount,
            ]
        );

        return [
            'intent' => [
                'student_id' => $student->id,
                'student_ids' => $studentIds,
                'selected_fee_ids' => $selectedFeeIds,
                'payment_method' => $paymentMethod,
                'requested_amount' => $requestedAmount,
                'total_remaining' => $totalRemaining,
                'payment_context' => $paymentContext,
                'actor_signature' => $this->resolvePaymentActorSignature(),
                'expires_at' => $expiresAt->toIso8601String(),
            ],
            'preview' => [
                'student' => $student,
                'student_groups' => $studentGroups,
                'student_count' => count($studentIds),
                'payment_target_summary' => $paymentTargetSummary,
                'student_fees' => $studentFees,
                'selected_fee_ids' => $selectedFeeIds,
                'payment_method' => $paymentMethod,
                'payment_method_label' => $paymentMethod === 'payos' ? 'Quét QR PayOS' : 'Tiền mặt',
                'requested_amount' => $requestedAmount,
                'total_remaining' => $totalRemaining,
                'payer_name' => $this->resolvePayerDisplayName($studentFees),
                'back_params' => $paymentContext,
                'expires_at' => $expiresAt,
                'is_partial_cash' => $paymentMethod === 'cash'
                    && count($selectedFeeIds) === 1
                    && $requestedAmount < $totalRemaining,
                'requires_exact_amount' => $paymentMethod === 'payos' || count($selectedFeeIds) > 1,
            ],
        ];
    }

    protected function storePaymentReviewIntent(array $intent): string
    {
        $reviewToken = Str::random(48);
        $reviewIntents = $this->prunePaymentReviewIntents(session(self::PAYMENT_REVIEW_SESSION_KEY, []));

        $reviewIntents[$reviewToken] = $intent;

        session([
            self::PAYMENT_REVIEW_SESSION_KEY => $reviewIntents,
            self::PAYMENT_REVIEW_CURRENT_TOKEN_KEY => $reviewToken,
        ]);

        return $reviewToken;
    }

    protected function getPaymentReviewIntent(string $reviewToken): ?array
    {
        $reviewIntents = $this->prunePaymentReviewIntents(session(self::PAYMENT_REVIEW_SESSION_KEY, []));
        session([self::PAYMENT_REVIEW_SESSION_KEY => $reviewIntents]);

        $intent = $reviewIntents[$reviewToken] ?? null;

        if (!is_array($intent)) {
            return null;
        }

        if (($intent['actor_signature'] ?? null) !== $this->resolvePaymentActorSignature()) {
            $this->forgetPaymentReviewIntent($reviewToken);

            return null;
        }

        return $intent;
    }

    protected function forgetPaymentReviewIntent(string $reviewToken): void
    {
        $reviewIntents = session(self::PAYMENT_REVIEW_SESSION_KEY, []);
        unset($reviewIntents[$reviewToken]);

        session([self::PAYMENT_REVIEW_SESSION_KEY => $reviewIntents]);

        if (session(self::PAYMENT_REVIEW_CURRENT_TOKEN_KEY) === $reviewToken) {
            session()->forget(self::PAYMENT_REVIEW_CURRENT_TOKEN_KEY);
        }
    }

    protected function resolveStoredPaymentIntent(array $intent): array
    {
        if (($intent['actor_signature'] ?? null) !== $this->resolvePaymentActorSignature()) {
            throw new \RuntimeException('Phiên xác nhận thanh toán không còn hợp lệ. Vui lòng thao tác lại.');
        }

        $expiresAt = strtotime((string) ($intent['expires_at'] ?? ''));

        if ($expiresAt === false || $expiresAt < time()) {
            throw new \RuntimeException('Phiên xác nhận thanh toán đã hết hạn. Vui lòng kiểm tra lại thông tin trước khi thanh toán.');
        }

        $selectedFeeIds = array_values(array_unique(array_filter(array_map(static function ($feeId) {
            return is_numeric($feeId) ? (int) $feeId : null;
        }, (array) ($intent['selected_fee_ids'] ?? [])), fn ($feeId) => $feeId !== null && $feeId > 0)));

        if (count($selectedFeeIds) === 0) {
            throw new \RuntimeException('Không tìm thấy khoản học phí hợp lệ để xác nhận thanh toán.');
        }

        $studentFees = $this->loadSelectedStudentFees($selectedFeeIds);
        $student = $studentFees->first()?->student;
        $studentIds = $this->resolvePaymentStudentIds($studentFees);
        $paymentMethod = (string) ($intent['payment_method'] ?? '');
        $requestedAmount = (int) round((float) ($intent['requested_amount'] ?? 0));
        $totalRemaining = $this->sumStudentFeeRemainingAmounts($studentFees);
        $storedTotalRemaining = (int) round((float) ($intent['total_remaining'] ?? 0));
        $storedStudentIds = array_values(array_unique(array_filter(array_map(static function ($studentId) {
            return is_numeric($studentId) ? (int) $studentId : null;
        }, (array) ($intent['student_ids'] ?? [])), fn ($studentId) => $studentId !== null && $studentId > 0)));

        if (!empty($storedStudentIds) && $storedStudentIds !== $studentIds) {
            throw new \RuntimeException('Thông tin học sinh của phiên thanh toán không còn khớp. Vui lòng thao tác lại.');
        }

        if ($storedTotalRemaining !== $totalRemaining) {
            throw new \RuntimeException('Dữ liệu học phí đã thay đổi sau bước xác nhận. Vui lòng kiểm tra lại trước khi tiếp tục.');
        }

        $this->validateResolvedPaymentIntent($student, $studentFees, $paymentMethod, $requestedAmount, $totalRemaining);

        return array_merge($intent, [
            'student' => $student,
            'student_ids' => $studentIds,
            'student_groups' => $this->buildPaymentFeeGroups($studentFees, $this->resolveActivePortalStudent()),
            'student_fees' => $studentFees,
            'selected_fee_ids' => $selectedFeeIds,
            'payment_method' => $paymentMethod,
            'requested_amount' => $requestedAmount,
            'total_remaining' => $totalRemaining,
            'payment_context' => is_array($intent['payment_context'] ?? null)
                ? $intent['payment_context']
                : [],
        ]);
    }

    protected function createConfirmedCashPayments(array $intent, Request $request): Collection
    {
        /** @var Student $student */
        $student = $intent['student'];
        /** @var Collection $studentFees */
        $studentFees = $intent['student_fees'];
        $requestedAmount = (float) $intent['requested_amount'];
        $totalRemaining = (float) $intent['total_remaining'];
        $selectedFeeIds = $intent['selected_fee_ids'];
        $transactionId = $this->generateCashTransactionId();

        return DB::transaction(function () use (
            $student,
            $studentFees,
            $requestedAmount,
            $totalRemaining,
            $selectedFeeIds,
            $transactionId
        ) {
            $this->cancelExistingPendingCashPayments($selectedFeeIds);
            $contact = $this->resolvePaymentContactDetails($studentFees, $student);

            $basePayload = [
                'source' => 'portal_payment_review',
                'flow' => 'cash',
                'selected_fee_ids' => $selectedFeeIds,
                'requested_amount' => $requestedAmount,
                'total_remaining' => $totalRemaining,
                'confirmed_at' => now()->toIso8601String(),
                'student_ids' => $this->resolvePaymentStudentIds($studentFees),
                'payer_name' => $contact['payer_name'],
                'payer_role' => $this->isParentPortalUser() ? 'Phá»¥ huynh' : 'Há»c sinh',
            ];
            $basePayload['payer_role'] = $contact['payer_role'];

            $payments = collect();

            if ($studentFees->count() === 1) {
                /** @var StudentFee $studentFee */
                $studentFee = $studentFees->first();
                $remainingAmount = (float) $this->resolveStudentFeeRemainingAmount($studentFee);
                $amount = min($requestedAmount, $remainingAmount);

                $payments->push(TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => $this->resolveCurrentUserId(),
                    'payment_method' => 'cash',
                    'transaction_id' => $transactionId,
                    'amount' => $amount,
                    'status' => 'pending',
                    'payment_data' => json_encode(array_merge($basePayload, [
                        'entry_mode' => $amount < $remainingAmount ? 'partial_cash' : 'full_cash',
                        'student_fee_id' => $studentFee->id,
                        'applied_amount' => $amount,
                    ]), JSON_UNESCAPED_UNICODE),
                    'note' => $amount < $remainingAmount
                        ? 'Yêu cầu thanh toán tiền mặt một phần'
                        : 'Yêu cầu thanh toán tiền mặt',
                ]));

                return $payments;
            }

            foreach ($studentFees as $studentFee) {
                $payments->push(TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => $this->resolveCurrentUserId(),
                    'payment_method' => 'cash',
                    'transaction_id' => $transactionId,
                    'amount' => (float) $this->resolveStudentFeeRemainingAmount($studentFee),
                    'status' => 'pending',
                    'payment_data' => json_encode(array_merge($basePayload, [
                        'entry_mode' => 'multi_fee_cash',
                        'student_fee_id' => $studentFee->id,
                        'applied_amount' => (float) $this->resolveStudentFeeRemainingAmount($studentFee),
                    ]), JSON_UNESCAPED_UNICODE),
                    'note' => 'Yêu cầu thanh toán tiền mặt cho nhiều khoản thu',
                ]));
            }

            return $payments;
        });
    }

    protected function createConfirmedPayOSPayment(array $intent, Request $request): array
    {
        /** @var Student $student */
        $student = $intent['student'];
        /** @var Collection $studentFees */
        $studentFees = $intent['student_fees'];
        $selectedFeeIds = $intent['selected_fee_ids'];
        $amount = (int) round((float) $intent['requested_amount']);

        try {
            DB::beginTransaction();

            $this->cancelExistingPendingPayOSPayments($selectedFeeIds);
            $contact = $this->resolvePaymentContactDetails($studentFees, $student);

            $orderCode = $this->generateUniquePayOSOrderCode();
            $expiresAt = now()->addMinutes(15);

            $payments = collect();
            foreach ($studentFees as $studentFee) {
                $payments->push(TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => $this->resolveCurrentUserId(),
                    'payment_method' => 'payos',
                    'transaction_id' => (string) $orderCode,
                    'order_code' => (string) $orderCode,
                    'amount' => (float) $this->resolveStudentFeeRemainingAmount($studentFee),
                    'status' => 'pending',
                    'note' => $studentFees->count() > 1
                        ? 'Thanh toán PayOS gồm nhiều khoản thu'
                        : 'Thanh toán PayOS',
                ]));
            }

            $paymentData = [
                'order_code' => $orderCode,
                'amount' => $amount,
                'items' => $studentFees->map(function (StudentFee $studentFee) {
                    return [
                        'name' => mb_substr((string) ($studentFee->feeCollection?->portal_display_name ?? 'Há»c phÃ­'), 0, 20),
                        'quantity' => 1,
                        'price' => (int) round($this->resolveStudentFeeRemainingAmount($studentFee)),
                    ];
                })->values()->all(),
                'buyer_name' => $contact['payer_name'],
                'buyer_phone' => $contact['buyer_phone'],
                'buyer_email' => $contact['buyer_email'],
                'description' => mb_substr($this->buildPaymentDescription($studentFees, $student), 0, 25),
                'expired_at' => $expiresAt->timestamp,
                'return_url' => $this->buildPayOSReturnUrl($request),
                'cancel_url' => $this->buildPayOSCancelUrl($request, $intent['payment_context'] ?? []),
            ];

            $result = $this->payOSService->createPaymentLink($paymentData);

            if (!$result['success']) {
                throw new \RuntimeException((string) ($result['message'] ?? 'create_payment_link_failed'));
            }

            $data = $this->normalizePayOSData($result['data']);
            $checkoutUrl = $data['checkoutUrl'] ?? $data['checkout_url'] ?? $data['link'] ?? $data['url'] ?? null;
            $qrCode = $data['qrCode'] ?? $data['qr_code'] ?? null;
            $qrImageUrl = $this->resolvePayOSQrImageUrl($checkoutUrl, $qrCode);

            if (!filled($checkoutUrl) && !filled($qrCode)) {
                throw new \RuntimeException('missing_payos_checkout_data');
            }

            $paymentPayload = json_encode([
                'checkout_url' => $checkoutUrl,
                'qr_code' => $qrCode,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                'source' => 'portal_payment_checkout',
                'selected_fee_ids' => $selectedFeeIds,
                'student_ids' => $this->resolvePaymentStudentIds($studentFees),
                'confirmed_amount' => $amount,
                'payer_name' => $contact['payer_name'],
                'payer_role' => $contact['payer_role'],
            ], JSON_UNESCAPED_UNICODE);

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update([
                    'order_code' => (string) $orderCode,
                    'payment_data' => $paymentPayload,
                ]);

            DB::commit();

            return [
                'transaction_id' => (string) $orderCode,
                'payment_id' => $payments->first()?->id,
                'payment_count' => $payments->count(),
            ];
        } catch (Throwable $exception) {
            DB::rollBack();

            Log::error('Confirmed PayOS payment creation failed.', [
                'student_id' => $student->id,
                'selected_fee_ids' => $selectedFeeIds,
                'exception' => $exception->getMessage(),
            ]);

            throw new \RuntimeException('Không thể khởi tạo thanh toán PayOS lúc này. Vui lòng thử lại sau ít phút.');
        }
    }

    protected function buildPaymentBackInput(array $intent): array
    {
        return array_filter([
            'student_fee_ids' => $intent['selected_fee_ids'] ?? [],
            'amount' => $intent['requested_amount'] ?? null,
            'payment_method' => $intent['payment_method'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    protected function renderExistingPayOSCheckout(string $transactionId)
    {
        $payments = TuitionPayment::with(['studentFee.feeCollection.feeType', 'studentFee.feeCollection.schoolYear', 'studentFee.student'])
            ->where('transaction_id', $transactionId)
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Không tìm thấy phiên thanh toán PayOS đã xác nhận.');
        }

        if (!$this->canAccessPaymentGroup($payments)) {
            abort(403);
        }

        if ($payments->every(fn (TuitionPayment $payment) => $payment->status === 'completed')) {
            return redirect()->to($this->buildPaymentSuccessUrl($payments))
                ->with('success', 'Giao dịch này đã được thanh toán thành công.');
        }

        $student = $this->resolvePaymentStudent(
            $payments
                ->map(fn (TuitionPayment $payment) => $payment->studentFee)
                ->filter()
                ->values()
        );

        if (!$student) {
            return redirect()->route('tuition.payment')
                ->with('error', 'Không tìm thấy học sinh cho phiên thanh toán này.');
        }

        $studentFees = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee)
            ->filter()
            ->values();
        $paymentFeeGroups = $this->buildPaymentFeeGroups($studentFees, $this->resolveActivePortalStudent());
        $paymentTargetSummary = $this->buildPaymentTargetSummary($paymentFeeGroups);
        $selectedFeeIds = $studentFees
            ->pluck('id')
            ->map(fn ($feeId) => (int) $feeId)
            ->values()
            ->all();
        $paymentMeta = $payments
            ->map(fn (TuitionPayment $payment) => $this->decodePaymentData($payment->payment_data))
            ->first(fn (array $payload) => !empty($payload), []);
        $checkoutUrl = $paymentMeta['checkout_url'] ?? null;
        $qrCode = $paymentMeta['qr_code'] ?? null;
        $qrImageUrl = $paymentMeta['qr_image_url'] ?? $this->resolvePayOSQrImageUrl($checkoutUrl, $qrCode);
        $totalAmount = (float) $payments->sum('amount');
        $backParams = array_merge(
            $this->buildPaymentContext($student, $studentFees),
            [
                'student_fee_ids' => $selectedFeeIds,
                'payment_method' => 'payos',
                'amount' => (int) round($totalAmount),
            ]
        );

        return view('tuition.payos-checkout', [
            'student' => $student,
            'studentFees' => $studentFees,
            'paymentFeeGroups' => $paymentFeeGroups,
            'paymentTargetSummary' => $paymentTargetSummary,
            'selectedFeeIds' => $selectedFeeIds,
            'backParams' => $backParams,
            'totalAmount' => $totalAmount,
            'payerName' => $paymentMeta['payer_name'] ?? $this->resolvePayerDisplayName($studentFees),
            'currentPaymentId' => $payments->first()?->id,
            'currentOrderCode' => $transactionId,
            'checkoutUrl' => $checkoutUrl,
            'qrCode' => $qrCode,
            'qrImageUrl' => $qrImageUrl,
            'expiresAt' => $paymentMeta['expires_at'] ?? null,
            'autoCreateQr' => !filled($checkoutUrl) && !filled($qrCode),
        ]);
    }

    protected function extractPaymentRequestContext(Request $request): array
    {
        $schoolYear = $this->normalizeLookupSchoolYear($request->input('school_year'));
        $scope = $this->isAllChildrenPaymentScope($request) ? 'all-children' : null;

        if ($this->isSelfServicePortalUser()) {
            return array_filter([
                'school_year' => $schoolYear,
                'scope' => $scope,
            ], static fn ($value) => filled($value));
        }

        return array_filter([
            'student_id' => $this->normalizeLookupStudentCode($request->input('student_id')),
            'fullname' => $this->normalizeLookupFullname($request->input('fullname')),
            'school_year' => $schoolYear,
            'scope' => $scope,
        ], static fn ($value) => filled($value));
    }

    protected function loadSelectedStudentFees(array $selectedFeeIds): Collection
    {
        $studentFees = StudentFee::payerVisible()
            ->with(['feeCollection.feeType', 'feeCollection.schoolYear', 'student'])
            ->whereIn('id', $selectedFeeIds)
            ->get();

        if ($studentFees->count() !== count($selectedFeeIds)) {
            throw new \RuntimeException('Không tìm thấy đầy đủ các khoản học phí đã chọn. Vui lòng tải lại trang và thử lại.');
        }

        $positions = array_flip($selectedFeeIds);

        return $studentFees
            ->sortBy(fn (StudentFee $studentFee) => $positions[$studentFee->id] ?? PHP_INT_MAX)
            ->values();
    }

    protected function resolvePaymentStudent(Collection $studentFees): Student
    {
        $student = $studentFees->first()?->student;

        if (!$student) {
            throw new \RuntimeException('Không tìm thấy thông tin học sinh cho các khoản học phí đã chọn.');
        }

        $invalidStudent = $studentFees
            ->pluck('student')
            ->filter()
            ->first(fn (?Student $paymentStudent) => !$this->canSelfServiceAccessStudent($paymentStudent));

        if ($invalidStudent) {
            throw new \RuntimeException('Các khoản học phí đã chọn không thuộc cùng một học sinh.');
        }

        if (!$this->canSelfServiceAccessStudent($student)) {
            throw new \RuntimeException('Không thể xử lý thanh toán cho hồ sơ khác.');
        }

        return $student;
    }

    protected function resolvePaymentStudentIds(Collection $studentFees): array
    {
        return $studentFees
            ->pluck('student_id')
            ->map(fn ($studentId) => (int) $studentId)
            ->filter(fn (int $studentId) => $studentId > 0)
            ->unique()
            ->values()
            ->all();
    }

    protected function validateResolvedPaymentIntent(
        Student $student,
        Collection $studentFees,
        string $paymentMethod,
        int $requestedAmount,
        int $totalRemaining
    ): void {
        if (!in_array($paymentMethod, ['cash', 'payos'], true)) {
            throw new \RuntimeException('Phương thức thanh toán không hợp lệ.');
        }

        if ($paymentMethod === 'cash' && !$this->canUseCashOnPortalPayment()) {
            throw new \RuntimeException('Tiền mặt chỉ được xác nhận tại trường. Vui lòng chọn Quét QR PayOS để thanh toán trực tuyến.');
        }

        if ($studentFees->isEmpty()) {
            throw new \RuntimeException('Không có khoản học phí hợp lệ để thanh toán.');
        }

        if ($requestedAmount < 1000) {
            throw new \RuntimeException('Số tiền thanh toán phải từ 1.000đ trở lên.');
        }

        $invalidFee = $studentFees->first(function (StudentFee $studentFee) {
            return $this->resolveStudentFeeRemainingAmount($studentFee) <= 0
                || !$this->canSelfServiceAccessStudent($studentFee->student);
        });

        if ($invalidFee) {
            throw new \RuntimeException('Danh sách khoản học phí không còn hợp lệ hoặc đã được thanh toán.');
        }

        if ($paymentMethod === 'payos' && $requestedAmount !== $totalRemaining) {
            throw new \RuntimeException('Thanh toán PayOS phải đúng bằng tổng số tiền còn phải nộp của các khoản đã chọn.');
        }

        if ($paymentMethod === 'cash' && $studentFees->count() > 1 && $requestedAmount !== $totalRemaining) {
            throw new \RuntimeException('Khi chọn nhiều khoản học phí, số tiền tiền mặt phải bằng đúng tổng số còn phải nộp hiện tại.');
        }

        if ($paymentMethod === 'cash' && $studentFees->count() === 1 && $requestedAmount > $totalRemaining) {
            throw new \RuntimeException('Số tiền thanh toán không được vượt quá số dư còn lại của khoản học phí đã chọn.');
        }
    }

    protected function sumStudentFeeRemainingAmounts(Collection $studentFees): int
    {
        return (int) round($studentFees->sum(function (StudentFee $studentFee) {
            return $this->resolveStudentFeeRemainingAmount($studentFee);
        }));
    }

    protected function resolveStudentFeeRemainingAmount(StudentFee $studentFee): float
    {
        return max(0, (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount));
    }

    protected function buildPaymentPageData(?string $studentId, ?string $fullname, ?string $schoolYear): array
    {
        if ($this->isParentPortalUser()) {
            $portalParentStudents = $this->resolveAccessibleStudents();
            $preferredStudent = $this->resolveActivePortalStudent();
            $studentFeeMap = $this->loadSelfServiceStudentFeeMap($portalParentStudents);

            if ($portalParentStudents->isEmpty()) {
                return [null, collect(), collect(), $this->buildPaymentTargetSummary(collect())];
            }

            if (!$this->isAllChildrenPaymentScope()) {
                $targetStudent = $preferredStudent ?: $portalParentStudents->first();

                if (!$targetStudent) {
                    return [null, collect(), collect(), $this->buildPaymentTargetSummary(collect())];
                }

                $studentFees = $this->filterStudentFeesBySchoolYear(
                    $studentFeeMap->get((int) $targetStudent->id, collect()),
                    $schoolYear
                )->filter(function (StudentFee $studentFee) {
                    return (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount) > 0;
                })->values();

                $paymentFeeGroups = $studentFees->isNotEmpty()
                    ? collect([$this->buildPaymentFeeGroup($targetStudent, $studentFees)])
                    : collect();

                return [
                    $targetStudent,
                    $studentFees,
                    $paymentFeeGroups,
                    $this->buildPaymentTargetSummary($paymentFeeGroups),
                ];
            }

            $paymentFeeGroups = $this->buildParentPaymentFeeGroupsFromMap(
                $studentFeeMap,
                $portalParentStudents,
                $schoolYear,
                $preferredStudent
            );
            $studentFees = $paymentFeeGroups
                ->flatMap(fn ($group) => $group->fees)
                ->values();
            $paymentTargetSummary = $this->buildPaymentTargetSummary($paymentFeeGroups);

            return [
                $preferredStudent ?: $paymentTargetSummary->primary_student,
                $studentFees,
                $paymentFeeGroups,
                $paymentTargetSummary,
            ];
        }

        [$student, $studentFees] = $this->resolveLookupStudentFees(
            $studentId,
            $fullname,
            $schoolYear,
            true
        );

        $paymentFeeGroups = $student
            ? collect([$this->buildPaymentFeeGroup($student, $studentFees)])
            : collect();

        return [$student, $studentFees, $paymentFeeGroups, $this->buildPaymentTargetSummary($paymentFeeGroups)];
    }

    protected function buildParentPaymentFeeGroups(?string $schoolYear, ?Student $preferredStudent = null): Collection
    {
        $portalParentStudents = $this->resolveAccessibleStudents();

        if ($portalParentStudents->isEmpty()) {
            return collect();
        }

        return $this->buildParentPaymentFeeGroupsFromMap(
            $this->loadSelfServiceStudentFeeMap($portalParentStudents),
            $portalParentStudents,
            $schoolYear,
            $preferredStudent
        );
    }

    protected function buildPaymentFeeGroups(Collection $studentFees, ?Student $preferredStudent = null): Collection
    {
        $groups = $studentFees
            ->groupBy(fn (StudentFee $studentFee) => (int) $studentFee->student_id)
            ->map(function (Collection $fees) {
                $student = $fees->first()?->student;

                if (!$student) {
                    return null;
                }

                return $this->buildPaymentFeeGroup($student, $fees->values());
            })
            ->filter()
            ->values();

        return $this->sortPaymentFeeGroups($groups, $preferredStudent);
    }

    protected function sortPaymentFeeGroups(Collection $paymentFeeGroups, ?Student $preferredStudent = null): Collection
    {
        $preferredStudentId = $preferredStudent?->id;

        return $paymentFeeGroups
            ->sortBy(function ($group) use ($preferredStudentId) {
                $student = $group->student;

                return sprintf(
                    '%d-%s-%s-%s-%010d',
                    $preferredStudentId && (int) $student->id === (int) $preferredStudentId ? 0 : 1,
                    mb_strtolower((string) ($student->school_level ?? '')),
                    mb_strtolower((string) ($student->grade ?? '')),
                    mb_strtolower((string) ($student->fullname ?? '')),
                    (int) ($student->id ?? 0)
                );
            })
            ->values();
    }

    protected function buildPaymentFeeGroup(Student $student, Collection $studentFees): object
    {
        return (object) [
            'student' => $student,
            'fees' => $studentFees->values(),
            'fee_count' => $studentFees->count(),
            'total_charged' => (float) $studentFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_amount ?? $studentFee->amount)),
            'total_paid' => (float) $studentFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount)),
            'total_due' => (float) $studentFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount)),
        ];
    }

    protected function buildPaymentTargetSummary(Collection $paymentFeeGroups): object
    {
        $primaryGroup = $paymentFeeGroups->first();
        $primaryStudent = $primaryGroup?->student;

        return (object) [
            'primary_student' => $primaryStudent,
            'student_count' => $paymentFeeGroups->count(),
            'fee_count' => (int) $paymentFeeGroups->sum('fee_count'),
            'total_charged' => (float) $paymentFeeGroups->sum('total_charged'),
            'total_paid' => (float) $paymentFeeGroups->sum('total_paid'),
            'total_due' => (float) $paymentFeeGroups->sum('total_due'),
            'student_names' => $paymentFeeGroups
                ->map(fn ($group) => $group->student?->fullname)
                ->filter()
                ->values(),
        ];
    }

    protected function resolvePaymentContactDetails(Collection $studentFees, ?Student $primaryStudent = null): array
    {
        $parentUser = Auth::guard('parent')->user();
        $students = $studentFees
            ->pluck('student')
            ->filter()
            ->unique('id')
            ->values();
        $primaryStudent = $primaryStudent ?: $students->first();
        $buyerPhone = $students
            ->map(fn (?Student $student) => preg_replace('/\D+/', '', (string) ($student?->parent_phone ?? $student?->phone ?? '')) ?? '')
            ->first(fn (string $phone) => mb_strlen($phone) >= 6);
        $buyerEmail = $parentUser?->email
            ?: $students->pluck('parent_email')->map(fn ($email) => trim((string) $email))->first(fn ($email) => $email !== '')
            ?: trim((string) ($primaryStudent?->email ?? ''));
        $payerIdentity = $this->resolvePaymentActor($studentFees);

        return [
            'payer_name' => $payerIdentity['payer_name'],
            'payer_role' => $payerIdentity['payer_role'],
            'buyer_phone' => $buyerPhone ?: null,
            'buyer_email' => $buyerEmail !== '' ? $buyerEmail : null,
            'student_count' => $students->count(),
            'students' => $students,
        ];
    }

    protected function buildPaymentDescription(Collection $studentFees, ?Student $primaryStudent = null): string
    {
        return $this->paymentTransferContentService->buildForStudentFees($studentFees, $primaryStudent);
    }

    protected function resolvePaymentActorSignature(): string
    {
        return hash('sha256', implode('|', [
            (string) (Auth::guard('web')->id() ?? 0),
            (string) (Auth::guard('parent')->id() ?? 0),
            (string) ($this->resolveAuthenticatedStudentId() ?? 0),
        ]));
    }

    protected function prunePaymentReviewIntents(array $reviewIntents): array
    {
        $now = time();

        return collect($reviewIntents)
            ->filter(function ($intent) use ($now) {
                if (!is_array($intent)) {
                    return false;
                }

                $expiresAt = strtotime((string) ($intent['expires_at'] ?? ''));

                return $expiresAt !== false && $expiresAt >= $now;
            })
            ->all();
    }

    public function success($paymentId)
    {
        $payment = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->findOrFail($paymentId);

        $payments = $this->resolveSuccessPayments($payment, request()->query('transaction'));

        if (!$this->canAccessPaymentGroup($payments)) {
            $transactionId = trim((string) request()->query('transaction', ''));

            if ($transactionId !== '' && $transactionId === (string) ($payments->first()?->transaction_id ?? '')) {
                return redirect()->to($this->buildPaymentSuccessUrl($payments));
            }

            abort(403);
        }

        $receipts = $payments->pluck('receipt')->filter()->unique('id')->values();

        return view('tuition.success', [
            'payment' => $payments->first() ?? $payment,
            'payments' => $payments,
            'receipts' => $receipts,
            'paymentGroupCount' => max(1, (int) request()->query('count', $payments->count())),
        ]);
    }

    public function publicSuccess(Request $request, $paymentId)
    {
        $payment = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->findOrFail($paymentId);

        if ($request->query('transaction') !== $payment->transaction_id) {
            abort(403);
        }

        $payments = $this->resolveSuccessPayments($payment, $request->query('transaction'));
        $receipts = $payments->pluck('receipt')->filter()->unique('id')->values();
        $publicReceiptLinks = $receipts->map(function (PaymentReceipt $receipt, int $index) {
            return [
                'id' => $receipt->id,
                'label' => 'BiÃªn lai ' . ($index + 1),
                'view_url' => URL::temporarySignedRoute(
                    'tuition.receipt.public',
                    now()->addMinutes(30),
                    ['id' => $receipt->id]
                ),
                'pdf_url' => URL::temporarySignedRoute(
                    'tuition.receipt.public',
                    now()->addMinutes(30),
                    [
                        'id' => $receipt->id,
                        'download' => 'pdf',
                    ]
                ),
            ];
        })->values();

        return view('tuition.success', [
            'payment' => $payments->first() ?? $payment,
            'payments' => $payments,
            'receipts' => $receipts,
            'paymentGroupCount' => max(1, (int) $request->query('count', $payments->count())),
            'publicReceiptLinks' => $publicReceiptLinks,
            'isPublicPaymentReturn' => true,
        ]);
    }

    public function publicHistory(Request $request, $paymentId)
    {
        $payment = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->findOrFail($paymentId);

        if ($request->query('transaction') !== $payment->transaction_id) {
            abort(403);
        }

        $payments = $this->resolveSuccessPayments($payment, $request->query('transaction'));
        $groupedPayments = $this->buildHistoryGroups($payments, true);
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = $groupedPayments
            ->slice(($currentPage - 1) * $perPage, $perPage)
            ->values();

        $payments = new LengthAwarePaginator(
            $currentItems,
            $groupedPayments->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return view('tuition.history', [
            'payments' => $payments,
            'portalParentStudents' => collect(),
            'portalParentActiveStudent' => null,
        ]);
    }

    public function history()
    {
        $accessibleStudentIds = $this->resolveAccessibleStudentIds();
        $staffUserId = Auth::guard('web')->id();

        $rawPayments = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->when(!empty($accessibleStudentIds), function ($query) use ($accessibleStudentIds) {
                $query->whereHas('studentFee', function ($studentFeeQuery) use ($accessibleStudentIds) {
                    $studentFeeQuery->whereIn('student_id', $accessibleStudentIds);
                });
            }, function ($query) use ($staffUserId) {
                $query->where('user_id', $staffUserId);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $groupedPayments = $rawPayments
            ->groupBy(function (TuitionPayment $payment) {
                if ($payment->status === 'refunded') {
                    return 'refund-payment-' . $payment->id;
                }

                return $payment->transaction_id ?: 'payment-' . $payment->id;
            })
            ->map(function ($group, $transactionId) {
                $sortedGroup = $group->sortByDesc('created_at')->values();
                $first = $sortedGroup->first();
                $feeTypes = $sortedGroup
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
                    ->filter()
                    ->unique()
                    ->values();

                $status = $this->resolveGroupedPaymentStatus($sortedGroup);
                $receipts = $sortedGroup
                    ->pluck('receipt')
                    ->filter()
                    ->unique('id')
                    ->values();
                $displayedAt = $this->resolveGroupedPaymentTimestamp($sortedGroup, $status);

                return (object) [
                    'transaction_id' => $first?->transaction_id ?: $transactionId,
                    'created_at' => $first?->created_at,
                    'displayed_at' => $displayedAt,
                    'displayed_at_label' => $status === 'completed' && $displayedAt
                        ? 'Thanh toÃ¡n'
                        : ($status === 'refunded' && $displayedAt ? 'HoÃ n tiá»n' : 'Khá»Ÿi táº¡o'),
                    'payer_name' => $first?->payer_name ?? 'N/A',
                    'payer_role' => $first?->payer_role_label ?? 'NgÆ°á»i Ä‘Ã³ng',
                    'student_name' => $first?->studentFee?->student?->fullname ?? 'N/A',
                    'student_code' => $first?->studentFee?->student?->student_code ?? 'N/A',
                    'fee_types' => $feeTypes,
                    'amount' => (float) $sortedGroup->sum('amount'),
                    'payment_method' => $first?->payment_method,
                    'status' => $status,
                    'receipt_count' => $receipts->count(),
                    'receipt' => $receipts->first(),
                    'receipts' => $receipts,
                    'items_count' => $group->count(),
                ];
            })
            ->sortByDesc('created_at')
            ->values();

        $groupedPayments = $this->buildHistoryGroups($rawPayments);

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = $groupedPayments
            ->slice(($currentPage - 1) * $perPage, $perPage)
            ->values();

        $payments = new LengthAwarePaginator(
            $currentItems,
            $groupedPayments->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        $portalParentStudents = $this->resolveAccessibleStudents();
        $portalParentActiveStudent = $this->resolveActivePortalStudent();

        return view('tuition.history', compact('payments', 'portalParentStudents', 'portalParentActiveStudent'));
    }

    public function switchStudent(Request $request, Student $student)
    {
        $user = $request->user();

        abort_unless($user?->isParent(), 403);
        abort_unless($this->parentPortalService->canAccessStudent($user, $student), 403);

        if ((int) $request->session()->get(ParentPortalService::ACTIVE_STUDENT_SESSION_KEY, 0) !== (int) $student->id) {
            $request->session()->put(ParentPortalService::ACTIVE_STUDENT_SESSION_KEY, $student->id);
        }

        $this->bumpHtmlMicrocacheVersion($request);
        $this->cachedActivePortalStudent = $student;
        $this->activePortalStudentResolved = true;

        $redirectRoute = (string) $request->input('redirect_route', '');

        if (in_array($redirectRoute, ['tuition.lookup', 'tuition.payment', 'tuition.history'], true)) {
            return redirect()->route($redirectRoute)
                ->with('success', 'Đã chuyển sang hồ sơ học sinh được chọn.');
        }

        return redirect()->back()->with('success', 'Đã chuyển sang hồ sơ học sinh được chọn.');
    }

    protected function resolveStudentFromAuth(): ?Student
    {
        return $this->resolveActivePortalStudent();
    }

    protected function resolveAuthenticatedStudentId(): ?int
    {
        return $this->resolveActivePortalStudent()?->id;
    }

    protected function hasPortalAccess(): bool
    {
        return Auth::guard('web')->check()
            || Auth::guard('parent')->check()
            || session()->has('portal_student_id');
    }

    protected function resolveCurrentUserId(): ?int
    {
        $staffUser = Auth::guard('web')->user();

        return $staffUser?->canAccessAdminPanel() ? (int) $staffUser->id : null;
    }

    protected function canUseCashOnPortalPayment(): bool
    {
        $staffUser = Auth::guard('web')->user();

        return $staffUser?->canAccessAdminPanel() ?? false;
    }

    protected function isParentPortalUser(): bool
    {
        return Auth::user()?->isParent() ?? false;
    }

    protected function isSelfServicePortalUser(): bool
    {
        $user = Auth::user();

        return session()->has('portal_student_id')
            || (bool) $user?->student_id
            || ($user?->isParent() ?? false);
    }

    protected function resolveAccessibleStudents(): Collection
    {
        if ($this->accessibleStudentsResolved) {
            return $this->cachedAccessibleStudents ?? collect();
        }

        $students = collect();
        $user = Auth::user();

        if ($user?->isParent()) {
            $students = $this->parentPortalService->studentsForUser($user)->values();
        } elseif ($student = $this->resolveActivePortalStudent()) {
            $students = collect([$student]);
        }

        $this->cachedAccessibleStudents = $students;
        $this->accessibleStudentsResolved = true;

        return $students;
    }

    protected function resolveActivePortalStudent(): ?Student
    {
        if ($this->activePortalStudentResolved) {
            return $this->cachedActivePortalStudent;
        }

        $student = null;
        $user = Auth::user();

        if ($user?->student_id) {
            $student = $user->student ?: Student::find((int) $user->student_id);
        } elseif ($user?->isParent()) {
            $activeStudentSessionKey = ParentPortalService::ACTIVE_STUDENT_SESSION_KEY;
            $currentActiveStudentId = (int) session($activeStudentSessionKey, 0);

            $student = $this->parentPortalService->resolveActiveStudent(
                $user,
                $currentActiveStudentId
            );

            if ($student) {
                if ($currentActiveStudentId !== (int) $student->id) {
                    session([$activeStudentSessionKey => $student->id]);
                }
            } elseif (session()->has($activeStudentSessionKey)) {
                session()->forget($activeStudentSessionKey);
            }
        } else {
            $portalStudentId = session('portal_student_id');
            $student = $portalStudentId ? Student::find((int) $portalStudentId) : null;
        }

        $this->cachedActivePortalStudent = $student;
        $this->activePortalStudentResolved = true;

        return $student;
    }

    protected function resolveAccessibleStudentIds(): array
    {
        return $this->resolveAccessibleStudents()
            ->pluck('id')
            ->map(fn ($studentId) => (int) $studentId)
            ->filter(fn (int $studentId) => $studentId > 0)
            ->values()
            ->all();
    }

    protected function canSelfServiceAccessStudent(?Student $student): bool
    {
        if (!$this->isSelfServicePortalUser()) {
            return true;
        }

        if (!$student) {
            return false;
        }

        return in_array((int) $student->id, $this->resolveAccessibleStudentIds(), true);
    }

    protected function resolveLookupFilters(Request $request): array
    {
        $studentId = $this->normalizeLookupStudentCode($request->input('student_id'));
        $fullname = $this->normalizeLookupFullname($request->input('fullname'));
        $schoolYear = $this->normalizeLookupSchoolYear($request->input('school_year'));
        $requiresManualLookup = !$this->isSelfServicePortalUser();
        $inputIncomplete = $requiresManualLookup
            && (($studentId !== null && $fullname === null) || ($studentId === null && $fullname !== null));

        if (!$requiresManualLookup || $inputIncomplete) {
            $studentId = null;
            $fullname = null;
        }

        return [
            'student_id' => $studentId,
            'fullname' => $fullname,
            'school_year' => $schoolYear,
            'input_incomplete' => $inputIncomplete,
        ];
    }

    protected function resolveLookupStudentFees(
        ?string $studentId,
        ?string $fullname,
        ?string $schoolYear,
        bool $outstandingOnly = false
    ): array {
        $student = $this->resolveLookupStudent($studentId, $fullname);

        if (!$student) {
            return [null, collect()];
        }

        $studentFees = $this->deduplicateStudentFees(
            $this->buildStudentFeeQuery($student, $schoolYear)->get(),
            $student
        );

        if ($outstandingOnly) {
            $studentFees = $studentFees
                ->filter(fn (StudentFee $studentFee) => (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount) > 0)
                ->values();
        }

        return [$student, $studentFees];
    }

    protected function resolveLookupStudent(?string $studentId, ?string $fullname): ?Student
    {
        $authenticatedStudent = $this->resolveStudentFromAuth();

        if ($authenticatedStudent) {
            return $authenticatedStudent;
        }

        if (!filled($studentId) || !filled($fullname)) {
            return null;
        }

        return Student::query()
            ->where('student_code', $studentId)
            ->where('fullname', 'like', '%' . $fullname . '%')
            ->first();
    }

    protected function buildStudentFeeQuery(Student $student, ?string $schoolYear = null)
    {
        $query = StudentFee::query()
            ->payerVisible()
            ->with([
                'feeCollection.feeType',
                'feeCollection.schoolYear',
                'student',
            ])
            ->where('student_id', $student->id)
            ->when(filled($schoolYear), function ($query) use ($schoolYear) {
                $query->whereHas('feeCollection.schoolYear', function ($schoolYearQuery) use ($schoolYear) {
                    $schoolYearQuery->where('name', $schoolYear);
                });
            })
            ->orderByDesc('id');

        return $this->studentFeeBalanceService->applyBalanceAggregates($query);
    }

    protected function buildStudentFeeQueryForStudentIds(array $studentIds)
    {
        $query = StudentFee::query()
            ->payerVisible()
            ->with([
                'feeCollection.feeType',
                'feeCollection.schoolYear',
            ])
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('id');

        return $this->studentFeeBalanceService->applyBalanceAggregates($query);
    }

    protected function schoolYearOptions(): Collection
    {
        return Cache::remember('tuition.public.school_year_options', now()->addMinutes(10), function () {
            return SchoolYear::query()
                ->select(['id', 'name', 'start_year', 'end_year'])
                ->orderByDesc('start_year')
                ->orderByDesc('id')
                ->get();
        });
    }

    protected function normalizeLookupStudentCode($value): ?string
    {
        $studentCode = mb_strtoupper(trim((string) $value));

        if ($studentCode === '') {
            return null;
        }

        return mb_substr($studentCode, 0, 50);
    }

    protected function normalizeLookupFullname($value): ?string
    {
        $fullname = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

        if ($fullname === '') {
            return null;
        }

        return mb_substr($fullname, 0, 255);
    }

    protected function normalizeLookupSchoolYear($value): ?string
    {
        $schoolYear = trim((string) $value);

        if ($schoolYear === '') {
            return null;
        }

        return mb_substr($schoolYear, 0, 50);
    }

    protected function buildSelfServiceLookupData(
        ?string $schoolYear,
        Collection $portalStudents,
        ?Student $preferredStudent = null
    ): array {
        if ($portalStudents->isEmpty()) {
            return [
                'student' => null,
                'student_fees' => collect(),
                'payment_groups' => collect(),
                'completed_term_history' => collect(),
            ];
        }

        $studentFeeMap = $this->loadSelfServiceStudentFeeMap($portalStudents);
        $student = $preferredStudent ?: $portalStudents->first();
        $allStudentFees = $student
            ? $studentFeeMap->get((int) $student->id, collect())
            : collect();
        $studentFees = $this->filterStudentFeesBySchoolYear($allStudentFees, $schoolYear);
        $paymentGroups = $this->isParentPortalUser()
            ? $this->buildParentPaymentFeeGroupsFromMap($studentFeeMap, $portalStudents, $schoolYear, $preferredStudent)
            : collect();

        return [
            'student' => $student,
            'student_fees' => $studentFees,
            'payment_groups' => $paymentGroups,
            'completed_term_history' => $student ? $this->buildCompletedTermHistory($allStudentFees) : collect(),
        ];
    }

    protected function loadSelfServiceStudentFeeMap(Collection $students): Collection
    {
        $studentIds = $students
            ->pluck('id')
            ->map(fn ($studentId) => (int) $studentId)
            ->filter(fn (int $studentId) => $studentId > 0)
            ->values();

        if ($studentIds->isEmpty()) {
            return collect();
        }

        $cacheKey = 'tuition.self_service.student_fee_map.'
            . ($this->isParentPortalUser() ? 'parent' : 'student')
            . '.'
            . (string) (Auth::id() ?? session('portal_student_id') ?? 'guest')
            . '.'
            . md5($studentIds->implode(','));

        return Cache::remember($cacheKey, now()->addSeconds(self::SELF_SERVICE_FEE_MAP_CACHE_SECONDS), function () use ($studentIds, $students) {
            $studentsById = $students->keyBy(fn (Student $student) => (int) $student->id);

            return $this->buildStudentFeeQueryForStudentIds($studentIds->all())
                ->get()
                ->groupBy(fn (StudentFee $studentFee) => (int) $studentFee->student_id)
                ->map(function (Collection $studentFees, int $studentId) use ($studentsById) {
                    /** @var Student|null $student */
                    $student = $studentsById->get($studentId);

                    return $this->deduplicateStudentFees($studentFees, $student);
                });
        });
    }

    protected function buildParentPaymentFeeGroupsFromMap(
        Collection $studentFeeMap,
        Collection $portalParentStudents,
        ?string $schoolYear,
        ?Student $preferredStudent = null
    ): Collection {
        $paymentFeeGroups = $portalParentStudents
            ->map(function (Student $portalStudent) use ($studentFeeMap, $schoolYear) {
                $studentFees = $this->filterStudentFeesBySchoolYear(
                    $studentFeeMap->get((int) $portalStudent->id, collect()),
                    $schoolYear
                )->filter(function (StudentFee $studentFee) {
                    return (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount) > 0;
                })->values();

                if ($studentFees->isEmpty()) {
                    return null;
                }

                return $this->buildPaymentFeeGroup($portalStudent, $studentFees);
            })
            ->filter()
            ->values();

        return $this->sortPaymentFeeGroups($paymentFeeGroups, $preferredStudent);
    }

    protected function filterStudentFeesBySchoolYear(Collection $studentFees, ?string $schoolYear): Collection
    {
        if (!filled($schoolYear)) {
            return $studentFees->values();
        }

        return $studentFees
            ->filter(function (StudentFee $studentFee) use ($schoolYear) {
                return (string) ($studentFee->feeCollection?->schoolYear?->name ?? '') === $schoolYear;
            })
            ->values();
    }

    protected function deduplicateStudentFees(Collection $studentFees, ?Student $student = null): Collection
    {
        return $studentFees
            ->sortByDesc(function (StudentFee $studentFee) use ($student) {
                $feeCollection = $studentFee->feeCollection;
                $matchesGrade = $student && filled($feeCollection?->grade) && (string) $feeCollection->grade === (string) $student->grade;
                $specificity = $matchesGrade ? 2 : (filled($feeCollection?->grade) ? 1 : 0);
                $dueTimestamp = optional($feeCollection?->due_date)->timestamp ?? 0;

                return sprintf('%d-%010d-%010d', $specificity, $dueTimestamp, $studentFee->id);
            })
            ->unique(function (StudentFee $studentFee) {
                $feeCollection = $studentFee->feeCollection;
                $termKey = filled($feeCollection?->semester)
                    ? (string) $feeCollection->semester
                    : 'full_year';

                return implode('-', [
                    $studentFee->student_id,
                    $feeCollection?->school_year_id ?? 0,
                    $feeCollection?->fee_type_id ?? 0,
                    $termKey,
                ]);
            })
            ->map(function (StudentFee $studentFee) {
                $displayPaidAmount = $this->studentFeeBalanceService->calculateEffectivePaidAmount($studentFee);
                $displayAmount = max((float) $studentFee->amount, $displayPaidAmount);
                $displayRemainingAmount = max(0, $displayAmount - $displayPaidAmount);

                $studentFee->setAttribute('display_paid_amount', $displayPaidAmount);
                $studentFee->setAttribute('display_amount', $displayAmount);
                $studentFee->setAttribute('display_remaining_amount', $displayRemainingAmount);

                return $studentFee;
            })
            ->values();
    }

    protected function buildCompletedTermHistory(Collection $studentFees): Collection
    {
        return $studentFees
            ->groupBy(function (StudentFee $studentFee) {
                $feeCollection = $studentFee->feeCollection;
                $schoolYearId = $feeCollection?->school_year_id ?? 0;
                $semester = filled($feeCollection?->semester) ? (string) $feeCollection->semester : 'full_year';

                return $schoolYearId . '|' . $semester;
            })
            ->map(function (Collection $termFees) {
                /** @var StudentFee|null $firstFee */
                $firstFee = $termFees->sortBy(function (StudentFee $studentFee) {
                    $schoolYear = $studentFee->feeCollection?->schoolYear;
                    $startYear = (int) ($schoolYear?->start_year ?? 9999);
                    $semesterSort = $this->lookupTermSortValue($studentFee->feeCollection?->semester);

                    return sprintf('%05d-%02d-%010d', $startYear, $semesterSort, $studentFee->id);
                })->first();

                if (!$firstFee) {
                    return null;
                }

                $schoolYear = $firstFee->feeCollection?->schoolYear;
                $termDue = (float) $termFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_amount ?? $studentFee->amount));
                $termPaid = (float) $termFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_paid_amount ?? $studentFee->paid_amount));
                $termRemaining = (float) $termFees->sum(fn (StudentFee $studentFee) => (float) ($studentFee->display_remaining_amount ?? $studentFee->remaining_amount));

                return [
                    'school_year' => $schoolYear?->name ?? __('tuition_lookup.fallbacks.school_year'),
                    'semester' => $firstFee->feeCollection?->semester_label ?? __('tuition_lookup.semesters.full_year'),
                    'charge_count' => $termFees->count(),
                    'due' => $termDue,
                    'paid' => $termPaid,
                    'remaining' => $termRemaining,
                    'start_year' => (int) ($schoolYear?->start_year ?? 9999),
                    'end_year' => (int) ($schoolYear?->end_year ?? 9999),
                    'semester_sort' => $this->lookupTermSortValue($firstFee->feeCollection?->semester),
                ];
            })
            ->filter(fn (?array $term) => $term && $term['due'] > 0 && $term['remaining'] <= 0.0001)
            ->sortBy(function (array $term) {
                return sprintf(
                    '%05d-%05d-%02d-%s',
                    $term['start_year'],
                    $term['end_year'],
                    $term['semester_sort'],
                    $term['school_year']
                );
            })
            ->values();
    }

    protected function lookupTermSortValue($semester): int
    {
        if (is_string($semester) && preg_match('/^month_(1[0-2]|[1-9])$/', $semester, $matches) === 1) {
            $month = (int) $matches[1];

            return $month >= 8 ? $month - 7 : $month + 5;
        }

        if (filled($semester) && is_numeric($semester)) {
            return 20 + (int) $semester;
        }

        return 99;
    }

    public function printReceipt(Request $request, $receiptId)
    {
        $receipt = PaymentReceipt::with([
            'payment',
            'payment.user',
            'payment.studentFee.student',
            'payment.studentFee.feeCollection.schoolYear',
            'payment.studentFee.feeCollection.feeType',
        ])->findOrFail($receiptId);

        $this->authorizeReceiptAccess($receipt);

        return $this->buildReceiptResponse($request, $receipt);
    }

    public function printTransactionReceipt(Request $request, string $transactionId)
    {
        $payments = TuitionPayment::with([
            'user',
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ])->where('transaction_id', $transactionId)
            ->whereHas('receipt')
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            abort(404);
        }

        $this->authorizePaymentGroupAccess($payments);

        return $this->buildReceiptResponse($request, $this->buildAggregatedReceipt($payments));
    }

    public function publicTransactionReceipt(Request $request, string $transactionId)
    {
        $payments = TuitionPayment::with([
            'user',
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ])->where('transaction_id', $transactionId)
            ->whereHas('receipt')
            ->orderBy('id')
            ->get();

        if ($payments->isEmpty()) {
            abort(404);
        }

        return $this->buildReceiptResponse($request, $this->buildAggregatedReceipt($payments));
    }

    public function publicReceipt(Request $request, $receiptId)
    {
        $receipt = PaymentReceipt::with([
            'payment',
            'payment.user',
            'payment.studentFee.student',
            'payment.studentFee.feeCollection.schoolYear',
            'payment.studentFee.feeCollection.feeType',
        ])->findOrFail($receiptId);

        return $this->buildReceiptResponse($request, $receipt);
    }

    protected function buildReceiptResponse(Request $request, PaymentReceipt $receipt)
    {
        if ($request->query('download') === 'pdf') {
            $pdf = $this->receiptPdfService->render($receipt);
            $filename = 'bien-lai-' . $receipt->receipt_number . '.pdf';

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        $pdfDownloadUrl = null;

        if ($request->routeIs('tuition.receipt.transaction', 'tuition.receipt.transaction.public')) {
            $transactionId = $request->route('transactionId') ?? $receipt->payment?->transaction_id;

            if (filled($transactionId)) {
                $pdfDownloadUrl = $request->routeIs('tuition.receipt.transaction.public')
                    ? URL::temporarySignedRoute(
                        'tuition.receipt.transaction.public',
                        now()->addMinutes(30),
                        [
                            'transactionId' => $transactionId,
                            'download' => 'pdf',
                        ]
                    )
                    : route('tuition.receipt.transaction', [
                        'transactionId' => $transactionId,
                        'download' => 'pdf',
                    ]);
            }
        } elseif ($request->routeIs('tuition.receipt.public')) {
            $receiptId = $request->route('id') ?? $receipt->id;

            if ($receiptId) {
                $pdfDownloadUrl = URL::temporarySignedRoute(
                    'tuition.receipt.public',
                    now()->addMinutes(30),
                    [
                        'id' => $receiptId,
                        'download' => 'pdf',
                    ]
                );
            }
        } elseif ($receipt->id) {
            $pdfDownloadUrl = route('tuition.receipt', [
                'id' => $receipt->id,
                'download' => 'pdf',
            ]);
        }

        return view('tuition.receipt', compact('receipt', 'pdfDownloadUrl'));
    }

    protected function authorizeReceiptAccess(PaymentReceipt $receipt): void
    {
        $user = Auth::user();
        $payment = $receipt->payment;
        $accessibleStudentIds = $this->resolveAccessibleStudentIds();

        if (!$payment) {
            abort(403);
        }

        if ($user?->canAccessAdminPanel()) {
            return;
        }

        if (!empty($accessibleStudentIds) && in_array((int) $payment->studentFee?->student_id, $accessibleStudentIds, true)) {
            return;
        }

        abort(403);
    }

    protected function authorizePaymentGroupAccess(Collection $payments): void
    {
        if ($this->canAccessPaymentGroup($payments)) {
            return;
        }

        abort(403);
    }

    protected function canAccessPaymentGroup(Collection $payments): bool
    {
        $user = Auth::user();
        $accessibleStudentIds = $this->resolveAccessibleStudentIds();

        if ($payments->isEmpty()) {
            return false;
        }

        if ($user?->canAccessAdminPanel()) {
            return true;
        }

        if (!empty($accessibleStudentIds) && $payments->every(function (TuitionPayment $payment) use ($accessibleStudentIds) {
            return in_array((int) $payment->studentFee?->student_id, $accessibleStudentIds, true);
        })) {
            return true;
        }

        return false;
    }

    protected function buildAggregatedReceipt(Collection $payments): PaymentReceipt
    {
        return $this->buildAggregatedReceiptForGroup($payments);

        $firstPayment = $payments->first();
        $students = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student)
            ->filter()
            ->unique('id')
            ->values();
        $student = $students->first();
        $receipts = $payments->pluck('receipt')->filter()->unique('id')->values();
        $feeTypeNames = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
            ->filter()
            ->unique()
            ->values();
        $schoolYears = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values();

        $displayPayment = clone $firstPayment;
        $displayPayment->setAttribute(
            'note',
            $payments->count() > 1
                ? 'BiÃªn lai gá»™p ' . $payments->count() . ' khoáº£n thu'
                : (string) ($firstPayment?->note ?? '')
        );

        $receipt = new PaymentReceipt([
            'payment_id' => $firstPayment?->id,
            'receipt_number' => 'GD-' . ($firstPayment?->transaction_id ?: $firstPayment?->id),
            'student_name' => $students->count() > 1
                ? 'Nhiá»u há»c sinh: ' . $students->pluck('fullname')->implode(', ')
                : ($student?->fullname ?? ($firstPayment?->receipt?->student_name ?? 'N/A')),
            'class_name' => $students
                ->pluck('class_name')
                ->filter()
                ->unique()
                ->implode(', ') ?: ($student?->class_name ?? ($firstPayment?->receipt?->class_name ?? '')),
            'school_year' => $schoolYears->join(', '),
            'fee_type_name' => $feeTypeNames->join(', '),
            'amount' => (float) $payments->sum('amount'),
            'payment_date' => optional(
                $payments->sortByDesc(fn (TuitionPayment $payment) => $payment->paid_at ?? $payment->created_at)->first()
            )->paid_at ?? optional($firstPayment)->created_at,
        ]);

        $receipt->setRelation('payment', $displayPayment);
        $receipt->setAttribute('original_receipt_numbers', $receipts->pluck('receipt_number')->values());

        return $receipt;
    }

    protected function buildAggregatedReceiptForGroup(Collection $payments): PaymentReceipt
    {
        $firstPayment = $payments->first();
        $students = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student)
            ->filter()
            ->unique('id')
            ->values();
        $student = $students->first();
        $receipts = $payments->pluck('receipt')->filter()->unique('id')->values();
        $feeTypeNames = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
            ->filter()
            ->unique()
            ->values();
        $schoolYears = $payments
            ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
            ->filter()
            ->unique()
            ->values();
        $studentEntries = $students
            ->map(function (Student $student) {
                return [
                    'student_code' => (string) ($student->student_code ?? ''),
                    'fullname' => (string) ($student->fullname ?? ''),
                    'class_name' => (string) ($student->class_name ?? ''),
                    'birthdate' => $student->birthdate?->format('d/m/Y') ?? 'ChÆ°a cáº­p nháº­t',
                ];
            })
            ->values();
        $studentBreakdown = $payments
            ->groupBy(fn (TuitionPayment $payment) => (string) ($payment->studentFee?->student?->id ?? ('payment-' . $payment->id)))
            ->map(function (Collection $group) {
                $groupStudent = $group->first()?->studentFee?->student;
                $groupFeeTypes = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
                    ->filter()
                    ->unique()
                    ->values();
                $groupSchoolYears = $group
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->schoolYear?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'student_name' => (string) ($groupStudent?->fullname ?? '---'),
                    'student_code' => (string) ($groupStudent?->student_code ?? '---'),
                    'class_name' => (string) ($groupStudent?->class_name ?? ''),
                    'birthdate' => $groupStudent?->birthdate?->format('d/m/Y') ?? 'ChÆ°a cáº­p nháº­t',
                    'fee_type_name' => $groupFeeTypes->join(', '),
                    'school_year' => $groupSchoolYears->join(', '),
                    'amount' => (float) $group->sum('amount'),
                    'payment_count' => $group->count(),
                ];
            })
            ->values();

        $displayPayment = clone $firstPayment;
        $displayPayment->setAttribute(
            'note',
            $payments->count() > 1
                ? 'BiÃªn lai gá»™p ' . $payments->count() . ' khoáº£n thu cho ' . max(1, $studentEntries->count()) . ' há»c sinh'
                : (string) ($firstPayment?->note ?? '')
        );

        $receipt = new PaymentReceipt([
            'payment_id' => $firstPayment?->id,
            'receipt_number' => 'GD-' . ($firstPayment?->transaction_id ?: $firstPayment?->id),
            'student_name' => $studentEntries->count() > 1
                ? 'Thanh toÃ¡n gá»™p cho ' . $studentEntries->count() . ' há»c sinh'
                : ($student?->fullname ?? ($firstPayment?->receipt?->student_name ?? 'N/A')),
            'class_name' => $studentEntries->count() > 1
                ? $studentEntries->pluck('class_name')->filter()->unique()->join(', ')
                : ($student?->class_name ?? ($firstPayment?->receipt?->class_name ?? '')),
            'school_year' => $schoolYears->join(', '),
            'fee_type_name' => $feeTypeNames->join(', '),
            'amount' => (float) $payments->sum('amount'),
            'payment_date' => optional(
                $payments->sortByDesc(fn (TuitionPayment $payment) => $payment->paid_at ?? $payment->created_at)->first()
            )->paid_at ?? optional($firstPayment)->created_at,
        ]);

        $receipt->setRelation('payment', $displayPayment);
        $receipt->setAttribute('original_receipt_numbers', $receipts->pluck('receipt_number')->values());
        $receipt->setAttribute('student_entries', $studentEntries->all());
        $receipt->setAttribute('student_breakdown', $studentBreakdown->all());
        $receipt->setAttribute('aggregated_item_count', max($receipts->count(), $payments->count()));

        return $receipt;
    }

    public function createPayOSPayment(Request $request)
    {
        $request->validate([
            'student_fee_id' => 'nullable|exists:student_fees,id',
            'student_fee_ids' => 'nullable|array',
            'student_fee_ids.*' => 'integer|exists:student_fees,id',
        ]);

        $selectedFeeIds = $this->normalizeSelectedFeeIds($request);

        if (count($selectedFeeIds) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng chọn ít nhất 1 khoản thu.',
            ], 400);
        }

        $studentFees = StudentFee::payerVisible()
            ->with(['feeCollection.feeType', 'feeCollection.schoolYear', 'student'])
            ->whereIn('id', $selectedFeeIds)
            ->get();

        if ($studentFees->count() !== count($selectedFeeIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy đầy đủ các khoản thu đã chọn.',
            ], 400);
        }

        $student = $studentFees->first()?->student;
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thông tin học sinh.',
            ], 400);
        }

        if (!$this->canSelfServiceAccessStudent($student)) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tạo giao dịch cho hồ sơ khác.',
            ], 403);
        }

        $invalidFee = $studentFees->first(function (StudentFee $studentFee) {
            return $this->resolveStudentFeeRemainingAmount($studentFee) <= 0
                || !$this->canSelfServiceAccessStudent($studentFee->student);
        });

        if ($invalidFee) {
            return response()->json([
                'success' => false,
                'message' => 'Danh sách khoản thu không hợp lệ hoặc đã được thanh toán.',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $this->cancelExistingPendingPayOSPayments($selectedFeeIds);
            $contact = $this->resolvePaymentContactDetails($studentFees, $student);

            $orderCode = $this->generateUniquePayOSOrderCode();
            $amount = $this->sumStudentFeeRemainingAmounts($studentFees);

            $payments = collect();
            foreach ($studentFees as $studentFee) {
                $payments->push(TuitionPayment::create([
                    'order_id' => null,
                    'student_fee_id' => $studentFee->id,
                    'user_id' => $this->resolveCurrentUserId(),
                    'payment_method' => 'payos',
                    'order_code' => (string) $orderCode,
                    'amount' => (float) $studentFee->remaining_amount,
                    'status' => 'pending',
                    'transaction_id' => (string) $orderCode,
                    'note' => count($selectedFeeIds) > 1 ? 'Thanh toán PayOS gồm nhiều khoản thu' : null,
                ]));
            }

            $items = $studentFees->map(function (StudentFee $studentFee) {
                return [
                    'name' => mb_substr((string) ($studentFee->feeCollection?->portal_display_name ?? 'Khoản thu'), 0, 20),
                    'quantity' => 1,
                    'price' => (int) $studentFee->remaining_amount,
                ];
            })->values()->all();

            $paymentData = [
                'order_code' => $orderCode,
                'amount' => $amount,
                'items' => $items,
                'buyer_name' => $contact['payer_name'],
                'buyer_phone' => $contact['buyer_phone'],
                'buyer_email' => $contact['buyer_email'],
                'description' => mb_substr($this->buildPaymentDescription($studentFees, $student), 0, 25),
                'expired_at' => now()->addMinutes(15)->timestamp,
                'return_url' => $this->buildPayOSReturnUrl($request),
                'cancel_url' => $this->buildPayOSCancelUrl($request, $this->extractPaymentRequestContext($request)),
            ];

            $result = $this->payOSService->createPaymentLink($paymentData);

            if (!$result['success']) {
                DB::rollBack();
                Log::error('PayOS payment creation failed.', [
                    'student_id' => $student->id,
                    'selected_fee_ids' => $selectedFeeIds,
                    'message' => $result['message'] ?? null,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Không thể khởi tạo thanh toán PayOS lúc này. Vui lòng thử lại sau ít phút.',
                ], 500);
            }

            $data = $this->normalizePayOSData($result['data']);
            $checkoutUrl = $data['checkoutUrl'] ?? $data['checkout_url'] ?? $data['link'] ?? $data['url'] ?? null;
            $qrCode = $data['qrCode'] ?? $data['qr_code'] ?? null;
            $qrImageUrl = $this->resolvePayOSQrImageUrl($checkoutUrl, $qrCode);
            $expiresAt = now()->addMinutes(15);

            if (!filled($checkoutUrl) && !filled($qrCode)) {
                DB::rollBack();
                Log::error('PayOS payment creation returned no checkout data.', [
                    'student_id' => $student->id,
                    'selected_fee_ids' => $selectedFeeIds,
                    'order_code' => $orderCode,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Không nhận được dữ liệu thanh toán PayOS hợp lệ. Vui lòng thử tạo lại mã QR.',
                ], 500);
            }

            TuitionPayment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update([
                    'payment_data' => json_encode([
                        'checkout_url' => $checkoutUrl,
                        'qr_code' => $qrCode,
                        'qr_image_url' => $qrImageUrl,
                        'expires_at' => $expiresAt->toIso8601String(),
                        'source' => 'portal_payment_checkout',
                        'selected_fee_ids' => $selectedFeeIds,
                        'student_ids' => $this->resolvePaymentStudentIds($studentFees),
                        'confirmed_amount' => $amount,
                        'payer_name' => $contact['payer_name'],
                        'payer_role' => $contact['payer_role'],
                        'payer_name' => $paymentData['buyer_name'],
                        'payer_role' => $this->isParentPortalUser() ? 'Phá»¥ huynh' : 'Há»c sinh',
                        'payer_name' => $contact['payer_name'],
                        'payer_role' => $contact['payer_role'],
                    ], JSON_UNESCAPED_UNICODE),
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_id' => $payments->first()->id,
                    'order_code' => (string) $orderCode,
                    'checkout_url' => $checkoutUrl,
                    'qr_code' => $qrCode,
                    'qr_image_url' => $qrImageUrl,
                    'expires_at' => $expiresAt->toIso8601String(),
                    'amount' => $amount,
                    'description' => $paymentData['description'],
                    'payer_name' => $paymentData['buyer_name'],
                    'student_name' => $contact['student_count'] > 1
                        ? 'Nhiá»u há»c sinh liÃªn káº¿t'
                        : $student->fullname,
                    'fee_type' => count($selectedFeeIds) > 1 ? 'Nhiá»u khoáº£n thu' : ($studentFees->first()?->feeCollection?->feeType?->name ?? 'N/A'),
                    'payment_count' => $payments->count(),
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PayOS payment error: ' . $e->getMessage(), [
                'student_id' => $student->id ?? null,
                'selected_fee_ids' => $selectedFeeIds,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi tạo thanh toán PayOS. Vui lòng thử lại sau ít phút.',
            ], 500);
        }
    }

    public function getPaymentStatus(Request $request)
    {
        $paymentId = $request->get('payment_id');
        $orderCode = $request->get('order_code');
        $payment = null;
        $payments = collect();

        if ($paymentId) {
            $payment = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
                ->find($paymentId);
        } elseif ($orderCode) {
            $payment = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
                ->where('transaction_id', $orderCode)
                ->first();
        }

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thanh toán.'], 404);
        }

        $payments = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->where('transaction_id', $payment->transaction_id)
            ->orderBy('id')
            ->get();

        if (!$this->canAccessPaymentGroup($payments)) {
            return response()->json([
                'success' => false,
                'message' => 'KhÃ´ng cÃ³ quyá»n truy cáº­p giao dá»‹ch nÃ y.',
            ], 403);
        }

        if ($payment->payment_method === 'payos' && $payments->contains(fn ($item) => $item->status !== 'completed') && $payment->transaction_id) {
            $paymentInfo = $this->payOSService->getPaymentInfo($payment->transaction_id);

            if ($paymentInfo['success']) {
                $remoteData = $this->normalizePayOSData($paymentInfo['data']);

                if ($this->isPayOSPaymentCompleted($remoteData)) {
                    $this->completeTuitionPaymentGroup($payments);
                    $payments = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
                        ->where('transaction_id', $payment->transaction_id)
                        ->orderBy('id')
                        ->get();
                    $payment = $payments->first();
                }
            } else {
                Log::warning('PayOS status check failed: ' . $paymentInfo['message'], [
                    'payment_id' => $payment->id,
                    'order_code' => $payment->transaction_id,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $payments->every(fn ($item) => $item->status === 'completed') ? 'completed' : $payment->status,
                'amount' => $payments->sum('amount'),
                'payer_name' => $payment->payer_name,
                'student_name' => $payment->studentFee->student->fullname ?? 'N/A',
                'student_name' => $payments
                    ->map(fn (TuitionPayment $item) => $item->studentFee?->student?->fullname)
                    ->filter()
                    ->unique()
                    ->values()
                    ->whenEmpty(fn (Collection $students) => $students->push('N/A'))
                    ->implode(', '),
                'fee_type' => $payments->count() > 1 ? 'Nhiá»u khoáº£n thu' : ($payment->studentFee->feeCollection->feeType->name ?? 'N/A'),
                'payment_count' => $payments->count(),
                'primary_payment_id' => $payments->first()?->id,
                'order_code' => $payment->transaction_id,
                'success_url' => $this->buildPaymentSuccessUrl($payments),
            ],
        ]);
    }

    public function payOSWebhook(Request $request)
    {
        try {
            $webhookData = $request->all();
            Log::info('PayOS webhook received: ', $webhookData);

            $result = $this->payOSService->verifyWebhookData($webhookData);

            if (!$result['success']) {
                Log::error('Webhook verification failed: ' . $result['message']);
                return response()->json(['success' => false], 400);
            }

            $data = $this->normalizePayOSData($result['data']);
            $orderCode = $data['orderCode'] ?? $data['order_code'] ?? null;

            $payments = TuitionPayment::with([
                'studentFee.student',
                'studentFee.feeCollection.schoolYear',
                'studentFee.feeCollection.feeType',
                'receipt',
            ])->where('transaction_id', $orderCode)->orderBy('id')->get();

            if ($payments->isEmpty()) {
                Log::warning('Payment not found for order code: ' . $orderCode);
                return response()->json(['success' => false, 'message' => 'Payment not found'], 404);
            }

            if ($this->isPayOSPaymentCompleted($data)) {
                $this->completeTuitionPaymentGroup($payments);
                Log::info('Payment completed successfully for order code: ' . $orderCode);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Webhook handling error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function payOSReturn(Request $request)
    {
        $orderCode = $request->get('orderCode');

        if (!$orderCode) {
            return $this->hasPortalAccess()
                ? redirect()->route('tuition.lookup')->with('error', 'Không tìm thấy thông tin thanh toán.')
                : redirect()->route('login')->with('error', 'Không tìm thấy thông tin thanh toán.');
        }

        $payments = TuitionPayment::with([
            'studentFee.student',
            'studentFee.feeCollection.schoolYear',
            'studentFee.feeCollection.feeType',
            'receipt',
        ])->where('transaction_id', $orderCode)->orderBy('id')->get();

        if ($payments->isEmpty()) {
            return $this->hasPortalAccess()
                ? redirect()->route('tuition.lookup')->with('error', 'Không tìm thấy thanh toán.')
                : redirect()->route('login')->with('error', 'Không tìm thấy thanh toán.');
        }

        $paymentInfo = $this->payOSService->getPaymentInfo($orderCode);

        if ($paymentInfo['success'] && $this->isPayOSPaymentCompleted($this->normalizePayOSData($paymentInfo['data']))) {
            $this->completeTuitionPaymentGroup($payments);

            return redirect($this->buildPaymentSuccessUrl($payments))
                ->with('success', 'Thanh toán thành công.');
        }

        return $this->hasPortalAccess()
            ? redirect()->route('tuition.lookup')->with('error', 'Thanh toán không thành công hoặc đã hết hạn.')
            : redirect()->route('login')->with('error', 'Thanh toán không thành công hoặc đã hết hạn.');
    }

    protected function normalizeSelectedFeeIds(Request $request): array
    {
        $selectedFeeIds = $request->input('student_fee_ids', []);

        if (!is_array($selectedFeeIds)) {
            $selectedFeeIds = [$selectedFeeIds];
        }

        if ($request->filled('student_fee_id')) {
            $selectedFeeIds[] = $request->input('student_fee_id');
        }

        return array_values(array_unique(array_filter(array_map(function ($feeId) {
            return is_numeric($feeId) ? (int) $feeId : null;
        }, $selectedFeeIds), fn ($feeId) => $feeId !== null && $feeId > 0)));
    }

    protected function buildPaymentContext(Student $student, $studentFees): array
    {
        $schoolYear = optional($studentFees->first()?->feeCollection?->schoolYear)->name;
        $paymentStudentIds = $studentFees instanceof Collection
            ? $this->resolvePaymentStudentIds($studentFees)
            : [];
        $scope = ($this->isParentPortalUser() && (count($paymentStudentIds) > 1 || $this->isAllChildrenPaymentScope()))
            ? 'all-children'
            : null;

        if ($this->isSelfServicePortalUser()) {
            return array_filter([
                'school_year' => $schoolYear,
                'scope' => $scope,
            ], fn ($value) => filled($value));
        }

        return array_filter([
            'student_id' => $student->student_code,
            'fullname' => $student->fullname,
            'school_year' => $schoolYear,
            'scope' => $scope,
        ], fn ($value) => filled($value));
    }

    protected function isAllChildrenPaymentScope(?Request $request = null): bool
    {
        $request ??= request();

        return $this->isParentPortalUser()
            && $request->input('scope') === 'all-children';
    }

    protected function buildPayOSReturnUrl(Request $request): string
    {
        return $this->currentAppBaseUrl($request) . route('tuition.payos.return', [], false);
    }

    protected function buildPayOSCancelUrl(Request $request, array $context = []): string
    {
        return $this->currentAppBaseUrl($request) . route('tuition.payment', $context, false);
    }

    protected function currentAppBaseUrl(Request $request): string
    {
        $root = rtrim($request->getSchemeAndHttpHost(), '/');
        $basePath = trim($request->getBasePath(), '/');

        return $basePath === '' ? $root : $root . '/' . $basePath;
    }

    protected function resolveSuccessPayments(TuitionPayment $payment, ?string $transactionId = null): Collection
    {
        $transactionId = $transactionId ?: $payment->transaction_id;

        if (!$transactionId) {
            return collect([$payment]);
        }

        $payments = TuitionPayment::with(['user', 'studentFee.feeCollection.feeType', 'studentFee.student', 'receipt'])
            ->where('transaction_id', $transactionId)
            ->orderBy('id')
            ->get();

        return $payments->isNotEmpty() ? $payments : collect([$payment]);
    }

    protected function buildPaymentSuccessUrl(Collection $payments): string
    {
        $primaryPayment = $payments->first();

        if (!$primaryPayment instanceof TuitionPayment) {
            return route('home');
        }

        $parameters = [
            'id' => $primaryPayment->id,
            'transaction' => $primaryPayment->transaction_id,
            'count' => $payments->count(),
        ];

        $staffUser = Auth::guard('web')->user();

        if ($staffUser?->canAccessAdminPanel()) {
            return route('tuition.success', $parameters);
        }

        return URL::temporarySignedRoute(
            'tuition.success.public',
            now()->addMinutes(30),
            $parameters
        );
    }

    protected function normalizePayOSData($payload): array
    {
        if (is_array($payload)) {
            return $payload;
        }

        $normalized = json_decode(json_encode($payload), true);

        return is_array($normalized) ? $normalized : [];
    }

    protected function decodePaymentData(null|string|array $paymentData): array
    {
        if (is_array($paymentData)) {
            return $paymentData;
        }

        if (!filled($paymentData)) {
            return [];
        }

        $decoded = json_decode((string) $paymentData, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function isPayOSPaymentCompleted(array $data): bool
    {
        $status = strtoupper((string) ($data['status'] ?? ''));

        if (in_array($status, ['PAID', 'COMPLETED'], true)) {
            return true;
        }

        return (string) ($data['code'] ?? '') === '00';
    }

    protected function buildHistoryGroups(Collection $payments, bool $public = false): Collection
    {
        return $payments
            ->groupBy(function (TuitionPayment $payment) {
                if ($payment->status === 'refunded') {
                    return 'refund-payment-' . $payment->id;
                }

                return $payment->transaction_id ?: 'payment-' . $payment->id;
            })
            ->map(function (Collection $group, $transactionId) use ($public) {
                $sortedGroup = $group->sortByDesc('created_at')->values();
                $first = $sortedGroup->first();
                $feeTypes = $sortedGroup
                    ->map(fn (TuitionPayment $payment) => $payment->studentFee?->feeCollection?->feeType?->name)
                    ->filter()
                    ->unique()
                    ->values();
                $status = $this->resolveGroupedPaymentStatus($sortedGroup);
                $receipts = $sortedGroup
                    ->pluck('receipt')
                    ->filter()
                    ->unique('id')
                    ->values();
                $displayedAt = $this->resolveGroupedPaymentTimestamp($sortedGroup, $status);
                [$receiptViewUrl, $receiptPdfUrl] = $this->resolveHistoryReceiptLinks($status, $first, $receipts, $public);

                return (object) [
                    'transaction_id' => $first?->transaction_id ?: $transactionId,
                    'created_at' => $first?->created_at,
                    'displayed_at' => $displayedAt,
                    'displayed_at_label' => $status === 'completed' && $displayedAt
                        ? 'Thanh toÃ¡n'
                        : ($status === 'refunded' && $displayedAt ? 'HoÃ n tiá»n' : 'Khá»Ÿi táº¡o'),
                    'payer_name' => $first?->payer_name ?? 'N/A',
                    'payer_role' => $first?->payer_role_label ?? 'NgÆ°á»i Ä‘Ã³ng',
                    'student_name' => $first?->studentFee?->student?->fullname ?? 'N/A',
                    'student_code' => $first?->studentFee?->student?->student_code ?? 'N/A',
                    'student_name' => $sortedGroup
                        ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student?->fullname)
                        ->filter()
                        ->unique()
                        ->values()
                        ->whenEmpty(fn (Collection $students) => $students->push('N/A'))
                        ->implode(', '),
                    'student_code' => $sortedGroup
                        ->map(fn (TuitionPayment $payment) => $payment->studentFee?->student?->student_code)
                        ->filter()
                        ->unique()
                        ->values()
                        ->whenEmpty(fn (Collection $students) => $students->push('N/A'))
                        ->implode(', '),
                    'fee_types' => $feeTypes,
                    'amount' => (float) $sortedGroup->sum('amount'),
                    'payment_method' => $first?->payment_method,
                    'status' => $status,
                    'receipt_count' => $receipts->count(),
                    'receipt' => $receipts->first(),
                    'receipts' => $receipts,
                    'items_count' => $group->count(),
                    'receipt_view_url' => $receiptViewUrl,
                    'receipt_pdf_url' => $receiptPdfUrl,
                ];
            })
            ->sortByDesc('created_at')
            ->values();
    }

    protected function resolveHistoryReceiptLinks(string $status, ?TuitionPayment $payment, Collection $receipts, bool $public = false): array
    {
        if ($receipts->isEmpty()) {
            return [null, null];
        }

        $primaryReceipt = $receipts->first();
        $transactionId = $payment?->transaction_id;

        if ($public) {
            if ($status === 'refunded' && $primaryReceipt) {
                return [
                    URL::temporarySignedRoute('tuition.receipt.public', now()->addMinutes(30), ['id' => $primaryReceipt->id]),
                    URL::temporarySignedRoute('tuition.receipt.public', now()->addMinutes(30), [
                        'id' => $primaryReceipt->id,
                        'download' => 'pdf',
                    ]),
                ];
            }

            if (filled($transactionId)) {
                return [
                    URL::temporarySignedRoute('tuition.receipt.transaction.public', now()->addMinutes(30), ['transactionId' => $transactionId]),
                    URL::temporarySignedRoute('tuition.receipt.transaction.public', now()->addMinutes(30), [
                        'transactionId' => $transactionId,
                        'download' => 'pdf',
                    ]),
                ];
            }

            if ($primaryReceipt) {
                return [
                    URL::temporarySignedRoute('tuition.receipt.public', now()->addMinutes(30), ['id' => $primaryReceipt->id]),
                    URL::temporarySignedRoute('tuition.receipt.public', now()->addMinutes(30), [
                        'id' => $primaryReceipt->id,
                        'download' => 'pdf',
                    ]),
                ];
            }
        }

        if ($status === 'refunded' && $primaryReceipt) {
            return [
                route('tuition.receipt', $primaryReceipt->id),
                route('tuition.receipt', [
                    'id' => $primaryReceipt->id,
                    'download' => 'pdf',
                ]),
            ];
        }

        if (filled($transactionId)) {
            return [
                route('tuition.receipt.transaction', $transactionId),
                route('tuition.receipt.transaction', [
                    'transactionId' => $transactionId,
                    'download' => 'pdf',
                ]),
            ];
        }

        if ($primaryReceipt) {
            return [
                route('tuition.receipt', $primaryReceipt->id),
                route('tuition.receipt', [
                    'id' => $primaryReceipt->id,
                    'download' => 'pdf',
                ]),
            ];
        }

        return [null, null];
    }

    protected function resolveGroupedPaymentStatus(Collection $payments): string
    {
        $statuses = $payments
            ->pluck('status')
            ->filter()
            ->map(fn ($status) => (string) $status)
            ->values();

        if ($statuses->isEmpty()) {
            return 'pending';
        }

        if ($statuses->every(fn (string $status) => $status === 'completed')) {
            return 'completed';
        }

        if ($statuses->every(fn (string $status) => $status === 'refunded')) {
            return 'refunded';
        }

        if ($statuses->contains(fn (string $status) => in_array($status, ['pending', 'processing'], true))) {
            return 'pending';
        }

        if ($statuses->every(fn (string $status) => $status === 'cancelled')) {
            return 'cancelled';
        }

        if ($statuses->every(fn (string $status) => $status === 'failed')) {
            return 'failed';
        }

        return (string) $statuses->first();
    }

    protected function resolveGroupedPaymentTimestamp(Collection $payments, string $status)
    {
        if ($status === 'completed') {
            return $payments
                ->pluck('paid_at')
                ->filter()
                ->sortByDesc(fn ($timestamp) => $timestamp)
                ->first() ?: $payments->sortByDesc('created_at')->first()?->created_at;
        }

        if ($status === 'refunded') {
            return $payments
                ->pluck('refunded_at')
                ->filter()
                ->sortByDesc(fn ($timestamp) => $timestamp)
                ->first() ?: $payments->sortByDesc('created_at')->first()?->created_at;
        }

        return $payments->sortByDesc('created_at')->first()?->created_at;
    }

    protected function resolvePayOSQrImageUrl(?string $checkoutUrl, ?string $qrCode): ?string
    {
        if (filled($qrCode) && preg_match('/^(https?:|data:)/', (string) $qrCode)) {
            return $qrCode;
        }

        if (filled($qrCode)) {
            return $this->buildQrImageUrl((string) $qrCode);
        }

        if (filled($checkoutUrl)) {
            return $this->buildQrImageUrl((string) $checkoutUrl);
        }

        return null;
    }

    protected function buildQrImageUrl(string $value): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . urlencode($value);
    }

    protected function completeTuitionPaymentGroup($payments): void
    {
        $payments = collect($payments);
        $paymentIds = $payments->pluck('id')->filter()->values();
        $shouldQueueReceiptEmail = false;
        $shouldNotifyNewTransfer = false;

        DB::transaction(function () use ($payments, &$shouldQueueReceiptEmail, &$shouldNotifyNewTransfer) {
            foreach ($payments as $payment) {
                $payment->loadMissing([
                    'studentFee.student',
                    'studentFee.feeCollection.schoolYear',
                    'studentFee.feeCollection.feeType',
                    'receipt',
                ]);

                $wasCompleted = $payment->status === 'completed';

                if (!$wasCompleted) {
                    $payment->update([
                        'status' => 'completed',
                        'paid_at' => now(),
                    ]);
                    $shouldQueueReceiptEmail = true;
                    $shouldNotifyNewTransfer = $shouldNotifyNewTransfer || $payment->payment_method === 'payos';

                    $studentFee = $payment->studentFee;

                    if ($studentFee) {
                        $this->studentFeeBalanceService->sync($studentFee);
                    }
                }

                if (!$payment->receipt && $payment->studentFee && $payment->studentFee->student) {
                    PaymentReceipt::create([
                        'payment_id' => $payment->id,
                        'receipt_number' => $this->generateReceiptNumber($payment),
                        'student_name' => $payment->studentFee->student->fullname,
                        'class_name' => $payment->studentFee->student->class_name ?? '',
                        'school_year' => $payment->studentFee->feeCollection->schoolYear->name ?? '',
                        'fee_type_name' => $payment->studentFee->feeCollection->feeType->name ?? '',
                        'amount' => $payment->amount,
                        'payment_date' => now()->toDateString(),
                    ]);
                }
            }
        });

        if ($shouldQueueReceiptEmail && $paymentIds->isNotEmpty()) {
            $completedPayments = TuitionPayment::query()
                ->with([
                    'receipt',
                    'studentFee.student',
                    'studentFee.feeCollection.schoolYear',
                    'studentFee.feeCollection.feeType',
                ])
                ->whereIn('id', $paymentIds)
                ->orderBy('id')
                ->get();

            $this->paymentReceiptEmailService->queueForPayments($completedPayments, [
                'source' => 'portal_payment_completed',
            ]);

            if ($shouldNotifyNewTransfer) {
                $this->adminTransferPaymentNotificationService->notifyCompletedPayOSTransaction($completedPayments, [
                    'source' => 'portal_payment_completed',
                ]);
            }
        }
    }

    protected function cancelExistingPendingPayOSPayments(array $selectedFeeIds): void
    {
        $staleTransactionIds = TuitionPayment::query()
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->whereIn('student_fee_id', $selectedFeeIds)
            ->pluck('transaction_id')
            ->filter()
            ->unique()
            ->values();

        if ($staleTransactionIds->isEmpty()) {
            return;
        }

        foreach ($staleTransactionIds as $transactionId) {
            if (is_numeric($transactionId)) {
                $cancelResult = $this->payOSService->cancelPaymentLink((int) $transactionId, 'Tạo mã QR mới');

                if (!$cancelResult['success']) {
                    Log::warning('Không thể hủy liên kết PayOS cũ', [
                        'transaction_id' => $transactionId,
                        'message' => $cancelResult['message'],
                    ]);
                }
            }
        }

        TuitionPayment::query()
            ->whereIn('transaction_id', $staleTransactionIds->all())
            ->where('payment_method', 'payos')
            ->whereIn('status', ['pending', 'processing'])
            ->update([
                'status' => 'cancelled',
                'note' => 'Đã hủy do tạo mã QR PayOS mới',
            ]);
    }

    protected function cancelExistingPendingCashPayments(array $selectedFeeIds): void
    {
        TuitionPayment::query()
            ->where('payment_method', 'cash')
            ->where('status', 'pending')
            ->whereIn('student_fee_id', $selectedFeeIds)
            ->update([
                'status' => 'cancelled',
                'note' => 'Đã hủy do tạo yêu cầu thanh toán tiền mặt mới',
            ]);
    }

    protected function generateCashTransactionId(): string
    {
        do {
            $transactionId = 'CASH' . now()->format('YmdHis') . random_int(100, 999);
        } while (TuitionPayment::query()->where('transaction_id', $transactionId)->exists());

        return $transactionId;
    }

    protected function generateUniquePayOSOrderCode(): int
    {
        do {
            $orderCode = (int) generate_order_code();
        } while (TuitionPayment::query()->where('transaction_id', (string) $orderCode)->exists());

        return $orderCode;
    }

    protected function generateReceiptNumber(TuitionPayment $payment): string
    {
        return 'RCPT' . now()->format('YmdHis') . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
    }

    protected function resolvePaymentActor(Student|Collection $student): array
    {
        $fallback = $this->resolveDefaultPayerIdentity($student);
        $parentUser = Auth::guard('parent')->user();

        if (filled($parentUser?->name)) {
            return [
                'payer_name' => (string) $parentUser->name,
                'payer_role' => 'Phụ huynh',
            ];
        }

        $webUser = Auth::guard('web')->user();

        if ($webUser?->canAccessAdminPanel()) {
            return [
                'payer_name' => trim((string) $webUser->name) ?: $fallback['payer_name'],
                'payer_role' => $webUser->isAccountant() ? 'Kế toán' : 'Quản trị hệ thống',
            ];
        }

        if ($webUser?->isParent()) {
            return [
                'payer_name' => trim((string) $webUser->name) ?: $fallback['payer_name'],
                'payer_role' => 'Phụ huynh',
            ];
        }

        if ($webUser?->isStudent()) {
            return [
                'payer_name' => $fallback['student_name'] ?: (trim((string) $webUser->name) ?: $fallback['payer_name']),
                'payer_role' => 'Học sinh',
            ];
        }

        if ($student instanceof Collection) {
            $primaryStudent = $student->first()?->student;

            if ((int) $this->resolveAuthenticatedStudentId() === (int) ($primaryStudent?->id ?? 0)) {
                return [
                    'payer_name' => (string) ($primaryStudent?->fullname ?: $fallback['payer_name']),
                    'payer_role' => 'Học sinh',
                ];
            }
        } elseif ((int) $this->resolveAuthenticatedStudentId() === (int) $student->id) {
            return [
                'payer_name' => (string) ($student->fullname ?: $fallback['payer_name']),
                'payer_role' => 'Học sinh',
            ];
        }

        return [
            'payer_name' => $fallback['payer_name'],
            'payer_role' => $fallback['payer_role'],
        ];
    }

    protected function resolveDefaultPayerIdentity(Student|Collection $student): array
    {
        if ($student instanceof Collection) {
            $primaryStudent = $student->first()?->student;
            $parentName = $student
                ->pluck('student.parent_name')
                ->map(fn ($value) => trim((string) $value))
                ->first(fn ($value) => $value !== '');

            if ($parentName) {
                return [
                    'payer_name' => $parentName,
                    'payer_role' => 'Phụ huynh',
                    'student_name' => (string) ($primaryStudent?->fullname ?? ''),
                ];
            }

            return [
                'payer_name' => (string) ($primaryStudent?->fullname ?? 'Người thực hiện'),
                'payer_role' => 'Học sinh',
                'student_name' => (string) ($primaryStudent?->fullname ?? ''),
            ];
        }

        $parentName = trim((string) $student->parent_name);

        if ($parentName !== '') {
            return [
                'payer_name' => $parentName,
                'payer_role' => 'Phụ huynh',
                'student_name' => (string) ($student->fullname ?? ''),
            ];
        }

        return [
            'payer_name' => (string) ($student->fullname ?: 'Người thực hiện'),
            'payer_role' => 'Học sinh',
            'student_name' => (string) ($student->fullname ?? ''),
        ];
    }

    protected function resolvePayerDisplayName(Student|Collection $student): string
    {
        return $this->resolvePaymentActor($student)['payer_name'];

        if ($student instanceof Collection) {
            $parentUser = Auth::guard('parent')->user();

            if (filled($parentUser?->name)) {
                return (string) $parentUser->name;
            }

            $primaryStudent = $student->first()?->student;

            if ((int) $this->resolveAuthenticatedStudentId() === (int) ($primaryStudent?->id ?? 0)) {
                return (string) ($primaryStudent?->fullname ?? 'NgÆ°á»i thá»±c hiá»‡n');
            }

            $parentName = $student
                ->pluck('student.parent_name')
                ->map(fn ($value) => trim((string) $value))
                ->first(fn ($value) => $value !== '');

            if ($parentName) {
                return $parentName;
            }

            return (string) ($primaryStudent?->fullname ?? 'NgÆ°á»i thá»±c hiá»‡n');
        }

        $userName = Auth::user()?->name;

        if (filled($userName)) {
            return (string) $userName;
        }

        if ((int) $this->resolveAuthenticatedStudentId() === (int) $student->id) {
            return (string) $student->fullname;
        }

        return (string) ($student->parent_name ?: $student->fullname);
    }

    protected function bumpHtmlMicrocacheVersion(Request $request): void
    {
        $request->session()->put(
            'html_microcache_version',
            (int) $request->session()->get('html_microcache_version', 0) + 1
        );
    }
}


