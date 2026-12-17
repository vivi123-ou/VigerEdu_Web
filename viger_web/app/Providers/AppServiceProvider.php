<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserAccountObserver;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ổ Google Drive cho sao lưu (config/filesystems.php => 'google')
        \Illuminate\Support\Facades\Storage::extend('google', function ($app, array $config) {
            $client = new \Google\Client;
            $client->setClientId((string) $config['clientId']);
            $client->setClientSecret((string) $config['clientSecret']);
            $client->refreshToken((string) $config['refreshToken']);

            $adapter = new \Masbug\Flysystem\GoogleDriveAdapter(
                new \Google\Service\Drive($client),
                null,
                // GOOGLE_DRIVE_FOLDER_ID là ID thư mục (đoạn cuối URL), không phải tên => dùng làm thư mục gốc theo ID
                filled($config['folder'] ?? null) ? ['sharedFolderId' => (string) $config['folder']] : [],
            );

            return new \Illuminate\Filesystem\FilesystemAdapter(new \League\Flysystem\Filesystem($adapter, $config), $adapter, $config);
        });

        // Nhật ký tài khoản quản trị (đăng nhập/đăng xuất: App\Listeners\LogAuthAttempts, Laravel tự đăng ký)
        User::observe(UserAccountObserver::class);

        $supportedLocales = config('app.supported_locales');

        // Nội dung chưa dịch (vd. bài viết chưa có bản tiếng Anh) => hiển thị bản tiếng Việt,
        // nếu cũng không có thì lấy bất kỳ bản dịch nào đang có.
        Translatable::fallback(fallbackLocale: $supportedLocales[0], fallbackAny: true);
        Translatable::locales($supportedLocales);

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // CRM tạm chạy trong viger_web: view nằm ở thư mục viger_crm/, gọi bằng "crm::..."
        View::addNamespace('crm', config('app.crm_views_path'));
    }
}
