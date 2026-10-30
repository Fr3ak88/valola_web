<?php

return [
    'disk' => env('DMS_DISK', 'local'),
    's3_bucket_prefix' => env('DMS_S3_BUCKET_PREFIX', 'tenant-'),
];
