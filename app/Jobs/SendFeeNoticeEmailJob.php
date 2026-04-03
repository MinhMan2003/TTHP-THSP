<?php

namespace App\Jobs;

use App\Services\FeeNoticeDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendFeeNoticeEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public int $studentId,
        public ?string $email = null,
        public array $options = [],
        public ?string $dispatchKey = null
    ) {
    }

    public static function dispatchForRequest(
        int $studentId,
        ?string $email = null,
        array $options = [],
        ?string $dispatchKey = null
    ) {
        if (!app()->environment('testing') && !app()->runningInConsole() && config('queue.default') === 'sync') {
            return static::dispatchAfterResponse($studentId, $email, $options, $dispatchKey);
        }

        return static::dispatch($studentId, $email, $options, $dispatchKey);
    }

    public function handle(FeeNoticeDispatchService $feeNoticeDispatchService): void
    {
        @set_time_limit(45);
        if ($this->dispatchKey) {
            $feeNoticeDispatchService->markDispatchProcessing($this->dispatchKey);
        }

        $result = $feeNoticeDispatchService->sendForStudentId($this->studentId, $this->email, $this->options);

        if (!$this->dispatchKey) {
            return;
        }

        if (($result['status'] ?? null) === 'sent') {
            $feeNoticeDispatchService->markDispatchSent($this->dispatchKey, $result);

            return;
        }

        if (str_starts_with((string) ($result['status'] ?? ''), 'skipped_')) {
            $feeNoticeDispatchService->markDispatchSkipped($this->dispatchKey, $result);

            return;
        }

        $feeNoticeDispatchService->markDispatchFailed(
            $this->dispatchKey,
            (string) ($result['message'] ?? 'Queued fee notice email failed without an exception message.')
        );
    }

    public function failed(\Throwable $exception): void
    {
        if ($this->dispatchKey) {
            app(FeeNoticeDispatchService::class)->markDispatchFailed($this->dispatchKey, $exception);
        }

        Log::error('Queued fee notice email failed.', [
            'student_id' => $this->studentId,
            'email' => $this->email,
            'source' => $this->options['source'] ?? null,
            'message' => $exception->getMessage(),
        ]);
    }
}
