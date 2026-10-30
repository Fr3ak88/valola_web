<?php

declare(strict_types=1);

return [
    'max_payload_chars' => 102_400,

    'max_failed_attempts' => (int) env('OTL_MAX_FAILED_ATTEMPTS', 5),

    'link_expiry_default' => 1_440,

    'request_expiry_default' => 10_080,

    'answer_retention_days' => (int) env('OTL_ANSWER_RETENTION_DAYS', 7),

    'link_expiry' => [
        60 => '1 Stunde',
        1_440 => '1 Tag',
        10_080 => '7 Tage',
    ],

    'request_expiry' => [
        1_440 => '1 Tag',
        10_080 => '7 Tage',
        43_200 => '30 Tage',
    ],

    'files' => [
        'disk' => env('OTL_FILES_DISK', 'local'),
        'chunk_size' => (int) env('OTL_FILES_CHUNK_SIZE', 5 * 1024 * 1024),
        'max_files' => (int) env('OTL_FILES_MAX_FILES', 100),
        'max_file_bytes' => (int) env('OTL_FILES_MAX_FILE_BYTES', 100 * 1024 ** 3),
        'tenant_quota_bytes' => (int) env('OTL_FILES_TENANT_QUOTA_BYTES', 100 * 1024 ** 3),
        'targets_per_request' => (int) env('OTL_FILES_TARGETS_PER_REQUEST', 10),
        'transfer_url_minutes' => (int) env('OTL_FILES_TRANSFER_URL_MINUTES', 15),
        'upload_timeout_hours' => (int) env('OTL_FILES_UPLOAD_TIMEOUT_HOURS', 24),
        'download_window_hours' => (int) env('OTL_FILES_DOWNLOAD_WINDOW_HOURS', 24),
    ],
];
