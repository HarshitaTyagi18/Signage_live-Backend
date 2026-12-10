<?php

return [
    'admin_username' => env('ADMIN_USERNAME', 'admin'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'code_expiry_minutes' => (int) env('CODE_EXPIRY_MINUTES', 10),
    'instagram_downloader_path' => env('INSTAGRAM_DOWNLOADER_PATH', base_path('bin/yt-dlp.exe')),
    'instagram_download_timeout' => (int) env('INSTAGRAM_DOWNLOAD_TIMEOUT', 120),
];
