<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu con của "Chương trình học" có đường dẫn theo slug, không phải /blog?category=ID. */
class CategoryChildUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_of_study_programs_uses_slug_url(): void
    {
        $parent = Category::create(['name' => ['vi' => 'Chương trình học'], 'slug' => 'chuong-trinh-hoc', 'menu_group' => 'main', 'is_in_menu' => true]);
        $child = Category::create(['name' => ['vi' => 'Đại học theo 16 bang', 'en' => 'Universities by federal state'], 'slug' => 'dai-hoc-theo-16-bang', 'menu_group' => 'main', 'parent_id' => $parent->id, 'is_in_menu' => true]);

        $this->assertStringEndsWith('/chuong-trinh-hoc/dai-hoc-theo-16-bang', $child->pageUrl());
        $this->get('/chuong-trinh-hoc/dai-hoc-theo-16-bang')->assertOk()->assertSee('Đại học theo 16 bang');
        $this->get('/study-programs/universities-by-federal-state')->assertOk();

        // Chuyên mục không phải con của Chương trình học => không mở qua đường dẫn này
        Category::create(['name' => ['vi' => 'Khác'], 'slug' => 'khac', 'menu_group' => 'main', 'is_in_menu' => true]);
        $this->get('/chuong-trinh-hoc/khac')->assertNotFound();
    }
}
