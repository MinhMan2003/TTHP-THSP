# Ghi chú các bảng dữ liệu

Tài liệu này mô tả ngắn gọn chức năng của từng bảng đang còn trong cơ sở dữ liệu `coursemanagment`.

## Bảng nghiệp vụ chính

- `students`: Hồ sơ học sinh, thông tin lớp, phụ huynh, trạng thái học và chính sách học phí.
- `school_years`: Danh mục năm học để gắn cho các đợt thu và báo cáo.
- `fee_types`: Danh mục loại phí như học phí, phí cơ sở vật chất, phí bán trú.
- `fee_collections`: Các đợt thu cụ thể theo năm học, khối/lớp hoặc theo từng học sinh.
- `student_fees`: Các khoản phải thu thực tế phát sinh cho từng học sinh.
- `payments`: Giao dịch thanh toán của học sinh hoặc phụ huynh.
- `payment_receipts`: Biên lai được sinh ra từ các giao dịch thanh toán hoàn tất.
- `student_fee_adjustments`: Lịch sử điều chỉnh số tiền hoặc trạng thái khoản thu.
- `student_fee_credit_transfers`: Lịch sử chuyển số dư đã thu từ khoản này sang khoản khác.

## Bảng người dùng và bảo mật

- `users`: Tài khoản đăng nhập nội bộ, phụ huynh hoặc tài khoản liên kết với học sinh.
- `password_reset_tokens`: Token dùng cho chức năng quên mật khẩu và đặt lại mật khẩu.
- `notifications`: Thông báo trong hệ thống cho admin, kế toán, thu ngân.

## Bảng vận hành và kiểm soát

- `admin_audit_logs`: Nhật ký thao tác nhạy cảm của admin và kế toán.
- `cashier_shift_closures`: Lịch sử chốt ca thu ngân.
- `fee_notice_templates`: Mẫu nội dung email/phiếu nhắc nợ.
- `fee_notice_dispatches`: Lịch sử xếp hàng, gửi, thất bại hoặc gửi lại email nhắc nợ.
- `migrations`: Danh sách migration đã chạy để Laravel quản lý cấu trúc DB.

## Bảng hạ tầng kỹ thuật

- `jobs`: Hàng đợi job khi hệ thống dùng queue database.
- `failed_jobs`: Nhật ký job queue bị lỗi để theo dõi và dọn dẹp.

## Bảng đã loại bỏ

- `job_batches`: Đã xóa vì mã nguồn hiện tại không dùng queue batch.

## Ghi chú

- Một số bảng có thể đang có `0` dòng nhưng vẫn cần giữ vì chức năng vẫn tồn tại trong hệ thống, ví dụ:
  - `cashier_shift_closures`
  - `student_fee_adjustments`
  - `student_fee_credit_transfers`
  - `password_reset_tokens`
  - `jobs`
  - `failed_jobs`
- Không nên xóa thêm các bảng trên nếu chưa gỡ luôn chức năng liên quan trong code.
