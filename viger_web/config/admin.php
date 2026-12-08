<?php

return [
    /*
    | Tài khoản chính của website (chủ quản trị): khôi phục mật khẩu qua email hoặc số điện thoại này.
    */
    'owner_email' => env('ADMIN_OWNER_EMAIL', 'info@spn.com.vn'),
    'owner_phone' => env('ADMIN_OWNER_PHONE', '0819949968'),

    /*
    | Gửi mã khôi phục qua SMS. Driver:
    |  - log:    chỉ ghi vào storage/logs (mặc định, chưa có nhà mạng SMS)
    |  - speedsms: gửi qua SpeedSMS.vn (cần SMS_API_TOKEN)
    */
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'token' => env('SMS_API_TOKEN'),
        'sender' => env('SMS_SENDER'),
    ],

    /* Phút hiệu lực của mã khôi phục mật khẩu */
    'reset_code_minutes' => 10,
];
