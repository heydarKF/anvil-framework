<?php
declare(strict_types=1);

$base = dirname(__DIR__);

return [
    'paths' => [
        $base . '/App/Views',
    ],
    'cache'            => $base . '/Storage/cache/views',
    'debug'            => (bool) ($_ENV['APP_DEBUG'] ?? true),
    'auto_reload'      => (bool) ($_ENV['APP_DEBUG'] ?? true),
    'strict_variables' => false,
];