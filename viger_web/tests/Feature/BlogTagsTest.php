<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_static_page_category_is_hidden_from_blog_tags(): void
    {
        $programs = Category::create(['name' => ['vi' => 'Chương trình học'], 'slug' => 'chuong-trinh-hoc', 'menu_group' => 'main']);
        Category::create(['name' => ['vi' => 'Study programs EN'], 'slug' => 'study-programs-en', 'translation_of_id' => $programs->id]);
        Category::create(['name' => ['vi' => 'Học nghề'], 'slug' => 'hoc-nghe', 'menu_group' => 'main', 'parent_id' => $programs->id]);
        Category::create(['name' => ['vi' => 'Cuộc sống ở Đức'], 'slug' => 'cuoc-song-o-duc', 'menu_group' => 'blog']);

        $this->get('/blog')->assertOk()
            ->assertDontSee('category='.$programs->id.'"', false)
            ->assertDontSee('Study programs EN')
            ->assertSee('Học nghề')
            ->assertSee('Cuộc sống ở Đức');
    }
}
