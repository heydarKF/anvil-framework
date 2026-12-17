<?php
declare(strict_types=1);

$base = dirname(__DIR__);

return [
    /*
    |--------------------------------------------------------------------------
    | Session Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the session driver that will be used to manage
    | session data for your application. The "file" driver will store
    | sessions in the storage directory, while "database" will use a
    | database table, and "cookie" stores encrypted data in cookies.
    |
    | Supported: "file", "database", "cookie", "redis", "memcached"
    |
    */
    'driver' => $_ENV['SESSION_DRIVER'] ?? 'file',

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | Here you may specify the number of minutes that you wish the session
    | to be allowed to remain idle before it expires. If you want them
    | to immediately expire on the browser closing, set that option.
    |
    */
    'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 120),

    'expire_on_close' => false,

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    |
    | This option allows you to easily specify that all of your session data
    | should be encrypted before it is stored. All encryption will be
    | performed automatically by the framework based on your app key.
    |
    */
    'encrypt' => (bool) ($_ENV['SESSION_ENCRYPT'] ?? false),

    /*
    |--------------------------------------------------------------------------
    | Session File Location
    |--------------------------------------------------------------------------
    |
    | When using the "file" session driver, we need a location where session
    | files may be stored. A default has been set for you but you may change
    | this to any other location where your application has write access.
    |
    */
    'files' => $base . '/Storage/sessions',

    /*
    |--------------------------------------------------------------------------
    | Session Database Connection
    |--------------------------------------------------------------------------
    |
    | When using the "database" session driver, you may specify a connection
    | that should be used to manage your sessions. This should correspond to
    | a connection in your database configuration file.
    |
    */
    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Session Database Table
    |--------------------------------------------------------------------------
    |
    | When using the "database" session driver, you may specify the table
    | that should be used to manage your sessions. The default table name
    | is "sessions".
    |
    */
    'table' => 'sessions',

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    |
    | Here you may change the name of the cookie used to identify a session
    | instance by ID. The name specified here will be used every time a
    | new session cookie is created by the framework for every driver.
    |
    */
    'cookie' => $_ENV['SESSION_COOKIE'] ?? 'anvil_session',

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Path
    |--------------------------------------------------------------------------
    |
    | The session cookie path determines the path for which the cookie will
    | be regarded as available. Typically, this will be the root path of
    | your application but you are free to change this when necessary.
    |
    */
    'path' => '/',

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Domain
    |--------------------------------------------------------------------------
    |
    | Here you may change the domain of the cookie used to identify a session
    | in your application. This will determine which domains the cookie is
    | available to in your application. A sensible default has been set.
    |
    */
    'domain' => $_ENV['SESSION_DOMAIN'] ?? null,

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    |
    | By setting this option to true, session cookies will only be sent back
    | to the server if the browser has a HTTPS connection. This will keep
    | the cookie from being sent to you if you can not be accessed securely.
    |
    */
    'secure' => (bool) ($_ENV['SESSION_SECURE_COOKIE'] ?? false),

    /*
    |--------------------------------------------------------------------------
    | HTTP Only Cookies
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will prevent JavaScript from accessing the
    | value of the cookie and the cookie will only be accessible through
    | the HTTP protocol.
    |
    */
    'http_only' => true,

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    |
    | This option determines how your cookies behave when cross-site requests
    | take place. Supported: "lax", "strict", "none", null
    |
    */
    'same_site' => 'lax',
];