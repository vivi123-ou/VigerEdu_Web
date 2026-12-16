<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gửi tin nhắn SMS theo config('admin.sms.driver'):
 *  - speedsms: SpeedSMS.vn, xác thực Basic bằng SMS_API_TOKEN
 *  - log (mặc định): CHƯA cấu hình => không gửi, báo lỗi. Không bao giờ ghi nội dung tin
 *    (có thể chứa mã khôi phục mật khẩu) vào log.
 */
class SmsSender
{
    public function isConfigured(): bool
    {
        $config = config('admin.sms');

        return $config['driver'] === 'speedsms' && filled($config['token']);
    }

    public function send(string $phone, string $message): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Chưa cấu hình nhà cung cấp SMS (SMS_DRIVER=speedsms, SMS_API_TOKEN).');
        }

        $this->sendViaSpeedSms($phone, $message, config('admin.sms'));
    }

    private function sendViaSpeedSms(string $phone, string $message, array $config): void
    {
        $response = Http::withBasicAuth((string) $config['token'], 'x')
            ->timeout(15)
            ->post('https://api.speedsms.vn/index.php/sms/send', array_filter([
                'to' => [$phone],
                'content' => $message,
                'sms_type' => $config['sender'] ? 3 : 2,
                'sender' => $config['sender'],
            ]));

        if (! $response->successful() || $response->json('status') !== 'success') {
            // Chỉ ghi mã lỗi / thông báo của nhà cung cấp, không ghi nội dung tin
            throw new RuntimeException('Gửi SMS thất bại (HTTP '.$response->status().'): '.mb_substr((string) $response->json('message', 'không rõ lỗi'), 0, 200));
        }
    }
}
