<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OwnerResetCodeMail;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Làm gì:   Tài khoản chính (users.is_owner) tự lấy lại mật khẩu: nhập email hoặc số điện thoại
 *           đã đăng ký, nhận mã 6 số qua email / SMS, nhập mã và đặt mật khẩu mới.
 * Ai gọi:   link "Quên mật khẩu?" ở /admin/login và /login.
 * Dữ liệu:  mã băm trong cache (owner_reset:{id}), sai quá 5 lần thì mã bị huỷ.
 *           Nhân sự khác quên mật khẩu thì nhờ tài khoản chính đặt lại trong Tài khoản quản trị.
 */
class OwnerPasswordResetController extends Controller
{
    // Cùng cơ chế mã xác nhận của Holland (OtpService)
    private const MAX_ATTEMPTS = 5;      // sai quá số lần này => khoá

    private const LOCK_MINUTES = 30;     // thời gian khoá

    private const RESEND_SECONDS = 60;   // chờ trước khi gửi lại mã

    private const MAX_PER_HOUR = 5;      // số mã tối đa mỗi giờ (chống gửi thư rác)

    /** Đang khoá đến lúc nào (null = không khoá). */
    private function locked(User $owner): ?\Illuminate\Support\Carbon
    {
        $ts = Cache::get($this->cacheKey($owner).':lock');

        return $ts && $ts > now()->timestamp ? \Illuminate\Support\Carbon::createFromTimestamp($ts) : null;
    }

    private function tooSoon(User $owner): bool
    {
        return Cache::has($this->cacheKey($owner).':last');
    }

    private function hourlyLimitReached(User $owner): bool
    {
        return (int) Cache::get($this->cacheKey($owner).':hour', 0) >= self::MAX_PER_HOUR;
    }

    public function show()
    {
        return view('auth.owner-reset-request');
    }

    public function send(Request $request, SmsSender $sms)
    {
        $identifier = trim((string) $request->validate(['identifier' => ['required', 'string', 'max:255']])['identifier']);
        $isEmail = str_contains($identifier, '@');

        // Kênh gửi chưa cấu hình trên máy chủ => báo ngay (trước khi tìm tài khoản, để không lộ email/SĐT nào khớp).
        // Không bao giờ "gửi" mã vào log.
        if (! ($isEmail ? self::mailConfigured() : $sms->isConfigured())) {
            Log::warning('Khôi phục mật khẩu: chưa cấu hình kênh gửi '.($isEmail ? 'email' : 'SMS').' trên máy chủ.');

            return back()->withInput()->withErrors(['identifier' => 'Máy chủ chưa cấu hình gửi '.($isEmail ? 'email' : 'SMS').'. Vui lòng dùng cách còn lại (email / số điện thoại) hoặc liên hệ bộ phận kỹ thuật.']);
        }

        $owner = $this->findOwner($identifier, $isEmail);

        // Đang khoá / vừa gửi / quá số mã trong giờ => không gửi mã mới (giữ nguyên thông báo chung, không lộ tài khoản).
        // Phiên vẫn trỏ tới tài khoản để trang nhập mã báo đúng tình trạng khoá.
        if ($owner && ! $this->locked($owner) && ! $this->tooSoon($owner) && ! $this->hourlyLimitReached($owner)) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $minutes = (int) config('admin.reset_code_minutes');
            Cache::put($this->cacheKey($owner), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes($minutes));

            try {
                $isEmail
                    ? Mail::to($owner->email)->send(new OwnerResetCodeMail($code, $minutes))
                    : $sms->send($owner->phone, "Ma khoi phuc mat khau VIGER: {$code}. Hieu luc {$minutes} phut. Khong chia se ma nay.");
            } catch (\Throwable $e) {
                Cache::forget($this->cacheKey($owner));
                Log::error('Gửi mã khôi phục mật khẩu thất bại', ['error' => class_basename($e).': '.mb_substr($e->getMessage(), 0, 200)]);

                return back()->withInput()->withErrors(['identifier' => 'Không gửi được mã lúc này. Vui lòng thử lại sau hoặc dùng cách còn lại (email / số điện thoại).']);
            }

            // Đếm lượt gửi: chờ RESEND_SECONDS mới gửi lại, tối đa MAX_PER_HOUR mã mỗi giờ
            Cache::put($this->cacheKey($owner).':last', now()->timestamp, now()->addSeconds(self::RESEND_SECONDS));
            $hourKey = $this->cacheKey($owner).':hour';
            Cache::add($hourKey, 0, now()->addHour());
            Cache::increment($hourKey);

            $request->session()->put('owner_reset_user', $owner->id);
        } elseif ($owner) {
            $request->session()->put('owner_reset_user', $owner->id);
        } else {
            $request->session()->forget('owner_reset_user');
        }

        // Cùng một thông báo dù khớp hay không, để không lộ thông tin tài khoản.
        return redirect()->route('owner-reset.confirm')
            ->with('status', 'Nếu thông tin khớp với tài khoản chính, mã 6 số đã được gửi '.($isEmail ? 'tới email' : 'qua SMS').'. '
                .'Chưa nhận được thì xem mục Spam, hoặc chờ '.self::RESEND_SECONDS.' giây rồi gửi lại.');
    }

    public function confirmForm(Request $request)
    {
        return view('auth.owner-reset-confirm');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $owner = User::where('is_owner', true)->find($request->session()->get('owner_reset_user'));

        if ($owner && ($until = $this->locked($owner))) {
            return back()->withErrors(['code' => 'Nhập sai mã quá nhiều lần. Vui lòng thử lại sau '.max(1, (int) ceil(now()->diffInMinutes($until))).' phút.']);
        }

        $entry = $owner ? Cache::get($this->cacheKey($owner)) : null;

        if (! $entry) {
            return redirect()->route('owner-reset.request')->withErrors(['identifier' => 'Mã đã hết hạn hoặc chưa được gửi. Vui lòng gửi lại mã.']);
        }

        if (! Hash::check($data['code'], $entry['hash'])) {
            $entry['attempts']++;
            if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
                // Huỷ mã và khoá LOCK_MINUTES phút (gửi lại mã mới cũng không mở khoá sớm được)
                Cache::forget($this->cacheKey($owner));
                Cache::put($this->cacheKey($owner).':lock', now()->addMinutes(self::LOCK_MINUTES)->timestamp, now()->addMinutes(self::LOCK_MINUTES));

                return back()->withErrors(['code' => 'Nhập sai mã quá nhiều lần. Vui lòng thử lại sau '.self::LOCK_MINUTES.' phút.']);
            }
            Cache::put($this->cacheKey($owner), $entry, now()->addMinutes((int) config('admin.reset_code_minutes')));

            return back()->withErrors(['code' => 'Mã không đúng. Còn '.(self::MAX_ATTEMPTS - $entry['attempts']).' lần thử.']);
        }

        $owner->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Cache::forget($this->cacheKey($owner));
        $request->session()->forget('owner_reset_user');

        return redirect('/admin/login')->with('status', 'Đã đặt mật khẩu mới. Vui lòng đăng nhập.');
    }

    /** Email thật được cấu hình: mailer không phải "log" (ghi thư, kể cả mã, vào file log). */
    public static function mailConfigured(): bool
    {
        $mailer = (string) config('mail.default');

        return $mailer !== 'log' && config("mail.mailers.{$mailer}.transport") !== 'log';
    }

    private function findOwner(string $identifier, bool $isEmail): ?User
    {
        $owners = User::where('is_owner', true)->where('active', true)->get();

        return $isEmail
            ? $owners->first(fn (User $u) => $u->email && strcasecmp($u->email, $identifier) === 0)
            : $owners->first(fn (User $u) => $u->phone && self::normalizePhone($u->phone) === self::normalizePhone($identifier));
    }

    /** 0819 949 968, +84819949968, 84819949968 => 0819949968 */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '84') && strlen($digits) > 10 ? '0'.substr($digits, 2) : $digits;
    }

    private function cacheKey(User $owner): string
    {
        return 'owner_reset:'.$owner->id;
    }
}
