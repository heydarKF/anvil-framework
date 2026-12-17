<?php
declare(strict_types=1);

if (!function_exists('app')) {
    function app(): \Core\Application
    {
        return \Core\Application::getInstance();
    }
}

if (!function_exists('config')) {
    /**
     * Config با dot notation.
     */
    function config(string $key = null, mixed $default = null): mixed
    {
        $config = app()->config();

        if ($key === null) {
            return $config;
        }

        return $config->get($key, $default);
    }
}

if (!function_exists('session')) {
    function session(): \Core\Session
    {
        return app()->make(\Core\Session::class);
    }
}