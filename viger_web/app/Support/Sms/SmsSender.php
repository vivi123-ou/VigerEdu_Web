<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Gửi tin nhắn SMS theo config('admin.sms.driver'):
 *  - log:      chỉ ghi log (chưa ký hợp đồng nhà cung cấp SMS)
 *  - speedsms: SpeedSMS.vn, xác thực Basic bằng SMS_API_TOKEN
 */
class SmsSender
{
    public function send(string $phone, string $message): void
    {
        $config = config('admin.sms');

        match ($config['driver']) {
            'speedsms' => $this->sendViaSpeedSms($phone, $message, $config),
            default => Log::info('[SMS] '.$phone.': '.$message),
        };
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
            throw new RuntimeException('Gửi SMS thất bại: '.$response->body());
        }
    }
}
