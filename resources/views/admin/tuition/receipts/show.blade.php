@extends('admin.layout')

@section('title', 'Chi tiết biên lai')
@section('page-title', 'Chi tiết biên lai')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Chi tiết biên lai</h5>
        <div class="d-flex gap-2">
            <a href="{{ route('tuition.receipt', ['id' => $receipt->id, 'download' => 'pdf']) }}" class="btn btn-dark" target="_blank">
                <i class="fas fa-file-pdf me-1"></i> Xuất PDF
            </a>
            <a href="{{ route('admin.tuition.receipts.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Quay lại
            </a>
        </div>
    </div>
    <div class="card-body">
        @if($receipt->voided_at)
            <div class="alert alert-danger border mb-4">
                <div class="fw-semibold mb-1">Biên lai này đã hết hiệu lực.</div>
                <div class="small">
                    Void lúc {{ $receipt->voided_at->format('d/m/Y H:i') }}.
                    @if($receipt->void_reason)
                        Lý do: {{ $receipt->void_reason }}
                    @endif
                </div>
            </div>
        @endif

        <div class="alert alert-light border mb-4">
            <div class="fw-semibold text-dark mb-1">Xuất biên lai</div>
            <div class="text-muted small">Dùng nút <strong>Xuất PDF</strong> để tải phiếu thu đúng mẫu biên lai điện tử.</div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <h6 class="text-muted mb-3">Thông tin biên lai</h6>
                <table class="table table-borderless">
                    <tr>
                        <td width="40%"><strong>Số biên lai:</strong></td>
                        <td><strong>{{ $receipt->receipt_number }}</strong></td>
                    </tr>
                    <tr>
                        <td><strong>Số tiền:</strong></td>
                        <td class="text-success fw-bold">{{ number_format($receipt->amount, 0, ',', '.') }}đ</td>
                    </tr>
                    <tr>
                        <td><strong>Ngày thanh toán:</strong></td>
                        <td>{{ \Carbon\Carbon::parse($receipt->payment_date)->format('d/m/Y') }}</td>
                    </tr>
                    @if($receipt->voided_at)
                        <tr>
                            <td><strong>Hiệu lực:</strong></td>
                            <td class="text-danger fw-semibold">Đã void lúc {{ $receipt->voided_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endif
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="text-muted mb-3">Thông tin học sinh</h6>
                <table class="table table-borderless">
                    <tr>
                        <td width="40%"><strong>Học sinh:</strong></td>
                        <td>{{ $receipt->student_name }}</td>
                    </tr>
                    <tr>
                        <td><strong>Lớp:</strong></td>
                        <td>{{ $receipt->class_name }}</td>
                    </tr>
                    <tr>
                        <td><strong>Năm học:</strong></td>
                        <td>{{ $receipt->school_year }}</td>
                    </tr>
                    <tr>
                        <td><strong>Loại phí:</strong></td>
                        <td>{{ $receipt->fee_type_name }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
