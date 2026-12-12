<?php

namespace Tests\Feature;

use App\Filament\Resources\ChatbotCatalogFiles\Pages\CreateChatbotCatalogFile;
use App\Filament\Resources\ChatbotCatalogFiles\Pages\ListChatbotCatalogFiles;
use App\Models\ChatbotCatalogFile;
use App\Models\User;
use App\Support\ChatbotCatalogInspector;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ChatbotCatalogFileTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-chatbot-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.chatbot.knowledge_token_hash' => hash('sha256', self::TOKEN)]);
        Storage::fake(ChatbotCatalogFile::DISK);
    }

    /** File Excel tối thiểu (chuỗi inline) với các sheet/dòng cho trước. */
    private function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cat').'.xlsx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $wb = $rels = '';
        $i = 0;
        foreach ($sheets as $name => $rows) {
            $i++;
            $wb .= "<sheet name=\"{$name}\" sheetId=\"{$i}\" r:id=\"rId{$i}\"/>";
            $rels .= "<Relationship Id=\"rId{$i}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>";
            $xml = '';
            foreach ($rows as $r => $row) {
                $xml .= '<row r="'.($r + 1).'">';
                foreach (array_values($row) as $c => $v) {
                    $xml .= '<c r="'.chr(65 + $c).($r + 1).'" t="inlineStr"><is><t>'.htmlspecialchars((string) $v).'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString("xl/worksheets/sheet{$i}.xml", '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xml.'</sheetData></worksheet>');
        }
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$wb.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>');
        $zip->close();

        return $path;
    }

    private function validSheets(): array
    {
        return [
            'DM_KHU_VUC' => [['code', 'name', 'name_display', 'is_active'], ['BY', 'Bayern', 'Bayern (Bavaria)', 1], ['BE', 'Berlin', 'Berlin', 1], ['XX', 'Old', 'Old', 0]],
            'DM_TRUONG' => [['code', 'name', 'region_code', 'city', 'is_active'], ['TUM', 'TU München', 'BY', 'München', 1]],
        ];
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN', 'active' => true]));
        Filament::setCurrentPanel('admin');
    }

    public function test_inspector_counts_active_rows_and_reports_missing_parts(): void
    {
        $this->assertSame(['regions' => 2, 'schools' => 1], ChatbotCatalogInspector::inspect($this->xlsx($this->validSheets())));

        $sheets = $this->validSheets();
        unset($sheets['DM_TRUONG']);
        $this->assertInspectFails($sheets, 'Thiếu sheet DM_TRUONG');

        $sheets = $this->validSheets();
        $sheets['DM_TRUONG'][0][2] = 'bang';
        $this->assertInspectFails($sheets, 'thiếu cột: region_code');

        $notZip = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($notZip, 'hello');
        $this->expectException(RuntimeException::class);
        ChatbotCatalogInspector::inspect($notZip);
    }

    public function test_inspector_reads_real_chatbot_file(): void
    {
        $real = base_path('../viger_chatbot/data/DU_LIEU_16_BANG_390_TRUONG_DA_CHUAN_HOA.xlsx');
        if (! is_file($real)) {
            $this->markTestSkipped('Không có thư mục viger_chatbot');
        }
        $this->assertSame(['regions' => 16, 'schools' => 390], ChatbotCatalogInspector::inspect($real));
    }

    private function assertInspectFails(array $sheets, string $message): void
    {
        try {
            ChatbotCatalogInspector::inspect($this->xlsx($sheets));
            $this->fail('Phải báo lỗi');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_admin_uploads_valid_file_and_it_becomes_active(): void
    {
        $this->actingAsAdmin();
        $old = ChatbotCatalogFile::create(['original_name' => 'cu.xlsx', 'path' => 'chatbot-catalog/cu.xlsx', 'size' => 1,
            'sha256' => str_repeat('a', 64), 'region_count' => 16, 'school_count' => 390, 'is_active' => true]);

        Livewire::test(CreateChatbotCatalogFile::class)
            ->fillForm([
                'path' => UploadedFile::fake()->createWithContent('moi.xlsx', file_get_contents($this->xlsx($this->validSheets()))),
                'note' => 'Thêm TUM',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $new = ChatbotCatalogFile::latest('id')->first();
        $this->assertNotSame($old->id, $new->id);
        $this->assertTrue($new->is_active);
        $this->assertFalse($old->fresh()->is_active);
        $this->assertSame([2, 1, 'moi.xlsx'], [$new->region_count, $new->school_count, $new->original_name]);
        Storage::disk(ChatbotCatalogFile::DISK)->assertExists($new->path);

        Livewire::test(ListChatbotCatalogFiles::class)->assertOk()->assertSee('moi.xlsx');
    }

    public function test_invalid_upload_is_rejected_and_not_saved(): void
    {
        $this->actingAsAdmin();
        $sheets = $this->validSheets();
        unset($sheets['DM_KHU_VUC']);

        Livewire::test(CreateChatbotCatalogFile::class)
            ->fillForm(['path' => UploadedFile::fake()->createWithContent('sai.xlsx', file_get_contents($this->xlsx($sheets)))])
            ->call('create')
            ->assertNotified('File không hợp lệ, chưa lưu');

        $this->assertSame(0, ChatbotCatalogFile::count());
    }

    public function test_api_requires_token_serves_active_file_with_etag(): void
    {
        $url = route('api.chatbot.catalog');
        $this->get($url)->assertUnauthorized();
        $this->withToken(self::TOKEN)->get($url)->assertNotFound();

        $content = file_get_contents($this->xlsx($this->validSheets()));
        Storage::disk(ChatbotCatalogFile::DISK)->put('chatbot-catalog/a.xlsx', $content);
        $file = ChatbotCatalogFile::create(['original_name' => 'a.xlsx', 'path' => 'chatbot-catalog/a.xlsx', 'size' => strlen($content),
            'sha256' => hash('sha256', $content), 'region_count' => 2, 'school_count' => 1]);
        $file->activate();

        $res = $this->withToken(self::TOKEN)->get($url)->assertOk();
        $this->assertSame('"'.$file->sha256.'"', $res->headers->get('ETag'));
        $this->assertSame($content, $res->streamedContent());

        $this->withToken(self::TOKEN)->withHeader('If-None-Match', '"'.$file->sha256.'"')->get($url)->assertStatus(304);
    }

    public function test_template_download_is_valid_and_prefers_active_file(): void
    {
        // Bản mẫu đi kèm web đúng định dạng file tải lên
        $this->assertSame(['regions' => 16, 'schools' => 390],
            ChatbotCatalogInspector::inspect(resource_path(ListChatbotCatalogFiles::TEMPLATE)));

        $this->actingAsAdmin();
        Livewire::test(ListChatbotCatalogFiles::class)->callAction('template')
            ->assertFileDownloaded('mau_du_lieu_bang_truong.xlsx');

        Storage::disk(ChatbotCatalogFile::DISK)->put('chatbot-catalog/dang-dung.xlsx', 'x');
        ChatbotCatalogFile::create(['original_name' => 'dang-dung.xlsx', 'path' => 'chatbot-catalog/dang-dung.xlsx', 'size' => 1,
            'sha256' => str_repeat('b', 64), 'region_count' => 16, 'school_count' => 390, 'is_active' => true]);
        Livewire::test(ListChatbotCatalogFiles::class)->callAction('template')
            ->assertFileDownloaded('du_lieu_bang_truong_dang_dung.xlsx');
    }
}
