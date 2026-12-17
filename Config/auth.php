<?php
declare(strict_types=1);

$base = dirname(__DIR__);

return [
    'identifier'   => 'email',
    'password'     => 'password',
    'session_key'  => 'auth_user_id',
    'max_attempts' => 5,
    'decay'        => 900,
    'bcrypt_cost'  => 12,

    // مدل کاربر
    'user_class' => \App\Models\User::class,

    // نقش پیش‌فرض بعد از ثبت‌نام
    'default_role' => 'user',

    // redirect بر اساس نقش (بعد از login)
    'redirects' => [
        'admin'   => '/admin',
        'manager' => '/dashboard',
        'user'    => '/dashboard',
    ],
];