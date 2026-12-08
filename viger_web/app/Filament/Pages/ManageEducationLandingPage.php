<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Setting;
use App\Support\EducationLandingPage;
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
 * Quản trị trang Giáo dục tại Đức (/giao-duc-tai-duc).
 * Nội dung lưu trong bảng settings (App\Support\EducationLandingPage); khối kêu gọi cuối trang dùng chung ở "Khối kêu gọi (CTA)".
 * Banner các trang con (Tổng quan, Hệ thống giáo dục...) sửa ở trang "Giáo dục tại Đức" (ManageEducationPages).
 */
class ManageEducationLandingPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeEuropeAfrica;

    protected static ?string $navigationLabel = 'Trang Giáo dục tại Đức';

    /** Không hiện ở sidebar: vào từ Trang tĩnh (EditPage::DEDICATED_ADMIN_PAGES). */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Quản trị giao diện trang Giáo dục tại Đức';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'trang-giao-duc-tai-duc';

    protected static ?int $navigationSort = 9;

    /** Ảnh upload: điền giá trị thô (không điền ảnh mặc định vào FileUpload). */
    public const IMAGE_KEYS = ['edu_landing_hero_image', 'edu_landing_overview_image'];

    private const DEFAULT_IMAGES = [
        'edu_landing_hero_image' => EducationLandingPage::DEFAULT_HERO_IMAGE,
        'edu_landing_overview_image' => EducationLandingPage::DEFAULT_OVERVIEW_IMAGE,
    ];

    private const SECTION_LABELS = [
        'edu_landing_page_' => 'Giáo dục tại Đức › Tiêu đề tab',
        'edu_landing_hero_' => 'Giáo dục tại Đức › Banner',
        'edu_landing_overview_' => 'Giáo dục tại Đức › Tổng quan',
        'edu_landing_features' => 'Giáo dục tại Đức › Ưu điểm',
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Ngôn ngữ đang sửa (?lang=en): ngôn ngữ phụ chỉ sửa phần chữ, ảnh và biểu tượng dùng chung. */
    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = EducationLandingPage::primaryLocale();
        }

        $data = EducationLandingPage::all($this->editLocale);

        foreach (self::IMAGE_KEYS as $key) {
            $data[$key] = Setting::get($key);
        }

        $this->form->fill($data);
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== EducationLandingPage::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Chỉ sửa được phần chữ; hình ảnh và biểu tượng dùng chung với bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
            : "Đang sửa bản {$language}. Banner của các trang con (Tổng quan, Hệ thống giáo dục...) sửa ở mục \"Giáo dục tại Đức\".";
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
            ->directory('education');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('education_landing')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Banner đầu trang')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('edu_landing_hero_pretitle')->label('Dòng chữ nhỏ phía trên')->maxLength(255),
                                        TextInput::make('edu_landing_hero_title')->label('Tiêu đề lớn')->maxLength(255),
                                        Textarea::make('edu_landing_hero_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                        $this->imageUpload('edu_landing_hero_image', 'Ảnh nền banner')->columnSpanFull(),
                                        TextInput::make('edu_landing_page_title')
                                            ->label('Tiêu đề tab trình duyệt')
                                            ->helperText('Chữ hiện trên tab trình duyệt và kết quả Google.')
                                            ->maxLength(255),
                                    ])->columns(2),
                            ]),

                        Tab::make('Tổng quan')
                            ->icon(Heroicon::OutlinedMap)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('edu_landing_overview_label')->label('Nhãn nhỏ')->maxLength(100),
                                        TextInput::make('edu_landing_overview_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('edu_landing_overview_description')
                                            ->label('Nội dung')
                                            ->rows(6)
                                            ->helperText('Cách một dòng trống để tách đoạn.')
                                            ->columnSpanFull(),
                                        $this->imageUpload('edu_landing_overview_image', 'Ảnh bên phải')->columnSpanFull(),
                                        TextInput::make('edu_landing_overview_image_alt')
                                            ->label('Mô tả ảnh (alt)')
                                            ->helperText('Cho người dùng trình đọc màn hình và Google.')
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        Tab::make('Ưu điểm nổi bật')
                            ->icon(Heroicon::OutlinedStar)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('edu_landing_features_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('edu_landing_features_description')->label('Mô tả')->rows(2),
                                    ])->columns(2),
                                Section::make('Các thẻ ưu điểm')
                                    ->description(fn (): ?string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch, số thẻ, thứ tự và biểu tượng theo bản Tiếng Việt.'
                                        : null)
                                    ->schema([
                                        Repeater::make('edu_landing_features')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                                $this->shared(Select::make('icon'))
                                                    ->label('Biểu tượng')
                                                    ->options(EducationLandingPage::iconOptions())
                                                    ->default('check')
                                                    ->required(fn (): bool => ! $this->isTranslating()),
                                                Textarea::make('body')->label('Nội dung')->rows(3)->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->addActionLabel('Thêm thẻ')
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
                            ->label('Xem trang Giáo dục tại Đức')
                            ->color('gray')
                            ->url(fn (): string => url(LocalizedUrl::path('/giao-duc-tai-duc', $this->editLocale)), shouldOpenInNewTab: true),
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

        foreach (array_keys(EducationLandingPage::DEFAULTS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (in_array($key, EducationLandingPage::JSON_KEYS, true)) {
                // Bỏ key UUID của Repeater; danh sách rỗng => null (dùng mặc định)
                $value = is_array($value) && count($value) ? array_values($value) : null;
            }

            Setting::set(
                $key,
                $value,
                'education_landing',
                match (true) {
                    in_array($key, self::IMAGE_KEYS, true) => 'image',
                    in_array($key, EducationLandingPage::JSON_KEYS, true) => 'json',
                    default => 'text',
                },
                $this->labelFor($key),
            );
        }

        Notification::make()->success()->title('Đã lưu nội dung trang Giáo dục tại Đức.')->send();
    }

    /**
     * Lưu bản dịch: setting "{key}_{locale}"; danh sách chỉ lưu các trường cần dịch của mỗi mục.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveTranslation(array $data): void
    {
        foreach (array_keys(EducationLandingPage::TRANSLATIONS[$this->editLocale] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $isList = in_array($key, EducationLandingPage::JSON_KEYS, true);

            if ($isList) {
                $fields = EducationLandingPage::TRANSLATABLE_ITEM_FIELDS[$key] ?? [];
                $value = is_array($value) && count($value)
                    ? array_map(fn ($item) => Arr::only((array) $item, $fields), array_values($value))
                    : null;
            }

            Setting::set(
                EducationLandingPage::translationKey($key, $this->editLocale),
                $value,
                'education_landing',
                $isList ? 'json' : 'text',
                $this->labelFor($key).' ['.strtoupper($this->editLocale).']',
            );
        }

        Notification::make()->success()->title('Đã lưu bản '.(TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? $this->editLocale).' của trang Giáo dục tại Đức.')->send();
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
