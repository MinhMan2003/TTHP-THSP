<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh sách học sinh</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
        }

        .report-title {
            font-size: 18px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .report-subtitle {
            text-align: center;
            color: #4b5563;
            margin-bottom: 18px;
        }

        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .meta td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
        }

        .meta-label {
            width: 160px;
            font-weight: 700;
            background: #f8fafc;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #334155;
            padding: 7px 8px;
            vertical-align: middle;
        }

        .report-table th {
            background: #dbeafe;
            font-weight: 700;
            text-align: center;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #6b7280;
        }
    </style>
</head>
<body>
    @php
        $enrollmentLabels = [
            'studying' => 'Đang học',
            'on_leave' => 'Bảo lưu',
            'graduated' => 'Đã tốt nghiệp',
            'dropped_out' => 'Nghỉ học',
        ];
    @endphp

    <div class="report-title">Danh sách học sinh</div>
    <div class="report-subtitle">Xuất trực tiếp từ bảng students</div>

    <table class="meta">
        <tr>
            <td class="meta-label">Thời gian xuất</td>
            <td>{{ $exportedAt->format('d/m/Y H:i') }}</td>
            <td class="meta-label">Tìm kiếm</td>
            <td>{{ $search ?: 'Không áp dụng' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Cấp học</td>
            <td>{{ $schoolLevel ? ($schoolLevels[$schoolLevel] ?? $schoolLevel) : 'Tất cả' }}</td>
            <td class="meta-label">Khối / Lớp</td>
            <td>{{ $grade ?: 'Tất cả' }} / {{ $class ?: 'Tất cả' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Trạng thái hoạt động</td>
            <td>{{ $status === '1' ? 'Đang hoạt động' : ($status === '0' ? 'Ngừng hoạt động' : 'Tất cả') }}</td>
            <td class="meta-label">Trạng thái đào tạo</td>
            <td>{{ $enrollmentStatus ? ($enrollmentLabels[$enrollmentStatus] ?? $enrollmentStatus) : 'Tất cả' }}</td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th>STT</th>
                <th>Mã HS</th>
                <th>Họ tên</th>
                <th>Ngày sinh</th>
                <th>Giới tính</th>
                <th>Cấp học</th>
                <th>Khối</th>
                <th>Lớp</th>
                <th>Niên khóa</th>
                <th>Email HS</th>
                <th>SĐT HS</th>
                <th>Phụ huynh</th>
                <th>SĐT PH</th>
                <th>Email PH</th>
                <th>Trạng thái</th>
                <th>Đào tạo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $student)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $student->student_code }}</td>
                    <td>{{ $student->fullname }}</td>
                    <td class="text-center">{{ $student->birthdate?->format('d/m/Y') ?: '' }}</td>
                    <td class="text-center">{{ $student->gender ?: '' }}</td>
                    <td class="text-center">{{ $student->school_level_label }}</td>
                    <td class="text-center">{{ $student->grade }}</td>
                    <td class="text-center">{{ $student->class_name }}</td>
                    <td class="text-center">{{ $student->cohort ?: '' }}</td>
                    <td>{{ $student->email ?: '' }}</td>
                    <td class="text-center">{{ $student->phone ?: '' }}</td>
                    <td>{{ $student->parent_name ?: '' }}</td>
                    <td class="text-center">{{ $student->parent_phone ?: '' }}</td>
                    <td>{{ $student->parent_email ?: '' }}</td>
                    <td class="text-center">{{ $student->status_label }}</td>
                    <td class="text-center">{{ $student->enrollment_status_label }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="16" class="text-center muted">Không có dữ liệu để xuất.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
