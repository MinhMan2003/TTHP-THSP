<?php

namespace App\Jobs;

use App\Services\PaymentReceiptEmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentReceiptEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public int $paymentId,
        public array $options = []
    ) {
    }

    public static function dispatchForRequest(int $paymentId, array $options = [])
    {
        if (!app()->environment('testing') && !app()->runningInConsole() && config('queue.default') === 'sync') {
            return static::dispatchAfterResponse($paymentId, $options);
        }

        return static::dispatch($paymentId, $options);
    }

    public function handle(PaymentReceiptEmailService $paymentReceiptEmailService): void
    {
        $paymentReceiptEmailService->sendForPaymentId($this->paymentId, $this->options);
    }

    public function failed(\Throwable $exception): void
    {
        app(PaymentReceiptEmailService::class)->markFailed($this->paymentId, $exception, $this->options);

        Log::error('Queued payment receipt email failed.', [
            'payment_id' => $this->paymentId,
            'group_key' => $this->options['group_key'] ?? null,
            'message' => $exception->getMessage(),
        ]);
    }
}
