<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Models\Setting;
use App\Support\CtaSection;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Khối kêu gọi hành động cuối trang, dùng chung cho mọi trang có khối này. */
class ManageCtaSection extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Khối kêu gọi cuối trang';

    protected static ?string $title = 'Quản trị khối kêu gọi cuối trang';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'khoi-keu-goi-cuoi-trang';

    protected static ?int $navigationSort = 45;

    /** Các trang đang hiển thị khối này (để admin biết sửa ở đây sẽ đổi ở đâu). */
    public const USED_ON = ['Trang chủ', 'Giới thiệu', 'Quy trình tư vấn', 'Chương trình học', 'Blog', 'Giáo dục tại Đức', 'Chi tiết bài viết (hộp tư vấn ở cột bên)'];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Ngôn ngữ đang sửa (?lang=en): ngôn ngữ phụ chỉ sửa phần chữ, liên kết dùng chung. */
    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = CtaSection::primaryLocale();
        }

        $data = CtaSection::all($this->editLocale);

        foreach (CtaSection::IMAGE_KEYS as $key) {
            $data[$key] = Setting::get($key); // giá trị thô, không điền ảnh mặc định
        }

        $this->form->fill($data);
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== CtaSection::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Liên kết của nút dùng chung với bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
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

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Khối kêu gọi hành động cuối trang')
                    ->description('Dùng chung cho các trang: '.implode(', ', self::USED_ON).'. Sửa ở đây, tất cả các trang này đổi theo.')
                    ->schema([
                        TextInput::make('cta_pretitle')->label('Nhãn nhỏ')->maxLength(100),
                        TextInput::make('cta_title')->label('Tiêu đề')->maxLength(255),
                        Textarea::make('cta_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                        TextInput::make('cta_button_text')->label('Nút: chữ')->maxLength(100),
                        TextInput::make('cta_button_url')
                            ->label('Nút: liên kết')
                            ->helperText('Vd. /lien-he. Bản English tự đổi sang đường dẫn tiếng Anh.')
                            ->maxLength(255)
                            ->disabled(fn (): bool => $this->isTranslating()),
                    ])->columns(2),

                Section::make('Banner bên dưới khối kêu gọi')
                    ->description('Banner ảnh nằm ngay dưới khối kêu gọi cuối trang, bấm vào sẽ mở trang trắc nghiệm Holland (hoặc link bên dưới).')
                    ->schema([
                        FileUpload::make('cta_banner_image')
                            ->label('Ảnh banner')
                            ->helperText('Nên dùng ảnh ngang, khoảng 1920×480. Bỏ trống để hiện banner chữ dựng sẵn.')
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('cta')
                            ->columnSpanFull()
                            ->disabled(fn (): bool => $this->isTranslating()),
                        TextInput::make('cta_banner_url')
                            ->label('Liên kết khi bấm vào banner')
                            ->placeholder((string) config('crm.holland_url'))
                            ->helperText('Bỏ trống để dùng trang Holland chính thức ('.config('crm.holland_url').').')
                            ->maxLength(255)
                            ->disabled(fn (): bool => $this->isTranslating()),
                        TextInput::make('cta_banner_alt')
                            ->label('Mô tả ảnh / chữ trên banner dựng sẵn')
                            ->maxLength(255),
                    ])->columns(2),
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
                            ->label('Xem Trang chủ')
                            ->color('gray')
                            ->url(url('/'), shouldOpenInNewTab: true),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $keys = $this->isTranslating()
            ? array_keys(CtaSection::TRANSLATIONS[$this->editLocale] ?? [])
            : array_keys(CtaSection::DEFAULTS);

        foreach ($keys as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            Setting::set(
                $this->isTranslating() ? CtaSection::translationKey($key, $this->editLocale) : $key,
                $data[$key],
                CtaSection::GROUP,
                in_array($key, CtaSection::IMAGE_KEYS, true) ? 'image' : 'text',
                'Khối kêu gọi cuối trang ('.$key.')'.($this->isTranslating() ? ' ['.strtoupper($this->editLocale).']' : ''),
            );
        }

        Notification::make()->success()->title('Đã lưu khối kêu gọi cuối trang. Các trang dùng khối này đã được cập nhật.')->send();
    }
}
