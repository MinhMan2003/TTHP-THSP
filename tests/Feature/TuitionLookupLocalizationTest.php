<?php

namespace Tests\Feature;

use App\Models\FeeCollection;
use App\Models\FeeType;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TuitionLookupLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_page_uses_english_translations_for_portal_student(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'STUEN001',
            'fullname' => 'Lookup Student',
            'parent_name' => 'Parent Lookup',
        ]);
        $this->createStudentFee($student);

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('tuition.lookup'));

        $response->assertOk();
        $response->assertSeeText('Tuition lookup');
        $response->assertSeeText('Review your tuition record quickly');
        $response->assertSeeText('Record summary');
        $response->assertSeeText('Studying');
        $response->assertSeeText('View tuition');
        $response->assertSeeText('Academic term');
        $response->assertSeeText('Move to payment');
        $response->assertSeeText('What to do next');
        $response->assertSeeText('Payment history');
    }

    public function test_lookup_page_shows_completed_term_history_across_school_years(): void
    {
        $student = $this->createPortalStudent([
            'student_code' => 'STUHIS001',
            'fullname' => 'History Student',
            'parent_name' => 'History Parent',
        ]);

        $this->createStudentFee(
            $student,
            [
                'amount' => 1500000,
                'paid_amount' => 0,
                'status' => 'unpaid',
            ],
            [
                'name' => 'Semester 1 tuition',
                'semester' => '1',
            ],
            [
                'name' => '2025-2026',
                'start_year' => 2025,
                'end_year' => 2026,
            ]
        );

        $this->createStudentFee(
            $student,
            [
                'amount' => 1200000,
                'paid_amount' => 1200000,
                'status' => 'paid',
            ],
            [
                'name' => 'Semester 2 tuition',
                'semester' => '2',
            ],
            [
                'name' => '2024-2025',
                'start_year' => 2024,
                'end_year' => 2025,
            ]
        );

        $response = $this
            ->withSession(['portal_student_id' => $student->id])
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('tuition.lookup', ['school_year' => '2025-2026']));

        $response->assertOk();
        $response->assertSeeText('Completed terms since enrollment');
        $response->assertSeeText('Semester 2');
        $response->assertSeeText('2024-2025');
    }

    protected function createPortalStudent(array $overrides = []): Student
    {
        static $sequence = 0;
        $sequence++;

        return Student::create(array_merge([
            'student_code' => 'PT' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'fullname' => 'Student Test ' . $sequence,
            'birthdate' => '2010-03-10',
            'gender' => 'female',
            'email' => 'student' . $sequence . '@example.test',
            'phone' => '0900000' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'class_name' => '12A' . $sequence,
            'grade' => '12',
            'cohort' => '2023',
            'parent_name' => 'Parent Test ' . $sequence,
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

    protected function createStudentFee(
        Student $student,
        array $overrides = [],
        array $feeCollectionOverrides = [],
        array $schoolYearOverrides = []
    ): StudentFee
    {
        static $sequence = 0;
        $sequence++;

        $defaultStartYear = 2025 + ($sequence - 1);

        $schoolYear = SchoolYear::create(array_merge([
            'name' => $defaultStartYear . '-' . ($defaultStartYear + 1),
            'start_year' => $defaultStartYear,
            'end_year' => $defaultStartYear + 1,
            'is_active' => true,
        ], $schoolYearOverrides));

        $feeType = FeeType::create([
            'name' => 'Tuition charge ' . $sequence,
            'description' => 'Automated test charge',
            'amount' => 1500000,
            'is_active' => true,
        ]);

        $feeCollection = FeeCollection::create(array_merge([
            'name' => 'Semester 1 tuition',
            'school_year_id' => $schoolYear->id,
            'fee_type_id' => $feeType->id,
            'grade' => $student->grade,
            'semester' => '1',
            'student_id' => null,
            'due_date' => now()->addDays(10)->toDateString(),
            'amount' => 1500000,
            'is_active' => true,
        ], $feeCollectionOverrides));

        return StudentFee::create(array_merge([
            'student_id' => $student->id,
            'fee_collection_id' => $feeCollection->id,
            'amount' => 1500000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ], $overrides));
    }
}
