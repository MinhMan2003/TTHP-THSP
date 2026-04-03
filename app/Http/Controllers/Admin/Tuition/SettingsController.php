<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Controller;
use App\Services\FeeNoticeTemplateService;
use App\Services\OperationsBackupService;
use App\Services\OperationsReadinessService;
use App\Support\SiteMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SiteMaintenance $siteMaintenance,
        private readonly FeeNoticeTemplateService $feeNoticeTemplateService,
        private readonly OperationsBackupService $operationsBackupService,
        private readonly OperationsReadinessService $operationsReadinessService
    ) {
    }

    public function index()
    {
        $payosConfig = [
            'client_id' => config('payos.client_id', ''),
            'api_key' => config('payos.api_key', ''),
            'checksum_key' => config('payos.checksum_key', ''),
            'partner_code' => config('payos.partner_code', ''),
        ];

        $maintenanceState = $this->siteMaintenance->state();
        $feeNoticeTemplateDefinitions = $this->feeNoticeTemplateService->definitions();
        $feeNoticeTemplates = $this->feeNoticeTemplateService->currentTemplates();
        $backupSummary = [
            'disk' => $this->operationsBackupService->defaultDisk(),
            'path' => $this->operationsBackupService->defaultPath(),
            'retention_days' => $this->operationsBackupService->retentionDays(),
            'latest' => $this->operationsBackupService->latestBackup(),
            'recent' => $this->operationsBackupService->recentBackups(5),
        ];
        $operationsReadiness = $this->operationsReadinessService->snapshot();
        $cachedOperationsReadiness = $this->operationsReadinessService->lastSnapshot();
        $goLiveChecklist = $this->operationsReadinessService->goLiveChecklist($operationsReadiness);

        return view('admin.tuition.settings.index', [
            'payosConfig' => $payosConfig,
            'maintenanceState' => $maintenanceState,
            'backupSummary' => $backupSummary,
            'operationsReadiness' => $operationsReadiness,
            'cachedOperationsReadiness' => $cachedOperationsReadiness,
            'goLiveChecklist' => $goLiveChecklist,
            'feeNoticeTemplateDefinitions' => $feeNoticeTemplateDefinitions,
            'feeNoticeTemplates' => $feeNoticeTemplates,
            'feeNoticeTemplatePlaceholders' => $this->feeNoticeTemplateService->placeholderLabels(),
            'feeNoticeTemplatePreviews' => $this->feeNoticeTemplateService->renderedPreviews(),
        ]);
    }

    public function updatePayOS(Request $request)
    {
        $request->validate([
            'client_id' => 'nullable|string',
            'api_key' => 'nullable|string',
            'checksum_key' => 'nullable|string',
            'partner_code' => 'nullable|string',
            'payos_client_id' => 'nullable|string',
            'payos_api_key' => 'nullable|string',
            'payos_checksum_key' => 'nullable|string',
            'payos_partner_code' => 'nullable|string',
        ]);

        try {
            $this->updateEnvConfig([
                'PAYOS_CLIENT_ID' => $request->input('client_id', $request->input('payos_client_id')),
                'PAYOS_API_KEY' => $request->input('api_key', $request->input('payos_api_key')),
                'PAYOS_CHECKSUM_KEY' => $request->input('checksum_key', $request->input('payos_checksum_key')),
                'PAYOS_PARTNER_CODE' => $request->input('partner_code', $request->input('payos_partner_code')),
            ]);

            Artisan::call('config:clear');

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('success', 'Cập nhật cấu hình PayOS thành công.');
        } catch (\Throwable $exception) {
            Log::error('PayOS config update error: ' . $exception->getMessage());

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('error', 'Có lỗi xảy ra khi lưu cấu hình PayOS.');
        }
    }

    public function updateMaintenance(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'nullable|boolean',
            'title' => 'nullable|string|max:120',
            'message' => 'nullable|string|max:1000',
            'estimated_back_at' => 'nullable|date_format:Y-m-d\TH:i',
        ]);

        $this->siteMaintenance->update([
            'enabled' => $request->boolean('enabled'),
            'title' => $validated['title'] ?? null,
            'message' => $validated['message'] ?? null,
            'estimated_back_at' => $validated['estimated_back_at'] ?? null,
            'updated_by_id' => $request->user()?->id,
            'updated_by_name' => $request->user()?->name,
            'updated_by_email' => $request->user()?->email,
        ]);

        $message = $request->boolean('enabled')
            ? 'Đã bật chế độ bảo trì cho website.'
            : 'Đã tắt chế độ bảo trì cho website.';

        return redirect()->route('admin.tuition.settings.index')->with('success', $message);
    }

    public function updateReminderTemplate(Request $request)
    {
        $validated = $request->validate([
            'template_key' => ['required', 'string', Rule::in($this->feeNoticeTemplateService->allowedKeys())],
            'subject_template' => 'required|string|max:255',
            'heading_template' => 'required|string|max:255',
            'intro_template' => 'required|string|max:2000',
            'qr_intro_template' => 'nullable|string|max:2000',
            'attachment_note_template' => 'nullable|string|max:2000',
            'no_attachment_note_template' => 'nullable|string|max:2000',
            'closing_template' => 'nullable|string|max:2000',
            'signature_template' => 'nullable|string|max:1000',
        ]);

        $template = $this->feeNoticeTemplateService->update(
            $validated,
            $request->user()?->id,
            (string) $validated['template_key']
        );

        return redirect()
            ->route('admin.tuition.settings.index')
            ->with('success', 'Đã cập nhật mẫu email nhắc nợ: ' . ($this->feeNoticeTemplateService->definitions()[$template->template_key]['label'] ?? $template->template_key) . '.');
    }

    public function testPayOSConnection()
    {
        try {
            $payosService = app(\App\Services\PayOSService::class);

            $testData = [
                'order_code' => generate_order_code(),
                'amount' => 1000,
                'description' => 'Test kết nối PayOS',
                'items' => [
                    [
                        'name' => 'Test',
                        'quantity' => 1,
                        'price' => 1000,
                    ],
                ],
                'buyer_name' => 'Test User',
                'buyer_phone' => '0123456789',
                'expired_at' => now()->addMinutes(5)->timestamp,
            ];

            $result = $payosService->createPaymentLink($testData);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Kết nối PayOS thành công!',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Kết nối thất bại: ' . ($result['message'] ?? 'Unknown error'),
            ]);
        } catch (\Throwable $exception) {
            Log::error('PayOS connection test error: ' . $exception->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Lỗi kết nối: ' . $exception->getMessage(),
            ]);
        }
    }

    public function runBackup()
    {
        try {
            $metadata = $this->operationsBackupService->createBackup();

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('success', 'Đã tạo backup dữ liệu: ' . ($metadata['filename'] ?? '---'));
        } catch (\Throwable $exception) {
            Log::error('Operations backup error: ' . $exception->getMessage());

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('error', 'Không thể tạo backup dữ liệu. Vui lòng kiểm tra quyền ghi storage.');
        }
    }

    public function runOperationsHealthCheck()
    {
        try {
            $snapshot = $this->operationsReadinessService->storeSnapshot();

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('success', 'Đã cập nhật health check go-live: ' . ($snapshot['checked_at_label'] ?? now()->format('d/m/Y H:i:s')));
        } catch (\Throwable $exception) {
            Log::error('Operations readiness check error: ' . $exception->getMessage());

            return redirect()
                ->route('admin.tuition.settings.index')
                ->with('error', 'Không thể chạy health check go-live.');
        }
    }

    public function downloadBackup(string $filename)
    {
        $relativePath = $this->operationsBackupService->resolveDownloadPath($filename);
        $disk = $this->operationsBackupService->defaultDisk();

        abort_unless(Storage::disk($disk)->exists($relativePath), 404);

        return Storage::disk($disk)->download($relativePath, basename($relativePath));
    }

    private function updateEnvConfig(array $data): void
    {
        $envPath = (string) config('app.env_file_path', base_path('.env'));
        $envContent = file_exists($envPath) ? (string) file_get_contents($envPath) : '';

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (strpos($envContent, $key . '=') !== false) {
                $envContent = preg_replace('/^' . preg_quote($key, '/') . '=.*$/m', $key . '=' . $value, $envContent) ?? $envContent;
            } else {
                $envContent .= PHP_EOL . $key . '=' . $value;
            }
        }

        file_put_contents($envPath, $envContent);
    }
}
