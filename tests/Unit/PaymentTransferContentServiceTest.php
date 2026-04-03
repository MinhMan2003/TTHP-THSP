<?php

namespace Tests\Unit;

use App\Models\FeeCollection;
use App\Models\Student;
use App\Models\StudentFee;
use App\Services\PaymentTransferContentService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class PaymentTransferContentServiceTest extends TestCase
{
    public function test_it_builds_a_specific_transfer_content_for_a_single_fee(): void
    {
        $service = new PaymentTransferContentService();
        $student = new Student(['student_code' => 'PT23A023', 'fullname' => 'Nguyen Van A']);
        $feeCollection = new FeeCollection(['semester' => 'month_4']);

        $studentFee = new StudentFee();
        $studentFee->setRelation('student', $student);
        $studentFee->setRelation('feeCollection', $feeCollection);

        $content = $service->buildForStudentFees(new Collection([$studentFee]), $student);

        $this->assertSame('HP PT23A023 T4', $content);
        $this->assertLessThanOrEqual(25, strlen($content));
    }

    public function test_it_compacts_grouped_parent_payments_without_cutting_the_student_code(): void
    {
        $service = new PaymentTransferContentService();
        $studentA = new Student(['student_code' => 'PT23A023', 'fullname' => 'Nguyen Van A']);
        $studentB = new Student(['student_code' => 'PT23A024', 'fullname' => 'Nguyen Van B']);

        $fees = (new Collection(range(1, 5)))->map(function (int $index) use ($studentA, $studentB) {
            $feeCollection = new FeeCollection(['semester' => 'month_4']);

            $studentFee = new StudentFee();
            $studentFee->setRelation('student', $index <= 3 ? $studentA : $studentB);
            $studentFee->setRelation('feeCollection', $feeCollection);

            return $studentFee;
        });

        $content = $service->buildForStudentFees($fees, $studentA);

        $this->assertSame('HP PT23A023 2HS T4', $content);
        $this->assertLessThanOrEqual(25, strlen($content));
    }

    public function test_it_falls_back_to_student_code_when_fee_name_is_generic(): void
    {
        $service = new PaymentTransferContentService();
        $student = new Student(['student_code' => 'TH25A001', 'fullname' => 'Tran Thi B']);
        $feeCollection = new FeeCollection(['semester' => '1']);

        $studentFee = new StudentFee();
        $studentFee->setRelation('student', $student);
        $studentFee->setRelation('feeCollection', $feeCollection);

        $content = $service->buildForStudentFees(new Collection([$studentFee]), $student);

        $this->assertSame('HP TH25A001 HK1', $content);
        $this->assertLessThanOrEqual(25, strlen($content));
    }
}
