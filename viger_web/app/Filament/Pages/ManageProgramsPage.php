<?php

namespace App\Filament\Pages;

use App\Support\ProgramsPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Trang "Chương trình học": banner đầu trang. */
class ManageProgramsPage extends ManageCategoryHeroPages
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Chương trình học';

    protected static ?string $title = 'Quản trị giao diện trang Chương trình học';

    protected static ?string $slug = 'chuong-trinh-hoc';

    protected static ?int $navigationSort = 30;

    protected static string $content = ProgramsPage::class;

    protected static string $menuName = 'Chương trình học';

    protected static string $menuUrl = '/chuong-trinh-hoc';
}
