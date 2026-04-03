<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TuitionDashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_exposes_pending_count_and_flat_recent_payment_fields(): void
    {
        Cache::flush();

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $schoolYear = SchoolYear::create([
            'name' => '2025-2026',
            'start_year' => 2025,
            'end_year' => 2026,
            'is_active' => true,
        ]);

        $feeType = FeeType::create([
            'name' => 'Hoc phi',
            'description' => 'Khoan thu dashboard regression',
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $student = $this->createStudent([
            'student_code' => 'DB001',
            'fullname' => 'Dashboard Student',
        ]);

        $feeCollection = FeeCollection::create([
            'name' => 'Dot thu dashboard',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => '1',
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(7)->toDateString(),
            'amount' => 1000000,
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 1000000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ]);

        TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'cash',
            'transaction_id' => 'TXN-COMPLETE-001',
            'amount' => 250000,
            'status' => 'completed',
            'note' => 'Completed for dashboard test',
        ]);

        $pendingPayment = TuitionPayment::create([
            'student_fee_id' => $studentFee->id,
            'user_id' => $admin->id,
            'payment_method' => 'payos',
            'transaction_id' => 'TXN-PENDING-001',
            'amount' => 500000,
            'status' => 'pending',
            'payment_data' => ['expires_at' => now()->addHour()->toIso8601String()],
            'note' => 'Pending for dashboard test',
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.tuition.dashboard'));

        $response->assertOk();
        $response->assertViewHas('pendingCount', 1);
        $response->assertViewHas('recentPayments', function ($payments) use ($pendingPayment, $student, $feeType) {
            if (!$payments instanceof Collection) {
                return false;
            }

            $payment = $payments->firstWhere('id', $pendingPayment->id);

            return $payment instanceof TuitionPayment
                && $payment->student_fullname === $student->fullname
                && $payment->fee_type_name === $feeType->name;
        });
    }

    private function createStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'TD' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'fullname' => 'Tuition Dashboard ' . $sequence,
            'birthdate' => '2018-05-10',
            'gender' => 'female',
            'email' => 'tuition-dashboard-' . $sequence . '@example.test',
            'phone' => '0902000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '1A',
            'grade' => '1',
            'school_level' => 'tieu_hoc',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $sequence,
            'parent_phone' => '0912000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'parent_email' => 'parent-dashboard-' . $sequence . '@example.test',
            'portal_password' => '10052018',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ], $overrides));
    }
}
