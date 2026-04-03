<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>M&atilde; x&aacute;c th&#7921;c &#273;&#7893;i m&#7853;t kh&#7849;u</title>
</head>
<body style="margin:0;padding:0;background:#f3f7fb;font-family:Arial,Helvetica,sans-serif;color:#16324f;">
    <div style="max-width:640px;margin:0 auto;padding:24px 16px;">
        <div style="background:#ffffff;border:1px solid #d6e4f0;border-radius:18px;overflow:hidden;">
            <div style="background:linear-gradient(135deg,#1f4f7a 0%,#2f7aa6 100%);padding:24px 28px;color:#ffffff;">
                <h1 style="margin:0 0 8px;font-size:24px;line-height:1.3;">M&atilde; x&aacute;c th&#7921;c &#273;&#7893;i m&#7853;t kh&#7849;u</h1>
                <p style="margin:0;font-size:14px;line-height:1.6;opacity:0.95;">{{ config('app.name', 'Truong THSP') }}</p>
            </div>

            <div style="padding:28px;">
                <p style="margin:0 0 16px;font-size:15px;line-height:1.7;">Xin ch&agrave;o {{ $userName }},</p>
                <p style="margin:0 0 18px;font-size:15px;line-height:1.7;">
                    H&#7879; th&#7889;ng v&#7915;a nh&#7853;n y&ecirc;u c&#7847;u &#273;&#7893;i m&#7853;t kh&#7849;u cho t&agrave;i kho&#7843;n n&#7897;i b&#7897;.
                    H&atilde;y nh&#7853;p m&atilde; b&ecirc;n d&#432;&#7899;i v&agrave;o trang h&#7891; s&#417; &#273;&#7875; ho&agrave;n t&#7845;t b&#432;&#7899;c x&aacute;c th&#7921;c.
                </p>

                <div style="margin:24px 0;padding:18px 22px;border-radius:16px;border:1px solid #d7e8f6;background:#f7fbff;text-align:center;">
                    <div style="font-size:13px;line-height:1.6;color:#5d7690;text-transform:uppercase;letter-spacing:.08em;font-weight:700;">Verification code</div>
                    <div style="margin-top:10px;font-size:34px;line-height:1.1;font-weight:800;letter-spacing:.18em;color:#17395a;">
                        {{ $verificationCode }}
                    </div>
                </div>

                <p style="margin:0 0 12px;font-size:14px;line-height:1.7;">
                    M&atilde; c&oacute; hi&#7879;u l&#7921;c trong <strong>{{ $expireMinutes }} ph&uacute;t</strong> v&agrave; ch&#7881; d&ugrave;ng cho m&#7897;t l&#7847;n &#273;&#7893;i m&#7853;t kh&#7849;u.
                </p>
                <p style="margin:0;font-size:14px;line-height:1.7;color:#5a7188;">
                    N&#7871;u b&#7841;n kh&ocirc;ng th&#7921;c hi&#7879;n y&ecirc;u c&#7847;u n&agrave;y, h&atilde;y &#273;&#7893;i m&#7853;t kh&#7849;u hi&#7879;n t&#7841;i ngay khi c&oacute; th&#7875; v&agrave; ki&#7875;m tra l&#7841;i email kh&ocirc;i ph&#7909;c.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
