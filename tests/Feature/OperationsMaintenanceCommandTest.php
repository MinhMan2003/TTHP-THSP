<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\OperationsReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationsMaintenanceCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config()->set('operations.backup.disk', 'local');
        config()->set('operations.backup.path', 'ops-test');
        config()->set('operations.backup.retention_days', 7);
    }

    public function test_backup_command_creates_backup_file_and_prunes_old_snapshots(): void
    {
        User::factory()->create();
        $this->createStudent('OPS001', 'Operations Student');

        Storage::disk('local')->put('ops-test/old-backup.json', '{}');
        @touch(Storage::disk('local')->path('ops-test/old-backup.json'), now()->subDays(10)->timestamp);

        $this->artisan('tuition:backup-database --disk=local --path=ops-test --keep=7')
            ->assertExitCode(0);

        $files = Storage::disk('local')->allFiles('ops-test');

        $this->assertCount(1, $files);
        $this->assertStringStartsWith('ops-test/tuition-backup-', $files[0]);
        $this->assertFalse(Storage::disk('local')->exists('ops-test/old-backup.json'));

        $payload = Storage::disk('local')->get($files[0]);
        $decoded = str_ends_with($files[0], '.json.gz') ? gzdecode($payload) : $payload;
        $snapshot = json_decode((string) $decoded, true);

        $this->assertIsArray($snapshot);
        $this->assertSame(1, data_get($snapshot, 'tables.students.row_count'));
    }

    public function test_ops_readiness_command_caches_snapshot(): void
    {
        config()->set('app.url', 'http://localhost');
        config()->set('mail.default', 'log');
        config()->set('queue.default', 'sync');

        Cache::forget(OperationsReadinessService::CACHE_KEY);

        $this->artisan('tuition:check-ops-readiness')
            ->assertExitCode(0);

        $snapshot = Cache::get(OperationsReadinessService::CACHE_KEY);

        $this->assertIsArray($snapshot);
        $this->assertSame('critical', $snapshot['status']);
        $this->assertTrue(collect($snapshot['items'])->contains(fn (array $item) => ($item['key'] ?? null) === 'queue_worker'));
    }

    public function test_schedule_registers_backup_and_ops_readiness_commands(): void
    {
        Artisan::call('schedule:list');

        $output = Artisan::output();

        $this->assertStringContainsString('tuition:backup-database', $output);
        $this->assertStringContainsString('tuition:check-ops-readiness', $output);
        $this->assertMatchesRegularExpression('/30\\s+2\\s+\\*\\s+\\*\\s+\\*/', $output);
        $this->assertMatchesRegularExpression('/15\\s+\\*\\s+\\*\\s+\\*\\s+\\*/', $output);
    }

    protected function createStudent(string $studentCode, string $fullName): Student
    {
        return Student::create([
            'student_code' => $studentCode,
            'fullname' => $fullName,
            'birthdate' => '2014-01-10',
            'gender' => 'female',
            'email' => strtolower($studentCode) . '@example.test',
            'phone' => '0903000123',
            'class_name' => '4A1',
            'grade' => '4',
            'cohort' => '2026',
            'parent_name' => 'Parent ' . $fullName,
            'parent_phone' => '0913000123',
            'parent_email' => 'parent-' . strtolower($studentCode) . '@example.test',
            'portal_password' => '10012014',
            'address' => 'Tra Vinh',
            'status' => true,
            'enrollment_status' => 'studying',
            'school_level' => 'tieu_hoc',
            'tuition_policy' => 'standard',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
        ]);
    }
}
