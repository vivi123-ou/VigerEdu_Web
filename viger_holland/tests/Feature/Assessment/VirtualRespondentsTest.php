<?php

namespace Tests\Feature\Assessment;

use App\Models\User;
use App\Modules\Assessment\Models\TestSession;
use App\Modules\Assessment\Services\AssessmentService;
use App\Modules\Assessment\Support\TestConfig;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\QuestionBankSeeder;
use Database\Seeders\TestConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bài làm ảo đi đúng đường làm bài thật (phát đề 36 câu → trả lời → chấm), kiểm tra phần "Độ tin cậy bài làm"
 * ở trang Cấu hình đề thi: khách làm kỹ thì "Tin cậy"; chọn một kiểu, bấm quá nhanh, bấm vội thì báo đúng mức;
 * quản trị viên đổi con số ở trang cấu hình thì lượt làm bài sau chấm theo con số mới.
 */
class VirtualRespondentsTest extends TestCase
{
    use RefreshDatabase;

    /** Câu trả lời khác nhau theo nhóm, giống người làm thật (không chọn một kiểu). */
    private const VARIED = [
        'R' => [4, 3, 5, 2, 4, 3], 'I' => [5, 4, 5, 3, 4, 5], 'A' => [2, 3, 1, 3, 2, 4],
        'S' => [4, 5, 3, 4, 5, 4], 'E' => [3, 2, 3, 1, 2, 3], 'C' => [1, 2, 3, 2, 1, 2],
    ];

    private AssessmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, QuestionBankSeeder::class, TestConfigSeeder::class]);
        $this->service = app(AssessmentService::class);
    }

    public function test_careful_customer_is_reliable(): void
    {
        $done = $this->take(fn (int $i, string $group, int $n) => [self::VARIED[$group][$n], 5000]);

        $this->assertSame('Tin cậy', $done->reliability);
        $this->assertSame([], $this->flags($done));
    }

    public function test_customer_who_picks_the_same_star_for_everything_is_not_reliable(): void
    {
        $done = $this->take(fn () => [3, 5000]);

        $this->assertSame('Chưa đủ tin cậy', $done->reliability);
        $this->assertSame(['mot_muc_chiem', 'chuoi_giong_nhau'], $this->flags($done));
    }

    public function test_customer_who_clicks_too_fast_through_the_whole_test_is_not_reliable(): void
    {
        // Trung bình 1,5 giây / câu: dưới mức 2 giây nhưng không câu nào dưới 1 giây (không tính là "bấm vội").
        $done = $this->take(fn (int $i, string $group, int $n) => [self::VARIED[$group][$n], 1500]);

        $this->assertSame('Chưa đủ tin cậy', $done->reliability);
        $this->assertSame(['qua_nhanh'], $this->flags($done));
    }

    public function test_customer_with_a_rushed_stretch_needs_a_second_look(): void
    {
        $done = $this->take(fn (int $i, string $group, int $n) => [self::VARIED[$group][$n], $i >= 10 && $i < 16 ? 500 : 5000]);

        $this->assertSame('Cần xem lại', $done->reliability);
        $this->assertSame(['doan_bam_voi'], $this->flags($done));
    }

    public function test_changing_the_numbers_in_admin_changes_the_next_customers_result(): void
    {
        $rushed = fn (int $i, string $group, int $n) => [self::VARIED[$group][$n], $i >= 10 && $i < 16 ? 500 : 5000];
        $before = $this->take($rushed);

        // Quản trị viên đổi "Bấm vội: bao nhiêu câu bấm vội liền nhau thì báo" từ 5 lên 8.
        TestConfig::save(array_replace(TestConfig::current(), ['rushed_run' => 8]), User::factory()->create(), 'Bấm vội: 5 → 8');
        $after = $this->take($rushed);

        $this->assertSame('Cần xem lại', $before->fresh()->reliability, 'Kết quả cũ giữ nguyên');
        $this->assertSame('Tin cậy', $after->reliability, '6 câu vội liền nhau chưa tới mốc 8 nên không báo');
    }

    /**
     * Một lượt làm bài ảo: $answer(thứ tự câu, nhóm, câu thứ mấy của nhóm) trả về [số sao, mili giây].
     *
     * @param  callable(int, string, int): array{0: int, 1: int}  $answer
     */
    private function take(callable $answer): TestSession
    {
        $session = $this->service->start();
        $answers = [];
        $used = [];

        foreach ($session->sessionQuestions()->orderBy('display_order')->get()->values() as $i => $item) {
            $n = $used[$item->group] = ($used[$item->group] ?? -1) + 1;
            [$value, $ms] = $answer($i, $item->group, $n);
            $answers[$item->question_id] = ['value' => $value, 'ms' => $ms];
        }

        return $this->service->finish($session, $answers);
    }

    /**
     * @return list<string>
     */
    private function flags(TestSession $session): array
    {
        return array_column($session->result['quality']['flags'] ?? [], 'code');
    }
}
