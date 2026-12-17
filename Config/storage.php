<?php
declare(strict_types=1);

$base = dirname(__DIR__);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk is set as the default since it
    | requires no additional configuration and works out of the box.
    |
    | Supported: "local", "public", "s3", "ftp", "sftp"
    |
    */
    'default' => $_ENV['FILESYSTEM_DRIVER'] ?? 'local',

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    */
    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => $base . '/Storage/app',
            'throw' => false,
            'visibility' => 'private',
        ],

        'public' => [
            'driver' => 'local',
            'root' => $base . '/public/storage',
            'url' => $_ENV['APP_URL'] ?? 'http://localhost' . '/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        'uploads' => [
            'driver' => 'local',
            'root' => $base . '/Storage/uploads',
            'url' => ($_ENV['APP_URL'] ?? 'http://localhost') . '/uploads',
            'visibility' => 'public',
            'throw' => false,
        ],

        'cache' => [
            'driver' => 'local',
            'root' => $base . '/Storage/cache',
            'throw' => false,
            'visibility' => 'private',
        ],

        'logs' => [
            'driver' => 'local',
            'root' => $base . '/Storage/logs',
            'throw' => false,
            'visibility' => 'private',
        ],

        // Example S3 configuration (uncomment and configure to use)
        /*
        's3' => [
            'driver' => 's3',
            'key' => $_ENV['AWS_ACCESS_KEY_ID'] ?? '',
            'secret' => $_ENV['AWS_SECRET_ACCESS_KEY'] ?? '',
            'region' => $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
            'bucket' => $_ENV['AWS_BUCKET'] ?? '',
            'url' => $_ENV['AWS_URL'] ?? null,
            'endpoint' => $_ENV['AWS_ENDPOINT'] ?? null,
            'use_path_style_endpoint' => false,
            'throw' => false,
            'visibility' => 'private',
        ],
        */

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when
    | running the storage:link command. This is useful for linking the
    | public disk to the public directory for serving uploaded files.
    |
    */
    'links' => [
        $base . '/public/storage' => $base . '/Storage/app/public',
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload Validation Defaults
    |--------------------------------------------------------------------------
    |
    | Default validation rules for file uploads.
    |
    */
    'upload' => [
        'max_size' => 10240, // 10MB in KB
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            'text/plain',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'doc', 'docx'],
    ],
];