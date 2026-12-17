<?php
declare(strict_types=1);

return [
    'default'      => $_ENV['QUEUE_DRIVER'] ?? 'file',
    'failed_table' => 'failed_jobs',

    'stores' => [
        'file' => [
            'driver' => 'file',
            'path'   => dirname(__DIR__) . '/Storage/queue',
            'prefix' => 'queue_',
        ],

        'database' => [
            'driver' => 'database',
            'table'  => 'jobs',
        ],

        'array' => [
            'driver' => 'array',
        ],
    ],

    /**
     * ترتیب پردازش queue ها در Worker.
     * هر چی بالاتر، اولویت بالاتر.
     */
    'worker_queues' => ['high', 'default', 'low'],
];