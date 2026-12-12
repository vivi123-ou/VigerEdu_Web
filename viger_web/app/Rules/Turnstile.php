<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kiểm tra token Cloudflare Turnstile với máy chủ Cloudflare (siteverify).
 * Chỉ gắn widget ở giao diện thì bot vẫn POST thẳng được, nên bắt buộc kiểm tra ở đây.
 *
 * Cloudflare không trả lời được (lỗi mạng, 5xx) => cho qua và ghi log, để không mất lead
 * (form vẫn còn throttle theo IP chặn spam dồn dập).
 */
class Turnstile implements ValidationRule
{
    public const FIELD = 'cf-turnstile-response';

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(private ?string $ip = null) {}

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail(__('contact.validation.captcha_failed'));

            return;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => $this->ip,
            ]));
        } catch (Throwable $e) {
            Log::warning('Turnstile: không gọi được Cloudflare, cho qua', ['error' => $e->getMessage()]);

            return;
        }

        if ($response->serverError()) {
            Log::warning('Turnstile: Cloudflare lỗi, cho qua', ['status' => $response->status()]);

            return;
        }

        if ($response->json('success') !== true) {
            $fail(__('contact.validation.captcha_failed'));
        }
    }
}
