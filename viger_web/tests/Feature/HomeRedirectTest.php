<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Filament\Pages\ManageHomeRedirect;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_normally_when_disabled(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_admin_enables_redirect_and_home_redirects(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');

        Livewire::test(ManageHomeRedirect::class)
            ->fillForm(['enabled' => true, 'url' => 'https://holland.viger.edu.vn'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertStatus(302)->assertRedirect('https://holland.viger.edu.vn');
        $this->get('/?xem-trang-chu=1')->assertOk();
        $this->get('/ve-chung-toi')->assertOk();
    }

    public function test_invalid_target_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');

        Livewire::test(ManageHomeRedirect::class)
            ->fillForm(['enabled' => true, 'url' => '/'])
            ->call('save')
            ->assertHasFormErrors(['url']);

        Setting::set('home_redirect_enabled', '1');
        Setting::set('home_redirect_url', 'javascript:alert(1)');
        $this->get('/')->assertOk();
    }

    public function test_post_detail_has_share_buttons(): void
    {
        $category = Category::create(['name' => 'Tin tức', 'slug' => 'tin-tuc']);
        Post::create(['title' => 'Bài chia sẻ', 'slug' => 'bai-chia-se', 'content' => '<p>x</p>', 'status' => PostStatus::Published, 'category_id' => $category->id]);

        $this->get('/bai-viet/bai-chia-se')->assertOk()
            ->assertSee('facebook.com/sharer/sharer.php?u='.urlencode(url('/bai-viet/bai-chia-se')), false)
            ->assertSee('sp.zalo.me/share_inline', false)
            ->assertSee('Sao chép link');
    }
}
