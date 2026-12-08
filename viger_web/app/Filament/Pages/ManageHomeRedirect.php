<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\HomeRedirect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Bật / tắt chuyển hướng trang chủ viger.edu.vn sang trang chiến dịch (App\Support\HomeRedirect). */
class ManageHomeRedirect extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTopRightOnSquare;

    protected static ?string $navigationLabel = 'Chuyển hướng trang chủ';

    protected static ?string $title = 'Chuyển hướng trang chủ theo chiến dịch';

    protected static string|UnitEnum|null $navigationGroup = 'Cấu hình hệ thống';

    protected static ?string $slug = 'chuyen-huong-trang-chu';

    protected static ?int $navigationSort = 80;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'enabled' => filter_var(Setting::get(HomeRedirect::ENABLED_KEY), FILTER_VALIDATE_BOOLEAN),
            'url' => Setting::get(HomeRedirect::URL_KEY),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Trang mặc định khi vào viger.edu.vn')
                    ->description('Khi bật, ai gõ viger.edu.vn sẽ được chuyển ngay sang địa chỉ bên dưới (VD đang chạy chiến dịch trắc nghiệm Holland). Các trang khác của website và trang quản trị vẫn vào bình thường. Tắt đi là trang chủ trở lại như cũ.')
                    ->schema([
                        Toggle::make('enabled')->label('Bật chuyển hướng trang chủ')->live(),
                        TextInput::make('url')
                            ->label('Chuyển đến địa chỉ')
                            ->placeholder((string) config('crm.holland_url'))
                            ->helperText('Link đầy đủ (https://holland.viger.edu.vn) hoặc trang trong website (VD /blog).')
                            ->maxLength(500)
                            ->required(fn (Get $get): bool => (bool) $get('enabled'))
                            ->rule(fn () => function (string $attribute, $value, $fail) {
                                if (filled($value) && ! HomeRedirect::isValidTarget(trim($value))) {
                                    $fail('Địa chỉ phải bắt đầu bằng https:// (hoặc http://) hoặc "/", và không được là chính trang chủ.');
                                }
                            }),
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
                        Action::make('test')->label('Thử gõ viger.edu.vn')->color('gray')
                            ->url(url('/'), shouldOpenInNewTab: true),
                        Action::make('home')->label('Xem trang chủ thật')->color('gray')
                            ->url(url('/').'?'.HomeRedirect::BYPASS_QUERY.'=1', shouldOpenInNewTab: true),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::set(HomeRedirect::ENABLED_KEY, $data['enabled'] ? '1' : '0', 'home_redirect', 'boolean', 'Bật chuyển hướng trang chủ');
        Setting::set(HomeRedirect::URL_KEY, trim((string) $data['url']), 'home_redirect', 'text', 'Địa chỉ chuyển hướng trang chủ');

        Notification::make()->success()->title($data['enabled']
            ? 'Đã bật: viger.edu.vn sẽ chuyển sang '.trim((string) $data['url'])
            : 'Đã tắt chuyển hướng: trang chủ hiển thị như bình thường.')->send();
    }
}
