<?php

use App\Jobs\SendContactToCrm;
use App\Models\ContactMessage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Gửi lại sang CRM các form liên hệ chưa đồng bộ (CRM lỗi lâu, hết lượt thử của hàng đợi).
| Chạy tay: php artisan crm:resend-contacts — hoặc để scheduler chạy mỗi giờ.
*/
Artisan::command('crm:resend-contacts {--days=30 : Chỉ gửi lại form trong N ngày gần nhất}', function () {
    if (! config('services.crm.url') || ! config('services.crm.token')) {
        $this->warn('Chưa cấu hình CRM_API_URL / CRM_API_TOKEN — bỏ qua.');

        return;
    }

    $count = 0;
    ContactMessage::whereNull('crm_synced_at')
        ->whereNotNull('consent_text')
        ->where('created_at', '>=', now()->subDays((int) $this->option('days')))
        ->each(function ($message) use (&$count) {
            SendContactToCrm::dispatch($message);
            $count++;
        });

    $this->info("Đã đưa {$count} form liên hệ vào hàng đợi gửi CRM.");
})->purpose('Gửi lại sang CRM các form liên hệ chưa đồng bộ');

Schedule::command('crm:resend-contacts')->hourly()->withoutOverlapping();

/*
| Khẩn cấp: tài khoản mất điện thoại và cả mã khôi phục 2FA => gỡ xác thực hai lớp (chạy trên máy chủ).
| Lần đăng nhập sau, tài khoản chính sẽ phải thiết lập lại 2FA.
*/
Artisan::command('admin:reset-2fa {username}', function (string $username) {
    $user = \App\Models\User::where('username', $username)->first();

    if (! $user) {
        $this->error("Không tìm thấy tài khoản \"{$username}\".");

        return 1;
    }

    \App\Observers\UserAccountObserver::$quietTwoFactor = true;
    $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
    \App\Observers\UserAccountObserver::$quietTwoFactor = false;
    \App\Models\AccountLog::record('two_factor_reset', $user, ['via' => 'artisan']);
    $this->info("Đã gỡ xác thực hai lớp của {$user->displayName()}.");
})->purpose('Gỡ xác thực hai lớp của một tài khoản quản trị (khi mất điện thoại và mã khôi phục)');

/*
| Kiểm tra cấu hình gửi email / SMS trên máy chủ (dùng cho khôi phục mật khẩu tài khoản chính).
| Gửi một tin thử (không chứa mã) tới email / SĐT của tài khoản chính, hoặc tới --email / --phone.
*/
Artisan::command('admin:test-notify {--email=} {--phone=}', function (\App\Support\Sms\SmsSender $sms) {
    $owner = \App\Models\User::where('is_owner', true)->first();
    $email = $this->option('email') ?: $owner?->email;
    $phone = $this->option('phone') ?: $owner?->phone;
    $failed = false;

    $this->line('Email: mailer "'.config('mail.default').'", người gửi '.config('mail.from.address'));
    if (! \App\Http\Controllers\Auth\OwnerPasswordResetController::mailConfigured()) {
        $this->error('  Chưa cấu hình: MAIL_MAILER đang là "log" (thư chỉ ghi vào file log). Đặt MAIL_MAILER=smtp và MAIL_HOST/PORT/USERNAME/PASSWORD.');
        $failed = true;
    } elseif (! $email) {
        $this->warn('  Bỏ qua: tài khoản chính chưa có email (hoặc truyền --email=...).');
    } else {
        try {
            \Illuminate\Support\Facades\Mail::raw('Thư thử cấu hình gửi email của trang quản trị VIGER. Không cần trả lời.', fn ($m) => $m->to($email)->subject('Thử gửi email - VIGER Admin'));
            $this->info("  Đã gửi thư thử tới {$email}.");
        } catch (\Throwable $e) {
            $this->error('  Gửi thất bại: '.$e->getMessage());
            $failed = true;
        }
    }

    $this->line('SMS: driver "'.config('admin.sms.driver').'"');
    if (! $sms->isConfigured()) {
        $this->error('  Chưa cấu hình: đặt SMS_DRIVER=speedsms và SMS_API_TOKEN (SMS_SENDER nếu có brandname).');
        $failed = true;
    } elseif (! $phone) {
        $this->warn('  Bỏ qua: tài khoản chính chưa có số điện thoại (hoặc truyền --phone=...).');
    } else {
        try {
            $sms->send($phone, 'Tin thu cau hinh SMS trang quan tri VIGER.');
            $this->info("  Đã gửi SMS thử tới {$phone}.");
        } catch (\Throwable $e) {
            $this->error('  Gửi thất bại: '.$e->getMessage());
            $failed = true;
        }
    }

    return $failed ? 1 : 0;
})->purpose('Gửi email / SMS thử để kiểm tra cấu hình khôi phục mật khẩu');

/*
| Sao lưu database + ảnh tải lên mỗi đêm 02:00 (xem config/backup.php). Chạy tay: php artisan viger:backup
*/
Schedule::command('viger:backup')->dailyAt('02:00')->withoutOverlapping();
