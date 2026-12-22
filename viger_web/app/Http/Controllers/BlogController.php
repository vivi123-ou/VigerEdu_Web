<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use App\Support\PostDetailPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /** Chuyên mục đã chuyển thành trang tĩnh: không hiện trong thẻ lọc của trang /blog. */
    private const STATIC_PAGE_CATEGORIES = ['chuong-trinh-hoc'];

    /** Bài đã xuất bản, viết bằng ngôn ngữ đang chọn trên website. */
    private function visiblePosts(): Builder
    {
        return Post::published()->writtenIn(app()->getLocale());
    }

    /** 5 bài mới nhất cho sidebar. */
    private function latestPosts()
    {
        return $this->visiblePosts()->latest()->take(5)->get();
    }

    /**
     * Trang danh sách bài viết theo chuyên mục.
     * $slug và $view được truyền từ routes/web.php qua ->defaults().
     */
    public function category(string $slug, string $view)
    {
        $category = Category::with('translationOf.englishVersion', 'englishVersion')->where('slug', $slug)->first();

        // Chế độ tiếng Anh: lấy cả bài của chuyên mục tiếng Anh riêng (vd. Tổng quan => German education overview)
        $posts = $this->visiblePosts()
            ->whereIn('category_id', $category?->languageFamilyIds() ?? [])
            ->with('category.englishVersion')
            ->latest()
            ->paginate(6);

        return view($view, [
            'posts' => $posts,
            'latestPosts' => $this->latestPosts(),
        ]);
    }

    /**
     * Trang chuyên mục thêm từ admin (chưa có view riêng):
     * /giao-duc-tai-duc/{slug}, /tu-van/{slug}, /blog/{slug}. $group truyền qua ->defaults().
     */
    public function groupCategory(string $slug, string $group, ?string $parent = null)
    {
        $category = Category::findByUrlSlug($group, $slug) ?? abort(404);

        // Route menu con (vd. /chuong-trinh-hoc/{slug}): chỉ nhận chuyên mục con của đúng chuyên mục cha
        if ($parent !== null && $category->parent?->slug !== $parent) {
            abort(404);
        }

        // Slug của ngôn ngữ khác (vd. vừa bấm chuyển ngôn ngữ) => chuyển về URL đúng của ngôn ngữ đang chọn
        if ($category->urlSlug() !== $slug) {
            return redirect($category->pageUrl(), 301);
        }

        $posts = $this->visiblePosts()
            ->whereIn('category_id', $category->languageFamilyIds())
            ->with('category.englishVersion')
            ->latest()
            ->paginate(6);

        return view('category', [
            'category' => $category->localized(),
            'posts' => $posts,
            'latestPosts' => $this->latestPosts(),
        ]);
    }

    /** Chi tiết bài viết: /bai-viet/{slug} hoặc /posts/{slug} */
    public function show(string $slug)
    {
        $post = Post::findByUrlSlug($slug, $this->visiblePosts()->with('category'));

        if (! $post) {
            return redirect(localized_url('/blog'));
        }

        // Slug của ngôn ngữ khác (vd. vừa bấm chuyển ngôn ngữ) => chuyển về slug đúng của ngôn ngữ đang chọn
        if ($post->urlSlug() !== $slug) {
            return redirect($post->pageUrl(), 301);
        }

        // Lượt xem: mỗi phiên trình duyệt chỉ tính 1 lần/bài (tải lại trang không tăng); bỏ qua bot và quản trị viên đang đăng nhập
        $seen = (array) session('viewed_posts', []);
        if (! in_array($post->id, $seen, true) && ! auth()->check() && ! preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview/i', (string) request()->userAgent())) {
            Post::whereKey($post->id)->toBase()->increment('views'); // không đổi updated_at
            $post->views = (int) $post->views + 1;
            session(['viewed_posts' => array_slice([...$seen, $post->id], -200)]);
        }

        // Bài liên quan: cùng chuyên mục, không có thì lấy bài khác (số lượng cấu hình trong admin)
        $relatedCount = PostDetailPage::relatedCount();
        $relatedPosts = collect();
        if ($post->category_id) {
            $relatedPosts = $this->visiblePosts()
                ->where('category_id', $post->category_id)
                ->whereKeyNot($post->id)
                ->latest()->limit($relatedCount)->get();
        }
        if ($relatedPosts->isEmpty()) {
            $relatedPosts = $this->visiblePosts()
                ->whereKeyNot($post->id)
                ->latest()->limit($relatedCount)->get();
        }

        return view('post-detail', compact('post', 'relatedPosts'));
    }

    /** Trang /blog: bài nổi bật + lọc theo chuyên mục + tìm kiếm + phân trang. */
    public function index(Request $request)
    {
        $categoryId = $request->integer('category') ?: null;
        $keyword = trim((string) $request->query('q', ''));
        $filtering = $categoryId !== null || $keyword !== '';

        // Bài nổi bật: chỉ khi không lọc/tìm kiếm
        $featured = $filtering ? null : $this->visiblePosts()->with('category.englishVersion')->latest()->first();

        $posts = $this->visiblePosts()
            ->with('category.englishVersion')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            // Tìm trong tiêu đề/tóm tắt của ngôn ngữ đang chọn (cột JSON đa ngôn ngữ)
            ->when($keyword !== '', fn ($q) => $q->whereTranslationLike(['title', 'excerpt'], $keyword, [app()->getLocale()]))
            ->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->latest()
            ->paginate(8)
            ->withQueryString(); // giữ ?category= & ?q= khi chuyển trang

        return view('blog', [
            'featured' => $featured,
            'posts' => $posts,
            // Bỏ các chuyên mục nay là trang tĩnh (vd. Chương trình học) và bản tiếng Anh của chúng; mục con vẫn giữ
            'categories' => Category::query()
                ->whereNotIn('slug', self::STATIC_PAGE_CATEGORIES)
                ->where(fn ($q) => $q->whereNull('translation_of_id')
                    ->orWhereNotIn('translation_of_id', Category::whereIn('slug', self::STATIC_PAGE_CATEGORIES)->select('id')))
                ->get(),
            'activeCategory' => $categoryId,
            'q' => $keyword,
            'latestPosts' => $this->latestPosts(),
        ]);
    }
}
