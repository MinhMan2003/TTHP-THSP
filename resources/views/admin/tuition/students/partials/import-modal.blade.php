<div class="modal fade" id="importStudentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.tuition.students.import') }}" enctype="multipart/form-data" id="importStudentsForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import học sinh từ Excel hoặc CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-primary students-alert mb-3">
                        <div class="fw-semibold mb-2">Cách import đúng để không thiếu dữ liệu</div>
                        <ol class="mb-0 ps-3 small">
                            <li>Mỗi thông tin phải nằm ở <strong>một cột riêng</strong> trong Excel. Không được để cả chuỗi <code>student_code,fullname,...</code> dồn hết vào cột A.</li>
                            <li>Giữ nguyên dòng tiêu đề và tên cột. Không đổi tên cột, không xóa tiêu đề, không thêm cột lạ.</li>
                            <li><strong>Mã học sinh phải đúng mẫu của trường</strong>: <code>MN24A004</code>, <code>TH25B005</code>, <code>CS24A004</code>, <code>PT23A007</code>.</li>
                            <li>Cột bắt buộc là <code>student_code</code>, <code>fullname</code>, <code>school_level</code>, <code>grade</code>, <code>class_name</code>.</li>
                            <li>Nên điền đủ <code>dob/birthdate</code>, <code>academic_year/cohort</code>, <code>student_email/email</code>, <code>parent_name</code>, <code>parent_phone/parent_contact</code>, <code>parent_email</code>, <code>address</code>, <code>enrollment_status</code>, <code>tuition_policy</code>, <code>tuition_discount</code>, <code>portal_password</code>.</li>
                            <li>Hệ thống chấp nhận cả các tên cột tương đương như <code>dob</code>, <code>class</code>, <code>academic_year</code>, <code>student_email</code>, <code>parent_contact</code>.</li>
                            <li>Import xong sẽ lưu trực tiếp vào bảng <code>students</code> trong SQL. Mã học sinh mới sẽ thêm mới, mã đã có sẽ cập nhật lại hồ sơ.</li>
                        </ol>
                    </div>

                    <div class="students-import-hints">
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Giá trị cần nhập đúng</div>
                            <div class="small text-muted">
                                <code>school_level</code>: <code>mam_non</code>, <code>tieu_hoc</code>, <code>thcs</code>, <code>thpt</code><br>
                                <code>enrollment_status</code>: <code>studying</code>, <code>on_leave</code>, <code>graduated</code>, <code>dropped_out</code><br>
                                <code>tuition_policy</code>: <code>standard</code>, <code>discount</code>, <code>scholarship</code>, <code>exempt</code><br>
                                <code>dob/birthdate</code>: <code>YYYY-MM-DD</code>, <code>dd/mm/YYYY</code>, <code>dd-mm-YYYY</code> hoặc <code>ddmmyyyy</code><br>
                                <code>student_code</code>: phải theo mẫu <code>MN24A004</code>, <code>TH25B005</code>, <code>CS24A004</code>, <code>PT23A007</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Cột nên có để hồ sơ đầy đủ</div>
                            <div class="small text-muted">
                                <code>student_code</code>, <code>fullname</code>, <code>dob</code>, <code>gender</code>, <code>school_level</code>, <code>grade</code>, <code>class_name</code>, <code>academic_year</code>, <code>student_email</code>, <code>phone</code>, <code>parent_name</code>, <code>parent_phone</code>, <code>parent_email</code>, <code>address</code>, <code>enrollment_status</code>, <code>tuition_policy</code>, <code>tuition_discount</code>, <code>portal_password</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Ví dụ đúng để copy sang Excel</div>
                            <div class="students-import-example">
                                <div class="students-import-example__label">Hàng tiêu đề</div>
                                <code>student_code,fullname,dob,gender,school_level,grade,class_name,academic_year,student_email,phone,parent_name,parent_phone,parent_email,address,enrollment_status,tuition_policy,tuition_discount,portal_password</code>
                                <div class="students-import-example__label">Hàng dữ liệu mẫu</div>
                                <code>MN24A004,Bùi Minh Bảo,2020-01-11,male,mam_non,Chồi,Chồi A,2024-2025,bminhbao@example.com,0911000020,Bùi Văn Bảo,0831000020,phuhuynh@example.com,Ấp Vĩnh Hòa xã Hòa Thuận huyện Châu Thành tỉnh Trà Vinh,studying,standard,0,11012020</code>
                            </div>
                        </div>
                        <div class="students-import-hints__item">
                            <div class="students-import-hints__title">Lưu ý khi làm bằng Excel</div>
                            <div class="small text-muted">
                                Nếu mở file mà bạn thấy cả dòng <code>student_code,fullname,...</code> nằm trong <strong>một ô hoặc cột A</strong>, thì file đang sai định dạng. Hãy tách lại thành nhiều cột riêng trước khi import. Mỗi cột trong Excel phải tương ứng đúng một trường dữ liệu.
                            </div>
                        </div>
                    </div>

                    <label class="form-label">Chọn file CSV UTF-8 hoặc Excel (.xlsx), tối đa {{ $importMaxSizeLabel ?? '5 MB' }}</label>
                    <input type="file" name="import_file" class="form-control" accept=".csv,.txt,.xlsx" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary" data-busy-text="Đang import vào SQL">
                        <span class="students-btn-spinner spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                        <span class="students-btn-label">Import vào SQL</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
