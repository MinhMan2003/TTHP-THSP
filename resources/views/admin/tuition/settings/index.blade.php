@extends('admin.tuition.layout')

@section('title', 'Cấu hình hệ thống - Quản lý học phí')
@section('page-title', 'Cấu hình hệ thống')

@php
    $estimatedBackAtValue = null;
    $statusBadgeClasses = [
        'healthy' => 'text-bg-success',
        'warning' => 'text-bg-warning',
        'critical' => 'text-bg-danger',
        'manual' => 'text-bg-secondary',
    ];
    $statusLabels = [
        'healthy' => 'Ổn',
        'warning' => 'Cảnh báo',
        'critical' => 'Nghiêm trọng',
        'manual' => 'Cần tay',
    ];

    if (!empty($maintenanceState['estimated_back_at'])) {
        try {
            $estimatedBackAtValue = \Illuminate\Support\Carbon::parse($maintenanceState['estimated_back_at'])->format('Y-m-d\TH:i');
        } catch (\Throwable $exception) {
            $estimatedBackAtValue = null;
        }
    }
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-tuition-settings-index.css') }}?v=1">
{{--
<style>
    .settings-page {
        --settings-surface: linear-gradient(180deg, rgba(255, 255, 255, 0.99) 0%, rgba(247, 250, 252, 0.99) 100%);
        --settings-surface-soft: linear-gradient(180deg, rgba(248, 251, 254, 0.98) 0%, rgba(241, 246, 251, 0.98) 100%);
        --settings-border: rgba(47, 128, 195, 0.14);
        --settings-border-strong: rgba(47, 128, 195, 0.22);
        --settings-shadow: 0 22px 42px rgba(57, 102, 143, 0.09);
        --settings-text: var(--content-text);
        --settings-muted: var(--content-muted);
    }

    .settings-page .settings-card,
    .settings-page .settings-preview-box {
        background: var(--settings-surface);
        border: 1px solid var(--settings-border) !important;
        box-shadow: var(--settings-shadow);
    }

    .settings-page .settings-card {
        border-radius: 28px;
        overflow: hidden;
    }

    .settings-page .settings-preview-box {
        border-radius: 18px;
    }

    .settings-page .card-header {
        background: transparent !important;
        border-color: var(--settings-border);
    }

    .settings-page .text-muted,
    .settings-page .form-text,
    .settings-page .form-label,
    .settings-page .card-header p,
    .settings-page .card-body ul,
    .settings-page .small {
        color: var(--settings-muted) !important;
    }

    .settings-page .form-control,
    .settings-page .form-select,
    .settings-page textarea {
        background: var(--settings-surface-soft);
        border-color: var(--settings-border);
        color: var(--settings-text);
        box-shadow: none;
    }

    .settings-page .form-control:focus,
    .settings-page .form-select:focus,
    .settings-page textarea:focus {
        background: var(--settings-surface-soft);
        border-color: var(--settings-border-strong);
        box-shadow: 0 0 0 0.24rem rgba(47, 128, 195, 0.12);
        color: var(--settings-text);
    }

    .settings-page .template-preview {
        white-space: pre-line;
        line-height: 1.65;
    }

    .settings-page .placeholder-list {
        display: grid;
        gap: 0.65rem;
    }

    .settings-page .placeholder-item {
        padding: 0.75rem 0.9rem;
        border-radius: 16px;
        background: rgba(47, 128, 195, 0.06);
        border: 1px solid rgba(47, 128, 195, 0.1);
    }

    .settings-page .placeholder-token {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.5rem;
        border-radius: 999px;
        background: rgba(47, 128, 195, 0.12);
        color: var(--primary-strong);
        font-size: 0.8rem;
        font-weight: 700;
    }

    .settings-page .preview-section + .preview-section {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(47, 128, 195, 0.1);
    }

    .settings-page .signature-lines span {
        display: block;
    }

    .settings-page .template-card + .template-card {
        margin-top: 1.5rem;
    }

    html[data-theme='dark'] .settings-page {
        --settings-surface: linear-gradient(180deg, rgba(18, 33, 49, 0.98) 0%, rgba(11, 24, 36, 0.98) 100%);
        --settings-surface-soft: linear-gradient(180deg, rgba(16, 29, 42, 0.96) 0%, rgba(11, 22, 34, 0.96) 100%);
        --settings-border: rgba(123, 164, 198, 0.16);
        --settings-border-strong: rgba(123, 164, 198, 0.24);
        --settings-shadow: 0 24px 46px rgba(1, 7, 13, 0.28);
        --settings-text: #edf6ff;
        --settings-muted: #b5c8da;
    }

    html[data-theme='dark'] .settings-page .settings-card,
    html[data-theme='dark'] .settings-page .settings-preview-box {
        box-shadow: none;
    }
</style>
--}}
@endpush

@push('requires-swal')
1
@endpush

@section('content')
<div class="settings-page">
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-screwdriver-wrench me-2 text-warning"></i>Chế độ bảo trì</h5>
                    <p class="mb-0">Tạm khóa các trang công khai để bảo trì, nhưng vẫn cho phép đội ngũ nội bộ truy cập quản trị.</p>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        @if($maintenanceState['enabled'])
                            <span class="badge rounded-pill text-bg-warning">Đang bật</span>
                        @else
                            <span class="badge rounded-pill text-bg-success">Đang tắt</span>
                        @endif

                        @if(!empty($maintenanceState['updated_at']))
                            <span class="small">Cập nhật gần nhất: {{ \Illuminate\Support\Carbon::parse($maintenanceState['updated_at'])->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.tuition.settings.maintenance.update') }}" class="row g-3">
                        @csrf

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="maintenance_enabled" name="enabled" value="1" @checked(old('enabled', $maintenanceState['enabled']))>
                                <label class="form-check-label fw-semibold" for="maintenance_enabled">Bật chế độ bảo trì</label>
                            </div>
                            <div class="form-text">Khi bật, người dùng công khai sẽ thấy trang thông báo bảo trì thay vì nội dung website.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="maintenance_title" class="form-label">Tiêu đề thông báo</label>
                            <input
                                type="text"
                                id="maintenance_title"
                                name="title"
                                class="form-control @error('title') is-invalid @enderror"
                                value="{{ old('title', $maintenanceState['title']) }}"
                                maxlength="120"
                                placeholder="Ví dụ: Hệ thống đang bảo trì"
                            >
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="maintenance_estimated_back_at" class="form-label">Thời gian dự kiến mở lại</label>
                            <input
                                type="datetime-local"
                                id="maintenance_estimated_back_at"
                                name="estimated_back_at"
                                class="form-control @error('estimated_back_at') is-invalid @enderror"
                                value="{{ old('estimated_back_at', $estimatedBackAtValue) }}"
                            >
                            @error('estimated_back_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="maintenance_message" class="form-label">Nội dung thông báo</label>
                            <textarea
                                id="maintenance_message"
                                name="message"
                                rows="4"
                                class="form-control @error('message') is-invalid @enderror"
                                placeholder="Nhập nội dung hiển thị cho người dùng trong lúc bảo trì"
                            >{{ old('message', $maintenanceState['message']) }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-floppy-disk me-1"></i>Lưu trạng thái bảo trì
                            </button>
                            @if($maintenanceState['enabled'])
                                <a href="{{ route('home') }}" class="btn btn-outline-secondary" target="_blank" rel="noreferrer">
                                    <i class="fas fa-up-right-from-square me-1"></i>Xem trang thông báo
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>


            <div class="card border-0 shadow-sm mt-4 settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-credit-card me-2 text-primary"></i>Cấu hình PayOS</h5>
                    <p class="mb-0">Cập nhật thông tin kết nối cổng thanh toán và kiểm tra nhanh từ giao diện quản trị.</p>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.tuition.settings.payos.update') }}" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label">Client ID</label>
                            <input type="text" name="client_id" class="form-control" value="{{ old('client_id', $payosConfig['client_id']) }}" placeholder="Nhập Client ID">
                            <div class="form-text">Lấy từ PayOS Merchant Portal.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">API Key</label>
                            <input type="password" name="api_key" class="form-control" value="{{ old('api_key', $payosConfig['api_key']) }}" placeholder="Nhập API Key">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Checksum Key</label>
                            <input type="password" name="checksum_key" class="form-control" value="{{ old('checksum_key', $payosConfig['checksum_key']) }}" placeholder="Nhập Checksum Key">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Partner Code</label>
                            <input type="text" name="partner_code" class="form-control" value="{{ old('partner_code', $payosConfig['partner_code']) }}" placeholder="Nhập Partner Code">
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-floppy-disk me-1"></i>Lưu cấu hình PayOS
                            </button>
                            <button type="button" class="btn btn-outline-success" id="testPayosConnectionButton" data-test-url="{{ route('admin.tuition.settings.payos.test') }}">
                                <i class="fas fa-wifi me-1"></i>Kiểm tra kết nối
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4 settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-envelope-open-text me-2 text-info"></i>Mẫu email nhắc nợ</h5>
                    <p class="mb-0">Mỗi loại nhắc nợ có mẫu riêng để phân biệt giọng điệu và mục tiêu nhắc nhở. Bạn có thể chỉnh từng mẫu độc lập mà không ảnh hưởng đến loại còn lại.</p>
                </div>
                <div class="card-body">
                    @foreach($feeNoticeTemplateDefinitions as $templateKey => $templateDefinition)
                        @php
                            $template = $feeNoticeTemplates[$templateKey];
                            $preview = $feeNoticeTemplatePreviews[$templateKey];
                        @endphp

                        <div class="template-card">
                            <div class="row g-4">
                                <div class="col-lg-7">
                                    <div class="settings-preview-box p-4 h-100">
                                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                            <div>
                                                <h6 class="mb-1">{{ $templateDefinition['label'] }}</h6>
                                                <div class="small">{{ $templateDefinition['description'] }}</div>
                                            </div>
                                            <span class="badge rounded-pill text-bg-light">{{ $templateKey }}</span>
                                        </div>

                                        <form method="POST" action="{{ route('admin.tuition.settings.reminder-template.update') }}" class="row g-3">
                                            @csrf
                                            <input type="hidden" name="template_key" value="{{ $templateKey }}">

                                            <div class="col-12">
                                                <label class="form-label">Tiêu đề email</label>
                                                <input
                                                    type="text"
                                                    name="subject_template"
                                                    class="form-control @error('subject_template') is-invalid @enderror"
                                                    value="{{ old('template_key') === $templateKey ? old('subject_template') : $template->subject_template }}"
                                                >
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Tiêu đề mở đầu</label>
                                                <input
                                                    type="text"
                                                    name="heading_template"
                                                    class="form-control @error('heading_template') is-invalid @enderror"
                                                    value="{{ old('template_key') === $templateKey ? old('heading_template') : $template->heading_template }}"
                                                >
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Đoạn mở đầu</label>
                                                <textarea name="intro_template" rows="4" class="form-control @error('intro_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('intro_template') : $template->intro_template }}</textarea>
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Đoạn hướng dẫn QR</label>
                                                <textarea name="qr_intro_template" rows="3" class="form-control @error('qr_intro_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('qr_intro_template') : $template->qr_intro_template }}</textarea>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Ghi chú khi có file PDF</label>
                                                <textarea name="attachment_note_template" rows="4" class="form-control @error('attachment_note_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('attachment_note_template') : $template->attachment_note_template }}</textarea>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Ghi chú khi không đính kèm PDF</label>
                                                <textarea name="no_attachment_note_template" rows="4" class="form-control @error('no_attachment_note_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('no_attachment_note_template') : $template->no_attachment_note_template }}</textarea>
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Đoạn kết</label>
                                                <textarea name="closing_template" rows="3" class="form-control @error('closing_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('closing_template') : $template->closing_template }}</textarea>
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label">Chữ ký cuối mail</label>
                                                <textarea name="signature_template" rows="3" class="form-control @error('signature_template') is-invalid @enderror">{{ old('template_key') === $templateKey ? old('signature_template') : $template->signature_template }}</textarea>
                                            </div>

                                            @if(old('template_key') === $templateKey && $errors->any())
                                                <div class="col-12">
                                                    <div class="alert alert-danger mb-0">
                                                        <div class="fw-semibold mb-1">Có lỗi xác thực ở mẫu này:</div>
                                                        <ul class="mb-0 ps-3">
                                                            @foreach($errors->all() as $error)
                                                                <li>{{ $error }}</li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="col-12 d-flex flex-wrap gap-2">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-floppy-disk me-1"></i>Lưu mẫu này
                                                </button>
                                                <div class="small align-self-center">
                                                    Cập nhật lần gần nhất:
                                                    {{ optional($template->updated_at)->format('d/m/Y H:i') ?: 'Chưa có dữ liệu' }}
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="col-lg-5">
                                    <div class="settings-preview-box p-4 h-100">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                            <div>
                                                <h6 class="mb-1">Xem trước</h6>
                                                <div class="small">Bản xem trước dùng dữ liệu mẫu để kiểm tra nhanh câu chữ của từng loại nhắc nợ.</div>
                                            </div>
                                            <a href="{{ route('admin.tuition.fee-notice-dispatches.index') }}" class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-clock-rotate-left me-1"></i>Lịch sử gửi
                                            </a>
                                        </div>

                                        <div class="preview-section">
                                            <div class="small mb-1">Tiêu đề email</div>
                                            <div class="fw-semibold">{{ $preview['subject'] }}</div>
                                        </div>

                                        <div class="preview-section">
                                            <div class="small mb-1">Tiêu đề mở đầu</div>
                                            <div class="fw-semibold">{{ $preview['heading'] }}</div>
                                        </div>

                                        <div class="preview-section">
                                            <div class="small mb-1">Nội dung</div>
                                            <div class="template-preview">{{ $preview['intro'] }}</div>
                                        </div>

                                        @if(filled($preview['qr_intro'] ?? null))
                                            <div class="preview-section">
                                                <div class="small mb-1">Đoạn hướng dẫn QR</div>
                                                <div class="template-preview">{{ $preview['qr_intro'] }}</div>
                                            </div>
                                        @endif

                                        @if(filled($preview['attachment_note'] ?? null))
                                            <div class="preview-section">
                                                <div class="small mb-1">Ghi chú có file đính kèm</div>
                                                <div class="template-preview">{{ $preview['attachment_note'] }}</div>
                                            </div>
                                        @endif

                                        @if(filled($preview['no_attachment_note'] ?? null))
                                            <div class="preview-section">
                                                <div class="small mb-1">Ghi chú khi không có file đính kèm</div>
                                                <div class="template-preview">{{ $preview['no_attachment_note'] }}</div>
                                            </div>
                                        @endif

                                        @if(filled($preview['closing'] ?? null))
                                            <div class="preview-section">
                                                <div class="small mb-1">Đoạn kết</div>
                                                <div class="template-preview">{{ $preview['closing'] }}</div>
                                            </div>
                                        @endif

                                        <div class="preview-section">
                                            <div class="small mb-1">Chữ ký</div>
                                            <div class="signature-lines">
                                                @foreach($preview['signature_lines'] as $line)
                                                    <span>{{ $line }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm mb-4 settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-circle-info me-2 text-primary"></i>Trạng thái hiện tại</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small mb-1">Chế độ website</div>
                        <div class="fw-semibold">{{ $maintenanceState['enabled'] ? 'Bảo trì công khai đang bật' : 'Website đang hoạt động bình thường' }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="small mb-1">Người cập nhật gần nhất</div>
                        <div class="fw-semibold">{{ $maintenanceState['updated_by_name'] ?: 'Chưa có dữ liệu' }}</div>
                        @if(!empty($maintenanceState['updated_by_email']))
                            <div class="small">{{ $maintenanceState['updated_by_email'] }}</div>
                        @endif
                    </div>
                    <div>
                        <div class="small mb-1">Thông báo đang hiển thị</div>
                        <div class="border rounded-4 p-3 bg-light-subtle settings-preview-box">
                            <div class="fw-semibold mb-2">{{ $maintenanceState['title'] }}</div>
                            <div class="text-muted">{{ $maintenanceState['message'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4 settings-card">
                <div class="card-header py-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h5 class="mb-1"><i class="fas fa-hard-drive me-2 text-success"></i>Backup dữ liệu</h5>
                            <p class="mb-0">Snapshot logic của các bảng học phí và vận hành, lưu trong storage nội bộ.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.tuition.settings.backup.run') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-database me-1"></i>Chạy ngay
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small mb-1">Thư mục lưu</div>
                        <div class="fw-semibold">{{ $backupSummary['disk'] }} / {{ $backupSummary['path'] }}</div>
                        <div class="small">Giữ lại {{ $backupSummary['retention_days'] }} ngày gần nhất.</div>
                    </div>
                    <div class="mb-3">
                        <div class="small mb-1">Bản backup gần nhất</div>
                        @if($backupSummary['latest'])
                            <div class="fw-semibold">{{ $backupSummary['latest']['filename'] }}</div>
                            <div class="small">{{ $backupSummary['latest']['last_modified_label'] }} · {{ $backupSummary['latest']['size_label'] }}</div>
                            <a href="{{ route('admin.tuition.settings.backup.download', ['filename' => $backupSummary['latest']['filename']]) }}" class="btn btn-outline-secondary btn-sm mt-2">
                                <i class="fas fa-download me-1"></i>Tải bản mới nhất
                            </a>
                        @else
                            <div class="text-muted">Chưa có backup nào.</div>
                        @endif
                    </div>
                    <div>
                        <div class="small mb-2">5 bản gần nhất</div>
                        <div class="list-group list-group-flush">
                            @forelse($backupSummary['recent'] as $backupFile)
                                <div class="list-group-item px-0 bg-transparent border-0 border-bottom">
                                    <div class="fw-semibold">{{ $backupFile['filename'] }}</div>
                                    <div class="small text-muted">{{ $backupFile['last_modified_label'] }} · {{ $backupFile['size_label'] }}</div>
                                </div>
                            @empty
                                <div class="text-muted small">Danh sách sẽ hiện sau khi có backup đầu tiên.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4 settings-card">
                <div class="card-header py-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <h5 class="mb-1"><i class="fas fa-heart-pulse me-2 text-danger"></i>Health Check Go-Live</h5>
                            <p class="mb-0">Đánh giá nhanh các điều kiện cần trước khi đưa hệ thống sang môi trường thật.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.tuition.settings.operations-health.run') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-stethoscope me-1"></i>Quét lại
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge {{ $statusBadgeClasses[$operationsReadiness['status']] ?? 'text-bg-secondary' }}">
                            {{ $statusLabels[$operationsReadiness['status']] ?? ucfirst($operationsReadiness['status']) }}
                        </span>
                        <span class="small">Lần quét hiện tại: {{ $operationsReadiness['checked_at_label'] }}</span>
                    </div>
                    @if($cachedOperationsReadiness)
                        <div class="small text-muted mb-3">Snapshot nền gần nhất: {{ $cachedOperationsReadiness['checked_at_label'] ?? '---' }}</div>
                    @endif
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="border rounded-4 p-3 settings-preview-box">
                                <div class="small">Ổn</div>
                                <div class="fs-5 fw-bold text-success">{{ $operationsReadiness['summary']['healthy'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded-4 p-3 settings-preview-box">
                                <div class="small">Cảnh báo</div>
                                <div class="fs-5 fw-bold text-warning">{{ $operationsReadiness['summary']['warning'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded-4 p-3 settings-preview-box">
                                <div class="small">Nghiêm trọng</div>
                                <div class="fs-5 fw-bold text-danger">{{ $operationsReadiness['summary']['critical'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach($operationsReadiness['items'] as $item)
                            <div class="list-group-item px-0 bg-transparent border-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $item['label'] }}</div>
                                        <div class="small text-muted mt-1">{{ $item['detail'] }}</div>
                                    </div>
                                    <span class="badge {{ $statusBadgeClasses[$item['status']] ?? 'text-bg-secondary' }}">
                                        {{ $statusLabels[$item['status']] ?? ucfirst($item['status']) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4 settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-list-check me-2 text-warning"></i>Checklist Go-Live</h5>
                    <p class="mb-0">Danh sách chốt cuối trước khi chuyển từ pilot sang dùng thật.</p>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @foreach($goLiveChecklist as $checkItem)
                            <div class="list-group-item px-0 bg-transparent border-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $checkItem['label'] }}</div>
                                        <div class="small text-muted mt-1">{{ $checkItem['detail'] }}</div>
                                    </div>
                                    <span class="badge {{ $statusBadgeClasses[$checkItem['status']] ?? 'text-bg-secondary' }}">
                                        {{ $statusLabels[$checkItem['status']] ?? ucfirst($checkItem['status']) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm settings-card">
                <div class="card-header py-3">
                    <h5 class="mb-1"><i class="fas fa-code me-2 text-secondary"></i>Placeholder hỗ trợ</h5>
                    <p class="mb-0">Dùng đúng token dưới đây trong nội dung mẫu để hệ thống thay bằng dữ liệu thực tế.</p>
                </div>
                <div class="card-body">
                    <div class="placeholder-list">
                        @foreach($feeNoticeTemplatePlaceholders as $token => $label)
                            <div class="placeholder-item">
                                <div class="placeholder-token">{{ $token }}</div>
                                <div class="mt-2 fw-semibold">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-tuition-settings-index.js') }}?v=1" defer></script>
{{--
<script>
function testPayOSConnection() {
    Swal.fire({
        title: 'Đang kiểm tra...',
        text: 'Vui lòng chờ',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('{{ route("admin.tuition.settings.payos.test") }}')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Thành công',
                    text: data.message
                });
                return;
            }

            Swal.fire({
                icon: 'error',
                title: 'Kết nối thất bại',
                text: data.message
            });
        })
        .catch(() => {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Không thể kết nối máy chủ để kiểm tra PayOS.'
            });
        });
}
</script>
--}}
@endpush
