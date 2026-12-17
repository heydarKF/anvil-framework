<?php
declare(strict_types=1);

return [
    'default' => 'main',

    'connections' => [
        'main' => [
            'driver'   => $_ENV['DB_DRIVER']   ?? 'mysql',
            'host'     => $_ENV['DB_HOST']     ?? '127.0.0.1',
            'port'     => (int) ($_ENV['DB_PORT'] ?? 3306),
            'database' => $_ENV['DB_NAME']     ?? 'anvil_test',
            'username' => $_ENV['DB_USER']     ?? 'root',
            'password' => $_ENV['DB_PASSWORD'] ?? 'root',
            'charset'  => 'utf8mb4',
        ],
    ],
];