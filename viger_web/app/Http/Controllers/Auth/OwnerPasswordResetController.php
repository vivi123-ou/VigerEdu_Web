<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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
    private const MAX_ATTEMPTS = 5;

    public function show()
    {
        return view('auth.owner-reset-request');
    }

    public function send(Request $request, SmsSender $sms)
    {
        $identifier = trim((string) $request->validate(['identifier' => ['required', 'string', 'max:255']])['identifier']);
        $isEmail = str_contains($identifier, '@');
        $owner = $this->findOwner($identifier, $isEmail);

        if ($owner) {
            $code = (string) random_int(100000, 999999);
            $minutes = (int) config('admin.reset_code_minutes');
            Cache::put($this->cacheKey($owner), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes($minutes));
            $message = "Ma khoi phuc mat khau VIGER: {$code}. Hieu luc {$minutes} phut. Khong chia se ma nay.";

            try {
                $isEmail
                    ? Mail::raw($message, fn ($m) => $m->to($owner->email)->subject('Mã khôi phục mật khẩu VIGER'))
                    : $sms->send($owner->phone, $message);
            } catch (\Throwable $e) {
                Log::error('Gửi mã khôi phục mật khẩu thất bại', ['error' => $e->getMessage()]);

                return back()->withInput()->withErrors(['identifier' => 'Không gửi được mã lúc này. Vui lòng thử lại sau hoặc dùng cách còn lại (email / số điện thoại).']);
            }

            $request->session()->put('owner_reset_user', $owner->id);
        } else {
            $request->session()->forget('owner_reset_user');
        }

        // Cùng một thông báo dù khớp hay không, để không lộ thông tin tài khoản.
        return redirect()->route('owner-reset.confirm')
            ->with('status', 'Nếu thông tin khớp với tài khoản chính, mã 6 số đã được gửi '.($isEmail ? 'tới email' : 'qua SMS').'.');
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
        $entry = $owner ? Cache::get($this->cacheKey($owner)) : null;

        if (! $entry) {
            return redirect()->route('owner-reset.request')->withErrors(['identifier' => 'Mã đã hết hạn hoặc chưa được gửi. Vui lòng gửi lại mã.']);
        }

        if (! Hash::check($data['code'], $entry['hash'])) {
            $entry['attempts']++;
            if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($this->cacheKey($owner));

                return redirect()->route('owner-reset.request')->withErrors(['identifier' => 'Nhập sai mã quá nhiều lần. Vui lòng gửi lại mã mới.']);
            }
            Cache::put($this->cacheKey($owner), $entry, now()->addMinutes((int) config('admin.reset_code_minutes')));

            return back()->withErrors(['code' => 'Mã không đúng.']);
        }

        $owner->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Cache::forget($this->cacheKey($owner));
        $request->session()->forget('owner_reset_user');

        return redirect('/admin/login')->with('status', 'Đã đặt mật khẩu mới. Vui lòng đăng nhập.');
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
