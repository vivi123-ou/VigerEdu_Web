{{-- Email mã khôi phục mật khẩu tài khoản chính. Cùng bố cục email mã xác nhận của Holland. --}}
@php
    $brand = 'VIGER EDU';
    $red = '#C1121F';
    $hotline = \App\Support\ContactPage::get('contact_phone', 'vi');
    $email = \App\Support\ContactPage::get('contact_email', 'vi');
@endphp
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $brand }}</title></head>
<body style="margin:0;padding:0;background:#f5f3ee;font-family:Arial,Helvetica,sans-serif;color:#12263f">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f3ee;padding:28px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border:1px solid #e3e7ec;border-radius:8px">
            <tr><td style="padding:22px 28px;border-bottom:1px solid #e3e7ec;font:700 18px Georgia,serif;color:#12263f">{{ $brand }} · Quản trị website</td></tr>
            <tr><td style="padding:28px">
                <p style="margin:0 0 14px;font-size:16px">Mã khôi phục mật khẩu tài khoản quản trị của bạn là:</p>
                <p style="margin:0 0 18px;font:700 34px/1.2 'Courier New',monospace;letter-spacing:8px;color:{{ $red }}">{{ $code }}</p>
                <p style="margin:0 0 8px;font-size:14px;color:#46576b">Mã có hiệu lực trong {{ $minutes }} phút. Không chia sẻ mã này với bất kỳ ai, kể cả người tự nhận là nhân viên VIGER.</p>
                <p style="margin:0;font-size:14px;color:#46576b">Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này và đăng nhập kiểm tra Nhật ký tài khoản.</p>
            </td></tr>
            <tr><td style="padding:16px 28px;border-top:1px solid #e3e7ec;font-size:12.5px;color:#7b8a9a">
                {{ $hotline }}@if (filled($hotline) && filled($email)) · @endif{{ $email }}
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
