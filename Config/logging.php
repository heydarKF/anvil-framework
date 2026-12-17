<?php
declare(strict_types=1);

$base = dirname(__DIR__);
$logs = $base . '/Storage/logs';

return [
    'default' => $_ENV['LOG_CHANNEL'] ?? 'app',

    'channels' => [
        'app' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'app',
            'level'    => $_ENV['LOG_LEVEL'] ?? 'debug',
            'format'   => 'line',
            'retention' => 14,
        ],

        'auth' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'auth',
            'level'    => 'info',
            'format'   => 'line',
            'retention' => 30,
        ],

        'db' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'db',
            'level'    => 'warning',
            'format'   => 'line',
            'retention' => 7,
        ],

        'queue' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'queue',
            'level'    => 'info',
            'format'   => 'line',
            'retention' => 14,
        ],

        'ai' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'ai',
            'level'    => 'debug',
            'format'   => 'json',
            'retention' => 7,
        ],

        'security' => [
            'driver'   => 'daily',
            'path'     => $logs,
            'prefix'   => 'security',
            'level'    => 'notice',
            'format'   => 'json',
            'retention' => 90,
        ],

        'null' => [
            'driver' => 'null',
        ],
    ],
];