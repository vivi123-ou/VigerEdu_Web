<?php

namespace App\Modules\Assessment\Filament\Pages;

use App\Filament\Concerns\UsesAdminMenu;
use App\Models\User;
use App\Modules\Assessment\Models\TestConfigVersion;
use App\Modules\Assessment\Support\TestConfig;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Làm gì:   Trang "Cấu hình đề thi": mọi con số của rút đề, trang làm bài, chấm điểm, gợi ý ngành, cảnh báo.
 *           Bố cục: dòng tóm tắt bản đang dùng, 4 thẻ theo người bị ảnh hưởng (Bài làm, Kết quả cho khách, Báo cáo tư vấn, Kỹ thuật),
 *           tên mục bên trái; mỗi ô một dòng: nhãn, ô hẹp kèm đơn vị, "Mặc định: …";
 *           nút Lưu cố định cuối màn hình, lịch sử phiên bản gập sẵn.
 *           Mỗi lần lưu là một phiên bản mới (ghi rõ ô nào đổi); "Khôi phục phiên bản này" tạo phiên bản mới từ bản cũ.
 * Ai gọi:   Filament (đường dẫn /admin/test-settings). Quyền: test_settings.manage.
 * Dữ liệu:  bảng test_config_versions (qua TestConfig).
 */
class TestSettings extends Page implements HasTable
{
    use InteractsWithTable;
    use UsesAdminMenu;

    protected static ?string $slug = 'test-settings';

    protected static string $menuKey = 'settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->canAccessAdmin() && $user->hasPermission('test_settings.manage');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return static::menuItem()['summary'] ?? null;
    }

    protected function getHeaderActions(): array
    {
        return [static::helpAction()];
    }

    public function mount(): void
    {
        $this->form->fill(TestConfig::current());
    }

    /**
     * Bố cục theo NGƯỜI BỊ ẢNH HƯỞNG (Đợt 2): thẻ → mục → các ô (khóa trong TestConfig::FIELDS), mỗi mục một câu nói nó quyết định gì.
     * Thêm ô mới vào TestConfig::FIELDS thì phải đặt khóa vào một mục ở đây (có test kiểm tra không sót ô nào).
     *
     * @var array<string, array{icon: Heroicon, intro: string, sections: array<string, array{0: string, 1: list<string>}>}>
     */
    public const LAYOUT = [
        'Bài làm' => ['icon' => Heroicon::OutlinedQueueList, 'intro' => 'Những gì khách thấy khi đang làm bài.', 'sections' => [
            'Số câu và cách chia trang' => ['Đề có bao nhiêu câu, mỗi trang mấy câu.', ['items_per_group', 'items_per_page']],
            'Chữ cạnh số sao' => ['Chữ khách thấy khi chọn từ 1 đến 5 sao.', ['likert_labels']],
        ]],
        'Kết quả cho khách' => ['icon' => Heroicon::OutlinedUser, 'intro' => 'Những gì khách thấy trên kết quả và báo cáo.', 'sections' => [
            'Mã Holland khách thấy' => ['Khách thấy mã 2 chữ hay 3 chữ.', ['show_third_letter', 'third_letter_threshold']],
            'Ngành gợi ý' => ['Khách được gợi ý bao nhiêu ngành và những ngành nào.', ['max_majors_public', 'preview_majors', 'only_verified_majors', 'pair_majors_first']],
        ]],
        'Báo cáo tư vấn' => ['icon' => Heroicon::OutlinedClipboardDocumentCheck, 'intro' => 'Chỉ tư vấn viên và quản trị viên thấy. Khách không thấy các mục này.', 'sections' => [
            'Độ tin cậy bài làm' => ['Phần mềm tự kiểm tra khách có làm bài qua loa không. Nếu có, báo cáo tư vấn ghi "Cần xem lại" hoặc "Chưa đủ tin cậy" để tư vấn viên hỏi lại khách.', ['one_option_share', 'longstring', 'fast_avg_seconds', 'rushed_seconds', 'rushed_run']],
            'Đọc điểm' => ['Mốc điểm và nhãn mức độ quan tâm của từng nhóm.', ['interest_midpoint', 'near_tie_gap', 'bands']],
            'Nền tảng học tập' => ['Nhãn tính từ điểm học bạ, chỉ để tham khảo.', ['academic_labels']],
        ]],
        'Kỹ thuật' => ['icon' => Heroicon::OutlinedWrenchScrewdriver, 'intro' => 'Cách phần mềm bốc đề và chấm mức khớp ngành. Ít khi cần đổi; đổi sai có thể làm đề hoặc gợi ý ngành lệch.', 'sections' => [
            'Cách bốc đề' => ['Phần mềm chọn câu cho từng đề thế nào.', ['min_distinct_facets', 'max_generation_attempts', 'avoid_repeat', 'use_anchors']],
            'Con số ưu tiên khi bốc câu' => ['Câu có số lớn hay được bốc hơn. Không ảnh hưởng điểm.', ['tier_weight_a', 'tier_weight_b', 'tier_weight_c']],
            'Mức khớp ngành' => ['Khi nào một ngành được tính là hợp với mã của khách.', ['interest_mark', 'c_labels']],
        ]],
    ];

    /** Câu hỏi lại khi bấm thùng rác ở một dòng mốc. */
    public const DELETE_ROW_QUESTION = 'Xóa mốc này?'."\n\n".'Dòng sẽ mất khỏi bảng. Nếu chưa bấm "Lưu", tải lại trang là có lại. Nếu đã lưu, vào "Lịch sử phiên bản" và bấm "Khôi phục phiên bản này".';

    /**
     * Mọi ô theo khóa (gộp các nhóm của TestConfig::FIELDS).
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3?: string}>
     */
    public static function allFields(): array
    {
        return array_merge(...array_values(TestConfig::FIELDS));
    }

    public function form(Schema $schema): Schema
    {
        $fields = self::allFields();
        $tabs = [];

        foreach (self::LAYOUT as $tabTitle => $tab) {
            $sections = [Text::make($tab['intro'])->color('gray')];
            foreach ($tab['sections'] as $title => [$description, $keys]) {
                $sections[] = Section::make($title)
                    ->description($description)
                    ->aside()
                    ->components(collect($keys)->map(fn (string $key) => $this->field($key, $fields[$key]))->all());
            }
            $tabs[] = Tab::make($tabTitle)->key(Str::slug($tabTitle))->icon($tab['icon'])->components($sections);
        }

        return $schema->components([
            Callout::make(fn () => $this->currentSummary())
                ->description('Sửa ô cần đổi rồi bấm "Lưu" ở cuối màn hình. Lượt làm bài mới dùng ngay cài đặt mới; kết quả cũ giữ nguyên.')
                ->icon(Heroicon::OutlinedInformationCircle)
                ->info(),
            Tabs::make('cai-dat')->persistTabInQueryString('the')->tabs($tabs),
        ])->statePath('data');
    }

    /**
     * Dòng tóm tắt đầu trang: bản đang dùng, ai lưu, đề hiện tại bao nhiêu câu / trang.
     */
    #[Unexposed]
    protected function currentSummary(): string
    {
        $version = TestConfig::currentVersion();
        $perGroup = (int) TestConfig::get('items_per_group');
        $perPage = max(1, (int) TestConfig::get('items_per_page'));
        $total = $perGroup * 6;
        $exam = "Đề hiện tại: {$total} câu, chia ".(int) ceil($total / $perPage).' trang.';

        if ($version === null) {
            return $exam;
        }

        return "Đang dùng bản {$version->id}, lưu lúc ".$version->created_at->format('H:i d/m/Y')
            .' bởi '.($version->user?->name ?? 'Hệ thống').'. '.$exam;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Lưu')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
            Section::make('Lịch sử phiên bản')
                ->description('Mỗi lần lưu là một phiên bản. Lưu nhầm thì mở phần này và bấm "Khôi phục phiên bản này" ở bản cũ.')
                ->icon(Heroicon::OutlinedClock)
                ->collapsible()
                ->collapsed()
                ->components([EmbeddedTable::make()]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $input = $this->form->getState();
        $validator = TestConfig::validator($input);

        if ($validator->fails()) {
            throw ValidationException::withMessages(
                collect($validator->errors()->messages())->mapWithKeys(fn (array $messages, string $key) => ['data.'.$key => $messages])->all(),
            );
        }

        $before = TestConfig::current();
        $after = TestConfig::normalize($input);
        $version = TestConfig::save($after, auth()->user(), TestConfig::describeChanges($before, $after));

        $this->form->fill(TestConfig::current());
        $this->resetTable();

        Notification::make()->success()
            ->title($version ? 'Đã lưu cài đặt (phiên bản '.$version->id.')' : 'Không có thay đổi nào')
            ->body($version ? 'Lượt làm bài mới dùng ngay cài đặt này; kết quả cũ giữ nguyên.' : null)
            ->send();
    }

    public function table(Table $table): Table
    {
        $currentId = TestConfig::currentVersion()?->id;

        return $table
            ->query(TestConfigVersion::query()->with('user'))
            ->defaultSort('id', 'desc')
            ->paginated([10, 25])
            ->columns([
                TextColumn::make('id')->label('Bản')->badge()
                    ->formatStateUsing(fn (int $state) => $state === $currentId ? "Bản {$state} · đang dùng" : "Bản {$state}")
                    ->color(fn (int $state) => $state === $currentId ? 'success' : 'gray'),
                TextColumn::make('note')->label('Đã đổi gì')->wrap(),
                TextColumn::make('user.name')->label('Ai đổi')->default('Hệ thống'),
                TextColumn::make('created_at')->label('Lúc')->dateTime('H:i d/m/Y'),
            ])
            ->recordActions([
                Action::make('restore')
                    ->label('Khôi phục phiên bản này')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->requiresConfirmation()
                    ->modalHeading(fn (TestConfigVersion $record) => "Quay lại cài đặt của phiên bản {$record->id}?")
                    ->hidden(fn (TestConfigVersion $record) => $record->id === TestConfig::currentVersion()?->id)
                    ->authorize(fn () => static::canAccess())
                    ->action(function (TestConfigVersion $record): void {
                        $saved = TestConfig::save($record->settings, auth()->user(), 'Quay lại phiên bản '.$record->id.' ('.$record->created_at->format('H:i d/m/Y').')');
                        $this->form->fill(TestConfig::current());

                        Notification::make()->success()
                            ->title($saved ? "Đã quay lại phiên bản {$record->id} (lưu thành phiên bản {$saved->id})" : 'Cài đặt hiện tại đã giống phiên bản này')
                            ->send();
                    }),
            ]);
    }

    /**
     * Một ô trên form theo kiểu khai báo trong TestConfig::FIELDS: nhãn bên trái, ô nhập hẹp kèm đơn vị bên phải,
     * ghi "Mặc định: …" để biết giá trị gốc.
     *
     * @param  array{0: string, 1: string, 2: string, 3?: string}  $field
     */
    #[Unexposed]
    protected function field(string $key, array $field): Component
    {
        [$label, $help, $type] = $field;
        $unit = $field[3] ?? null;
        $default = TestConfig::DEFAULTS[$key] ?? null;
        $narrow = ['style' => 'max-width: 13rem'];
        $top = ['class' => 'hz-label-top']; // chữ bên trái canh ngang mép trên ô nhập (Filament mặc định canh giữa cả khối ô + chú thích)

        if ($key === 'one_option_share') {
            // Lưu dạng 0,9 nhưng hiện cho người dùng dạng 90 %.
            return TextInput::make($key)->label($label)->helperText($help.' Mặc định: '.round((float) $default * 100).'%.')->inlineLabel()->extraFieldWrapperAttributes($top)
                ->numeric()->minValue(50)->maxValue(100)->step(1)->required()->suffix('%')->extraAttributes($narrow)
                ->formatStateUsing(fn ($state) => $state === null ? null : round((float) $state * 100, 1))
                ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? $state : round((float) $state / 100, 3));
        }

        return match ($type) {
            'int' => TextInput::make($key)->label($label)->helperText($help.' Mặc định: '.$default.'.')->inlineLabel()->extraFieldWrapperAttributes($top)->integer()->required()
                ->suffix($unit)->extraAttributes($narrow),
            'decimal' => TextInput::make($key)->label($label)->helperText($help.' Mặc định: '.str_replace('.', ',', (string) $default).'.')->inlineLabel()->extraFieldWrapperAttributes($top)
                ->numeric()->step('any')->required()->suffix($unit)->extraAttributes($narrow),
            'bool' => Toggle::make($key)->label($label)->helperText($help.' Mặc định: '.($default ? 'bật' : 'tắt').'.')->inlineLabel()->extraFieldWrapperAttributes($top),
            'labels5' => Fieldset::make($label)->columns(1)->components(
                collect(range(0, 4))->map(fn (int $i) => TextInput::make("{$key}.{$i}")
                    ->label(str_repeat('★', $i + 1).' ('.($i + 1).' sao)')->inlineLabel()->extraFieldWrapperAttributes($top)->required()->maxLength(60)
                    ->placeholder($default[$i] ?? null)
                    ->helperText($i === 4 ? $help : null))->all(),
            ),
            default => $this->labelTable($key, $label, $help, $type),
        };
    }

    /**
     * Bảng mốc → nhãn (nhãn mức độ quan tâm, nhãn chỉ số C, nhãn nền tảng học tập), dạng bảng; xóa dòng phải xác nhận.
     */
    #[Unexposed]
    protected function labelTable(string $key, string $label, string $help, string $type): Repeater
    {
        [$column, $columnLabel] = match ($type) {
            'bands' => ['max', 'Điểm trung bình đến (≤)'],
            'c_labels' => ['min', 'Mức khớp từ (≥, thang 0–18)'],
            default => ['min', 'Chỉ số từ (≥, thang 10)'],
        };

        return Repeater::make($key)->label($label)->helperText($help)
            ->table([TableColumn::make($columnLabel)->markAsRequired(), TableColumn::make('Nhãn')->markAsRequired()])
            ->reorderable(false)->minItems($type === 'bands' ? 2 : 1)->maxItems(7)
            ->addActionLabel('Thêm mốc')
            // Nút thùng rác ở từng dòng: hỏi lại bằng hộp xác nhận của trình duyệt trước khi xóa (hộp xác nhận của Filament cho nút
            // trong bảng lặp ở trang này mở ra nhưng không hiện, 10/12/2026). Bấm "Hủy" thì không xóa.
            ->deleteAction(fn (Action $action) => $action->color('gray')->tooltip('Xóa mốc này')
                ->extraAttributes(['x-on:click.capture' => 'if (! window.confirm('.e(json_encode(self::DELETE_ROW_QUESTION, JSON_UNESCAPED_UNICODE)).')) { $event.stopImmediatePropagation(); $event.preventDefault() }']))
            ->components([
                TextInput::make($column)->label($columnLabel)->numeric()->step('any')->required(),
                TextInput::make('label')->label('Nhãn')->required()->maxLength(60),
            ]);
    }
}
