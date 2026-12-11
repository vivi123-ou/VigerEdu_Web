<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Setting;
use App\Support\LocalizedUrl;
use App\Support\StudyProgramsPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Quản trị trang tĩnh Chương trình học (/chuong-trinh-hoc, /study-programs).
 * Nội dung lưu trong bảng settings (xem App\Support\StudyProgramsPage).
 */
class ManageStudyProgramsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Trang Chương trình học';

    protected static ?string $title = 'Quản trị trang Chương trình học';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'trang-chuong-trinh-hoc';

    /** Không hiện ở menu bên: mở từ Nội dung Website › Trang tĩnh (bấm Sửa trang Chương trình học). */
    protected static bool $shouldRegisterNavigation = false;

    private const GROUP = 'study_programs';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = StudyProgramsPage::primaryLocale();
        }

        $data = StudyProgramsPage::all($this->editLocale);

        foreach (StudyProgramsPage::IMAGE_KEYS as $key) {
            $data[$key] = Setting::get($key);
        }

        $this->form->fill($data);
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== StudyProgramsPage::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Chỉ sửa phần chữ; ảnh, đường dẫn, biểu tượng và số mục theo bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
            : "Đang sửa bản {$language}.";
    }

    protected function getHeaderActions(): array
    {
        return collect(config('app.supported_locales'))
            ->map(fn (string $locale) => Action::make("edit_{$locale}")
                ->label('Sửa bản '.(TranslatableTabs::LOCALE_LABELS[$locale] ?? strtoupper($locale)))
                ->icon(Heroicon::OutlinedLanguage)
                ->color($locale === $this->editLocale ? 'primary' : 'gray')
                ->url(static::getUrl(['lang' => $locale])))
            ->all();
    }

    private function shared(Field $field): Field
    {
        return $field->disabled(fn (): bool => $this->isTranslating());
    }

    private function list(Repeater $repeater, string $addLabel): Repeater
    {
        return $repeater
            ->hiddenLabel()
            ->addable(fn (): bool => ! $this->isTranslating())
            ->deletable(fn (): bool => ! $this->isTranslating())
            ->reorderable(fn (): bool => ! $this->isTranslating())
            ->collapsible()
            ->collapsed()
            ->addActionLabel($addLabel)
            ->itemLabel(fn (array $state): ?string => $state['title'] ?? $state['label'] ?? null);
    }

    private function image(string $name, string $label): Field
    {
        return $this->shared(FileUpload::make($name))
            ->label($label)
            ->helperText('Để trống sẽ dùng ảnh mặc định. JPG, PNG hoặc WebP, tối đa '.BannerForm::maxUploadLabel().'.')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(BannerForm::maxUploadKb())
            ->disk('public')
            ->directory('study-programs')
            ->columnSpanFull();
    }

    private function url(string $name, string $label = 'Đường dẫn'): Field
    {
        return $this->shared(TextInput::make($name))
            ->label($label)
            ->maxLength(255)
            ->helperText('Trong site bắt đầu bằng / (vd: /lien-he, /blog?category=28) hoặc địa chỉ đầy đủ https://...');
    }

    private function iconSelect(): Field
    {
        return $this->shared(Select::make('icon'))->label('Biểu tượng')->options(StudyProgramsPage::iconOptions());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('study_programs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Banner đầu trang')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('sp_hero_eyebrow')->label('Dòng chữ nhỏ phía trên')->maxLength(255),
                                    TextInput::make('sp_hero_title')->label('Tiêu đề lớn')->maxLength(255),
                                    Textarea::make('sp_hero_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                    $this->image('sp_hero_image', 'Ảnh nền banner'),
                                ])->columns(2),
                            ]),

                        Tab::make('Năm hướng khám phá')
                            ->icon(Heroicon::OutlinedSquares2x2)
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('sp_explore_title')->label('Tiêu đề')->maxLength(255),
                                    Textarea::make('sp_explore_description')->label('Mô tả')->rows(2),
                                ])->columns(2),
                                Section::make('Các thẻ')->schema([
                                    $this->list(Repeater::make('sp_tiles'), 'Thêm thẻ')
                                        ->schema([
                                            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                            TextInput::make('subtitle')->label('Dòng phụ')->maxLength(255),
                                            Textarea::make('body')->label('Mô tả')->rows(2)->columnSpanFull(),
                                            TextInput::make('link_label')->label('Chữ trên liên kết')->maxLength(100),
                                            $this->url('link_url'),
                                            $this->iconSelect(),
                                            $this->shared(TextInput::make('image'))->label('Ảnh (đường dẫn)')->maxLength(255)
                                                ->helperText('Vd: /images/study-programs/tile-1.webp hoặc https://...'),
                                        ])->columns(2),
                                ]),
                            ]),

                        Tab::make('So sánh chương trình')
                            ->icon(Heroicon::OutlinedScale)
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('sp_compare_title')->label('Tiêu đề')->maxLength(255),
                                    TextInput::make('sp_compare_button')->label('Chữ trên nút')->maxLength(100),
                                    Textarea::make('sp_compare_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                    $this->url('sp_compare_url', 'Đường dẫn của nút'),
                                ])->columns(2),
                                Section::make('Các tiêu chí')->schema([
                                    $this->list(Repeater::make('sp_criteria'), 'Thêm tiêu chí')
                                        ->schema([TextInput::make('label')->label('Tiêu chí')->required()->maxLength(100)]),
                                ]),
                            ]),

                        Tab::make('Từ khám phá đến lựa chọn')
                            ->icon(Heroicon::OutlinedMap)
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('sp_journey_title')->label('Tiêu đề')->maxLength(255),
                                    Textarea::make('sp_journey_description')->label('Mô tả')->rows(2),
                                    $this->image('sp_journey_image', 'Ảnh bên trái'),
                                ])->columns(2),
                                Section::make('Các bước')->schema([
                                    $this->list(Repeater::make('sp_journey_steps'), 'Thêm bước')
                                        ->schema([
                                            TextInput::make('label')->label('Tên bước')->required()->maxLength(100),
                                            $this->iconSelect(),
                                        ])->columns(2),
                                ]),
                            ]),

                        Tab::make('Thấu hiểu bản thân')
                            ->icon(Heroicon::OutlinedUserCircle)
                            ->schema([
                                Section::make()->schema([
                                    TextInput::make('sp_consult_title')->label('Tiêu đề')->maxLength(255),
                                    TextInput::make('sp_consult_button')->label('Chữ trên nút cuối')->maxLength(150),
                                    Textarea::make('sp_consult_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                    $this->url('sp_consult_url', 'Đường dẫn của nút cuối'),
                                    $this->image('sp_consult_image', 'Ảnh bên phải'),
                                ])->columns(2),
                                Section::make('Các thẻ dịch vụ')->schema([
                                    $this->list(Repeater::make('sp_services'), 'Thêm thẻ')
                                        ->schema([
                                            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                            $this->iconSelect(),
                                            Textarea::make('body')->label('Mô tả')->rows(2)->columnSpanFull(),
                                            TextInput::make('link_label')->label('Chữ trên liên kết')->maxLength(100),
                                            $this->url('link_url'),
                                        ])->columns(2),
                                ]),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Lưu thay đổi')->submit('save')->keyBindings(['mod+s']),
                        Action::make('view')
                            ->label('Xem trang Chương trình học')
                            ->color('gray')
                            ->url(fn (): string => url(LocalizedUrl::path('/chuong-trinh-hoc', $this->editLocale)), shouldOpenInNewTab: true),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if ($this->isTranslating()) {
            $this->saveTranslation($data);

            return;
        }

        foreach (array_keys(StudyProgramsPage::DEFAULTS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $isList = in_array($key, StudyProgramsPage::JSON_KEYS, true);
            $value = $data[$key];

            if ($isList) {
                $value = is_array($value) && count($value) ? array_values($value) : null;
            }

            Setting::set($key, $value, self::GROUP, match (true) {
                in_array($key, StudyProgramsPage::IMAGE_KEYS, true) => 'image',
                $isList => 'json',
                default => 'text',
            }, 'Chương trình học ('.$key.')');
        }

        Notification::make()->success()->title('Đã lưu nội dung trang Chương trình học.')->send();
    }

    /** @param  array<string, mixed>  $data */
    private function saveTranslation(array $data): void
    {
        foreach (array_keys(StudyProgramsPage::TRANSLATIONS[$this->editLocale] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $isList = in_array($key, StudyProgramsPage::JSON_KEYS, true);

            if ($isList) {
                $fields = StudyProgramsPage::TRANSLATABLE_ITEM_FIELDS[$key] ?? [];
                $value = is_array($value) && count($value)
                    ? array_map(fn ($item) => Arr::only((array) $item, $fields), array_values($value))
                    : null;
            }

            Setting::set(
                StudyProgramsPage::translationKey($key, $this->editLocale),
                $value,
                self::GROUP,
                $isList ? 'json' : 'text',
                'Chương trình học ('.$key.') ['.strtoupper($this->editLocale).']',
            );
        }

        Notification::make()->success()->title('Đã lưu bản '.(TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? $this->editLocale).' của trang Chương trình học.')->send();
    }
}
