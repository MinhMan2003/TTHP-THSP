<div class="modal fade" id="createStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.tuition.students.store') }}" id="createStudentForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Thêm học sinh</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Mã học sinh</label>
                            <input type="text" name="student_code" class="form-control" value="{{ old('student_code') }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Họ và tên</label>
                            <input type="text" name="fullname" class="form-control" value="{{ old('fullname') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ngày sinh</label>
                            <input type="text" name="birthdate" class="form-control" value="{{ old('birthdate') }}" placeholder="ddmmyyyy">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Giới tính</label>
                            <select name="gender" class="form-select">
                                <option value="">Chọn</option>
                                <option value="Nam" @selected(old('gender') === 'Nam')>Nam</option>
                                <option value="Nữ" @selected(old('gender') === 'Nữ')>Nữ</option>
                                <option value="Khác" @selected(old('gender') === 'Khác')>Khác</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Trạng thái đào tạo</label>
                            <select name="enrollment_status" class="form-select">
                                @foreach($enrollmentOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('enrollment_status', 'studying') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cấp học</label>
                            <select name="school_level" id="createSchoolLevelField" class="form-select">
                                <option value="">Chọn cấp học</option>
                                @foreach($schoolLevels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('school_level') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Khối</label>
                            <select name="grade" id="createGradeField" class="form-select" data-selected="{{ old('grade') }}">
                                <option value="{{ old('grade') }}">{{ old('grade') ?: 'Chọn khối' }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Lớp</label>
                            <input type="text" name="class_name" class="form-control" value="{{ old('class_name') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Niên khóa</label>
                            <input type="text" name="cohort" class="form-control" value="{{ old('cohort') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email học sinh</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SĐT học sinh</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Phụ huynh</label>
                            <input type="text" name="parent_name" class="form-control" value="{{ old('parent_name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">SĐT phụ huynh</label>
                            <input type="text" name="parent_phone" class="form-control" value="{{ old('parent_phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email phụ huynh</label>
                            <input type="email" name="parent_email" class="form-control" value="{{ old('parent_email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Mật khẩu cổng HS</label>
                            <input type="text" name="portal_password" class="form-control" value="{{ old('portal_password') }}" placeholder="Bỏ trống để dùng ngày sinh">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Địa chỉ</label>
                            <textarea name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Chính sách học phí</label>
                            <select name="tuition_policy" class="form-select">
                                <option value="standard" @selected(old('tuition_policy', 'standard') === 'standard')>Tiêu chuẩn</option>
                                <option value="discount" @selected(old('tuition_policy') === 'discount')>Miễn giảm</option>
                                <option value="scholarship" @selected(old('tuition_policy') === 'scholarship')>Học bổng</option>
                                <option value="exempt" @selected(old('tuition_policy') === 'exempt')>Miễn 100%</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Đối tượng miễn giảm</label>
                            <input type="text" name="tuition_exemption_category" class="form-control" value="{{ old('tuition_exemption_category') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Giảm %</label>
                            <input type="number" name="tuition_discount_percent" class="form-control" min="0" max="100" step="0.01" value="{{ old('tuition_discount_percent') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Giảm tiền</label>
                            <input type="number" name="tuition_discount_amount" class="form-control" min="0" step="1000" value="{{ old('tuition_discount_amount') }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Ghi chú chính sách</label>
                            <textarea name="tuition_policy_note" rows="2" class="form-control">{{ old('tuition_policy_note') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary" data-busy-text="Đang lưu học sinh">
                        <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <span class="students-btn-label">Lưu học sinh</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
