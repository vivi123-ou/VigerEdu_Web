<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * Sao lưu web: database (bài viết, chuyên mục, cài đặt, tài khoản...) + ảnh/tệp tải lên.
 *   storage/app/backups/viger-db-YYYYmmdd-HHiiss.sql.gz      (MySQL: mysqldump; SQLite: chép file)
 *   storage/app/backups/viger-uploads-YYYYmmdd-HHiiss.zip    (storage/app/public)
 * Giữ mọi bản trong backup.keep_days ngày, thêm mỗi tuần một bản trong backup.keep_weeks tuần; chép sang ổ BACKUP_DISK nếu có.
 * Mật khẩu MySQL đưa qua file cấu hình tạm, không nằm trên dòng lệnh.
 *
 * Khôi phục:  gunzip < viger-db-....sql.gz | mysql -u <user> -p <database>
 *             unzip viger-uploads-....zip -d <thư mục gốc web>
 */
class BackupSite extends Command
{
    protected $signature = 'viger:backup {--no-uploads : Chỉ sao lưu database, bỏ qua ảnh tải lên}';

    protected $description = 'Sao lưu database và ảnh tải lên, xóa bản cũ, chép sang ổ ngoài nếu có';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $stamp = now()->format('Ymd-His');
        $files = [];

        try {
            $files[] = $this->backupDatabase($dir.'/viger-db-'.$stamp.'.sql.gz');
            if (! $this->option('no-uploads')) {
                if ($zip = $this->backupUploads($dir.'/viger-uploads-'.$stamp.'.zip')) {
                    $files[] = $zip;
                }
            }
        } catch (Throwable $e) {
            foreach ($files as $file) {
                @unlink($file);
            }
            $this->error('Sao lưu lỗi: '.$e->getMessage());
            report(new RuntimeException('Sao lưu web lỗi: '.$e->getMessage()));

            return self::FAILURE;
        }

        $uploadFailed = false;
        if (filled($disk = config('backup.disk'))) {
            foreach ($files as $file) {
                try {
                    $stream = fopen($file, 'rb');
                    Storage::disk($disk)->writeStream('viger-web/'.basename($file), $stream);
                    is_resource($stream) && fclose($stream);
                } catch (Throwable $e) {
                    $this->warn('Không chép được '.basename($file).' sang ổ "'.$disk.'": '.$e->getMessage());
                    report($e);
                    $uploadFailed = true;
                }
            }
        }

        $keepDays = max(1, (int) config('backup.keep_days', 14));
        $keepWeeks = max(0, (int) config('backup.keep_weeks', 8));
        $removed = $this->prune($dir, $keepDays, $keepWeeks);
        // Chép lên ổ ngoài lỗi => giữ nguyên các bản cũ trên đó
        if (filled($disk) && ! $uploadFailed) {
            $removed += $this->pruneRemote((string) $disk, $keepDays, $keepWeeks);
        }

        foreach ($files as $file) {
            $this->info('Đã sao lưu: '.basename($file).' ('.max(1, round(filesize($file) / 1024)).' KB)');
        }
        $this->line('Đã xóa '.$removed.' bản cũ.');

        return self::SUCCESS;
    }

    private function backupDatabase(string $file): string
    {
        $connection = (string) config('database.default');
        $config = (array) config("database.connections.{$connection}");

        match ($config['driver'] ?? null) {
            'mysql', 'mariadb' => $this->mysqlDump($config, $file),
            'sqlite' => $this->sqliteCopy($config, $file),
            default => throw new RuntimeException('Chưa hỗ trợ sao lưu loại database: '.($config['driver'] ?? '?')),
        };

        return $file;
    }

    /** Ghi thẳng kết quả mysqldump vào file nén (không giữ cả database trong bộ nhớ). */
    private function mysqlDump(array $config, string $file): void
    {
        $cnf = tempnam(sys_get_temp_dir(), 'vgb');
        $esc = fn ($v) => str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $v);
        file_put_contents($cnf, "[client]\nuser=\"{$esc($config['username'] ?? '')}\"\npassword=\"{$esc($config['password'] ?? '')}\"\n"
            .(filled($config['unix_socket'] ?? null)
                ? "socket=\"{$esc($config['unix_socket'])}\"\n"
                : "host=\"{$esc($config['host'] ?? '127.0.0.1')}\"\nport=".((int) ($config['port'] ?? 3306))."\n"));

        $gz = gzopen($file, 'wb6');
        try {
            $process = new Process([
                (string) config('backup.mysqldump', 'mysqldump'), '--defaults-extra-file='.$cnf,
                '--single-transaction', '--quick', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4',
                (string) $config['database'],
            ]);
            $process->setTimeout(1800);
            $error = '';
            $process->run(function (string $type, string $buffer) use ($gz, &$error) {
                $type === Process::OUT ? gzwrite($gz, $buffer) : $error .= $buffer;
            });
            if (! $process->isSuccessful()) {
                throw new RuntimeException('mysqldump: '.trim($error ?: 'mã lỗi '.$process->getExitCode()));
            }
        } catch (Throwable $e) {
            gzclose($gz);
            $gz = null;
            @unlink($file);
            throw $e;
        } finally {
            $gz && gzclose($gz);
            @unlink($cnf);
        }
    }

    private function sqliteCopy(array $config, string $file): void
    {
        $path = (string) ($config['database'] ?? '');
        if ($path === ':memory:' || ! is_file($path)) {
            throw new RuntimeException('Không tìm thấy file database SQLite.');
        }

        $in = fopen($path, 'rb');
        $gz = gzopen($file, 'wb6');
        while (! feof($in)) {
            gzwrite($gz, (string) fread($in, 1 << 20));
        }
        fclose($in);
        gzclose($gz);
    }

    /** Nén ảnh/tệp tải lên. Trả về null (kèm cảnh báo) nếu máy chủ thiếu ZipArchive hoặc không có gì để nén. */
    private function backupUploads(string $file): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            $this->warn('Máy chủ chưa bật PHP zip: bỏ qua sao lưu ảnh tải lên.');

            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Không tạo được file nén ảnh tải lên.');
        }

        $count = 0;
        foreach ((array) config('backup.upload_dirs', []) as $relative) {
            // "storage/..." theo thư mục storage đang dùng (có thể khác base_path/storage)
            $root = str_starts_with($relative, 'storage/') ? storage_path(substr($relative, 8)) : base_path($relative);
            if (! is_dir($root)) {
                continue;
            }
            $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($items as $item) {
                if ($item->isFile() && $item->getFilename() !== '.gitignore') {
                    $zip->addFile($item->getPathname(), trim($relative, '/').'/'.str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1)));
                    $count++;
                }
            }
        }

        if ($count === 0) {
            $zip->close();
            @unlink($file);

            return null;
        }

        if (! $zip->close()) {
            throw new RuntimeException('Không ghi được file nén ảnh tải lên.');
        }

        return $file;
    }

    /** Xóa bản cũ trên ổ ngoài (vd. Google Drive) theo cùng quy tắc giữ bản. */
    private function pruneRemote(string $disk, int $keepDays, int $keepWeeks): int
    {
        try {
            $storage = Storage::disk($disk);
            $times = [];
            foreach ($storage->files('viger-web') as $path) {
                if (preg_match('/^viger-(db|uploads)-/', basename($path))) {
                    $times[$path] = $storage->lastModified($path);
                }
            }

            $removed = 0;
            foreach (['db', 'uploads'] as $kind) {
                $group = array_filter($times, fn ($t, $p) => str_starts_with(basename($p), "viger-{$kind}-"), ARRAY_FILTER_USE_BOTH);
                foreach ($this->expired($group, $keepDays, $keepWeeks) as $path) {
                    $storage->delete($path);
                    $removed++;
                }
            }

            return $removed;
        } catch (Throwable $e) {
            $this->warn('Không dọn được bản cũ trên ổ "'.$disk.'": '.$e->getMessage());
            report($e);

            return 0;
        }
    }

    /**
     * @param  array<string, int>  $times  đường dẫn => thời điểm
     * @return list<string> các đường dẫn cần xóa
     */
    private function expired(array $times, int $keepDays, int $keepWeeks): array
    {
        arsort($times);

        // Chỉ giữ bản mới nhất (BACKUP_KEEP_ONLY_LATEST=true): bản mới thay thế bản cũ
        if (config('backup.keep_only_latest')) {
            return array_slice(array_keys($times), 1);
        }

        $dailyLimit = now()->subDays($keepDays)->getTimestamp();
        $weeklyLimit = now()->subWeeks($keepWeeks)->getTimestamp();
        $weeksKept = [];
        $expired = [];

        foreach ($times as $path => $time) {
            if ($time >= $dailyLimit) {
                continue;
            }
            $week = date('o-W', $time);
            if ($time >= $weeklyLimit && ! isset($weeksKept[$week])) {
                $weeksKept[$week] = true;

                continue;
            }
            $expired[] = $path;
        }

        return $expired;
    }

    /** Giữ mọi bản trong $keepDays ngày; bản cũ hơn thì mỗi tuần giữ bản mới nhất, trong $keepWeeks tuần. Mỗi loại tính riêng. */
    private function prune(string $dir, int $keepDays, int $keepWeeks): int
    {
        $removed = 0;
        foreach (['viger-db-*.sql.gz', 'viger-uploads-*.zip'] as $pattern) {
            $times = [];
            foreach (glob($dir.'/'.$pattern) ?: [] as $file) {
                $times[$file] = filemtime($file);
            }
            foreach ($this->expired($times, $keepDays, $keepWeeks) as $file) {
                @unlink($file);
                $removed++;
            }
        }

        return $removed;
    }
}
