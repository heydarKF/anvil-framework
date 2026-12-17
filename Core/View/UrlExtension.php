<?php

declare(strict_types=1);

namespace Core\View;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class UrlExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('url',         fn($n, $p = []) => \url($n, $p)),
            new TwigFunction('asset',       fn($p) => \asset($p)),
            new TwigFunction('auth_user',   fn() => \auth_user()),
            new TwigFunction('auth_check',  fn() => \auth_check()),
            new TwigFunction('csrf_token',  fn() => \csrf_token()),
            new TwigFunction('csrf_field',  fn() => \csrf_field()),
            new TwigFunction('storage_url', fn($p) => \storage_url($p)),
        ];
    }
    public function url(string $name, array $params = []): string
    {
        return \url($name, $params);
    }

    public function asset(string $path): string
    {
        return \asset($path);
    }

    public function authUser(): mixed
    {
        return \auth_user();
    }

    public function authCheck(): bool
    {
        return \auth_check();
    }

    public function csrfToken(): string
    {
        return \csrf_token();
    }

    public function csrfField(): string
    {
        return \csrf_field();
    }
}
