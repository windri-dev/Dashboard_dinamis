<?php

return [
    'storage' => [
        'disk' => env('DYNAMIC_TABLES_STORAGE_DISK', 'public'),
        'image_path' => env('DYNAMIC_TABLES_IMAGE_PATH', 'uploads/images'),
        'file_path' => env('DYNAMIC_TABLES_FILE_PATH', 'uploads/files'),
    ],
    'api' => [
        'version' => 'v1',
    ],
];
