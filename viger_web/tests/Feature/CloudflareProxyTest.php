<?php

namespace Tests\Feature;

use App\Support\SecureUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudflareProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/client-ip', fn (Request $request) => response()->json([
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]));
    }

    public function test_real_client_ip_is_read_when_request_comes_from_cloudflare(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '172.68.10.20'])
            ->withHeaders(['X-Forwarded-For' => '14.161.1.2', 'X-Forwarded-Proto' => 'https'])
            ->get('/_test/client-ip')
            ->assertJson(['ip' => '14.161.1.2', 'secure' => true]);
    }

    public function test_real_client_ip_is_read_when_request_comes_from_local_tunnel(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '14.161.1.2'])
            ->get('/_test/client-ip')
            ->assertJson(['ip' => '14.161.1.2']);
    }

    public function test_forwarded_headers_from_untrusted_source_are_ignored(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '45.12.34.56'])
            ->withHeaders(['X-Forwarded-For' => '1.2.3.4', 'X-Forwarded-Proto' => 'https'])
            ->get('/_test/client-ip')
            ->assertJson(['ip' => '45.12.34.56', 'secure' => false]);
    }

    public function test_http_urls_are_upgraded_when_https_is_forced(): void
    {
        config(['app.force_https' => true]);

        $this->assertSame('https://viger.edu.vn/storage/banners/a.jpg', SecureUrl::upgrade('http://viger.edu.vn/storage/banners/a.jpg'));
        $this->assertSame('https://cdn.example.com/a.jpg', SecureUrl::upgrade('https://cdn.example.com/a.jpg'));
        $this->assertSame('/storage/banners/a.jpg', SecureUrl::upgrade('/storage/banners/a.jpg'));
        $this->assertNull(SecureUrl::upgrade(null));
    }

    public function test_http_urls_are_kept_when_https_is_not_forced(): void
    {
        config(['app.force_https' => false]);

        $this->assertSame('http://localhost:8000/a.jpg', SecureUrl::upgrade('http://localhost:8000/a.jpg'));
    }
}
