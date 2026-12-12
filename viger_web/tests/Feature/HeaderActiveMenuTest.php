<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderActiveMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_of_child_category_highlights_its_main_menu_item(): void
    {
        $parent = Category::create([
            'name' => ['vi' => 'Chương trình học', 'en' => 'Study programs'],
            'slug' => 'chuong-trinh-hoc',
            'menu_group' => 'main',
            'url' => '/chuong-trinh-hoc',
            'is_in_menu' => true,
        ]);
        $child = Category::create([
            'name' => ['vi' => 'Học nghề', 'en' => 'Vocational'],
            'slug' => 'hoc-nghe',
            'menu_group' => 'main',
            'parent_id' => $parent->id,
            'is_in_menu' => true,
        ]);
        Post::create([
            'title' => ['vi' => 'Bài học nghề'],
            'slug' => 'bai-hoc-nghe',
            'content' => ['vi' => '<p>Nội dung</p>'],
            'status' => PostStatus::Published,
            'category_id' => $child->id,
        ]);

        $html = $this->get('/bai-viet/bai-hoc-nghe')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#href="[^"]*/chuong-trinh-hoc"\s+class="nav-active"#', $html);
        $this->assertSame(1, substr_count($html, 'class="nav-active"'));
    }

    public function test_home_page_has_no_highlighted_menu_item(): void
    {
        $this->get('/')->assertOk()->assertDontSee('class="nav-active"', false);
    }
}
