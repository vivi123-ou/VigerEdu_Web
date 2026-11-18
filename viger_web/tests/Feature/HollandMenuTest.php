<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mục "Trắc nghiệm Holland" trên menu chính (migration 2026_12_08_000001): trỏ tới holland.viger.edu.vn,
 * dùng chung địa chỉ crm.holland_url với banner kêu gọi và CRM, có ?utm_source=viger.edu.vn (hợp đồng kết nối mục 4).
 */
class HollandMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_menu_has_holland_test_link_with_the_shared_holland_address(): void
    {
        $category = Category::where('slug', 'trac-nghiem-holland')->firstOrFail();
        $expected = rtrim((string) config('crm.holland_url'), '/').'/?utm_source=viger.edu.vn';

        $this->assertSame('main', $category->menu_group);
        $this->assertTrue($category->is_in_menu);
        $this->assertSame($expected, $category->menuUrl());

        $this->get('/')->assertOk()
            ->assertSee('Trắc nghiệm Holland')
            ->assertSee('href="'.e($expected).'"', false);
    }

    public function test_admin_can_hide_the_holland_menu_item(): void
    {
        Category::where('slug', 'trac-nghiem-holland')->update(['is_in_menu' => false]);

        $this->get('/')->assertOk()->assertDontSee('Trắc nghiệm Holland');
    }
}
