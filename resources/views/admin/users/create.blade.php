@extends('admin.layout')

@section('title', 'Thêm tài khoản nội bộ')
@section('page-title', 'Thêm tài khoản nội bộ')
@section('page-description', 'Tạo tài khoản đăng nhập cho admin hoặc kế toán với form gọn và dễ nhập trên mobile.')

@section('topbar-actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-primary btn-sm">
        <i class="fas fa-arrow-left me-2"></i>Quay lại danh sách
    </a>
@endsection

@section('content')
    <div class="admin-form-page">
        <div class="row">
            <div class="col-xl-7 col-lg-8 mx-auto">
                <div class="card admin-form-card">
                    <div class="card-header">
                        <span class="admin-section-kicker">Tài khoản mới</span>
                        <h2 class="admin-section-title mb-0"><i class="fas fa-plus me-2"></i>Thêm tài khoản nội bộ</h2>
                        <span class="admin-form-note">Ưu tiên tên đăng nhập ngắn, không dấu và có email khôi phục nếu tài khoản cần tự đặt lại mật khẩu.</span>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.users.store') }}" method="POST" class="d-grid gap-3">
                            @csrf

                            <div>
                                <label for="name" class="form-label">Họ tên <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="name"
                                       name="name"
                                       value="{{ old('name') }}"
                                       autocomplete="name"
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="form-label">Tài khoản đăng nhập <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('email') is-invalid @enderror"
                                       id="email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       placeholder="Ví dụ: admin hoặc ketoan"
                                       autocomplete="username"
                                       required>
                                <small class="text-muted">Chỉ dùng chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.</small>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div>
                                <label for="recovery_email" class="form-label">Email khôi phục</label>
                                <input type="email"
                                       class="form-control @error('recovery_email') is-invalid @enderror"
                                       id="recovery_email"
                                       name="recovery_email"
                                       value="{{ old('recovery_email') }}"
                                       placeholder="Ví dụ: admin@thsptravinh.local"
                                       autocomplete="email">
                                <small class="text-muted">Dùng để nhận liên kết đặt lại mật khẩu nội bộ.</small>
                                @error('recovery_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                                    <input type="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           id="password"
                                           name="password"
                                           autocomplete="new-password"
                                           required>
                                    <small class="text-muted">Tối thiểu 6 ký tự.</small>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                                    <input type="password"
                                           class="form-control"
                                           id="password_confirmation"
                                           name="password_confirmation"
                                           autocomplete="new-password"
                                           required>
                                </div>
                            </div>

                            <div>
                                <label for="role" class="form-label">Vai trò <span class="text-danger">*</span></label>
                                <select class="form-select @error('role') is-invalid @enderror"
                                        id="role"
                                        name="role"
                                        required>
                                    <option value="">-- Chọn vai trò --</option>
                                    @foreach(\App\Models\User::assignableRoles() as $value => $label)
                                        <option value="{{ $value }}" @selected(old('role') == $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="admin-form-actions pt-2">
                                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Quay lại
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Lưu tài khoản
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
