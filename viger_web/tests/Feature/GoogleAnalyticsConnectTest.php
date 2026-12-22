<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageGoogleAnalytics;
use App\Http\Middleware\RequireTwoFactorSession;
use App\Models\AccountLog;
use App\Models\User;
use App\Support\GoogleAnalytics;
use App\Support\GoogleAnalyticsConnection;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Kết nối Google Analytics bằng tài khoản Google (OAuth), không cần tài khoản dịch vụ. */
class GoogleAnalyticsConnectTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $store;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');

        $this->store = sys_get_temp_dir().'/ga-oauth-'.uniqid().'.json';
        config([
            'services.google_analytics.oauth_store' => $this->store,
            'services.google_analytics.oauth_client_id' => 'client-id.apps.googleusercontent.com',
            'services.google_analytics.oauth_client_secret' => 'client-secret',
            'services.google_analytics.property_id' => null,
            'services.google_analytics.credentials' => 'storage/app/private/khong-co-file.json',
        ]);

        $this->owner = User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => true, 'app_authentication_secret' => 'JBSWY3DPEHPK3PXP']);
        $this->actingAs($this->owner)->withSession([RequireTwoFactorSession::SESSION_KEY => $this->owner->id]);
    }

    protected function tearDown(): void
    {
        @unlink($this->store);
        parent::tearDown();
    }

    private function fakeGoogle(): void
    {
        $idToken = 'x.'.rtrim(strtr(base64_encode(json_encode(['email' => 'viger.edu.vn@gmail.com'])), '+/', '-_'), '=').'.y';

        Http::fake([
            'oauth2.googleapis.com/token' => function ($request) use ($idToken) {
                return $request['grant_type'] === 'authorization_code'
                    ? Http::response(['access_token' => 'at-1', 'refresh_token' => 'rt-secret', 'id_token' => $idToken])
                    : Http::response(['access_token' => 'at-2', 'expires_in' => 3600]);
            },
            'analyticsadmin.googleapis.com/*' => Http::response(['accountSummaries' => [[
                'displayName' => 'VIGER EDU',
                'propertySummaries' => [['property' => 'properties/412345678', 'displayName' => 'viger.edu.vn']],
            ]]]),
            'analyticsdata.googleapis.com/*' => Http::response(['rows' => [
                ['dimensionValues' => [['value' => 'now']], 'metricValues' => [['value' => '50'], ['value' => '60'], ['value' => '200'], ['value' => '30']]],
            ]]),
        ]);
    }

    public function test_only_owner_can_open_page_and_connect(): void
    {
        $staff = User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => false]);
        $this->actingAs($staff);

        $this->get(ManageGoogleAnalytics::getUrl())->assertForbidden();
        $this->get(route('admin.google-analytics.connect'))->assertForbidden();
        $this->get(route('admin.google-analytics.callback', ['code' => 'x', 'state' => 'y']))->assertForbidden();
    }

    public function test_full_connect_flow_then_dashboard_reads_data(): void
    {
        $this->fakeGoogle();

        $this->get(ManageGoogleAnalytics::getUrl())->assertOk()->assertSee('Chưa kết nối')->assertSee('Kết nối bằng tài khoản Google');

        // 1. Chuyển sang trang đồng ý của Google, có state chống giả mạo
        $redirect = $this->get(route('admin.google-analytics.connect'))->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $redirect);
        parse_str(parse_url($redirect, PHP_URL_QUERY), $query);
        $this->assertStringContainsString('analytics.readonly', $query['scope']);
        $this->assertSame('offline', $query['access_type']);
        $this->assertSame(route('admin.google-analytics.callback'), $query['redirect_uri']);

        // 2. State sai => từ chối
        $this->get(route('admin.google-analytics.callback', ['code' => 'abc', 'state' => 'sai']))->assertRedirect(ManageGoogleAnalytics::getUrl());
        $this->assertFalse(GoogleAnalyticsConnection::connected());

        // 3. Google trả mã về => lưu refresh token (mã hoá) + email
        $this->get(route('admin.google-analytics.connect'));
        $state = session('ga_oauth_state');
        $this->get(route('admin.google-analytics.callback', ['code' => 'abc', 'state' => $state]))->assertRedirect(ManageGoogleAnalytics::getUrl());

        $this->assertTrue(GoogleAnalyticsConnection::connected());
        $this->assertSame('viger.edu.vn@gmail.com', GoogleAnalyticsConnection::data()['email']);
        $this->assertStringNotContainsString('rt-secret', file_get_contents($this->store));
        $this->assertTrue(AccountLog::where('action', 'ga_connected')->exists());
        $this->assertFalse(GoogleAnalytics::configured()); // chưa chọn thuộc tính

        // 4. Chọn thuộc tính từ danh sách => Dashboard có số liệu
        Livewire::test(ManageGoogleAnalytics::class)
            ->assertSee('viger.edu.vn@gmail.com')
            ->set('data.property_id', '412345678')
            ->call('saveProperty')
            ->assertHasNoFormErrors();

        $this->assertSame('412345678', GoogleAnalytics::propertyId());
        $this->assertTrue(GoogleAnalytics::configured());
        $this->assertSame([50, 0], GoogleAnalytics::summary(28)['users']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'properties/412345678:runReport') && $r->hasHeader('Authorization', 'Bearer at-2'));
    }

    public function test_disconnect_removes_connection(): void
    {
        $this->fakeGoogle();
        GoogleAnalyticsConnection::save(['refresh_token' => 'rt', 'email' => 'a@gmail.com', 'property_id' => '1']);

        Livewire::test(ManageGoogleAnalytics::class)->callAction('disconnect');

        $this->assertFalse(GoogleAnalyticsConnection::connected());
        $this->assertFileDoesNotExist($this->store);
        $this->assertTrue(AccountLog::where('action', 'ga_disconnected')->exists());
    }

    public function test_page_explains_setup_when_no_oauth_client(): void
    {
        config(['services.google_analytics.oauth_client_id' => null, 'filesystems.disks.google.clientId' => null]);

        $this->get(ManageGoogleAnalytics::getUrl())
            ->assertOk()
            ->assertSee('Cần cấu hình trước khi kết nối')
            ->assertSee(route('admin.google-analytics.callback'));
    }

    public function test_connection_without_analytics_permission_is_rejected(): void
    {
        Http::fake(['oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'at-1', 'refresh_token' => 'rt-secret',
            'scope' => 'openid https://www.googleapis.com/auth/userinfo.email',
        ])]);
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true, 'is_owner' => true]));

        $this->get(route('admin.google-analytics.connect'));
        $this->get(route('admin.google-analytics.callback', ['code' => 'abc', 'state' => session('ga_oauth_state')]))
            ->assertRedirect(ManageGoogleAnalytics::getUrl());

        $this->assertFalse(GoogleAnalyticsConnection::connected());
    }
}
