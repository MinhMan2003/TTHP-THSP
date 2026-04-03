<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceiptEmailJob;
use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Services\PayOSService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class TuitionUserFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_portal_login_accepts_lowercase_student_code(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'HSLOW001',
            'portal_password' => Hash::make('secret-pass'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'hslow001',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('portal_student_id', $student->id);
    }

    public function test_quick_lookup_accepts_lowercase_student_code_for_staff(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSLOOK001',
            'fullname' => 'Nguyen Van Test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('home.quick-lookup', ['student_code' => 'hslook001']));

        $response->assertRedirect(route('tuition.lookup', [
            'student_id' => $student->student_code,
            'fullname' => $student->fullname,
        ]));
    }

    public function test_payment_page_shows_warning_for_incomplete_lookup_input(): void
    {
        $admin = $this->createAdminUser();

        $response = $this
            ->actingAs($admin)
            ->get(route('tuition.payment', ['student_id' => 'HS001']));

        $response->assertOk();
        $response->assertSeeText('Thiếu thông tin tra cứu.');
        $response->assertSeeText('Hãy nhập đồng thời mã học sinh và họ tên');
    }

    public function test_admin_transactions_index_includes_pending_payments(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSPEND001',
        ]);
        $studentFee = $this->createStudentFee($student);

        TuitionPayment::create([
            'order_id' => null,
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'PENDING-TX-001',
            'amount' => 250000,
            'status' => 'pending',
            'note' => 'Yeu cau thu hoc phi',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.transactions.index'));

        $response->assertOk();
        $response->assertSee('PENDING-TX-001');
        $response->assertSeeText('Chờ ghi nhận');
    }

    public function test_admin_transactions_index_shows_payos_pending_as_waiting_for_payment(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSPAYWAIT001',
        ]);
        $studentFee = $this->createStudentFee($student);

        TuitionPayment::create([
            'order_id' => null,
            'student_fee_id' => $studentFee->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '900009999',
            'order_code' => '900009999',
            'amount' => 250000,
            'status' => 'pending',
            'payment_data' => json_encode([
                'expires_at' => now()->addHours(4)->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE),
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.transactions.index'));

        $response->assertOk();
        $response->assertSee('900009999');
        $response->assertSeeText('Chờ thanh toán');
        $response->assertSeeText('Còn hiệu lực đến');
    }

    public function test_admin_transactions_index_auto_expires_old_payos_links(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSPAYEXP001',
        ]);
        $studentFee = $this->createStudentFee($student);

        $payment = TuitionPayment::create([
            'order_id' => null,
            'student_fee_id' => $studentFee->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '800008888',
            'order_code' => '800008888',
            'amount' => 250000,
            'status' => 'pending',
            'payment_data' => json_encode([
                'expires_at' => now()->subHour()->toIso8601String(),
            ], JSON_UNESCAPED_UNICODE),
        ]);
        $payment->timestamps = false;
        $payment->forceFill([
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ])->save();

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.transactions.index'));

        $response->assertOk();
        $response->assertSee('800008888');
        $response->assertSeeText('Đã hết hạn');
        $this->assertSame('cancelled', $payment->fresh()->status);
    }

    public function test_admin_transactions_index_manually_syncs_completed_payos_transactions(): void
    {
        Queue::fake();

        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSPAYOS001',
            'parent_email' => 'payos-parent@example.test',
        ]);
        $feeA = $this->createStudentFee($student, [
            'amount' => 340000,
        ]);
        $feeB = $this->createStudentFee($student, [
            'amount' => 130000,
        ]);

        $firstPayment = TuitionPayment::create([
            'student_fee_id' => $feeA->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '900001111',
            'order_code' => '900001111',
            'amount' => 340000,
            'status' => 'pending',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $feeB->id,
            'user_id' => null,
            'payment_method' => 'payos',
            'transaction_id' => '900001111',
            'order_code' => '900001111',
            'amount' => 130000,
            'status' => 'pending',
        ]);

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldReceive('getPaymentInfo')
            ->once()
            ->with(900001111)
            ->andReturn([
                'success' => true,
                'data' => [
                    'status' => 'PAID',
                    'code' => '00',
                ],
            ]);
        $this->app->instance(PayOSService::class, $payOSService);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.transactions.index', [
                'search' => '900001111',
                'sync_payos' => 1,
            ]));

        $response->assertRedirect(route('admin.tuition.transactions.index', [
            'search' => '900001111',
        ]));
        $this->assertDatabaseHas('payments', [
            'id' => $firstPayment->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('payment_receipts', 2);

        Queue::assertPushed(SendPaymentReceiptEmailJob::class, function (SendPaymentReceiptEmailJob $job) use ($firstPayment) {
            return $job->paymentId === $firstPayment->id
                && ($job->options['group_key'] ?? null) === 'transaction:900001111';
        });
    }

    public function test_payment_review_renders_confirmation_summary(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSREVIEW001',
            'fullname' => 'Nguyen Van Review',
        ]);
        $studentFee = $this->createStudentFee($student);

        $response = $this
            ->actingAs($admin)
            ->post(route('tuition.review'), [
                'student_fee_ids' => [$studentFee->id],
                'payment_method' => 'cash',
                'amount' => 500000,
                'student_id' => $student->student_code,
                'fullname' => $student->fullname,
            ]);

        $response->assertOk();
        $response->assertSeeText('Xác nhận thanh toán học phí');
        $response->assertSeeText($student->fullname);
        $response->assertSeeText('500.000đ');
        $response->assertSee('name="review_token"', false);
    }

    public function test_payment_process_requires_valid_review_token(): void
    {
        $admin = $this->createAdminUser();

        $response = $this
            ->actingAs($admin)
            ->post(route('tuition.process'), [
                'review_token' => 'invalid-review-token',
            ]);

        $response->assertRedirect(route('tuition.payment'));
    }

    public function test_confirmed_cash_payment_creates_pending_payment_with_audit_payload(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSCASH001',
            'fullname' => 'Nguyen Van Cash',
        ]);
        $studentFee = $this->createStudentFee($student);

        $this->actingAs($admin);

        $reviewResponse = $this->post(route('tuition.review'), [
            'student_fee_ids' => [$studentFee->id],
            'payment_method' => 'cash',
            'amount' => 500000,
            'student_id' => $student->student_code,
            'fullname' => $student->fullname,
        ]);
        $reviewResponse->assertOk();

        $reviewToken = $this->extractReviewToken($reviewResponse->getContent());
        $this->assertNotNull($reviewToken);

        $response = $this->post(route('tuition.process'), [
            'review_token' => $reviewToken,
        ]);

        $payment = TuitionPayment::query()->first();

        $this->assertNotNull($payment);
        $response->assertRedirect(route('tuition.success', $payment->id));
        $this->assertSame('cash', $payment->payment_method);
        $this->assertSame('pending', $payment->status);
        $this->assertSame(500000.0, (float) $payment->amount);

        $payload = json_decode((string) $payment->payment_data, true);

        $this->assertIsArray($payload);
        $this->assertSame('portal_payment_review', $payload['source'] ?? null);
        $this->assertSame('partial_cash', $payload['entry_mode'] ?? null);
        $this->assertSame([$studentFee->id], $payload['selected_fee_ids'] ?? null);
    }

    public function test_multi_fee_cash_review_rejects_partial_amount(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSMULTI001',
            'fullname' => 'Nguyen Van Multi',
        ]);
        $studentFeeA = $this->createStudentFee($student);
        $studentFeeB = $this->createStudentFee($student, [
            'amount' => 800000,
        ]);
        $partialAmount = ((int) round($studentFeeA->remaining_amount + $studentFeeB->remaining_amount)) - 1000;

        $response = $this
            ->actingAs($admin)
            ->from(route('tuition.payment'))
            ->post(route('tuition.review'), [
                'student_fee_ids' => [$studentFeeA->id, $studentFeeB->id],
                'payment_method' => 'cash',
                'amount' => $partialAmount,
                'student_id' => $student->student_code,
                'fullname' => $student->fullname,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_confirmed_payos_payment_stores_checkout_metadata_and_redirects_to_checkout(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'HSPAYOS001',
            'fullname' => 'Nguyen Van PayOS',
        ]);
        $studentFeeA = $this->createStudentFee($student);
        $studentFeeB = $this->createStudentFee($student, [
            'amount' => 900000,
        ]);
        $amount = (int) round($studentFeeA->remaining_amount + $studentFeeB->remaining_amount);

        $payOSService = Mockery::mock(PayOSService::class);
        $payOSService->shouldReceive('createPaymentLink')
            ->once()
            ->andReturn([
                'success' => true,
                'data' => [
                    'checkoutUrl' => 'https://payos.test/checkout/123',
                    'qrCode' => 'QR-CODE-123',
                ],
            ]);

        $this->app->instance(PayOSService::class, $payOSService);
        $this->actingAs($admin);

        $reviewResponse = $this->post(route('tuition.review'), [
            'student_fee_ids' => [$studentFeeA->id, $studentFeeB->id],
            'payment_method' => 'payos',
            'amount' => $amount,
            'student_id' => $student->student_code,
            'fullname' => $student->fullname,
        ]);
        $reviewResponse->assertOk();

        $reviewToken = $this->extractReviewToken($reviewResponse->getContent());
        $this->assertNotNull($reviewToken);

        $response = $this->post(route('tuition.process'), [
            'review_token' => $reviewToken,
        ]);

        $payment = TuitionPayment::query()->orderBy('id')->first();
        $payments = TuitionPayment::query()
            ->where('transaction_id', $payment?->transaction_id)
            ->orderBy('id')
            ->get();

        $this->assertNotNull($payment);
        $this->assertCount(2, $payments);
        $response->assertRedirect(route('tuition.payos.checkout', [
            'transaction' => $payment->transaction_id,
        ]));

        $payload = $payments->first()->payment_data;

        $this->assertIsArray($payload);
        $this->assertSame('portal_payment_checkout', $payload['source'] ?? null);
        $this->assertSame('https://payos.test/checkout/123', $payload['checkout_url'] ?? null);
        $this->assertSame('QR-CODE-123', $payload['qr_code'] ?? null);
        $this->assertSame((string) $payment->transaction_id, (string) $payments->first()->order_code);
    }

    public function test_student_index_hides_table_source_meta_and_uses_direct_detail_action(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
        $student = $this->createPortalStudent([
            'student_code' => 'MN25A001',
            'fullname' => 'Tran Quoc Hung',
            'class_name' => 'Mam A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
        ]);

        $paidFeeType = FeeType::create([
            'name' => 'Hoc phi HK1',
            'description' => 'Khoan thu da dong',
            'amount' => 1000,
            'is_active' => true,
        ]);
        $unpaidFeeType = FeeType::create([
            'name' => 'Hoc phi HK2',
            'description' => 'Khoan thu chua dong',
            'amount' => 1000,
            'is_active' => true,
        ]);

        $paidCollection = FeeCollection::create([
            'name' => 'Dot thu 1',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $paidFeeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->subDays(5)->toDateString(),
            'amount' => 1000,
            'is_active' => true,
        ]);
        $unpaidCollection = FeeCollection::create([
            'name' => 'Dot thu 2',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $unpaidFeeType->id,
            'grade' => $student->grade,
            'semester' => '2',
            'student_id' => null,
            'due_date' => now()->subDays(1)->toDateString(),
            'amount' => 1000,
            'is_active' => true,
        ]);

        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $paidCollection->id,
            'amount' => 1000,
            'paid_amount' => 1000,
            'status' => 'paid',
        ]);
        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $unpaidCollection->id,
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'search' => $student->student_code,
                'school_year' => $schoolYear->id,
            ]));

        $response->assertOk();
        $response->assertSeeText('Chi tiết');
        $response->assertDontSeeText('Xem nhanh');
        $response->assertDontSee('data-student-toggle', false);
        $response->assertDontSee('student-detail-row', false);
        $response->assertDontSeeText('Dữ liệu bảng `students`');
        $response->assertDontSeeText('hồ sơ phù hợp');
    }

    public function test_student_index_displays_payment_progress_percentage_for_each_student(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'MNPROG001',
            'fullname' => 'Tran Tien Do',
            'class_name' => 'Mam A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-progress',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Hoc phi tien do',
            'description' => 'Khoan thu theo doi tien do',
            'amount' => 2000000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Dot thu tien do',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 2000000,
            'is_active' => true,
        ]);

        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 2000000,
            'paid_amount' => 500000,
            'status' => 'partial',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'search' => $student->student_code,
            ]));

        $response->assertOk();
        $response->assertSeeText('Tiến độ học phí');
        $response->assertSeeText('25%');
        $response->assertSeeText('500.000đ / 2.000.000đ');
        $response->assertSeeText('Còn 1.500.000đ');
    }

    public function test_removed_legacy_student_routes_are_not_available(): void
    {
        $admin = $this->createAdminUser();
        $file = UploadedFile::fake()->createWithContent('students.csv', implode("\n", [
            'student_code,fullname,grade,class_name,school_level',
            'LEGACYIMP001,Legacy Import Student,12,12A1,thpt',
        ]));

        $this
            ->actingAs($admin)
            ->get('/admin/tuition/students?search=LEGACY001')
            ->assertNotFound();

        $this
            ->actingAs($admin)
            ->post('/admin/tuition/students/import', [
                'file' => $file,
            ])
            ->assertNotFound();
    }

    public function test_current_student_import_route_accepts_old_file_field_name(): void
    {
        $admin = $this->createAdminUser();
        $file = UploadedFile::fake()->createWithContent('students.csv', implode("\n", [
            'student_code,fullname,grade,class_name,school_level',
            'LEGACYIMP001,Legacy Import Student,12,12A1,thpt',
        ]));

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.tuition.students.import'), [
                'file' => $file,
            ]);

        $response->assertRedirect(route('admin.tuition.students.index'));
        $this->assertDatabaseHas('students', [
            'student_code' => 'LEGACYIMP001',
            'fullname' => 'Legacy Import Student',
            'class_name' => '12A1',
            'grade' => '12',
            'school_level' => 'thpt',
        ]);
    }


    public function test_student_show_page_displays_compact_profile_with_fee_and_payment_data(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'MNDETAIL001',
            'fullname' => 'Tran Ho So',
            'class_name' => 'Mam A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
            'portal_password' => '24032020',
        ]);
        $otherStudent = $this->createPortalStudent([
            'student_code' => 'MNDETAIL002',
            'fullname' => 'Tran Khac',
            'class_name' => 'Mam B',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
        ]);

        User::factory()->create([
            'student_id' => $student->id,
            'name' => $student->fullname,
            'email' => 'student-detail@example.test',
            'recovery_email' => 'family-detail@example.test',
            'role' => User::ROLE_STUDENT,
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-detail',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $visibleFeeType = FeeType::create([
            'name' => 'Hoc phi hien thi',
            'description' => 'Khoan thu hien trong chi tiet',
            'amount' => 1500000,
            'is_active' => true,
        ]);
        $hiddenFeeType = FeeType::create([
            'name' => 'Hoc phi an',
            'description' => 'Khong duoc hien thi',
            'amount' => 1700000,
            'is_active' => true,
        ]);

        $visibleCollection = FeeCollection::create([
            'name' => 'Dot thu chi tiet',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $visibleFeeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 1500000,
            'is_active' => true,
        ]);
        $hiddenCollection = FeeCollection::create([
            'name' => 'Dot thu an',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $hiddenFeeType->id,
            'grade' => null,
            'semester' => null,
            'student_id' => $otherStudent->id,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 1700000,
            'is_active' => true,
        ]);

        $visibleFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $visibleCollection->id,
            'amount' => 1500000,
            'paid_amount' => 500000,
            'status' => 'partial',
        ]);
        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $hiddenCollection->id,
            'amount' => 1700000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $visibleFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'STU-DETAIL-001',
            'amount' => 500000,
            'status' => 'completed',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.show', $student->id));

        $response->assertOk();
        $response->assertSee('student-hero-card', false);
        $response->assertSee('detail-card', false);
        $response->assertSee('detail-table', false);
        $response->assertSeeText('student-detail@example.test');
        $response->assertSeeText('Hoc phi hien thi');
        $response->assertSeeText('STU-DETAIL-001');
        $response->assertSee('1.500.000', false);
        $response->assertSee('500.000', false);
        $response->assertSee('1.000.000', false);
        $response->assertDontSeeText('Hoc phi an');
        $response->assertDontSee('record-grid', false);
        $response->assertDontSee('record-item', false);
    }

    public function test_student_show_page_respects_english_locale_and_dark_theme_preferences(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'MNDETAILEN01',
            'fullname' => 'English Detail',
            'class_name' => 'Mam A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
        ]);

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_theme', 'dark')
            ->get(route('admin.tuition.students.show', $student->id));

        $response->assertOk();
        $response->assertSee('lang="en"', false);
        $response->assertSee('data-theme-preference="dark"', false);
        $response->assertSeeText('Student details');
        $response->assertSeeText('Student profile');
        $response->assertSeeText('Account details');
        $response->assertSeeText('Active charges');
        $response->assertSeeText('Payment history');
        $response->assertSee("html[data-theme='dark'] .student-detail-page", false);
    }

    public function test_student_show_page_renders_utf8_vietnamese_copy(): void
    {
        $admin = $this->createAdminUser();
        $student = $this->createPortalStudent([
            'student_code' => 'MNDETAILUTF8',
            'fullname' => 'Nguyễn Minh Khoa',
            'class_name' => 'Mầm A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
            'tuition_policy' => 'scholarship',
            'tuition_discount_amount' => 900,
        ]);

        $response = $this
            ->actingAs($admin)
            ->withCookie('ui_locale', 'vi')
            ->get(route('admin.tuition.students.show', $student->id));

        $response->assertOk();
        $response->assertSeeText('Chi tiết học sinh');
        $response->assertSeeText('Khoản thu');
        $response->assertSeeText('Tổng phải thu');
        $response->assertSeeText('Áp dụng học bổng');
    }

    public function test_student_show_page_allows_updating_to_an_email_used_by_another_student(): void
    {
        $admin = $this->createAdminUser();
        $existingStudent = $this->createPortalStudent([
            'student_code' => 'DUPMAIL001',
            'email' => 'duplicate-student@example.test',
        ]);
        $student = $this->createPortalStudent([
            'student_code' => 'DUPMAIL002',
            'email' => 'unique-student@example.test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.tuition.students.show', $student->id))
            ->put(route('admin.tuition.students.update', $student->id), [
                'student_code' => $student->student_code,
                'fullname' => $student->fullname,
                'birthdate' => optional($student->birthdate)->format('Y-m-d'),
                'gender' => $student->gender,
                'school_level' => $student->school_level,
                'grade' => $student->grade,
                'class_name' => $student->class_name,
                'cohort' => $student->cohort,
                'enrollment_status' => $student->enrollment_status,
                'email' => $existingStudent->email,
                'phone' => $student->phone,
                'parent_name' => $student->parent_name,
                'parent_phone' => $student->parent_phone,
                'parent_email' => $student->parent_email,
                'portal_password' => $student->portal_password,
                'address' => $student->address,
                'tuition_policy' => $student->tuition_policy,
                'tuition_exemption_category' => $student->tuition_exemption_category,
                'tuition_discount_percent' => $student->tuition_discount_percent,
                'tuition_discount_amount' => $student->tuition_discount_amount,
                'tuition_policy_note' => $student->tuition_policy_note,
            ]);

        $response->assertRedirect(route('admin.tuition.students.show', $student->id));
        $response->assertSessionHas('success_modal');

        $this->assertSame($existingStudent->email, $student->fresh()->email);
    }

    public function test_student_specific_fee_for_another_student_is_hidden_from_statement_views(): void
    {
        $admin = $this->createAdminUser();
        $schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);
        $student = $this->createPortalStudent([
            'student_code' => 'MN25A001',
            'fullname' => 'Tran Quoc Hung',
            'class_name' => 'Mam A',
            'grade' => 'Mầm',
            'school_level' => 'mam_non',
        ]);
        $otherStudent = $this->createPortalStudent([
            'student_code' => 'CS22B004',
            'fullname' => 'Tran Student B',
        ]);

        $mainFeeType = FeeType::create([
            'name' => 'Hoc phi hop le',
            'description' => 'Khoan hop le',
            'amount' => 1000,
            'is_active' => true,
        ]);
        $specificFeeType = FeeType::create([
            'name' => 'STEM rieng hoc sinh B',
            'description' => 'Chi danh cho hoc sinh B',
            'amount' => 1700,
            'is_active' => true,
        ]);

        $mainCollection = FeeCollection::create([
            'name' => 'Dot thu hop le',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $mainFeeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 1000,
            'is_active' => true,
        ]);
        $specificCollection = FeeCollection::create([
            'name' => 'STEM cho hoc sinh B',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $specificFeeType->id,
            'grade' => null,
            'semester' => null,
            'student_id' => $otherStudent->id,
            'due_date' => now()->addDays(5)->toDateString(),
            'amount' => 1700,
            'is_active' => true,
        ]);

        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $mainCollection->id,
            'amount' => 1000,
            'paid_amount' => 1000,
            'status' => 'paid',
        ]);
        StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $specificCollection->id,
            'amount' => 1700,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        $this->assertSame(2, StudentFee::where('student_id', $student->id)->count());
        $this->assertSame(1, StudentFee::statementVisible()->where('student_id', $student->id)->count());

        $portalResponse = $this
            ->withSession(['portal_student_id' => $student->id])
            ->get(route('tuition.lookup'));

        $portalResponse->assertOk();
        $portalResponse->assertSeeText('1/1 items');
        $portalResponse->assertDontSeeText('STEM rieng hoc sinh B');

        $adminResponse = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.students.index', [
                'search' => $student->student_code,
                'school_year' => $schoolYear->id,
            ]));

        $adminResponse->assertOk();
        $adminResponse->assertSeeText('1 khoản thu');
        $adminResponse->assertSeeText('100%');
        $adminResponse->assertSeeText('1.000đ / 1.000đ');
        $adminResponse->assertSeeText('Còn 0đ');
        $adminResponse->assertDontSeeText('STEM rieng hoc sinh B');
    }

    protected function createAdminUser(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);
    }

    protected function extractReviewToken(string $html): ?string
    {
        if (preg_match('/name="review_token"\s+value="([^"]+)"/', $html, $matches) === 1) {
            return $matches[1];
        }

        return null;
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

    protected function createStudentFee(Student $student, array $overrides = []): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026-' . $sequence,
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Hoc phi ' . $sequence,
            'description' => 'Khoan thu test',
            'amount' => 1500000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Dot thu ' . $sequence,
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 1500000,
            'is_active' => true,
        ]);

        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 1500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
