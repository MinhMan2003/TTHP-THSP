<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Khôi phục mật khẩu cổng học sinh</title>
</head>
<body style="margin:0;padding:0;background:#f3f7fb;font-family:Arial,Helvetica,sans-serif;color:#16324f;">
    <div style="max-width:640px;margin:0 auto;padding:24px 16px;">
        <div style="background:#ffffff;border:1px solid #d6e4f0;border-radius:18px;overflow:hidden;">
            <div style="background:linear-gradient(135deg,#1f4f7a 0%,#2f7aa6 100%);padding:24px 28px;color:#ffffff;">
                <h1 style="margin:0 0 8px;font-size:24px;line-height:1.3;">Khôi phục mật khẩu cổng học sinh</h1>
                <p style="margin:0;font-size:14px;line-height:1.6;opacity:0.95;">Trường Thực Hành Sư Phạm</p>
            </div>

            <div style="padding:28px;">
                <p style="margin:0 0 16px;font-size:15px;line-height:1.7;">Xin chào,</p>
                <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                    Hệ thống nhận được yêu cầu đặt lại mật khẩu cổng tra cứu học phí cho học sinh
                    <strong>{{ $student->fullname }}</strong> (mã học sinh: <strong>{{ $student->student_code }}</strong>).
                </p>

                <div style="margin:0 0 18px;padding:16px 18px;background:#f7fbff;border:1px solid #d7e8f6;border-radius:14px;">
                    <p style="margin:0 0 8px;font-size:14px;line-height:1.7;"><strong>Email nhận khôi phục:</strong> {{ $recoveryEmail }}</p>
                    <p style="margin:0;font-size:14px;line-height:1.7;"><strong>Hiệu lực liên kết:</strong> {{ $expireMinutes }} phút kể từ lúc nhận email.</p>
                </div>

                <div style="margin:24px 0;text-align:center;">
                    <a href="{{ $resetUrl }}" style="display:inline-block;padding:14px 24px;border-radius:999px;background:#1f6fb2;color:#ffffff;text-decoration:none;font-weight:700;">
                        Đặt lại mật khẩu
                    </a>
                </div>

                <p style="margin:0 0 12px;font-size:14px;line-height:1.7;">
                    Nếu nút không mở được, bạn có thể sao chép liên kết sau vào trình duyệt:
                </p>
                <p style="margin:0 0 18px;font-size:13px;line-height:1.8;word-break:break-all;color:#2b587d;">
                    {{ $resetUrl }}
                </p>

                <p style="margin:0;font-size:14px;line-height:1.7;color:#5a7188;">
                    Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này. Mật khẩu hiện tại sẽ không thay đổi cho đến khi bạn xác nhận trên liên kết ở trên.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
