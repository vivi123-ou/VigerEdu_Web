<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostViewsTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(): Post
    {
        return Post::create([
            'title' => ['vi' => 'Bài đếm lượt xem'],
            'slug' => 'bai-dem-luot-xem',
            'content' => ['vi' => '<p>Nội dung</p>'],
            'status' => PostStatus::Published,
        ]);
    }

    public function test_view_counts_once_per_session_and_shows_eye_icon(): void
    {
        $post = $this->makePost();
        $post->forceFill(['views' => 1234])->save();
        $updatedAt = $post->fresh()->updated_at;

        $this->get('/bai-viet/bai-dem-luot-xem')->assertOk()->assertSee('1.235')->assertSee('lượt xem');
        $this->get('/bai-viet/bai-dem-luot-xem')->assertOk();

        $this->assertSame(1235, $post->fresh()->views);
        $this->assertEquals($updatedAt, $post->fresh()->updated_at);
    }

    public function test_bots_and_admins_are_not_counted(): void
    {
        $post = $this->makePost();

        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/bai-viet/bai-dem-luot-xem')->assertOk();
        $this->actingAs(User::factory()->create())->get('/bai-viet/bai-dem-luot-xem')->assertOk();

        $this->assertSame(0, $post->fresh()->views);
    }
}
