<?php

/*
|--------------------------------------------------------------------------
| Proxy tin cậy (Cloudflare)
|--------------------------------------------------------------------------
|
| Chỉ request đến từ các địa chỉ dưới đây mới được đọc header
| X-Forwarded-For / X-Forwarded-Proto (IP thật của khách, HTTPS).
| Request từ nơi khác (đánh thẳng vào IP máy chủ) bị bỏ qua header này,
| nên không giả được IP để lách giới hạn tần suất.
|
| - 127.0.0.1, ::1: cloudflared (Cloudflare Tunnel) chạy trên cùng máy chủ.
| - Các dải còn lại: IP của Cloudflare, nguồn https://www.cloudflare.com/ips/
|   (cập nhật khi Cloudflare công bố dải mới).
|
| Ghi đè bằng TRUSTED_PROXIES trong .env (các dải cách nhau bởi dấu phẩy).
|
*/

$cloudflare = [
    '127.0.0.1',
    '::1',
    // IPv4
    '173.245.48.0/20',
    '103.21.244.0/22',
    '103.22.200.0/22',
    '103.31.4.0/22',
    '141.101.64.0/18',
    '108.162.192.0/18',
    '190.93.240.0/20',
    '188.114.96.0/20',
    '197.234.240.0/22',
    '198.41.128.0/17',
    '162.158.0.0/15',
    '104.16.0.0/13',
    '104.24.0.0/14',
    '172.64.0.0/13',
    '131.0.72.0/22',
    // IPv6
    '2400:cb00::/32',
    '2606:4700::/32',
    '2803:f800::/32',
    '2405:b500::/32',
    '2405:8100::/32',
    '2a06:98c0::/29',
    '2c0f:f248::/32',
];

$fromEnv = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));

return [
    'proxies' => $fromEnv ?: $cloudflare,
];
