<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\TranslatableTabs;
use App\Filament\Resources\Banners\Schemas\BannerForm;
use App\Models\Setting;
use App\Support\ConsultProcessPage;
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
 * Quản trị trang Quy trình tư vấn (/tu-van/quy-trinh-tu-van, /en/consulting/consulting-process).
 * Nội dung lưu trong bảng settings (xem App\Support\ConsultProcessPage).
 * Các gạch đầu dòng ("items") nhập mỗi dòng một ý, lưu dạng mảng.
 */
class ManageConsultProcessPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $navigationLabel = 'Trang Quy trình tư vấn';

    protected static ?string $title = 'Quản trị trang Quy trình tư vấn';

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung Website';

    protected static ?string $slug = 'trang-quy-trinh-tu-van';

    protected static ?int $navigationSort = 11;

    /** Không hiện ở menu bên: mở từ Nội dung Website › Trang tĩnh (bấm Sửa trang Quy trình tư vấn). */
    protected static bool $shouldRegisterNavigation = false;

    private const IMAGE_KEY = 'consult_process_hero_image';

    private const GROUP = 'consult_process';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Url(as: 'lang')]
    public string $editLocale = 'vi';

    public function mount(): void
    {
        if (! in_array($this->editLocale, config('app.supported_locales'), true)) {
            $this->editLocale = ConsultProcessPage::primaryLocale();
        }

        $data = ConsultProcessPage::all($this->editLocale);
        $data[self::IMAGE_KEY] = Setting::get(self::IMAGE_KEY);

        $this->form->fill(self::itemsToText($data));
    }

    public function isTranslating(): bool
    {
        return $this->editLocale !== ConsultProcessPage::primaryLocale();
    }

    public function getSubheading(): ?string
    {
        $language = TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? strtoupper($this->editLocale);

        return $this->isTranslating()
            ? "Đang sửa bản {$language}. Chỉ sửa phần chữ; ảnh, đường dẫn và số mục theo bản Tiếng Việt. Ô để trống sẽ dùng bản dịch mặc định."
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

    /** Repeater: khi sửa bản dịch không thêm/xóa/đổi thứ tự. */
    private function list(Repeater $repeater, string $addLabel): Repeater
    {
        return $repeater
            ->addable(fn (): bool => ! $this->isTranslating())
            ->deletable(fn (): bool => ! $this->isTranslating())
            ->reorderable(fn (): bool => ! $this->isTranslating())
            ->collapsible()
            ->collapsed()
            ->addActionLabel($addLabel)
            ->itemLabel(fn (array $state): ?string => $state['title'] ?? $state['label'] ?? null);
    }

    private function itemsField(): Textarea
    {
        return Textarea::make('items')
            ->label('Các gạch đầu dòng')
            ->rows(4)
            ->helperText('Mỗi dòng là một ý.')
            ->columnSpanFull();
    }

    /** Bước có gạch đầu dòng và liên kết tùy chọn. */
    private function stepSchema(bool $linkShared): array
    {
        $url = TextInput::make('link_url')
            ->label('Đường dẫn liên kết')
            ->maxLength(255)
            ->helperText('Đường dẫn trong site bắt đầu bằng / (vd: /lien-he) hoặc địa chỉ đầy đủ https://...');

        return [
            TextInput::make('title')->label('Tên bước')->required()->maxLength(255)->columnSpanFull(),
            $this->itemsField(),
            TextInput::make('link_label')->label('Chữ trên liên kết (để trống nếu không có)')->maxLength(255),
            $linkShared ? $this->shared($url) : $url,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('consult_process')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Banner đầu trang')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_process_hero_pretitle')->label('Dòng chữ nhỏ phía trên')->maxLength(255),
                                        TextInput::make('consult_process_hero_title')->label('Tiêu đề lớn')->maxLength(255),
                                        Textarea::make('consult_process_hero_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                        $this->shared(FileUpload::make(self::IMAGE_KEY))
                                            ->label('Ảnh nền banner')
                                            ->helperText('Để trống sẽ dùng ảnh mặc định. JPG, PNG hoặc WebP, tối đa '.BannerForm::maxUploadLabel().'.')
                                            ->image()
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(BannerForm::maxUploadKb())
                                            ->disk('public')
                                            ->directory('consult-process')
                                            ->columnSpanFull(),
                                    ])->columns(2),
                                Section::make('Nút dưới banner')
                                    ->schema([
                                        $this->list(Repeater::make('consult_process_hero_links'), 'Thêm nút')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('label')->label('Chữ trên nút')->required()->maxLength(100),
                                                $this->shared(TextInput::make('url')->label('Đường dẫn')->required()->maxLength(255)),
                                            ])->columns(2),
                                    ]),
                            ]),

                        Tab::make('Bước 01')
                            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_process_steps_pretitle')->label('Nhãn nhỏ của phần quy trình')->maxLength(255),
                                        TextInput::make('consult_process_steps_title')->label('Tiêu đề phần quy trình')->maxLength(255),
                                    ])->columns(2),
                                Section::make('Bước 01: Tiếp nhận')
                                    ->schema([
                                        Repeater::make('consult_process_intake')
                                            ->hiddenLabel()
                                            ->schema($this->stepSchema(linkShared: true))
                                            ->columns(2)
                                            ->minItems(1)
                                            ->maxItems(1)
                                            ->addable(false)
                                            ->deletable(false)
                                            ->reorderable(false),
                                    ]),
                            ]),

                        Tab::make('Hai lộ trình (bước 02–06)')
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->schema([
                                Repeater::make('consult_process_pathways')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextInput::make('title')->label('Tên lộ trình')->required()->maxLength(255),
                                        TextInput::make('subtitle')->label('Dòng phụ')->maxLength(255),
                                        TextInput::make('audience')->label('Dành cho')->maxLength(255),
                                        TextInput::make('slogan')->label('Khẩu hiệu')->maxLength(255),
                                        $this->list(Repeater::make('steps'), 'Thêm bước')
                                            ->label('Các bước (đánh số tiếp từ 02)')
                                            ->schema($this->stepSchema(linkShared: false))
                                            ->columns(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->collapsible()
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                            ]),

                        Tab::make('Bước cuối (07–09)')
                            ->icon(Heroicon::OutlinedPaperAirplane)
                            ->schema([
                                Section::make()
                                    ->description('Đánh số tiếp theo sau lộ trình dài nhất.')
                                    ->schema([
                                        $this->list(Repeater::make('consult_process_steps'), 'Thêm bước')
                                            ->hiddenLabel()
                                            ->schema($this->stepSchema(linkShared: true))
                                            ->columns(2),
                                    ]),
                            ]),

                        Tab::make('Giá trị đồng hành')
                            ->icon(Heroicon::OutlinedStar)
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('consult_process_services_pretitle')->label('Nhãn nhỏ')->maxLength(255),
                                        TextInput::make('consult_process_services_title')->label('Tiêu đề')->maxLength(255),
                                        Textarea::make('consult_process_services_description')->label('Mô tả')->rows(2)->columnSpanFull(),
                                    ])->columns(2),
                                Section::make('Các thẻ')
                                    ->schema([
                                        $this->list(Repeater::make('consult_process_services'), 'Thêm thẻ')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255),
                                                $this->shared(Select::make('icon')->label('Biểu tượng')->options(ConsultProcessPage::iconOptions())),
                                                Textarea::make('body')->label('Nội dung')->rows(2)->columnSpanFull(),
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
                            ->label('Xem trang Quy trình tư vấn')
                            ->color('gray')
                            ->url(fn (): string => url(\App\Support\LocalizedUrl::path('/tu-van/quy-trinh-tu-van', $this->editLocale)), shouldOpenInNewTab: true),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = self::textToItems($this->form->getState());

        if ($this->isTranslating()) {
            $this->saveTranslation($data);

            return;
        }

        foreach (array_keys(ConsultProcessPage::DEFAULTS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $isList = in_array($key, ConsultProcessPage::JSON_KEYS, true);
            $value = $data[$key];

            if ($isList) {
                $value = is_array($value) && count($value) ? self::stripKeys($value) : null;
            }

            Setting::set($key, $value, self::GROUP, match (true) {
                $key === self::IMAGE_KEY => 'image',
                $isList => 'json',
                default => 'text',
            }, 'Quy trình tư vấn ('.$key.')');
        }

        Notification::make()->success()->title('Đã lưu nội dung trang Quy trình tư vấn.')->send();
    }

    /** @param  array<string, mixed>  $data */
    private function saveTranslation(array $data): void
    {
        foreach (array_keys(ConsultProcessPage::TRANSLATIONS[$this->editLocale] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            $isList = in_array($key, ConsultProcessPage::JSON_KEYS, true);

            if ($isList) {
                $fields = ConsultProcessPage::TRANSLATABLE_ITEM_FIELDS[$key] ?? [];
                $value = is_array($value) && count($value)
                    ? array_map(fn ($item) => Arr::only((array) $item, $fields), self::stripKeys($value))
                    : null;
            }

            Setting::set(
                ConsultProcessPage::translationKey($key, $this->editLocale),
                $value,
                self::GROUP,
                $isList ? 'json' : 'text',
                'Quy trình tư vấn ('.$key.') ['.strtoupper($this->editLocale).']',
            );
        }

        Notification::make()->success()->title('Đã lưu bản '.(TranslatableTabs::LOCALE_LABELS[$this->editLocale] ?? $this->editLocale).' của trang Quy trình tư vấn.')->send();
    }

    /** Bỏ key UUID của Repeater ở mọi cấp. */
    private static function stripKeys(array $list): array
    {
        return array_map(
            fn ($item) => is_array($item)
                ? array_map(fn ($v) => is_array($v) && array_is_list($v) === false && self::isRepeaterList($v) ? self::stripKeys($v) : $v, $item)
                : $item,
            array_values($list),
        );
    }

    private static function isRepeaterList(array $value): bool
    {
        return count($value) > 0 && collect($value)->every(fn ($v) => is_array($v));
    }

    /** Mảng "items" => chuỗi nhiều dòng cho Textarea (đệ quy). */
    private static function itemsToText(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $k => $v) {
            $value[$k] = $k === 'items' && is_array($v) ? implode("\n", $v) : self::itemsToText($v);
        }

        return $value;
    }

    /** Chuỗi nhiều dòng => mảng "items", bỏ dòng trống (đệ quy). */
    private static function textToItems(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $k => $v) {
            $value[$k] = $k === 'items' && is_string($v)
                ? array_values(array_filter(array_map('trim', preg_split('/\R/', $v)), 'strlen'))
                : self::textToItems($v);
        }

        return $value;
    }
}
