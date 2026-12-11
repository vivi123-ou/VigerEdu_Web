<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Pages\ManageAboutPage;
use App\Filament\Pages\ManageConsultLandingPage;
use App\Filament\Pages\ManageConsultProcessPage;
use App\Filament\Pages\ManageEducationLandingPage;
use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /** Trang có giao diện riêng => chuyển sang trang quản trị riêng của nó. */
    public const DEDICATED_ADMIN_PAGES = [
        've-chung-toi' => ManageAboutPage::class,
        'giao-duc-tai-duc' => ManageEducationLandingPage::class,
        'tu-van' => ManageConsultLandingPage::class,
        'tu-van/quy-trinh-tu-van' => ManageConsultProcessPage::class,
        'chuong-trinh-hoc' => \App\Filament\Pages\ManageStudyProgramsPage::class,
    ];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $admin = self::DEDICATED_ADMIN_PAGES[$this->getRecord()->slug] ?? null;

        if ($admin) {
            $this->redirect($admin::getUrl());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
