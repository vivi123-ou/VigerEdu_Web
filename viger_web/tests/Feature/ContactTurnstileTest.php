<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Form đặt lịch tư vấn (/lien-he) có Cloudflare Turnstile: token phải được kiểm tra ở backend,
 * nếu không bot vẫn POST thẳng được.
 */
class ContactTurnstileTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private array $form = ['name' => 'Phụ Huynh', 'email' => 'ph@example.com', 'phone' => '0901234567'];

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['services.turnstile.site_key' => 'site-key-test', 'services.turnstile.secret_key' => 'secret-test']);
    }

    public function test_form_shows_turnstile_widget_when_enabled(): void
    {
        $this->get('/lien-he')->assertOk()
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('data-sitekey="site-key-test"', false);
    }

    public function test_submission_without_token_is_rejected(): void
    {
        Http::fake();

        $this->post('/lien-he', $this->form)->assertSessionHasErrors('cf-turnstile-response');

        $this->assertSame(0, ContactMessage::count());
        Http::assertNothingSent();
    }

    public function test_submission_with_invalid_token_is_rejected(): void
    {
        Http::fake([self::VERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->post('/lien-he', $this->form + ['cf-turnstile-response' => 'gia-mao'])
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_submission_with_valid_token_is_saved_and_token_checked_with_secret(): void
    {
        Http::fake([self::VERIFY => Http::response(['success' => true])]);

        $this->withServerVariables(['REMOTE_ADDR' => '172.68.10.20'])
            ->withHeaders(['X-Forwarded-For' => '14.161.1.2'])
            ->post('/lien-he', $this->form + ['cf-turnstile-response' => 'token-that'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ContactMessage::count());
        Http::assertSent(fn (Request $r) => $r->url() === self::VERIFY
            && $r['secret'] === 'secret-test'
            && $r['response'] === 'token-that'
            && $r['remoteip'] === '14.161.1.2');
    }

    public function test_lead_is_not_lost_when_cloudflare_cannot_be_reached(): void
    {
        Http::fake([self::VERIFY => Http::response(null, 503)]);

        $this->post('/lien-he', $this->form + ['cf-turnstile-response' => 'token-that'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_turnstile_is_skipped_when_not_configured(): void
    {
        config(['services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
        Http::fake();

        $this->get('/lien-he')->assertOk()->assertDontSee('cf-turnstile', false);
        $this->post('/lien-he', $this->form)->assertSessionHasNoErrors();

        $this->assertSame(1, ContactMessage::count());
        Http::assertNothingSent();
    }
}
