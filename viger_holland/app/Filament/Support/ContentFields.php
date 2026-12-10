<?php

namespace App\Filament\Support;

use App\Models\Media;
use App\Services\ImageUploader;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Làm gì:   Dựng ô Filament cho từng ô khai báo trong config/admin_content.php (chữ, đoạn văn, ảnh, màu, font, link…)
 *           và ô "Chọn ảnh" dùng chung: chọn ảnh trong Kho ảnh (có hình nhỏ) hoặc tải ảnh mới ngay tại chỗ.
 *           Kiểm tra dữ liệu thật nằm ở App\Support\ContentPages::validate (báo lỗi tiếng Việt), ô ở đây chỉ để nhập.
 * Ai gọi:   ContentSettingsPage, IntroPage (khối Chữ và ảnh).
 * Dữ liệu:  bảng media (danh sách ảnh để chọn).
 */
final class ContentFields
{
    /**
     * @param  array{key: string, label: string, type: string, hint?: string, vars?: array<string, string>, required?: bool, min?: int, max?: int, unit?: string, options?: array<string, string>}  $field
     */
    public static function make(array $field): Component
    {
        $key = $field['key'];

        $component = match ($field['type']) {
            'textarea' => Textarea::make($key)->rows(3)->autosize(),
            'domains' => Textarea::make($key)->rows(4)->placeholder('https://viger.edu.vn'),
            'rich' => self::rich($key),
            'color' => ColorPicker::make($key),
            'number' => TextInput::make($key)->type('number')->inputMode('numeric')
                ->suffix($field['unit'] ?? null)->extraInputAttributes(['min' => $field['min'] ?? 0, 'max' => $field['max'] ?? 100000]),
            'font' => Select::make($key)->native(false)
                ->options(collect(config('holland.fonts'))->mapWithKeys(fn ($value, string $font) => [$font => $font])->all()),
            'image' => self::image($key),
            'url' => TextInput::make($key)->placeholder('https://')->prefixIcon(Heroicon::OutlinedLink),
            'email' => TextInput::make($key)->prefixIcon(Heroicon::OutlinedEnvelope),
            'links' => Repeater::make($key)->columns(3)->addActionLabel('Thêm link')->defaultItems(0)->components([
                TextInput::make('label')->label('Chữ hiển thị'),
                TextInput::make('url')->label('Địa chỉ')->placeholder('https://'),
                Toggle::make('new_tab')->label('Mở ở thẻ mới')->inline(false),
            ]),
            'toggle' => Toggle::make($key),
            'choice' => Select::make($key)->native(false)->selectablePlaceholder(false)->options((array) ($field['options'] ?? [])),
            'sections' => self::sections($key, (array) ($field['options'] ?? [])),
            'reads' => Repeater::make($key)->columns(2)->addActionLabel('Thêm bài viết')->defaultItems(0)->maxItems($field['max'] ?? 6)
                ->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->components([
                    TextInput::make('title')->label('Tên bài viết')->placeholder('Trắc nghiệm Holland là gì?'),
                    TextInput::make('url')->label('Link bài viết')->placeholder('https://viger.edu.vn/…'),
                    TextInput::make('tag')->label('Nhãn nhỏ phía trên')->placeholder('Tìm hiểu'),
                    TextInput::make('codes')->label('Chỉ hiện cho mã có chữ')->placeholder('Để trống = mọi khách; ví dụ IS')
                        ->helperText('Ví dụ gõ "IS": khách có chữ I hoặc S trong mã mới thấy bài này.'),
                    TextInput::make('desc')->label('Mô tả ngắn')->columnSpanFull(),
                ]),
            default => TextInput::make($key),
        };

        // Ô có giới hạn số chữ: đếm ngay khi gõ (trên trình duyệt, không gửi lên máy chủ).
        if (isset($field['max']) && in_array($field['type'], ['text', 'textarea'], true)) {
            $component->extraInputAttributes(['maxlength' => $field['max']])->hint(fn (?string $state) => mb_strlen((string) $state).' / '.$field['max'])
                ->live(onBlur: true);
        }

        // Nút chèn chỗ tự điền ({ma}, {email}…): bấm là thêm đúng chữ vào cuối ô, khỏi gõ sai.
        if (! empty($field['vars'])) {
            $component->hintActions(collect($field['vars'])->map(fn (string $meaning, string $token) => Action::make('insert'.Str::studly(trim($token, '{}')))
                ->label('+ '.$token)
                ->tooltip('Chèn '.$token.' ('.$meaning.') vào cuối ô')
                ->link()
                ->action(function (Component $component) use ($token): void {
                    $current = rtrim((string) $component->getState());
                    $component->state($current === '' ? $token : $current.' '.$token);
                }))->values()->all());
        }

        return $component->label($field['label'])
            ->helperText($field['hint'] ?? null)
            ->markAsRequired($field['required'] ?? false)
            ->columnSpanFull();
    }

    /**
     * Danh sách các phần của báo cáo: kéo ⋮⋮ để đổi thứ tự, bật/tắt từng phần, đổi tiêu đề khách thấy. Không thêm / xóa phần.
     *
     * @param  array<string, string>  $options  khóa phần => tên trên admin
     */
    public static function sections(string $key, array $options): Repeater
    {
        return Repeater::make($key)
            ->addable(false)->deletable(false)->reorderableWithDragAndDrop()->collapsible(false)
            ->columns(3)
            ->itemLabel(fn (array $state): string => $options[$state['key'] ?? ''] ?? '')
            ->components([
                Hidden::make('key'),
                TextInput::make('title')->label('Tiêu đề khách thấy')->maxLength(80)->columnSpan(2)
                    ->placeholder('Để trống = tiêu đề mặc định'),
                Toggle::make('enabled')->label('Hiện cho khách')->inline(false),
            ]);
    }

    public static function rich(string $key): RichEditor
    {
        return RichEditor::make($key)->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']]);
    }

    /**
     * Ô "Chọn ảnh": danh sách ảnh trong Kho ảnh kèm hình nhỏ; nút bên cạnh để tải ảnh mới (tự thu nhỏ, nén) và chọn luôn.
     */
    public static function image(string $key): Select
    {
        return Select::make($key)
            ->native(false)
            ->searchable()
            ->allowHtml()
            ->placeholder('Chưa chọn ảnh')
            ->options(fn (?string $state) => self::imageOptions($state))
            ->suffixAction(
                Action::make('upload')
                    ->label('Tải ảnh mới')
                    ->tooltip('Tải ảnh mới từ máy')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Tải ảnh mới')
                    ->modalSubmitActionLabel('Tải lên và chọn')
                    ->modalWidth('md')
                    ->schema([
                        FileUpload::make('file')->label('Ảnh')->image()->required()->storeFiles(false)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])->maxSize(8192)
                            ->helperText('JPG, PNG, WebP hoặc GIF, tối đa 8 MB. Ảnh rộng hơn 1920px được tự thu nhỏ.'),
                    ])
                    ->action(function (array $data, Select $component): void {
                        $component->state(self::upload($data['file'])->path);
                    }),
            );
    }

    /**
     * @throws RuntimeException khi ảnh hỏng / không đọc được
     */
    public static function upload(TemporaryUploadedFile $file): Media
    {
        return app(ImageUploader::class)->store($file);
    }

    /**
     * @return array<string, string>
     */
    public static function imageOptions(?string $current = null): array
    {
        $options = Media::query()->latest('id')->limit(200)->get()
            ->mapWithKeys(fn (Media $media) => [$media->path => self::thumb($media->url(), $media->original_name)])
            ->all();

        if (filled($current) && ! array_key_exists($current, $options)) {
            $options = [$current => self::thumb(media_url($current), basename($current))] + $options;
        }

        return $options;
    }

    private static function thumb(string $url, string $name): string
    {
        return '<span style="display:inline-flex;align-items:center;gap:.6rem">'
            .'<img src="'.e($url).'" alt="" style="width:56px;height:36px;object-fit:cover;border-radius:4px;background:#f3f4f6">'
            .'<span>'.e($name).'</span></span>';
    }
}
