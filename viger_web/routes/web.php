<?php

use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OwnerPasswordResetController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Models\Category;
use App\Models\Page;
use App\Support\HomeRedirect;
use App\Support\LocalizedUrl;
use Illuminate\Support\Facades\Route;

// CRM (TẠM THỜI chạy trong viger_web cho đến khi viger_crm thành app riêng) — phải nạp TRƯỚC route web chính
require __DIR__ . '/crm.php';

/*
|--------------------------------------------------------------------------
| Trang công khai: khai báo cho từng ngôn ngữ (không có tiền tố /en)
| - Trang chủ "/" dùng chung cho cả 2 ngôn ngữ (đọc locale từ session).
| - Tiếng Việt: /ve-chung-toi, tên route giữ nguyên (category.tong-quan, page.show...)
| - Tiếng Anh:  /about-us,     tên route thêm tiền tố "en." (en.category.tong-quan...)
| Slug tiếng Anh lấy từ App\Support\LocalizedUrl::SEGMENTS.
|--------------------------------------------------------------------------
*/
// Trang chủ: nếu admin bật "Chuyển hướng trang chủ" (chiến dịch) thì chuyển tạm thời (302) sang địa chỉ đã đặt.
Route::get('/', function () {
    $target = request()->has(HomeRedirect::BYPASS_QUERY) ? null : HomeRedirect::target();

    return $target
        ? redirect()->away($target, 302)->header('Cache-Control', 'no-store')
        : view('welcome');
})->name('home');

foreach (config('app.supported_locales') as $locale) {
    $isPrimary = $locale === LocalizedUrl::primaryLocale();
    $path = fn(string $vietnamesePath) => LocalizedUrl::path($vietnamesePath, $locale);

    Route::middleware("locale:{$locale}")
        ->name($isPrimary ? '' : "{$locale}.")
        ->group(function () use ($path) {
            /*
            | Trang tĩnh
            */
            Route::view($path('/ve-chung-toi'), 'about');
            Route::view($path('/giao-duc-tai-duc'), 'education');
            Route::view($path('/tu-van'), 'consult');
            Route::view($path('/tu-van/quy-trinh-tu-van'), 'consult.consult-process');
            Route::view($path('/chuong-trinh-hoc'), 'programs')->name('category.chuong-trinh-hoc');

            /*
            | Liên hệ
            */
            Route::get($path('/lien-he'), [ContactController::class, 'show']);
            Route::post($path('/lien-he'), [ContactController::class, 'store'])->middleware('throttle:5,1');

            /*
            | Các trang danh sách bài viết theo chuyên mục
            | URL tiếng Việt => [slug chuyên mục, tên view]
            | Mỗi route được đặt tên category.{slug} (dùng cho breadcrumb ở post-detail)
            */
            $categoryPages = [
                '/giao-duc-tai-duc/tong-quan' => ['tong-quan', 'education.overview'],
                '/giao-duc-tai-duc/he-thong-giao-duc' => ['he-thong-giao-duc', 'education.education-system'],
                '/giao-duc-tai-duc/nghien-cuu-va-ung-dung' => ['nghien-cuu-va-ung-dung', 'education.research-applied'],      // CHƯA có view
                '/giao-duc-tai-duc/chi-phi-va-co-hoi' => ['chi-phi-va-co-hoi', 'education.costs-opportunities'],
                '/giao-duc-tai-duc/co-hoi-nghe-nghiep' => ['co-hoi-nghe-nghiep', 'education.career-opportunities'],
                '/tu-van/du-hoc-dai-hoc' => ['du-hoc-dai-hoc', 'consult.consult-bachelor'],        // CHƯA có view
                '/tu-van/du-hoc-thac-si' => ['du-hoc-thac-si', 'consult.consult-master'],          // CHƯA có view
                '/blog/hieu-ve-duc' => ['hieu-ve-duc', 'blog.understand-germany'],         // CHƯA có view
                '/blog/cuoc-song-o-duc' => ['cuoc-song-o-duc', 'blog.life-in-germany'],            // CHƯA có view
            ];

            foreach ($categoryPages as $uri => [$slug, $view]) {
                Route::get($path($uri), [BlogController::class, 'category'])
                    ->defaults('slug', $slug)
                    ->defaults('view', $view)
                    ->name("category.$slug");
            }

            /*
            | Chuyên mục thêm mới từ admin (không có view riêng) => view chung "category"
            | Phải đặt SAU các route cố định ở trên để không đè lên chúng.
            */
            foreach (Category::GROUP_PREFIXES as $group => $prefix) {
                Route::get($path($prefix) . '/{slug}', [BlogController::class, 'groupCategory'])
                    ->defaults('group', $group)
                    ->where('slug', '[a-z0-9-]+');
            }

            // Menu con của chuyên mục menu chính (vd. /chuong-trinh-hoc/dai-hoc-theo-16-bang)
            foreach (Category::PARENT_PREFIXES as $parentSlug => $prefix) {
                Route::get($path($prefix) . '/{slug}', [BlogController::class, 'groupCategory'])
                    ->defaults('group', 'main')
                    ->defaults('parent', $parentSlug)
                    ->where('slug', '[a-z0-9-]+');
            }

            /*
            | Blog
            */
            Route::get($path('/blog'), [BlogController::class, 'index']);
            Route::get($path('/bai-viet') . '/{slug}', [BlogController::class, 'show']);

            /*
            | Trang tĩnh động (quản trị từ Filament)
            */
            Route::get($path('/trang') . '/{slug}', function (string $slug) {
                $page = Page::published()->where('slug', $slug)->firstOrFail();

                return view('page', compact('page'));
            })->name('page.show');
        });
}

/*
|--------------------------------------------------------------------------
| Đăng nhập / đăng xuất
|--------------------------------------------------------------------------
*/
// Trang đăng nhập duy nhất là của Filament (/admin/login: có xác thực hai lớp)
Route::redirect('/login', '/admin/login')->name('login');
Route::post('/logout', [LoginController::class, 'logout']);

// Quên mật khẩu: chỉ tài khoản chính, nhận mã qua email hoặc SMS
Route::prefix('quen-mat-khau')->name('owner-reset.')->group(function () {
    Route::get('/', [OwnerPasswordResetController::class, 'show'])->name('request');
    Route::post('/', [OwnerPasswordResetController::class, 'send'])->middleware('throttle:5,10')->name('send');
    Route::get('/xac-nhan', [OwnerPasswordResetController::class, 'confirmForm'])->name('confirm');
    Route::post('/xac-nhan', [OwnerPasswordResetController::class, 'reset'])->middleware('throttle:10,10')->name('reset');
});

/*
|--------------------------------------------------------------------------
| Khu vực quản trị (yêu cầu đăng nhập + role ADMIN)
| Chỉ MỘT nhóm duy nhất, prefix đầy đủ là admin/posts => /admin/posts/...
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])
    ->prefix('admin/posts')
    ->group(function () {
        Route::get('/', [AdminPostController::class, 'index']);
        Route::get('/new', [AdminPostController::class, 'create']);
        Route::get('/edit/{post}', [AdminPostController::class, 'edit']);
        Route::get('/view/{post}', [AdminPostController::class, 'show']);
        Route::post('/save', [AdminPostController::class, 'save']);
        Route::post('/delete/{post}', [AdminPostController::class, 'destroy']);
        Route::post('/api/upload-image', [AdminPostController::class, 'uploadImage']);
    });

/*
|--------------------------------------------------------------------------
| Chuyển ngôn ngữ
|--------------------------------------------------------------------------
*/
// Link cũ / trang không có tiền tố ngôn ngữ: ghi nhớ ngôn ngữ và chuyển sang trang tương ứng
Route::get('/lang/{locale}', function (string $locale) {
    if (! in_array($locale, config('app.supported_locales'), true)) {
        return redirect()->back(fallback: '/');
    }

    session()->put('locale', $locale);

    $previousUrl = url()->previous('/');
    $previousPath = parse_url($previousUrl, PHP_URL_PATH) ?: '/';

    if ($previousPath === '/') {
        return redirect(url('/'));
    }

    return redirect(LocalizedUrl::switchTo($locale, $previousUrl));
})->name('switch.language');

// Kết nối Google Analytics bằng tài khoản Google (Dashboard admin) — chỉ tài khoản chính
Route::middleware(['auth', \App\Http\Middleware\RequireTwoFactorSession::class])
    ->prefix('admin/google-analytics')
    ->name('admin.google-analytics.')
    ->group(function () {
        Route::get('/connect', [\App\Http\Controllers\Admin\GoogleAnalyticsOAuthController::class, 'connect'])->name('connect');
        Route::get('/callback', [\App\Http\Controllers\Admin\GoogleAnalyticsOAuthController::class, 'callback'])->name('callback');
    });
