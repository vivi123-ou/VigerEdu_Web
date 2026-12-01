<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Support\LocalizedUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalizedUrlTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string}> */
    public static function pages(): array
    {
        return [
            'about' => ['/ve-chung-toi', '/about-us'],
            'education' => ['/giao-duc-tai-duc', '/study-in-germany'],
            'overview' => ['/giao-duc-tai-duc/tong-quan', '/study-in-germany/overview'],
            'consult process' => ['/tu-van/quy-trinh-tu-van', '/consulting/consulting-process'],
            'consult master' => ['/tu-van/du-hoc-thac-si', '/consulting/master-studies'],
            'programs' => ['/chuong-trinh-hoc', '/study-programs'],
            'contact' => ['/lien-he', '/contact'],
            'blog' => ['/blog', '/articles'],
        ];
    }

    #[DataProvider('pages')]
    public function test_each_page_has_an_english_url(string $vietnamesePath, string $englishPath): void
    {
        $this->assertSame(url($englishPath), LocalizedUrl::to($vietnamesePath, 'en'));
        $this->assertSame(url($vietnamesePath), LocalizedUrl::switchTo('vi', $englishPath));

        $this->get($englishPath)->assertOk()->assertSee('<html lang="en">', false);
        $this->get($vietnamesePath)->assertOk()->assertSee('<html lang="vi">', false);
    }

    public function test_home_switches_language_via_session(): void
    {
        $this->assertSame(route('switch.language', ['locale' => 'en']), LocalizedUrl::switchTo('en', '/'));

        $this->from(url('/'))->get('/lang/en')->assertRedirect(url('/'));
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('<html lang="en">', false);
        $this->withSession(['locale' => 'vi'])->get('/')->assertOk()->assertSee('<html lang="vi">', false);
    }

    public function test_url_decides_language_over_remembered_choice(): void
    {
        $this->withSession(['locale' => 'en'])->get('/ve-chung-toi')->assertSee('<html lang="vi">', false);
        $this->withSession(['locale' => 'vi'])->get('/about-us')
            ->assertSee('<html lang="en">', false)
            ->assertSessionHas('locale', 'en');
    }

    public function test_links_on_english_pages_use_english_urls(): void
    {
        $this->get('/about-us')
            ->assertSee('href="'.url('/contact').'"', false)
            ->assertSee('href="'.url('/study-programs').'"', false)
            ->assertDontSee('href="'.url('/lien-he').'"', false)
            // Nút chuyển ngôn ngữ => cùng trang bản tiếng Việt
            ->assertSee('class="lang-toggle"', false)
            ->assertSee('href="'.url('/ve-chung-toi').'"', false)
            ->assertSee('<link rel="alternate" hreflang="vi" href="'.url('/ve-chung-toi').'" />', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/about-us').'" />', false);
    }

    public function test_switch_keeps_query_string_and_leaves_external_links_alone(): void
    {
        $this->assertSame(url('/articles').'?q=visa&page=2', LocalizedUrl::switchTo('en', '/blog?q=visa&page=2'));
        $this->assertSame(url('/posts/my-post'), LocalizedUrl::to('/bai-viet/my-post', 'en'));
        $this->assertSame(url('/contact').'#dang-ky', LocalizedUrl::to('/lien-he#dang-ky', 'en'));
        $this->assertSame('https://facebook.com/x', LocalizedUrl::to('https://facebook.com/x', 'en'));
        $this->assertSame('tel:0123', LocalizedUrl::to('tel:0123', 'en'));
        // Link admin nhập sẵn slug tiếng Anh => giữ nguyên
        $this->assertSame(url('/contact'), LocalizedUrl::to('/contact', 'vi'));
    }

    public function test_old_language_link_redirects_to_matching_page(): void
    {
        $this->from(url('/giao-duc-tai-duc/tong-quan'))
            ->get('/lang/en')
            ->assertRedirect(url('/study-in-germany/overview'));

        $this->from(url('/contact'))
            ->get('/lang/vi')
            ->assertRedirect(url('/lien-he'));
    }

    public function test_post_switches_between_vietnamese_and_english_slugs(): void
    {
        $category = Category::create([
            'name' => ['vi' => 'Tin tức', 'en' => 'News'],
            'slug' => 'tin-tuc',
        ]);

        $post = Post::create([
            'title' => ['vi' => 'Du học Đức miễn học phí', 'en' => 'Tuition Free Study in Germany'],
            'content' => ['vi' => 'Nội dung tiếng Việt', 'en' => 'English content'],
            'slug' => 'du-hoc-duc-mien-hoc-phi',
            'slug_en' => 'tuition-free-study-in-germany',
            'status' => PostStatus::Published,
            'category_id' => $category->id,
        ]);

        $this->assertSame(url('/posts/tuition-free-study-in-germany'), LocalizedUrl::switchTo('en', '/bai-viet/du-hoc-duc-mien-hoc-phi'));
        $this->assertSame(url('/bai-viet/du-hoc-duc-mien-hoc-phi'), LocalizedUrl::switchTo('vi', '/posts/tuition-free-study-in-germany'));

        $this->get('/bai-viet/'.$post->slug)
            ->assertOk()
            ->assertSee('href="'.url('/posts/tuition-free-study-in-germany').'"', false);

        $this->get('/posts/'.$post->slug_en)
            ->assertOk()
            ->assertSee('href="'.url('/bai-viet/du-hoc-duc-mien-hoc-phi').'"', false);
    }
}
