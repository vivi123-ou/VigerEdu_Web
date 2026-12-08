<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Models\Category;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Hai chuyên mục cùng nhóm trùng tên tiếng Anh (vd. "Du học Cao học" cũ và "Du học Thạc sĩ" mới cùng là "Master studies"). */
class CategoryEnglishSlugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_duplicate_english_slug_prefers_category_shown_in_menu(): void
    {
        Category::create(['name' => ['vi' => 'Cũ (ẩn)', 'en' => 'Scholarships'], 'slug' => 'hoc-bong-cu', 'menu_group' => 'tu-van', 'is_in_menu' => false]);
        $new = Category::create(['name' => ['vi' => 'Mới', 'en' => 'Scholarships'], 'slug' => 'hoc-bong-moi', 'menu_group' => 'tu-van', 'is_in_menu' => true]);

        $this->assertSame($new->id, Category::findByUrlSlug('tu-van', 'scholarships')?->id);
    }

    public function test_form_blocks_english_name_that_clashes_in_same_group(): void
    {
        Category::create(['name' => ['vi' => 'Học bổng', 'en' => 'Scholarships'], 'slug' => 'hoc-bong', 'menu_group' => 'tu-van', 'is_in_menu' => true]);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name.vi' => 'Học bổng mới', 'slug' => 'hoc-bong-moi', 'menu_group' => 'tu-van', 'name.en' => 'Scholarships'])
            ->call('create')
            ->assertHasFormErrors(['name.en']);

        // Nhóm khác thì không trùng đường dẫn => cho phép
        Livewire::test(CreateCategory::class)
            ->fillForm(['name.vi' => 'Học bổng blog', 'slug' => 'hoc-bong-blog', 'menu_group' => 'blog', 'name.en' => 'Scholarships'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_editing_category_keeps_its_own_english_name(): void
    {
        $category = Category::create(['name' => ['vi' => 'Học bổng', 'en' => 'Scholarships'], 'slug' => 'hoc-bong', 'menu_group' => 'tu-van', 'is_in_menu' => true]);

        Livewire::test(EditCategory::class, ['record' => $category->getKey()])
            ->fillForm(['name.vi' => 'Học bổng du học'])
            ->call('save')
            ->assertHasNoFormErrors();
    }
}
