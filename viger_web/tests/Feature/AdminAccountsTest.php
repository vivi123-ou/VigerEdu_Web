<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $this->owner = User::factory()->create([
            'username' => 'spn', 'email' => 'info@spn.com.vn', 'phone' => '0819949968',
            'role' => 'ADMIN', 'is_owner' => true, 'active' => true, 'password' => 'oldpassword',
        ]);
    }

    public function test_only_owner_sees_account_management(): void
    {
        $editor = User::factory()->create(['role' => 'ADMIN', 'active' => true]);

        $this->actingAs($editor)->get(UserResource::getUrl('index'))->assertForbidden();
        $this->flushSession();
        // Tài khoản chính phải bật 2FA và đăng nhập qua /admin/login (phiên đã xác minh)
        $this->owner->forceFill(['app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        $this->actingAs($this->owner)
            ->withSession([\App\Http\Middleware\RequireTwoFactorSession::SESSION_KEY => $this->owner->id])
            ->get(UserResource::getUrl('index'))->assertOk()->assertSee('Tài khoản quản trị');
    }

    public function test_owner_creates_editor_without_crm_permissions(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateUser::class)
            ->fillForm(['full_name' => 'Nhân viên A', 'username' => 'nva', 'password' => 'matkhau123', 'active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $editor = User::firstWhere('username', 'nva');
        $this->assertSame('ADMIN', $editor->role);
        $this->assertFalse($editor->isOwner());
        $this->assertFalse($editor->crmCan('leads.view'));
        $this->assertTrue(Hash::check('matkhau123', $editor->password));
    }

    public function test_owner_resets_editor_password_and_cannot_delete_self(): void
    {
        $editor = User::factory()->create(['role' => 'ADMIN', 'active' => true]);
        $this->actingAs($this->owner);

        Livewire::test(ListUsers::class)
            ->callTableAction('resetPassword', $editor, ['password' => 'moimoi123'])
            ->assertHasNoTableActionErrors();

        $this->assertTrue(Hash::check('moimoi123', $editor->fresh()->password));
        $this->assertFalse(UserResource::canDelete($this->owner));
        $this->assertTrue(UserResource::canDelete($editor));
    }

    public function test_owner_resets_password_with_email_code(): void
    {
        Mail::fake();

        $this->post('/quen-mat-khau', ['identifier' => 'INFO@spn.com.vn'])->assertRedirect(route('owner-reset.confirm'));

        $code = null;
        Mail::assertSent(\App\Mail\OwnerResetCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;
            $html = $mail->render();
            $this->assertStringContainsString($mail->code, $html);
            $this->assertStringContainsString('10 phút', $html);
            $this->assertStringContainsString($mail->code, $mail->envelope()->subject);

            return $mail->hasTo('info@spn.com.vn');
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->post('/quen-mat-khau/xac-nhan', ['code' => '000000', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('code');

        $this->post('/quen-mat-khau/xac-nhan', ['code' => $code, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('newpass123', $this->owner->fresh()->password));
    }

    public function test_owner_receives_code_by_phone_in_any_format(): void
    {
        $sms = $this->fakeSms();

        $this->post('/quen-mat-khau', ['identifier' => '+84 819 949 968'])->assertRedirect(route('owner-reset.confirm'));
        $this->assertCount(1, $sms->sent);
        $this->assertSame('0819949968', $sms->sent[0][0]);
        preg_match('/(\d{6})/', $sms->sent[0][1], $m);
        $code = $m[1];

        $this->post('/quen-mat-khau/xac-nhan', ['code' => $code, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('newpass123', $this->owner->fresh()->password));
    }

    public function test_unconfigured_sms_sends_nothing_and_never_logs_code(): void
    {
        config(['admin.sms.driver' => 'log']);
        $logged = [];
        Log::listen(function ($event) use (&$logged) {
            $logged[] = $event->message;
        });

        $this->from('/quen-mat-khau')->post('/quen-mat-khau', ['identifier' => '0819949968'])
            ->assertRedirect('/quen-mat-khau')
            ->assertSessionHasErrors('identifier');

        $this->assertNull(session('owner_reset_user'));
        foreach ($logged as $line) {
            $this->assertDoesNotMatchRegularExpression('/\d{6}/', $line);
        }
    }

    public function test_log_mailer_counts_as_unconfigured(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->from('/quen-mat-khau')->post('/quen-mat-khau', ['identifier' => $this->owner->email])
            ->assertSessionHasErrors('identifier');
        Mail::assertNothingSent();
    }

    private function fakeSms(): object
    {
        $fake = new class extends \App\Support\Sms\SmsSender
        {
            public array $sent = [];

            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };
        $this->app->instance(\App\Support\Sms\SmsSender::class, $fake);

        return $fake;
    }

    public function test_non_owner_gets_no_code(): void
    {
        User::factory()->create(['email' => 'staff@spn.com.vn', 'role' => 'ADMIN', 'active' => true]);
        Mail::fake();

        $this->post('/quen-mat-khau', ['identifier' => 'staff@spn.com.vn'])->assertRedirect(route('owner-reset.confirm'));
        $this->post('/quen-mat-khau/xac-nhan', ['code' => '123456', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('owner-reset.request'));
        Mail::assertNothingSent();
    }

    public function test_login_pages_link_to_forgot_password(): void
    {
        $this->get('/admin/login')->assertSee('Quên mật khẩu?');
        $this->get('/login')->assertRedirect('/admin/login');
    }

    public function test_resend_waits_60_seconds_and_hourly_limit(): void
    {
        Mail::fake();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class); // giới hạn theo IP kiểm tra riêng

        $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn']);
        $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn'])->assertRedirect(route('owner-reset.confirm'));
        Mail::assertSentCount(1); // bấm lại ngay: không gửi mã mới, thông báo vẫn như cũ

        for ($i = 0; $i < 6; $i++) {
            $this->travel(61)->seconds();
            $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn']);
        }
        Mail::assertSentCount(5); // tối đa 5 mã mỗi giờ
    }

    public function test_five_wrong_codes_lock_for_30_minutes_even_with_new_code(): void
    {
        Mail::fake();
        $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn']);

        $right = null;
        Mail::assertSent(\App\Mail\OwnerResetCodeMail::class, function ($mail) use (&$right) {
            $right = $mail->code;

            return true;
        });
        $wrong = $right === '111111' ? '222222' : '111111';
        $form = fn ($code) => ['code' => $code, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'];

        for ($i = 0; $i < 5; $i++) {
            $this->from('/quen-mat-khau/xac-nhan')->post('/quen-mat-khau/xac-nhan', $form($wrong))->assertSessionHasErrors('code');
        }

        // Đang khoá: mã đúng cũng không dùng được, gửi lại cũng không có mã mới
        $this->travel(2)->minutes();
        $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn']);
        Mail::assertSentCount(1);
        $this->from('/quen-mat-khau/xac-nhan')->post('/quen-mat-khau/xac-nhan', $form($right))->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('oldpassword', $this->owner->fresh()->password));

        // Hết 30 phút: gửi được mã mới
        $this->travel(31)->minutes();
        $this->post('/quen-mat-khau', ['identifier' => 'info@spn.com.vn']);
        Mail::assertSentCount(2);
    }
}
