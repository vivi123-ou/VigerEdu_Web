<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupSiteTest extends TestCase
{
    private string $dir;

    private string $db;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // Thư mục storage tạm: test không bao giờ đụng tới bản sao lưu thật trong storage/app/backups
        $this->storage = sys_get_temp_dir().'/viger-backup-test-'.uniqid();
        @mkdir($this->storage.'/framework', 0777, true);
        $this->app->useStoragePath($this->storage);
        $this->dir = storage_path('app/backups');
        $this->db = storage_path('framework/testing-backup.sqlite');
        file_put_contents($this->db, 'SQLite format 3 test');
        config([
            'backup.keep_only_latest' => false,
            'database.connections.backup_test' => ['driver' => 'sqlite', 'database' => $this->db],
            'database.default' => 'backup_test',
        ]);
        $this->cleanBackups();
    }

    protected function tearDown(): void
    {
        $this->cleanBackups();
        @unlink($this->db);
        \Illuminate\Support\Facades\File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function cleanBackups(): void
    {
        foreach (glob($this->dir.'/viger-*') ?: [] as $file) {
            @unlink($file);
        }
    }

    public function test_backup_creates_database_file_and_copies_to_external_disk(): void
    {
        Storage::fake('backup_remote');
        config(['backup.disk' => 'backup_remote']);

        $this->artisan('viger:backup', ['--no-uploads' => true])->assertSuccessful();

        $files = glob($this->dir.'/viger-db-*.sql.gz');
        $this->assertCount(1, $files);
        $this->assertSame('SQLite format 3 test', gzdecode(file_get_contents($files[0])));
        Storage::disk('backup_remote')->assertExists('viger-web/'.basename($files[0]));
    }

    public function test_backup_zips_uploads(): void
    {
        $dir = storage_path('app/public/backup-test');
        @mkdir($dir, 0777, true);
        file_put_contents($dir.'/anh.jpg', 'img');

        try {
            $this->artisan('viger:backup')->assertSuccessful();
        } finally {
            @unlink($dir.'/anh.jpg');
            @rmdir($dir);
        }

        $zips = glob($this->dir.'/viger-uploads-*.zip');
        $this->assertCount(1, $zips);
        $zip = new \ZipArchive;
        $zip->open($zips[0]);
        $this->assertSame('img', $zip->getFromName('storage/app/public/backup-test/anh.jpg'));
        $zip->close();
    }

    public function test_old_backups_are_pruned_but_weekly_copies_kept(): void
    {
        @mkdir($this->dir, 0700, true);
        $recent = $this->dir.'/viger-db-recent.sql.gz';
        $weekly = $this->dir.'/viger-db-weekly.sql.gz';
        $ancient = $this->dir.'/viger-db-ancient.sql.gz';
        foreach ([$recent => 3, $weekly => 20, $ancient => 120] as $file => $days) {
            file_put_contents($file, 'x');
            touch($file, now()->subDays($days)->getTimestamp());
        }

        $this->artisan('viger:backup', ['--no-uploads' => true])->assertSuccessful();

        $this->assertFileExists($recent);
        $this->assertFileExists($weekly);
        $this->assertFileDoesNotExist($ancient);
    }

    public function test_old_backups_on_external_disk_are_pruned(): void
    {
        $remote = Storage::fake('backup_remote');
        config(['backup.disk' => 'backup_remote']);
        $remote->put('viger-web/viger-db-old.sql.gz', 'x');
        touch($remote->path('viger-web/viger-db-old.sql.gz'), now()->subDays(120)->getTimestamp());
        $remote->put('viger-web/ghi-chu.txt', 'x');
        touch($remote->path('viger-web/ghi-chu.txt'), now()->subDays(120)->getTimestamp());

        $this->artisan('viger:backup', ['--no-uploads' => true])->assertSuccessful();

        $remote->assertMissing('viger-web/viger-db-old.sql.gz');
        $remote->assertExists('viger-web/ghi-chu.txt');
        $this->assertCount(1, glob($remote->path('viger-web').'/viger-db-*.sql.gz'));
    }

    public function test_keep_only_latest_replaces_previous_backups(): void
    {
        $remote = Storage::fake('backup_remote');
        config(['backup.disk' => 'backup_remote', 'backup.keep_only_latest' => true]);
        @mkdir($this->dir, 0700, true);
        file_put_contents($this->dir.'/viger-db-20200101-000000.sql.gz', 'x');
        touch($this->dir.'/viger-db-20200101-000000.sql.gz', now()->subHour()->getTimestamp());
        $remote->put('viger-web/viger-db-20200101-000000.sql.gz', 'x');
        touch($remote->path('viger-web/viger-db-20200101-000000.sql.gz'), now()->subHour()->getTimestamp());

        $this->artisan('viger:backup', ['--no-uploads' => true])->assertSuccessful();

        $this->assertCount(1, glob($this->dir.'/viger-db-*.sql.gz'));
        $this->assertFileDoesNotExist($this->dir.'/viger-db-20200101-000000.sql.gz');
        $this->assertCount(1, glob($remote->path('viger-web').'/viger-db-*.sql.gz'));
        $remote->assertMissing('viger-web/viger-db-20200101-000000.sql.gz');
    }
}
