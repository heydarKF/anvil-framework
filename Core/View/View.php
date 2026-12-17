<?php
declare(strict_types=1);

namespace Core\View;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class View
{
    private Environment $twig;
    private array $shared = [];

    public function __construct(array $config = [])
    {
        $paths = (array) ($config['paths'] ?? []);
        if (empty($paths)) {
            throw new \RuntimeException('At least one view path is required.');
        }

        $loader = new FilesystemLoader($paths);
        $cache  = $config['cache'] ?? null;

        if ($cache && !is_dir($cache)) {
            @mkdir($cache, 0777, true);
        }

        $debug = (bool) ($config['debug'] ?? false);

        $this->twig = new Environment($loader, [
            'cache'            => $debug ? false : $cache,
            'debug'            => $debug,
            'autoescape'       => 'html',
            'auto_reload'      => $config['auto_reload'] ?? $debug,
            'strict_variables' => $config['strict_variables'] ?? false,
            'charset'          => 'UTF-8',
        ]);

        $this->twig->addExtension(new PersianExtension());
        $this->twig->addExtension(new UrlExtension());   // ← این خط
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
        $this->twig->addGlobal($key, $value);
    }

    public function shareMany(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->share($key, $value);
        }
    }

    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }

    public function exists(string $template): bool
    {
        return $this->twig->getLoader()->exists($template);
    }

    public function getTwig(): Environment
    {
        return $this->twig;
    }
}