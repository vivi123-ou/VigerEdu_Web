<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\RequireTwoFactorSession;
use App\Models\AccountLog;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class OwnerTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    private function owner(bool $with2fa = false): User
    {
        return User::factory()->create([
            'role' => 'ADMIN', 'active' => true, 'is_owner' => true, 'username' => 'chuweb',
            'password' => 'MatKhau12345',
            'app_authentication_secret' => $with2fa ? self::SECRET : null,
        ]);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => false, 'username' => 'nhansu', 'password' => 'MatKhau12345']);
    }

    public function test_owner_without_2fa_is_sent_to_setup_page(): void
    {
        $this->actingAs($this->owner())
            ->withSession([RequireTwoFactorSession::SESSION_KEY => 1])
            ->get('/admin')
            ->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());

        $this->get(Filament::getSetUpRequiredMultiFactorAuthenticationUrl())->assertOk();
    }

    public function test_staff_is_not_forced_to_use_2fa(): void
    {
        $this->actingAs($this->staff())->get('/admin')->assertOk();
    }

    public function test_staff_cannot_open_account_admin_even_by_url(): void
    {
        $this->actingAs($this->staff());

        $this->get(UserResource::getUrl('index'))->assertForbidden();
        $this->get(UserResource::getUrl('create'))->assertForbidden();
        $this->get(UserResource::getUrl('edit', ['record' => User::where('is_owner', false)->first()]))->assertForbidden();
        $this->get('/admin/nhat-ky-tai-khoan')->assertForbidden();
    }

    public function test_owner_login_requires_authenticator_code(): void
    {
        $owner = $this->owner(with2fa: true);

        // Bước 1: đúng mật khẩu => chưa đăng nhập, phải nhập mã
        $page = Livewire::test(Login::class)
            ->fillForm(['username' => 'chuweb', 'password' => 'MatKhau12345'])
            ->call('authenticate');
        $this->assertGuest();

        // Mã sai => vẫn chưa đăng nhập
        $page->set('data.multiFactor.app.code', '000000')->call('authenticate');
        $this->assertGuest();

        // Mã đúng từ ứng dụng => đăng nhập, phiên được đánh dấu
        $code = (new Google2FA)->getCurrentOtp(self::SECRET);
        $page->set('data.multiFactor.app.code', $code)->call('authenticate');
        $this->assertAuthenticatedAs($owner);
        $this->assertSame($owner->id, session(RequireTwoFactorSession::SESSION_KEY));
    }

    public function test_owner_with_2fa_cannot_bypass_via_other_login_pages(): void
    {
        $this->owner(with2fa: true);

        // /login của website chỉ chuyển sang /admin/login (không còn form đăng nhập riêng)
        $this->get('/login')->assertRedirect('/admin/login');
        $this->post('/login', ['username' => 'chuweb', 'password' => 'MatKhau12345'])->assertRedirect('/admin/login');
        $this->assertGuest();

        // Phiên đến từ trang đăng nhập khác (vd. CRM), chưa qua bước 2FA => bị đăng xuất khỏi /admin
        $this->actingAs(User::where('username', 'chuweb')->first())
            ->get('/admin')
            ->assertRedirect(Filament::getLoginUrl());
        $this->assertGuest();
    }

    public function test_owner_with_2fa_and_verified_session_can_use_admin(): void
    {
        $owner = $this->owner(with2fa: true);

        $this->actingAs($owner)
            ->withSession([RequireTwoFactorSession::SESSION_KEY => $owner->id])
            ->get(UserResource::getUrl('index'))
            ->assertOk();
    }

    public function test_secret_is_encrypted_and_enable_is_logged(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $owner->saveAppAuthenticationSecret(self::SECRET);

        $raw = \DB::table('users')->where('id', $owner->id)->value('app_authentication_secret');
        $this->assertNotSame(self::SECRET, $raw);
        $this->assertSame(self::SECRET, $owner->fresh()->getAppAuthenticationSecret());
        $this->assertTrue(AccountLog::where('action', 'two_factor_enabled')->exists());
        $this->assertStringNotContainsString(self::SECRET, AccountLog::all()->toJson());
    }

    public function test_emergency_command_removes_2fa(): void
    {
        $owner = $this->owner(with2fa: true);

        $this->artisan('admin:reset-2fa', ['username' => 'chuweb'])->assertSuccessful();

        $this->assertFalse($owner->fresh()->hasTwoFactorEnabled());
        $this->assertTrue(AccountLog::where('action', 'two_factor_reset')->exists());
    }
}
