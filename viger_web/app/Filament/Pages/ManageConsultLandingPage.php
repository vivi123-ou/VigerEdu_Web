<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Setting;
use App\Support\ConsultLandingPage;
use App\Support\LocalizedUrl;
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
 * Quản trị trang Tư vấn du học Đức (/tu-van).
 * Nội dung lưu trong bảng settings (App\Support\ConsultLandingPage); khối kêu gọi cuối trang dùng chung ở "Khối kêu gọi (CTA)".
 * Trang con Du học Đại học / Thạc sĩ / Quy trình tư vấn có trang quản trị riêng.
 */
class ManageConsultLandingPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Trang Tư vấn du học Đức';

    /** Không hiện ở sidebar: vào từ Trang tĩnh (EditPage::DEDICATED_ADMIN_PAGES). */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Quản trị giao diện trang Tư vấn du học Đức';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'trang-tu-van-du-hoc';

    protected static ?int $navigationSort = 10;

    /** Ảnh upload: điền giá trị thô (không điền ảnh mặc định vào FileUpload). */
    public const IMAGE_KEYS = ['consult_landing_hero_image', 'consult_landing_requirements_image'];

    private const DEFAULT_IMAGES = [
        'consult_landing_hero_image' => ConsultLandingPage::DEFAULT_HERO_IMAGE,
        'consult_landing_requirements_image' => ConsultLandingPage::DEFAULT_REQUIREMENTS_IMAGE,
    ];

    private const SECTION_LABELS = [
        'consult_landing_page_' => 'Tư vấn du học Đức › Tiêu đề tab',
        'consult_landing_hero_' => 'Tư vấn du học Đức › Banner',
        'consult_landing_steps' => 'Tư vấn du học Đức › Lộ trình',
        'consult_landing_requirements' => 'Tư vấn du học Đức › Điều kiện',
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Ngôn ngữ đang sửa (?lang=en): ngôn ngữ phụ chỉ sửa phần chữ, ảnh và biểu tượng dùng chung. */
    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = ConsultLandingPage::primaryLocale();
        }

        $data = ConsultLandingPage::all($this->editLocale);

        foreach (self::IMAGE_KEYS as $key) {
            $data[$key] = Setting::get($key);
        }

        $this->form->fill($data);
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== ConsultLandingPage::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Chỉ sửa được phần chữ; hình ảnh và biểu tượng dùng chung với bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
            : "Đang sửa bản {$language}. Trang Du học Đại học, Thạc sĩ và Quy trình tư vấn có mục quản trị riêng.";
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

    /** Trường dùng chung cho mọi ngôn ngữ (ảnh, biểu tượng): khóa khi sửa bản dịch. */
    private function shared(Field $field): Field
    {
        return $field->disabled(fn (): bool => $this->isTranslating());
    }

    private function imageUpload(string $key, string $label): FileUpload
    {
        return $this->shared(FileUpload::make($key))
            ->label($label)
            ->helperText(fn ($state) => (blank($state)
                ? 'Đang dùng ảnh mặc định. Tải ảnh lên để thay; xóa ảnh đã tải để quay về ảnh mặc định.'
                : 'Xóa ảnh để quay về ảnh mặc định.')
                .' JPG, PNG hoặc WebP, tối đa '.BannerForm::maxUploadLabel().'.')
            ->hintAction(
                Action::make("view_default_{$key}")
                    ->label('Xem ảnh mặc định')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(self::DEFAULT_IMAGES[$key], shouldOpenInNewTab: true)
            )
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(BannerForm::maxUploadKb())
            ->imageEditor()
            ->disk('public')
            ->directory('consult');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('consult_landing')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Banner đầu trang')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_landing_hero_pretitle')->label('Dòng chữ nhỏ phía trên')->maxLength(255),
                                        TextInput::make('consult_landing_hero_title')->label('Tiêu đề lớn')->maxLength(255),
                                        Textarea::make('consult_landing_hero_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                        $this->imageUpload('consult_landing_hero_image', 'Ảnh nền banner')->columnSpanFull(),
                                        TextInput::make('consult_landing_page_title')
                                            ->label('Tiêu đề tab trình duyệt')
                                            ->helperText('Chữ hiện trên tab trình duyệt và kết quả Google.')
                                            ->maxLength(255),
                                    ])->columns(2),
                            ]),

                        Tab::make('Lộ trình các bước')
                            ->icon(Heroicon::OutlinedListBullet)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_landing_steps_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('consult_landing_steps_description')->label('Mô tả')->rows(2),
                                    ])->columns(2),
                                Section::make('Các bước')
                                    ->description(fn (): ?string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch, số bước, thứ tự và biểu tượng theo bản Tiếng Việt.'
                                        : 'Số thứ tự bước tự đánh theo vị trí.')
                                    ->schema([
                                        Repeater::make('consult_landing_steps')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                                $this->shared(Select::make('icon'))
                                                    ->label('Biểu tượng')
                                                    ->options(ConsultLandingPage::iconOptions())
                                                    ->default('check')
                                                    ->required(fn (): bool => ! $this->isTranslating()),
                                                Textarea::make('body')->label('Nội dung')->rows(3)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->addActionLabel('Thêm bước')
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                                    ]),
                            ]),

                        Tab::make('Điều kiện')
                            ->icon(Heroicon::OutlinedCheckBadge)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_landing_requirements_heading')->label('Tiêu đề')->maxLength(255)->columnSpanFull(),
                                        $this->imageUpload('consult_landing_requirements_image', 'Ảnh bên trái')->columnSpanFull(),
                                        TextInput::make('consult_landing_requirements_image_alt')
                                            ->label('Mô tả ảnh (alt)')
                                            ->helperText('Cho người dùng trình đọc màn hình và Google.')
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                    ])->columns(2),
                                Section::make('Danh sách điều kiện')
                                    ->description(fn (): ?string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch, số mục và thứ tự theo bản Tiếng Việt.'
                                        : null)
                                    ->schema([
                                        Repeater::make('consult_landing_requirements')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                                Textarea::make('body')->label('Nội dung')->rows(3),
                                            ])
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->addActionLabel('Thêm điều kiện')
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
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
                        Action::make('save')
                            ->label('Lưu thay đổi')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('view')
                            ->label('Xem trang Tư vấn du học Đức')
                            ->color('gray')
                            ->url(fn (): string => url(LocalizedUrl::path('/tu-van', $this->editLocale)), shouldOpenInNewTab: true),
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

        foreach (array_keys(ConsultLandingPage::DEFAULTS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (in_array($key, ConsultLandingPage::JSON_KEYS, true)) {
                // Bỏ key UUID của Repeater; danh sách rỗng => null (dùng mặc định)
                $value = is_array($value) && count($value) ? array_values($value) : null;
            }

            Setting::set(
                $key,
                $value,
                'consult_landing',
                match (true) {
                    in_array($key, self::IMAGE_KEYS, true) => 'image',
                    in_array($key, ConsultLandingPage::JSON_KEYS, true) => 'json',
                    default => 'text',
                },
                $this->labelFor($key),
            );
        }

        Notification::make()->success()->title('Đã lưu nội dung trang Tư vấn du học Đức.')->send();
    }

    /**
     * Lưu bản dịch: setting "{key}_{locale}"; danh sách chỉ lưu các trường cần dịch của mỗi mục.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveTranslation(array $data): void
    {
        foreach (array_keys(ConsultLandingPage::TRANSLATIONS[$this->editLocale] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $isList = in_array($key, ConsultLandingPage::JSON_KEYS, true);

            if ($isList) {
                $fields = ConsultLandingPage::TRANSLATABLE_ITEM_FIELDS[$key] ?? [];
                $value = is_array($value) && count($value)
                    ? array_map(fn ($item) => Arr::only((array) $item, $fields), array_values($value))
                    : null;
            }

            Setting::set(
                ConsultLandingPage::translationKey($key, $this->editLocale),
                $value,
                'consult_landing',
                $isList ? 'json' : 'text',
                $this->labelFor($key).' ['.strtoupper($this->editLocale).']',
            );
        }

        Notification::make()->success()->title('Đã lưu bản '.(TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? $this->editLocale).' của trang Tư vấn du học Đức.')->send();
    }

    private function labelFor(string $key): string
    {
        foreach (self::SECTION_LABELS as $prefix => $label) {
            if (str_starts_with($key, $prefix)) {
                return $label.' ('.$key.')';
            }
        }

        return $key;
    }
}
