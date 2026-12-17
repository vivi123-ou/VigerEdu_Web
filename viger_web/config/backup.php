<?php

/*
| Sao lưu web (php artisan viger:backup, mỗi đêm 02:00 — máy chủ cần cron: * * * * * php artisan schedule:run).
| Bản sao nằm ở storage/app/backups: viger-db-*.sql.gz (database) và viger-uploads-*.zip (ảnh tải lên).
*/
return [
    // Tên ổ trong config/filesystems.php để chép thêm bản sao ra ngoài máy chủ (vd. google, s3, ftp). Trống = chỉ lưu trên máy chủ.
    // Google Drive (BACKUP_DISK=google) cần GOOGLE_DRIVE_CLIENT_ID, _CLIENT_SECRET, _REFRESH_TOKEN, _FOLDER_ID:
    //   1. console.cloud.google.com: tạo project, bật "Google Drive API", tạo OAuth client loại "Web application",
    //      thêm Redirect URI https://developers.google.com/oauthplayground
    //   2. developers.google.com/oauthplayground: bánh răng => "Use your own OAuth credentials" (dán client id/secret),
    //      chọn scope https://www.googleapis.com/auth/drive,
    //      đăng nhập tài khoản Google sở hữu thư mục, "Exchange authorization code for tokens" => lấy Refresh token
    //   3. Đặt OAuth consent screen ở trạng thái "In production" (để Testing thì refresh token hết hạn sau 7 ngày).
    //   4. Tạo thư mục trên Drive, ID là đoạn cuối URL (drive.google.com/drive/folders/<ID>).
    'disk' => env('BACKUP_DISK'),

    // Đường dẫn chương trình mysqldump (trên Windows/Herd có thể cần đường dẫn đầy đủ).
    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

    // true = mỗi lần sao lưu chỉ giữ bản mới nhất (thay thế bản cũ, trên máy chủ và ổ ngoài); bỏ qua keep_days/keep_weeks.
    'keep_only_latest' => (bool) env('BACKUP_KEEP_ONLY_LATEST', true),

    // Giữ mọi bản trong N ngày; cũ hơn thì giữ mỗi tuần một bản trong N tuần (0 = không giữ).
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
    'keep_weeks' => (int) env('BACKUP_KEEP_WEEKS', 8),

    // Thư mục ảnh/tệp tải lên được nén kèm (đường dẫn tính từ thư mục gốc của web).
    'upload_dirs' => ['storage/app/public'],
];
