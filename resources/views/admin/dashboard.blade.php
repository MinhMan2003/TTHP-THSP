@extends('admin.layout')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: rgba(255,255,255,0.8);">
                                Tổng Khóa học
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-white">
                                {{ $stats['total_courses'] }}
                            </div>
                        </div>
                        <div class="text-white" style="font-size: 2rem; opacity: 0.3;">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: rgba(255,255,255,0.8);">
                                Tổng Học viên
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-white">
                                {{ $stats['total_users'] }}
                            </div>
                        </div>
                        <div class="text-white" style="font-size: 2rem; opacity: 0.3;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: rgba(0,0,0,0.7);">
                                Giảng viên
                            </div>
                            <div class="h4 mb-0 font-weight-bold" style="color: #000000;">
                                {{ $stats['total_instructors'] }}
                            </div>
                        </div>
                        <div style="font-size: 2rem; opacity: 0.4; color: #000000;">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: rgba(255,255,255,0.8);">
                                Doanh thu
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-white">
                                {{ number_format($stats['total_revenue'], 0, ',', '.') }} đ
                            </div>
                        </div>
                        <div class="text-white" style="font-size: 2rem; opacity: 0.3;">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Courses -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-book me-2"></i>Khóa học mới nhất</span>
                    <a href="{{ route('admin.courses.index') }}" class="btn btn-sm btn-primary">Xem tất cả</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tên khóa học</th>
                                    <th>Giảng viên</th>
                                    <th>Giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_courses as $course)
                                <tr>
                                    <td>{{ $course->title }}</td>
                                    <td>{{ $course->instructor->name ?? 'N/A' }}</td>
                                    <td>{{ number_format($course->price, 0, ',', '.') }} đ</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có khóa học nào</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-users me-2"></i>Người dùng mới</span>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-primary">Xem tất cả</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tên</th>
                                    <th>Email</th>
                                    <th>Vai trò</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_users as $user)
                                <tr>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @if($user->role == 'admin')
                                            <span class="badge" style="background: #f43f5e;">Admin</span>
                                        @elseif($user->role == 'instructor')
                                            <span class="badge" style="background: #f59e0b; color: white;">Giảng viên</span>
                                        @else
                                            <span class="badge" style="background: #10b981;">Học viên</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có người dùng nào</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-shopping-cart me-2"></i>Đơn hàng gần đây
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye me-1"></i>Xem tất cả
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent_orders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none">
                                            #{{ $order->order_code ?? $order->id }}
                                        </a>
                                    </td>
                                    <td>{{ $order->user->name ?? 'N/A' }}</td>
                                    <td>{{ number_format($order->total_amount, 0, ',', '.') }} đ</td>
                                    <td>
                                        @if(is_paid_order($order->status))
                                            <span class="badge" style="background: #10b981;">Đã thanh toán</span>
                                        @elseif($order->status == 'pending')
                                            <span class="badge" style="background: #f59e0b; color: white;">Chờ thanh toán</span>
                                        @elseif($order->status == 'cancelled')
                                            <span class="badge" style="background: #f43f5e;">Đã hủy</span>
                                        @else
                                            <span class="badge" style="background: #64748b; color: white;">{{ ucfirst($order->status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Chưa có đơn hàng nào</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
