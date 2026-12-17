<?php
declare(strict_types=1);

use Core\Support\Jalali;

// ─── Escape ───
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// ─── Persian Digits ───
if (!function_exists('fa_num')) {
    function fa_num(mixed $value): string
    {
        return Jalali::toPersianDigits((string) $value);
    }
}

if (!function_exists('en_num')) {
    function en_num(mixed $value): string
    {
        return Jalali::toEnglishDigits((string) $value);
    }
}

// ─── Jalali Date ───
if (!function_exists('jalali')) {
    function jalali(mixed $time, string $format = 'Y/m/d'): string
    {
        return Jalali::format($format, $time);
    }
}

// ─── URL generation ───
// if (!function_exists('url')) {
//     /**
//      * تولید URL از نام route.
//      */
//     function url(string $name, array $params = []): string
//     {
//         try {
//             return \Core\Application::getInstance()->router()->url($name, $params);
//         } catch (\Throwable) {
//             return '#';
//         }
//     }
// }

if (!function_exists('url')) {
    function url(string $name, array $params = []): string
    {
        return \Core\Application::getInstance()->router()->url($name, $params);
    }
}


if (!function_exists('asset')) {
    /**
     * URL فایل استاتیک.
     */
    function asset(string $path): string
    {
        $base = $_ENV['APP_URL'] ?? '';
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}

// ─── Auth ───
if (!function_exists('auth_user')) {
    function auth_user(): mixed
    {
        try {
            return \Core\Application::getInstance()
                ->make(\Core\Auth\Auth::class)
                ->user();
        } catch (\Throwable) {
            return null;
        }
    }
}

if (!function_exists('auth_check')) {
    function auth_check(): bool
    {
        return auth_user() !== null;
    }
}

// ─── CSRF ───
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        try {
            return \Core\Application::getInstance()
                ->make(\Core\Auth\Csrf::class)
                ->token();
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

// ─── Application ───
if (!function_exists('app')) {
    function app(): \Core\Application
    {
        return \Core\Application::getInstance();
    }
}

// ─── Config ───
if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        $config = \Core\Application::getInstance()->config();

        if ($key === null) {
            return $config;
        }

        return $config->get($key, $default);
    }
}

// ─── Session ───
if (!function_exists('session')) {
    function session(): \Core\Session
    {
        return \Core\Application::getInstance()->make(\Core\Session::class);
    }
}


// ─── Storage URL ───
if (!function_exists('storage_url')) {
    function storage_url(?string $path): ?string
    {
        if ($path === null || $path === '') return null;

        try {
            return \Core\Application::getInstance()->storage()->url($path);
        } catch (\Throwable) {
            return null;
        }
    }
}