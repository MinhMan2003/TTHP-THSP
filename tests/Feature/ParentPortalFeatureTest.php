<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\PaymentReceipt;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Notifications\ResetPasswordNotification;
use App\Services\PayOSService;
use App\Services\ParentPortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\TestCase;

class ParentPortalFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_parent_can_log_in_with_linked_email_and_default_password(): void
    {
        $firstStudent = $this->createPortalStudent([
            'student_code' => 'PARENT001',
            'fullname' => 'Alpha Student',
            'parent_name' => 'Phu huynh Chung',
            'parent_phone' => '0911222333',
            'parent_email' => 'shared.parent@example.test',
        ]);
        $this->createPortalStudent([
            'student_code' => 'PARENT002',
            'fullname' => 'Beta Student',
            'parent_name' => 'Phu huynh Chung',
            'parent_phone' => '0911222333',
            'parent_email' => 'shared.parent@example.test',
        ]);

        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('shared.parent@example.test');

        $response = $this->post(route('login'), [
            'login_type' => 'portal',
            'identifier' => 'shared.parent@example.test',
            'password' => '0911222333',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($parentUser->fresh(), 'parent');
        $response->assertSessionHas(ParentPortalService::ACTIVE_STUDENT_SESSION_KEY, $firstStudent->id);
        $response->assertSessionMissing('portal_student_id');
    }

    public function test_parent_can_log_in_with_any_linked_parent_phone_when_account_still_uses_default_password(): void
    {
        $this->createPortalStudent([
            'student_code' => 'PARENT101',
            'fullname' => 'Alpha Student',
            'parent_name' => 'Phu huynh Chung',
            'parent_phone' => '0911000101',
            'parent_email' => 'shared-phone.parent@example.test',
        ]);
        $this->createPortalStudent([
            'student_code' => 'PARENT102',
            'fullname' => 'Beta Student',
            'parent_name' => 'Phu huynh Chung',
            'parent_phone' => '0911000102',
            'parent_email' => 'shared-phone.parent@example.test',
        ]);

        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('shared-phone.parent@example.test');

        $response = $this->post(route('login'), [
            'login_type' => 'portal',
            'identifier' => 'shared-phone.parent@example.test',
            'password' => '0911000102',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($parentUser->fresh(), 'parent');
    }

    public function test_parent_can_switch_active_student_for_lookup(): void
    {
        $firstStudent = $this->createPortalStudent([
            'student_code' => 'SWITCH001',
            'fullname' => 'Switch Student A',
            'parent_name' => 'Phu huynh Switch',
            'parent_phone' => '0911333444',
            'parent_email' => 'switch.parent@example.test',
        ]);
        $secondStudent = $this->createPortalStudent([
            'student_code' => 'SWITCH002',
            'fullname' => 'Switch Student B',
            'parent_name' => 'Phu huynh Switch',
            'parent_phone' => '0911333444',
            'parent_email' => 'switch.parent@example.test',
        ]);

        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('switch.parent@example.test');

        $this->actingAs($parentUser, 'parent')
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $firstStudent->id])
            ->post(route('portal.switch-student', $secondStudent))
            ->assertRedirect();

        $response = $this
            ->actingAs($parentUser, 'parent')
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $secondStudent->id])
            ->get(route('tuition.lookup'));

        $response->assertOk();
        $response->assertViewHas('student', fn (?Student $student) => $student?->is($secondStudent));
        $response->assertViewHas('portalParentActiveStudent', fn (?Student $student) => $student?->is($secondStudent));
    }

    public function test_parent_history_includes_payments_from_all_linked_students(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'HISTORY001',
            'fullname' => 'History Student A',
            'parent_name' => 'Phu huynh History',
            'parent_phone' => '0911444555',
            'parent_email' => 'history.parent@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'HISTORY002',
            'fullname' => 'History Student B',
            'parent_name' => 'Phu huynh History',
            'parent_phone' => '0911444555',
            'parent_email' => 'history.parent@example.test',
        ]);

        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('history.parent@example.test');
        $studentFeeA = $this->createStudentFee($studentA, 250000, 'TX-HISTORY-001');
        $studentFeeB = $this->createStudentFee($studentB, 350000, 'TX-HISTORY-002');

        TuitionPayment::create([
            'student_fee_id' => $studentFeeA->id,
            'user_id' => null,
            'payment_method' => 'cash',
            'transaction_id' => 'TX-HISTORY-001',
            'amount' => 250000,
            'status' => 'completed',
            'payment_data' => ['payer_name' => $parentUser->name, 'payer_role' => 'Phụ huynh'],
            'paid_at' => now()->subDay(),
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFeeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'TX-HISTORY-002',
            'amount' => 350000,
            'status' => 'completed',
            'payment_data' => ['payer_name' => $parentUser->name, 'payer_role' => 'Phụ huynh'],
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($parentUser, 'parent')->get(route('tuition.history'));

        $response->assertOk();
        $response->assertSeeText($studentA->student_code);
        $response->assertSeeText($studentB->student_code);
        $response->assertSeeText(__('portal.parent_switcher.history_note'));
    }

    public function test_parent_payment_page_defaults_to_active_student_only(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYALL001',
            'fullname' => 'Student Payment A',
            'parent_name' => 'Phu huynh Payment',
            'parent_phone' => '0911666777',
            'parent_email' => 'payment.parent@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYALL002',
            'fullname' => 'Student Payment B',
            'parent_name' => 'Phu huynh Payment',
            'parent_phone' => '0911666778',
            'parent_email' => 'payment.parent@example.test',
        ]);

        $feeA = $this->createStudentFee($studentA, 220000, 'TX-PARENT-PAGE-A');
        $feeB = $this->createStudentFee($studentB, 330000, 'TX-PARENT-PAGE-B');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('payment.parent@example.test');

        $response = $this
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $studentA->id])
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payment'));

        $response->assertOk();
        $response->assertDontSeeText('Thanh toán cho 2 hồ sơ liên kết');
        $response->assertSeeText($studentA->fullname);
        $response->assertSeeText('TX-PARENT-PAGE-A');
        $response->assertDontSeeText('TX-PARENT-PAGE-B');
    }

    public function test_parent_payment_page_marks_cash_as_school_only_and_keeps_payos_as_the_only_selectable_option(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'PAYOSONLY001',
            'fullname' => 'Student PayOS Only',
            'parent_name' => 'Phu huynh PayOS Only',
            'parent_phone' => '0911999000',
            'parent_email' => 'payos-only.parent@example.test',
        ]);

        $studentFee = $this->createStudentFee($student, 220000, 'TX-PAYOS-ONLY-001');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('payos-only.parent@example.test');

        $response = $this
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $student->id])
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payment'));

        $response->assertOk();
        $response->assertSeeText('Tiền mặt');
        $response->assertSeeText('Cổng tra cứu chỉ hỗ trợ thanh toán online qua PayOS.');
        $response->assertDontSee('value="cash"', false);
        $response->assertSee('value="payos"', false);
        $response->assertSeeText($studentFee->feeCollection->feeType->name);
    }

    public function test_parent_cannot_submit_cash_payment_review_from_portal(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'PAYOSONLY002',
            'fullname' => 'Student Cash Blocked',
            'parent_name' => 'Phu huynh Cash Blocked',
            'parent_phone' => '0911999001',
            'parent_email' => 'cash-blocked.parent@example.test',
        ]);

        $studentFee = $this->createStudentFee($student, 220000, 'TX-PAYOS-ONLY-002');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('cash-blocked.parent@example.test');

        $response = $this
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $student->id])
            ->actingAs($parentUser, 'parent')
            ->from(route('tuition.payment'))
            ->post(route('tuition.review'), [
                'student_fee_ids' => [$studentFee->id],
                'payment_method' => 'cash',
                'amount' => 220000,
            ]);

        $response->assertRedirect(route('tuition.payment'));
        $response->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_parent_can_open_explicit_all_children_payment_flow(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYALL101',
            'fullname' => 'Student Payment C',
            'parent_name' => 'Phu huynh Payment',
            'parent_phone' => '0911666881',
            'parent_email' => 'payment.scope@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYALL102',
            'fullname' => 'Student Payment D',
            'parent_name' => 'Phu huynh Payment',
            'parent_phone' => '0911666882',
            'parent_email' => 'payment.scope@example.test',
        ]);

        $feeA = $this->createStudentFee($studentA, 120000, 'TX-PARENT-SCOPE-A');
        $feeB = $this->createStudentFee($studentB, 180000, 'TX-PARENT-SCOPE-B');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('payment.scope@example.test');

        $response = $this
            ->withSession([ParentPortalService::ACTIVE_STUDENT_SESSION_KEY => $studentA->id])
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payment', ['scope' => 'all-children']));

        $response->assertOk();
        $response->assertSeeText($studentA->fullname);
        $response->assertSeeText($studentB->fullname);
        $response->assertSee((string) $feeA->id, false);
        $response->assertSee((string) $feeB->id, false);
    }

    public function test_parent_can_create_single_payos_checkout_for_multiple_linked_students(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYOSP001',
            'fullname' => 'Student PayOS A',
            'parent_name' => 'Phu huynh PayOS',
            'parent_phone' => '0911777888',
            'parent_email' => 'payos.parent@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYOSP002',
            'fullname' => 'Student PayOS B',
            'parent_name' => 'Phu huynh PayOS',
            'parent_phone' => '0911777999',
            'parent_email' => 'payos.parent@example.test',
        ]);

        $feeA = $this->createStudentFee($studentA, 180000, 'TX-PARENT-PAYOS-A');
        $feeB = $this->createStudentFee($studentB, 420000, 'TX-PARENT-PAYOS-B');
        $amount = (int) round($feeA->remaining_amount + $feeB->remaining_amount);
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('payos.parent@example.test');

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldReceive('createPaymentLink')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'checkoutUrl' => 'https://payos.test/checkout/parent-all',
                    'qrCode' => 'QR-PARENT-ALL',
                ],
            ]);
        $this->app->instance(PayOSService::class, $payOSService);

        $reviewResponse = $this
            ->actingAs($parentUser, 'parent')
            ->post(route('tuition.review'), [
                'student_fee_ids' => [$feeA->id, $feeB->id],
                'payment_method' => 'payos',
                'amount' => $amount,
            ]);

        $reviewResponse->assertOk();
        $reviewResponse->assertSeeText($studentA->fullname);
        $reviewResponse->assertSeeText($studentB->fullname);

        $reviewToken = $this->extractReviewToken($reviewResponse->getContent());
        $this->assertNotNull($reviewToken);

        $response = $this
            ->actingAs($parentUser, 'parent')
            ->post(route('tuition.process'), [
                'review_token' => $reviewToken,
            ]);

        $payments = TuitionPayment::query()->orderBy('id')->get();
        $this->assertCount(2, $payments);
        $this->assertCount(1, $payments->pluck('transaction_id')->filter()->unique());

        $transactionId = $payments->first()->transaction_id;
        $response->assertRedirect(route('tuition.payos.checkout', [
            'transaction' => $transactionId,
        ]));

        $payload = $payments->first()->payment_data;
        $this->assertIsArray($payload);
        $this->assertSame('portal_payment_checkout', $payload['source'] ?? null);
        $this->assertSame('https://payos.test/checkout/parent-all', $payload['checkout_url'] ?? null);
        $this->assertSame('QR-PARENT-ALL', $payload['qr_code'] ?? null);
        $this->assertSame([$studentA->id, $studentB->id], $payload['student_ids'] ?? null);

        $checkoutResponse = $this
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payos.checkout', [
                'transaction' => $transactionId,
            ]));

        $checkoutResponse->assertOk();
        $checkoutResponse->assertSeeText($studentA->fullname);
        $checkoutResponse->assertSeeText($studentB->fullname);

        $payOSStatusService = Mockery::mock(PayOSService::class);
        $payOSStatusService->shouldReceive('getPaymentInfo')
            ->once()
            ->with($transactionId)
            ->andReturn([
                'success' => true,
                'data' => [
                    'status' => 'PAID',
                    'code' => '00',
                ],
            ]);
        $this->app->instance(PayOSService::class, $payOSStatusService);

        $statusResponse = $this
            ->actingAs($parentUser, 'parent')
            ->getJson(route('tuition.payos.status', [
                'order_code' => $transactionId,
            ]));

        $statusResponse->assertOk();
        $statusResponse->assertJsonPath('data.status', 'completed');

        $successUrl = (string) $statusResponse->json('data.success_url');
        $this->assertStringContainsString('/payos/success/', $successUrl);
        $this->assertStringContainsString('signature=', $successUrl);
        $this->assertStringNotContainsString('/dong-hoc-phi/success/', $successUrl);
    }

    public function test_grouped_transaction_receipt_lists_all_students_for_parent_payment(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYRCPT01',
            'fullname' => 'Receipt Parent Student A',
            'class_name' => 'Chồi A',
            'parent_name' => 'Phu huynh Receipt',
            'parent_phone' => '0911777001',
            'parent_email' => 'receipt.parent@example.test',
            'birthdate' => '2020-07-24',
            'school_level' => 'mam_non',
            'grade' => 'Chồi',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYRCPT02',
            'fullname' => 'Receipt Parent Student B',
            'class_name' => 'Chồi B',
            'parent_name' => 'Phu huynh Receipt',
            'parent_phone' => '0911777002',
            'parent_email' => 'receipt.parent@example.test',
            'birthdate' => '2020-08-12',
            'school_level' => 'mam_non',
            'grade' => 'Chồi',
        ]);

        $feeA = $this->createStudentFee($studentA, 110000, 'TX-RCPT-A');
        $feeB = $this->createStudentFee($studentB, 170000, 'TX-RCPT-B');
        $transactionId = 'PARENT-RCPT-GROUP-001';

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => $transactionId,
            'order_code' => $transactionId,
            'amount' => 110000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Phu huynh Receipt',
        ]);
        $paymentB = TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => $transactionId,
            'order_code' => $transactionId,
            'amount' => 170000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Phu huynh Receipt',
        ]);

        PaymentReceipt::create([
            'payment_id' => $paymentA->id,
            'receipt_number' => 'RCPT-PARENT-A',
            'student_name' => $studentA->fullname,
            'class_name' => $studentA->class_name,
            'school_year' => $feeA->feeCollection->schoolYear->name,
            'fee_type_name' => $feeA->feeCollection->feeType->name,
            'amount' => 110000,
            'payment_date' => now()->toDateString(),
        ]);
        PaymentReceipt::create([
            'payment_id' => $paymentB->id,
            'receipt_number' => 'RCPT-PARENT-B',
            'student_name' => $studentB->fullname,
            'class_name' => $studentB->class_name,
            'school_year' => $feeB->feeCollection->schoolYear->name,
            'fee_type_name' => $feeB->feeCollection->feeType->name,
            'amount' => 170000,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->get(URL::temporarySignedRoute('tuition.receipt.transaction.public', now()->addMinutes(30), [
            'transactionId' => $transactionId,
        ]));

        $response->assertOk();
        $response->assertSeeText('Thanh toán gộp cho 2 học sinh');
        $response->assertSeeText('Receipt Parent Student A - PAYRCPT01 - Chồi A');
        $response->assertSeeText('Receipt Parent Student B - PAYRCPT02 - Chồi B');
    }

    public function test_parent_payos_return_redirects_to_signed_public_success_page_for_grouped_payment(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYRET001',
            'fullname' => 'Student Return A',
            'parent_name' => 'Phu huynh Return',
            'parent_phone' => '0911777008',
            'parent_email' => 'return.parent@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYRET002',
            'fullname' => 'Student Return B',
            'parent_name' => 'Phu huynh Return',
            'parent_phone' => '0911777009',
            'parent_email' => 'return.parent@example.test',
        ]);

        $feeA = $this->createStudentFee($studentA, 210000, 'TX-PARENT-RETURN-A');
        $feeB = $this->createStudentFee($studentB, 190000, 'TX-PARENT-RETURN-B');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('return.parent@example.test');

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'PARENTRETURN001',
            'order_code' => 'PARENTRETURN001',
            'amount' => 210000,
            'status' => 'pending',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'PARENTRETURN001',
            'order_code' => 'PARENTRETURN001',
            'amount' => 190000,
            'status' => 'pending',
        ]);

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldReceive('getPaymentInfo')
            ->once()
            ->with('PARENTRETURN001')
            ->andReturn([
                'success' => true,
                'data' => [
                    'status' => 'PAID',
                    'code' => '00',
                ],
            ]);
        $this->app->instance(PayOSService::class, $payOSService);

        $response = $this
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payos.return', [
                'orderCode' => 'PARENTRETURN001',
            ]));

        $response->assertRedirect();

        $targetUrl = $response->headers->get('Location');
        $this->assertIsString($targetUrl);
        $this->assertStringContainsString('/payos/success/' . $paymentA->id, $targetUrl);
        $this->assertStringContainsString('signature=', $targetUrl);
        $this->assertStringNotContainsString('/dong-hoc-phi/success/', $targetUrl);
    }

    public function test_internal_success_url_redirects_to_signed_public_success_when_portal_session_is_missing(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'PAYPUB001',
            'fullname' => 'Student Public Success',
            'parent_name' => 'Phu huynh Public',
            'parent_phone' => '0911777010',
            'parent_email' => 'public.success.parent@example.test',
        ]);

        $fee = $this->createStudentFee($student, 210000, 'TX-PUBLIC-SUCCESS-A');
        $payment = TuitionPayment::create([
            'student_fee_id' => $fee->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'PUBLICSUCCESS001',
            'order_code' => 'PUBLICSUCCESS001',
            'amount' => 210000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Phu huynh Public',
        ]);

        $response = $this->get(route('tuition.success', [
            'id' => $payment->id,
            'transaction' => $payment->transaction_id,
            'count' => 1,
        ]));

        $response->assertRedirect();

        $targetUrl = $response->headers->get('Location');
        $this->assertIsString($targetUrl);
        $this->assertStringContainsString('/payos/success/' . $payment->id, $targetUrl);
        $this->assertStringContainsString('signature=', $targetUrl);
        $this->assertStringNotContainsString('/login', $targetUrl);
        $this->assertStringNotContainsString('/dong-hoc-phi/success/', $targetUrl);
    }

    public function test_completed_grouped_checkout_redirects_to_signed_public_success_page_when_reopened(): void
    {
        $studentA = $this->createPortalStudent([
            'student_code' => 'PAYRED001',
            'fullname' => 'Student Redirect A',
            'parent_name' => 'Phu huynh Redirect',
            'parent_phone' => '0911777011',
            'parent_email' => 'redirect.parent@example.test',
        ]);
        $studentB = $this->createPortalStudent([
            'student_code' => 'PAYRED002',
            'fullname' => 'Student Redirect B',
            'parent_name' => 'Phu huynh Redirect',
            'parent_phone' => '0911777012',
            'parent_email' => 'redirect.parent@example.test',
        ]);

        $feeA = $this->createStudentFee($studentA, 130000, 'TX-PARENT-REDIRECT-A');
        $feeB = $this->createStudentFee($studentB, 170000, 'TX-PARENT-REDIRECT-B');
        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('redirect.parent@example.test');

        $paymentA = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'PAYCHECKOUTREDIRECT1',
            'order_code' => 'PAYCHECKOUTREDIRECT1',
            'amount' => 130000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Phu huynh Redirect',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => 'PAYCHECKOUTREDIRECT1',
            'order_code' => 'PAYCHECKOUTREDIRECT1',
            'amount' => 170000,
            'status' => 'completed',
            'paid_at' => now(),
            'payer_name' => 'Phu huynh Redirect',
        ]);

        $response = $this
            ->actingAs($parentUser, 'parent')
            ->get(route('tuition.payos.checkout', [
                'transaction' => 'PAYCHECKOUTREDIRECT1',
            ]));

        $response->assertRedirect();

        $targetUrl = $response->headers->get('Location');
        $this->assertIsString($targetUrl);
        $this->assertStringContainsString('/payos/success/' . $paymentA->id, $targetUrl);
        $this->assertStringContainsString('signature=', $targetUrl);
        $this->assertStringNotContainsString('/dong-hoc-phi/success/', $targetUrl);
    }

    public function test_parent_password_reset_notification_and_reset_flow_update_parent_account(): void
    {
        Notification::fake();

        $this->createPortalStudent([
            'student_code' => 'RESET001',
            'fullname' => 'Reset Student',
            'parent_name' => 'Phu huynh Reset',
            'parent_phone' => '0911555666',
            'parent_email' => 'reset.parent@example.test',
        ]);

        $parentUser = app(ParentPortalService::class)->syncParentUserForEmail('reset.parent@example.test');

        $response = $this
            ->from(route('password.request', ['source' => 'portal']))
            ->post(route('password.email'), [
                'source' => 'portal',
                'email' => 'reset.parent@example.test',
            ]);

        $response->assertRedirect(route('password.request', ['source' => 'portal']));
        $response->assertSessionHas('status');

        Notification::assertSentTo($parentUser, ResetPasswordNotification::class);

        $token = Password::broker('parents')->createToken($parentUser->fresh());

        $resetResponse = $this->post(route('password.update'), [
            'source' => 'portal',
            'token' => $token,
            'email' => 'reset.parent@example.test',
            'password' => 'NewParentPass123',
            'password_confirmation' => 'NewParentPass123',
        ]);

        $resetResponse->assertRedirect(route('login', ['tab' => 'portal']));
        $this->assertTrue(Hash::check('NewParentPass123', (string) $parentUser->fresh()->password));
    }

    protected function createPortalStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PT' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Hoc sinh Test ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2023',
            'parent_name' => 'Phu huynh Test ' . $sequence,
            'parent_phone' => '0911000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent' . $sequence . '@example.test',
            'portal_password' => '10032010',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'thpt',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }

    protected function createStudentFee(Student $student, int $amount, string $transactionKey): StudentFee
    {
        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $transactionKey,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Hoc phi ' . $transactionKey,
            'description' => 'Fee for parent portal test',
            'amount' => $amount,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Dot thu ' . $transactionKey,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => $amount,
            'is_active' => true,
        ]);

        return StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => $amount,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);
    }

    protected function extractReviewToken(string $html): ?string
    {
        if (preg_match('/name="review_token"\s+value="([^"]+)"/', $html, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
