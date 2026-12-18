<?php

namespace Tests\Feature;

use App\Filament\Resources\AccountLogs\AccountLogResource;
use App\Filament\Resources\AccountLogs\Pages\ListAccountLogs;
use App\Filament\Resources\Users\UserResource;
use App\Models\AccountLog;
use App\Models\Page;
use App\Models\User;
use App\Support\SafeHtml;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => true, 'full_name' => 'Chủ web']);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => false, 'full_name' => 'Nhân sự A', 'username' => 'nhansu']);
    }

    // ---- Mục 1: lọc HTML ----

    public function test_sanitizer_strips_scripts_and_event_handlers_but_keeps_formatting(): void
    {
        $html = '<p style="text-align:center" class="x">Xin <strong>chào</strong></p>'
            .'<script>alert(1)</script><img src="/storage/a.jpg" alt="a" onerror="alert(2)">'
            .'<a href="javascript:alert(3)">x</a><a href="https://viger.edu.vn" target="_blank">ok</a>'
            .'<table><tr><td colspan="2">ô</td></tr></table><iframe src="https://evil.test"></iframe>';

        $clean = SafeHtml::clean($html);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringContainsString('<strong>chào</strong>', $clean);
        $this->assertStringContainsString('style="text-align:center"', $clean);
        $this->assertStringContainsString('src="/storage/a.jpg"', $clean);
        $this->assertStringContainsString('href="https://viger.edu.vn"', $clean);
        $this->assertStringContainsString('colspan="2"', $clean);
    }

    public function test_static_page_content_is_sanitized_on_render(): void
    {
        Page::create([
            'slug' => 'thu-xss',
            'title' => ['vi' => 'Thử'],
            'content' => ['vi' => '<p>Nội dung an toàn</p><script>document.cookie</script><img src="x" onerror="alert(1)">'],
            'is_active' => true,
        ]);

        $this->get('/trang/thu-xss')
            ->assertOk()
            ->assertSee('Nội dung an toàn')
            ->assertDontSee('document.cookie', false)
            ->assertDontSee('onerror', false);
    }

    // ---- Mục 4: nhật ký + vô hiệu phiên ----

    public function test_owner_actions_on_staff_are_logged_and_remember_token_rotated(): void
    {
        $owner = $this->owner();
        $staff = $this->staff();
        $staff->forceFill(['remember_token' => 'old-token'])->saveQuietly();

        $this->actingAs($owner);
        Filament::setCurrentPanel('admin');

        $staff->update(['password' => 'MatKhauMoi123']);
        $this->assertNotSame('old-token', $staff->fresh()->remember_token);

        $staff->refresh()->forceFill(['remember_token' => 'token-2'])->saveQuietly();
        $staff->update(['active' => false]);
        $this->assertNotSame('token-2', $staff->fresh()->remember_token);

        $staff->update(['phone' => '0900000000']);
        $staff->delete();

        $actions = AccountLog::orderBy('id')->pluck('action')->all();
        $this->assertSame(['created', 'created', 'password_changed', 'locked', 'updated', 'deleted'], $actions);

        $locked = AccountLog::where('action', 'locked')->first();
        $this->assertSame($owner->id, $locked->actor_id);
        $this->assertSame('Nhân sự A', $locked->target_name);
        $this->assertSame(['phone'], AccountLog::where('action', 'updated')->first()->details['fields']);
        $this->assertSame('Nhân sự A', AccountLog::where('action', 'deleted')->first()->target_name);
    }

    public function test_password_value_is_never_logged(): void
    {
        $this->actingAs($this->owner());
        $this->staff()->update(['password' => 'BiMat-KhongDuocLog-999']);

        $this->assertStringNotContainsString('BiMat-KhongDuocLog-999', AccountLog::all()->toJson());
    }

    public function test_login_success_and_failure_are_logged(): void
    {
        $this->staff()->forceFill(['password' => 'MatKhau12345'])->save();

        $this->get('/login')->assertRedirect('/admin/login');

        Livewire::test(\App\Filament\Pages\Auth\Login::class)
            ->fillForm(['username' => 'nhansu', 'password' => 'sai-mat-khau'])->call('authenticate');
        $this->assertGuest();
        Livewire::test(\App\Filament\Pages\Auth\Login::class)
            ->fillForm(['username' => 'nhansu', 'password' => 'MatKhau12345'])->call('authenticate');
        $this->assertAuthenticated();

        $failed = AccountLog::where('action', 'login_failed')->first();
        $this->assertNotNull($failed);
        $this->assertSame('nhansu', $failed->details['username']);
        $this->assertStringNotContainsString('sai-mat-khau', AccountLog::all()->toJson());
        $this->assertTrue(AccountLog::where('action', 'login')->exists());
    }

    public function test_only_owner_can_see_logs_and_logs_are_read_only(): void
    {
        $this->actingAs($this->staff());
        Filament::setCurrentPanel('admin');
        $this->assertFalse(AccountLogResource::canAccess());
        $this->assertFalse(UserResource::canAccess());

        $this->actingAs($owner = $this->owner());
        $this->assertTrue(AccountLogResource::canAccess());
        $this->assertFalse(AccountLogResource::canCreate());

        $log = AccountLog::first();
        $this->assertFalse(AccountLogResource::canEdit($log));
        $this->assertFalse(AccountLogResource::canDelete($log));

        Livewire::test(ListAccountLogs::class)->assertOk()->assertSee('Tạo tài khoản');
    }
}
