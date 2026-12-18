<?php

namespace App\Filament\Pages;

use App\Models\AccountLog;
use App\Support\GoogleAnalytics;
use App\Support\GoogleAnalyticsConnection;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

/**
 * Kết nối Google Analytics cho Dashboard: đăng nhập tài khoản Google (không cần tài khoản dịch vụ)
 * rồi chọn thuộc tính GA. Chỉ tài khoản chính.
 */
class ManageGoogleAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Kết nối Google Analytics';

    protected static ?string $title = 'Kết nối Google Analytics';

    protected static string|UnitEnum|null $navigationGroup = 'Cấu hình hệ thống';

    protected static ?string $slug = 'ket-noi-google-analytics';

    protected static ?int $navigationSort = 92;

    protected string $view = 'filament.pages.manage-google-analytics';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<string, string>|null */
    public ?array $propertyOptions = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public function mount(): void
    {
        $saved = GoogleAnalyticsConnection::data();

        if (GoogleAnalyticsConnection::connected()) {
            $this->propertyOptions = GoogleAnalyticsConnection::properties();
        }

        $this->form->fill(['property_id' => $saved['property_id'] ?? null]);
    }

    public function form(Schema $schema): Schema
    {
        $field = is_array($this->propertyOptions) && $this->propertyOptions !== []
            ? Select::make('property_id')->label('Thuộc tính Google Analytics')->options($this->propertyOptions)->searchable()
            : TextInput::make('property_id')->label('Mã thuộc tính (dãy số)')
                ->helperText('Google Analytics > Quản trị > Chi tiết thuộc tính. Là dãy số, không phải mã "G-...".')
                ->regex('/^\d+$/')->validationMessages(['regex' => 'Mã thuộc tính chỉ gồm chữ số.']);

        return $schema->statePath('data')->components([
            Section::make('Chọn thuộc tính')
                ->description('Website dùng mã đo lường '.config('services.google_analytics.id').'. Chọn thuộc tính chứa mã đó.')
                ->schema([$field->required()])
                ->visible(fn () => GoogleAnalyticsConnection::connected() && blank(config('services.google_analytics.property_id'))),
        ]);
    }

    public function saveProperty(): void
    {
        $id = (string) $this->form->getState()['property_id'];
        GoogleAnalyticsConnection::save([
            ...GoogleAnalyticsConnection::data(),
            'property_id' => $id,
            'property_name' => $this->propertyOptions[$id] ?? null,
        ]);
        $this->clearCache();

        $test = GoogleAnalytics::summary(28);
        $test === null
            ? Notification::make()->danger()->title('Đã lưu, nhưng chưa đọc được số liệu')->body(GoogleAnalytics::lastError())->send()
            : Notification::make()->success()->title('Đã lưu. Số liệu đã hiện trên Dashboard.')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')
                ->label(fn () => GoogleAnalyticsConnection::connected() ? 'Kết nối lại tài khoản khác' : 'Kết nối bằng tài khoản Google')
                ->icon(Heroicon::OutlinedLink)
                ->color(fn () => GoogleAnalyticsConnection::connected() ? 'gray' : 'primary')
                ->visible(fn () => GoogleAnalyticsConnection::hasClient())
                ->url(fn () => route('admin.google-analytics.connect')),
            Action::make('disconnect')
                ->label('Ngắt kết nối')
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger')
                ->visible(fn () => GoogleAnalyticsConnection::connected())
                ->requiresConfirmation()
                ->modalDescription('Dashboard sẽ không hiện số liệu Analytics nữa. Việc đo lường trên website vẫn tiếp tục.')
                ->action(function () {
                    $email = GoogleAnalyticsConnection::data()['email'] ?? null;
                    GoogleAnalyticsConnection::forget();
                    $this->clearCache();
                    AccountLog::record('ga_disconnected', null, ['google_account' => $email]);
                    Notification::make()->success()->title('Đã ngắt kết nối Google Analytics.')->send();
                    $this->redirect(static::getUrl());
                }),
        ];
    }

    private function clearCache(): void
    {
        Cache::forget('google_analytics:token');
        Cache::forget('google_analytics:last_error');
        foreach (['summary:28', 'summary:7', 'summary:90', 'realtime', 'daily:7', 'daily:28', 'daily:90', 'channels:7', 'channels:28', 'channels:90', 'pages:7:10', 'pages:28:10', 'pages:90:10'] as $key) {
            $base = 'google_analytics:'.GoogleAnalytics::propertyId().':'.$key;
            Cache::forget($base);
            Cache::forget($base.':error');
        }
    }

    protected function getViewData(): array
    {
        return [
            'connection' => GoogleAnalyticsConnection::data(),
            'connected' => GoogleAnalyticsConnection::connected(),
            'hasClient' => GoogleAnalyticsConnection::hasClient(),
            'redirectUri' => GoogleAnalyticsConnection::redirectUri(),
            'serviceAccount' => ($p = GoogleAnalytics::credentialsPath()) !== null && is_file($p),
            'envProperty' => config('services.google_analytics.property_id'),
            'configured' => GoogleAnalytics::configured(),
            'propertiesReadable' => is_array($this->propertyOptions),
        ];
    }
}
