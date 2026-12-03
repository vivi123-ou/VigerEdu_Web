<?php

namespace Tests\Feature\Schools;

use App\Modules\Assessment\Models\Major;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolProgram;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SchoolProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * File trường ↔ ngành Thầy duyệt (03/12/2026) tự nạp vào "Ngành của trường"; mỗi file nạp một lần để admin sửa tay không bị đè.
 */
class SchoolProgramSeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_approved_batch_is_loaded_with_verified_marks_and_dual_programs_kept_apart(): void
    {
        $this->assertSame(32, SchoolProgram::count(), 'Đợt 1 (MAJ001–MAJ008): đủ 32 dòng, không dòng nào bị bỏ qua');
        $this->assertSame(28, SchoolProgram::where('is_verified', true)->count());
        $this->assertSame(4, SchoolProgram::where('note', 'like', '%Link hỏng%')->where('is_verified', false)->count());

        $darmstadt = School::where('name', 'Hochschule Darmstadt')->sole();
        $mechatronik = Major::where('code', 'MAJ002')->sole();
        $this->assertEqualsCanonicalizing(['Bachelor', 'Bachelor (dual)'],
            SchoolProgram::where('school_id', $darmstadt->id)->where('major_id', $mechatronik->id)->pluck('degree')->all());
    }

    public function test_admin_hand_edits_survive_running_the_seeder_again(): void
    {
        $program = SchoolProgram::query()->whereHas('major', fn ($q) => $q->where('code', 'MAJ001'))->firstOrFail();
        $otherMajor = Major::where('code', 'MAJ020')->sole();

        // Admin thay ngành bằng ngành khác và bỏ một dòng.
        $program->update(['major_id' => $otherMajor->id, 'note' => 'Admin sửa tay']);
        $removed = SchoolProgram::query()->whereKeyNot($program->id)->firstOrFail();
        $removed->delete();

        $this->seed(SchoolProgramSeeder::class);

        $this->assertSame(31, SchoolProgram::count(), 'Dòng admin đã bỏ không bị nạp lại');
        $this->assertSame($otherMajor->id, $program->fresh()->major_id);
        $this->assertSame('Admin sửa tay', $program->fresh()->note);
    }

    public function test_counselor_lookup_lists_schools_for_a_major(): void
    {
        $major = Major::where('code', 'MAJ001')->sole();

        $this->assertSame(9, $major->programs()->count());
        $this->assertTrue($major->programs()->with('school')->get()->every(fn (SchoolProgram $p) => filled($p->url) && $p->school !== null));
    }
}
