<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Setting;
use App\Support\AboutPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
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
 * Quản trị trang Về chúng tôi (/ve-chung-toi, /en/about-us).
 * Nội dung lưu trong bảng settings (xem App\Support\AboutPage); khối kêu gọi cuối trang dùng chung ở "Khối kêu gọi (CTA)".
 */
class ManageAboutPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Trang Về chúng tôi';

    /** Không hiện ở sidebar: vào từ Trang tĩnh (EditPage::DEDICATED_ADMIN_PAGES). */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Quản trị giao diện trang Về chúng tôi';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'trang-ve-chung-toi';

    protected static ?int $navigationSort = 10;

    /** Ảnh upload: điền giá trị thô (không điền ảnh mặc định vào FileUpload). */
    public const IMAGE_KEYS = ['about_hero_image', 'about_intro_image', 'about_history_image'];

    /** Ảnh đang hiển thị khi chưa tải ảnh riêng. */
    private const DEFAULT_IMAGES = [
        'about_hero_image' => AboutPage::DEFAULT_HERO_IMAGE,
        'about_intro_image' => AboutPage::DEFAULT_INTRO_IMAGE,
        'about_history_image' => AboutPage::DEFAULT_HISTORY_IMAGE,
    ];

    private const SECTION_LABELS = [
        'about_hero_' => 'Về chúng tôi › Banner',
        'about_intro_' => 'Về chúng tôi › Giới thiệu',
        'about_values_' => 'Về chúng tôi › Giá trị',
        'about_history_' => 'Về chúng tôi › Hành trình',
        'about_team_' => 'Về chúng tôi › Đội ngũ chuyên gia',
        'about_cert_' => 'Về chúng tôi › Chứng nhận',
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Ngôn ngữ đang sửa (?lang=en): ngôn ngữ phụ chỉ sửa phần chữ, ảnh dùng chung. */
    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = AboutPage::primaryLocale();
        }

        $data = AboutPage::all($this->editLocale);

        foreach (self::IMAGE_KEYS as $key) {
            $data[$key] = Setting::get($key);
        }

        $this->form->fill($data);
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== AboutPage::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Chỉ sửa được phần chữ; hình ảnh dùng chung với bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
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

    /** Trường dùng chung cho mọi ngôn ngữ (ảnh): khóa khi sửa bản dịch. */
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
            ->directory('about');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('about')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Banner đầu trang')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('about_hero_pretitle')->label('Dòng chữ nhỏ phía trên')->maxLength(255),
                                        TextInput::make('about_hero_title')->label('Tiêu đề lớn')->maxLength(255),
                                        Textarea::make('about_hero_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                        $this->imageUpload('about_hero_image', 'Ảnh nền banner')->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        Tab::make('Giới thiệu lộ trình')
                            ->icon(Heroicon::OutlinedMap)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('about_intro_label')->label('Nhãn nhỏ')->maxLength(100),
                                        TextInput::make('about_intro_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('about_intro_highlight')
                                            ->label('Đoạn nổi bật (trong khung)')
                                            ->rows(3)
                                            ->helperText('Đặt chữ trong **hai dấu sao** để tô đậm màu nhấn.')
                                            ->columnSpanFull(),
                                        Textarea::make('about_intro_description')
                                            ->label('Mô tả')
                                            ->rows(5)
                                            ->helperText('Cách một dòng trống để tách đoạn.')
                                            ->columnSpanFull(),
                                        $this->imageUpload('about_intro_image', 'Ảnh bên trái')->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        Tab::make('Giá trị cốt lõi')
                            ->icon(Heroicon::OutlinedListBullet)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        Textarea::make('about_values_heading')
                                            ->label('Tiêu đề')
                                            ->rows(3)
                                            ->helperText('Xuống dòng sẽ được giữ nguyên khi hiển thị.'),
                                        Textarea::make('about_values_description')->label('Mô tả')->rows(3),
                                    ])->columns(2),
                                Section::make('Danh sách mục (accordion)')
                                    ->description(fn (): ?string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch, số mục và thứ tự theo bản Tiếng Việt.'
                                        : null)
                                    ->schema([
                                        Repeater::make('about_values_items')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                                Textarea::make('body')->label('Nội dung')->rows(3),
                                            ])
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->addActionLabel('Thêm mục')
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                                    ]),
                            ]),

                        Tab::make('Hành trình phát triển')
                            ->icon(Heroicon::OutlinedClock)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('about_history_label')->label('Nhãn nhỏ')->maxLength(100),
                                        TextInput::make('about_history_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('about_history_description')
                                            ->label('Mô tả')
                                            ->rows(6)
                                            ->helperText('Cách một dòng trống để tách đoạn.')
                                            ->columnSpanFull(),
                                        $this->imageUpload('about_history_image', 'Ảnh bên phải')->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        Tab::make('Chứng nhận đủ điều kiện')
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('about_cert_label')->label('Nhãn nhỏ')->maxLength(100),
                                        TextInput::make('about_cert_heading')->label('Tiêu đề')->maxLength(255),
                                    ])->columns(2),
                                Section::make('Danh sách giấy chứng nhận')
                                    ->description(fn (): string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch chỉ sửa được tên giấy; ảnh, số lượng và thứ tự theo bản Tiếng Việt.'
                                        : 'Chưa có giấy nào thì khối này không hiện trên trang. Kéo để đổi thứ tự; giấy đầu tiên hiện ở giữa.')
                                    ->schema([
                                        Repeater::make('about_cert_items')
                                            ->hiddenLabel()
                                            ->schema([
                                                $this->shared(FileUpload::make('image'))
                                                    ->label('Ảnh giấy chứng nhận')
                                                    ->helperText('Ảnh chụp/scan khổ dọc (A4) hiện đẹp nhất. JPG, PNG hoặc WebP, tối đa '.BannerForm::maxUploadLabel().'.')
                                                    ->required()
                                                    ->image()
                                                    ->imageEditor()
                                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                                    ->maxSize(BannerForm::maxUploadKb())
                                                    ->disk('public')
                                                    ->directory('about/certificates'),
                                                TextInput::make('title')
                                                    ->label('Tên giấy')
                                                    ->helperText('Hiện dưới ảnh và dùng làm mô tả ảnh, vd. Giấy chứng nhận đủ điều kiện kinh doanh dịch vụ tư vấn du học.')
                                                    ->maxLength(255),
                                            ])
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->addActionLabel('Thêm giấy chứng nhận')
                                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                                    ]),
                            ]),

                        Tab::make('Đội ngũ chuyên gia')
                            ->icon(Heroicon::OutlinedUserGroup)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('about_team_label')->label('Nhãn nhỏ')->maxLength(100),
                                        TextInput::make('about_team_heading')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('about_team_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                    ])->columns(2),
                                Section::make('Danh sách chuyên gia')
                                    ->description(fn (): string => $this->isTranslating()
                                        ? 'Khi sửa bản dịch chỉ sửa được Chức danh và Giới thiệu; tên, ảnh, số người và thứ tự theo bản Tiếng Việt.'
                                        : 'Chưa có ai thì khối này không hiện trên trang. Kéo để đổi thứ tự.')
                                    ->schema([
                                        Repeater::make('about_team_members')
                                            ->hiddenLabel()
                                            ->schema([
                                                $this->shared(TextInput::make('name')->label('Họ tên')->required()->maxLength(120)),
                                                TextInput::make('role')->label('Chức danh')->maxLength(160),
                                                $this->shared(FileUpload::make('avatar'))
                                                    ->label('Ảnh đại diện')
                                                    ->helperText('Ảnh vuông sẽ hiện đẹp nhất (hiển thị dạng tròn). JPG, PNG hoặc WebP, tối đa '.BannerForm::maxUploadLabel().'.')
                                                    ->image()
                                                    ->avatar()
                                                    ->imageEditor()
                                                    ->imageEditorAspectRatioOptions(['1:1'])
                                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                                    ->maxSize(BannerForm::maxUploadKb())
                                                    ->disk('public')
                                                    ->directory('about/team'),
                                                Textarea::make('bio')
                                                    ->label('Giới thiệu')
                                                    ->rows(5)
                                                    ->helperText('Hiện bên dưới khi khách bấm vào ảnh. Cách một dòng trống để tách đoạn.'),
                                            ])
                                            ->addable(fn (): bool => ! $this->isTranslating())
                                            ->deletable(fn (): bool => ! $this->isTranslating())
                                            ->reorderable(fn (): bool => ! $this->isTranslating())
                                            ->collapsible()
                                            ->grid(1)
                                            ->addActionLabel('Thêm chuyên gia')
                                            ->itemLabel(fn (array $state): ?string => trim(($state['name'] ?? '').(filled($state['role'] ?? null) ? ' – '.$state['role'] : '')) ?: null),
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
                            ->label('Xem trang Về chúng tôi')
                            ->color('gray')
                            ->url(fn (): string => url(\App\Support\LocalizedUrl::path('/ve-chung-toi', $this->editLocale)), shouldOpenInNewTab: true),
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

        foreach (array_keys(AboutPage::DEFAULTS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if (in_array($key, AboutPage::JSON_KEYS, true)) {
                // Bỏ key UUID của Repeater; danh sách rỗng => null (dùng mặc định)
                $value = is_array($value) && count($value) ? array_values($value) : null;
            }

            Setting::set(
                $key,
                $value,
                'about',
                match (true) {
                    in_array($key, self::IMAGE_KEYS, true) => 'image',
                    in_array($key, AboutPage::JSON_KEYS, true) => 'json',
                    default => 'text',
                },
                $this->labelFor($key),
            );
        }

        Notification::make()->success()->title('Đã lưu nội dung trang Về chúng tôi.')->send();
    }

    /**
     * Lưu bản dịch: setting "{key}_{locale}"; danh sách chỉ lưu các trường cần dịch của mỗi mục.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveTranslation(array $data): void
    {
        foreach (array_keys(AboutPage::TRANSLATIONS[$this->editLocale] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $isList = in_array($key, AboutPage::JSON_KEYS, true);

            if ($isList) {
                $fields = AboutPage::TRANSLATABLE_ITEM_FIELDS[$key] ?? [];
                $value = is_array($value) && count($value)
                    ? array_map(fn ($item) => Arr::only((array) $item, $fields), array_values($value))
                    : null;
            }

            Setting::set(
                AboutPage::translationKey($key, $this->editLocale),
                $value,
                'about',
                $isList ? 'json' : 'text',
                $this->labelFor($key).' ['.strtoupper($this->editLocale).']',
            );
        }

        Notification::make()->success()->title('Đã lưu bản '.(TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? $this->editLocale).' của trang Về chúng tôi.')->send();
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
