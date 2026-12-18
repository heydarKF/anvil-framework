<?php

declare(strict_types=1);

namespace Core;

use Core\Exceptions\HttpException;
use RuntimeException;

class Router
{
    protected array $routes           = [];
    protected array $namedRoutes      = [];
    protected array $globalMiddleware = [];
    protected string $basePath        = '';

    protected string $groupPrefix     = '';
    protected array $groupMiddleware  = [];

    /** @var array<string,string> */
    protected array $matchTypes = [
        'i'  => '[0-9]++',
        'a'  => '[0-9A-Za-z]++',
        'h'  => '[0-9A-Fa-f]++',
        '*'  => '.+?',
        '**' => '.++',
        ''   => '[^/\.]++',
    ];

    protected ?string $cacheFile = null;
    protected ?\Closure $notFoundHandler = null;

    public function __construct(protected Container $container) {}

    public function setBasePath(string $path): void
    {
        $this->basePath = rtrim($path, '/');
    }

    public function useCache(?string $file): void
    {
        $this->cacheFile = $file;
    }

    public function setNotFoundHandler(\Closure $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function middleware(string $middlewareClass): static
    {
        $this->globalMiddleware[] = $middlewareClass;
        return $this;
    }

    // ─── Registration ───
    public function get(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('GET', $route, $target, $name, $mw);
    }
    public function post(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('POST', $route, $target, $name, $mw);
    }
    public function put(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('PUT', $route, $target, $name, $mw);
    }
    public function patch(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('PATCH', $route, $target, $name, $mw);
    }
    public function delete(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('DELETE', $route, $target, $name, $mw);
    }
    public function options(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        return $this->map('OPTIONS', $route, $target, $name, $mw);
    }

    public function any(string $route, mixed $target, ?string $name = null, array $mw = []): static
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $m) {
            $this->map($m, $route, $target, $name ? "{$name}.{$m}" : null, $mw);
        }
        return $this;
    }

    public function map(string $method, string $route, mixed $target, ?string $name = null, array $middleware = []): static
    {
        $route = $this->groupPrefix . $route;
        $mw    = array_merge($this->groupMiddleware, $middleware);

        $method = strtoupper($method);

        // Detect route collisions before registering.
        $this->checkRouteCollision($method, $route);

        $this->routes[] = [
            'method'     => $method,
            'route'      => $route,
            'target'     => $target,
            'name'       => $name,
            'middleware' => $mw,
        ];

        if ($name !== null) {
            if (isset($this->namedRoutes[$name])) {
                throw new RuntimeException("Route name [{$name}] already exists.");
            }
            $this->namedRoutes[$name] = $route;
        }

        return $this;
    }

    /**
     * Detect collisions between the route being registered and existing ones.
     *
     * Throws when:
     *  - an identical pattern is registered for the same HTTP method, or
     *  - a parameterized route could shadow an existing static route (first-match-wins).
     */
    protected function checkRouteCollision(string $method, string $route): void
    {
        $newRegex = $this->routeToRegex($route);

        foreach ($this->routes as $existing) {
            if ($existing['method'] !== $method) {
                continue;
            }

            // Exact duplicate pattern.
            if ($existing['route'] === $route) {
                throw new RuntimeException(
                    "Route collision: [{$method}] {$route} is already registered."
                );
            }

            $existingRegex = $this->routeToRegex($existing['route']);

            // If the NEW route is static and an EXISTING parameterized route
            // could match it, the existing route (registered first) shadows
            // the new one under first-match-wins.
            if (!$this->hasPlaceholders($route) && $this->regexMatchesLiteral($existingRegex, $route)) {
                throw new RuntimeException(
                    "Route collision: [{$method}] {$route} may be shadowed by parameterized route [{$method}] {$existing['route']}."
                );
            }
        }
    }

    protected function hasPlaceholders(string $route): bool
    {
        return (bool) preg_match('/\{[a-zA-Z_][a-zA-Z0-9_]*\}|\[[^\]]*\]/', $route);
    }

    /**
     * Determine whether a compiled route regex could match the given literal
     * path (treating the literal as a candidate URL). This is a heuristic:
     * we replace each named capture group with a placeholder value and test
     * whether the regex still accepts the literal.
     */
    protected function regexMatchesLiteral(string $regex, string $literal): bool
    {
        // Strip delimiters and anchors: `^...$`u
        $pattern = preg_replace('/^`\^(.*)\$\`u$/', '$1', $regex);
        if ($pattern === $regex) {
            return false;
        }

        // Replace named groups (?P<name>...) with a simple token so we can
        // test whether the static parts of the regex align with the literal.
        $testPattern = preg_replace('/\(\?P<[a-zA-Z_][a-zA-Z0-9_]*>[^)]+\)/', '[^/]+', $pattern);
        $testPattern = '`^' . $testPattern . '$`u';

        return (bool) @preg_match($testPattern, $literal);
    }

    public function group(array $attributes, callable $callback): void
    {
        $prevPrefix = $this->groupPrefix;
        $prevMw     = $this->groupMiddleware;

        $this->groupPrefix     = $prevPrefix . ($attributes['prefix'] ?? '');
        $this->groupMiddleware = array_merge($prevMw, $attributes['middleware'] ?? []);

        try {
            $callback($this);
        } finally {
            $this->groupPrefix     = $prevPrefix;
            $this->groupMiddleware = $prevMw;
        }
    }

    // ─── URL Generation ───
    public function url(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new RuntimeException("Route [{$name}] not found.");
        }

        $route = $this->namedRoutes[$name];

        // Replace {param} style
        $url = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function ($m) use ($params) {
            $key = $m[1];
            if (!isset($params[$key])) throw new RuntimeException("Missing param [{$key}] for route.");
            return rawurlencode((string) $params[$key]);
        }, $route);

        // Replace [i:param] FastRoute style
        $url = preg_replace_callback('`\[([^:\]]*+):([a-zA-Z_][a-zA-Z0-9_]*)\?\]`', function ($m) use ($params) {
            return isset($params[$m[2]]) ? rawurlencode((string) $params[$m[2]]) : '';
        }, $url);

        return $this->basePath . $url;
    }

    // ─── Match ───
    public function match(Request $request): array|false
    {
        $method = $request->getMethod();
        $path   = $request->getPath();

        if ($this->basePath) {
            $basePath = $this->basePath . '/';
            if (str_starts_with($path, $basePath)) {
                $path = substr($path, strlen($basePath) - 1);
            } elseif ($path === $this->basePath) {
                $path = '/';
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $result = $this->matchRoute($route['route'], $path);
            if ($result === false) continue;

            return [
                'target'     => $route['target'],
                'params'     => $result,
                'name'       => $route['name'],
                'middleware' => $route['middleware'],
            ];
        }

        return false;
    }

    protected function matchRoute(string $route, string $path): array|false
    {
        if (!str_contains($route, '{') && !str_contains($route, '[')) {
            return $route === $path ? [] : false;
        }

        $regex = $this->routeToRegex($route);

        if (preg_match($regex, $path, $matches) !== 1) return false;

        $params = [];
        foreach ($matches as $k => $v) {
            if (!is_int($k) && $v !== '') $params[$k] = $v;
        }
        return $params;
    }

    protected function routeToRegex(string $route): string
    {
        // {param} → [:param]
        $route = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '[:$1]', $route);

        // Split by placeholders to escape static parts
        // Matches: [:param?] (optional), [:param] (required), [type:param] (typed), [param] (required)
        $parts = preg_split('`(\[?:[a-zA-Z_][a-zA-Z0-9_]*\??\]|\[[a-zA-Z_][a-zA-Z0-9_]*\])`', $route, -1, PREG_SPLIT_DELIM_CAPTURE);

        $pattern = '';
        foreach ($parts as $part) {
            if ($part === '') continue;
            
            // Check if this is a placeholder
            if (preg_match('`^\[?:([a-zA-Z_][a-zA-Z0-9_]*)\?\]$`', $part, $m)) {
                // Optional parameter [:param?]
                $param = $m[1];
                $pattern .= "(?:(?P<{$param}>[^/.]++))?";
            } elseif (preg_match('`^\[:([a-zA-Z_][a-zA-Z0-9_]*)\]$`', $part, $m)) {
                // Required parameter [:param] (from {param})
                $param = $m[1];
                $pattern .= "(?P<{$param}>[^/.]++)";
            } elseif (preg_match('`^\[([a-zA-Z_][a-zA-Z0-9_]*)\]$`', $part, $m)) {
                // Required parameter [param] (FastRoute style)
                $param = $m[1];
                $pattern .= "(?P<{$param}>[^/.]++)";
            } elseif (preg_match('`^\[([^:\]]*+):([a-zA-Z_][a-zA-Z0-9_]*)\]$`', $part, $m)) {
                // Typed parameter [type:param]
                $type = $m[1];
                $param = $m[2];
                $regex = $this->matchTypes[$type] ?? $this->matchTypes[''];
                $pattern .= "(?P<{$param}>{$regex})";
            } else {
                // Static part - escape regex special characters
                $pattern .= preg_quote($part, '`');
            }
        }

        return '`^' . $pattern . '$`u';
    }

    // ─── Dispatch ───
    public function dispatch(Request $request): Response
    {
        try {
            $match = $this->match($request);

            if ($match === false) {
                return $this->handleNotFound($request);
            }

            $request->setRouteParams($match['params']);

            $pipeline = array_merge($this->globalMiddleware, $match['middleware']);

            $destination = fn(Request $req) => $this->executeTarget($match['target'], $req);

            $response = $this->runPipeline($request, $pipeline, $destination);
            return $response instanceof Response ? $response : new Response((string) $response);
        } catch (\Core\Exceptions\HttpResponseException $e) {
            return $e->getResponse();
        } catch (HttpException $e) {
            return $this->handleHttpException($request, $e);
        } catch (\Throwable $e) {
            return $this->handleServerError($request, $e);
        }
    }

    protected function runPipeline(Request $request, array $middleware, callable $destination): mixed
    {
        $next = $destination;

        foreach (array_reverse($middleware) as $entry) {
            // ─── پارس 'Class:param1,param2' ───
            $parts  = explode(':', $entry, 2);
            $mw     = $parts[0];
            $params = isset($parts[1]) ? explode(',', $parts[1]) : [];

            $next = function (Request $req) use ($mw, $params, $next) {
                $instance = $this->container->make($mw);
                return $instance->handle($req, $next, ...$params);
            };
        }

        return $next($request);
    }

    protected function executeTarget(mixed $target, Request $request): mixed
    {
        if ($target instanceof \Closure || (is_callable($target) && !is_string($target))) {
            return $this->invokeCallable($target, $request);
        }

        if (is_string($target) && str_contains($target, '@')) {
            [$class, $method] = explode('@', $target, 2);

            if (!str_contains($class, '\\')) {
                $prefixed = "App\\Controllers\\{$class}";
                $class = class_exists($prefixed) ? $prefixed : $class;
            }

            if (!class_exists($class)) {
                throw new RuntimeException("Controller [{$class}] not found.");
            }

            $controller = $this->container->make($class);

            if (!method_exists($controller, $method)) {
                throw new RuntimeException("Method [{$method}] not found in [{$class}].");
            }

            return $this->invokeCallable([$controller, $method], $request);
        }

        throw new RuntimeException('Invalid route target.');
    }

    protected function invokeCallable(callable $callable, Request $request): mixed
    {
        // Reflection درست بر اساس نوع callable
        if (is_array($callable)) {
            [$obj, $method] = $callable;
            $reflection = new \ReflectionMethod($obj, $method);
        } elseif ($callable instanceof \Closure) {
            $reflection = new \ReflectionFunction($callable);
        } else {
            $reflection = new \ReflectionFunction(\Closure::fromCallable($callable));
        }

        $params          = $request->routeParams();
        $args            = [];
        $requestInjected = false;

        foreach ($reflection->getParameters() as $i => $p) {
            $type = $p->getType();

            // ─── ۱. Type-hint class (Request یا سرویس دیگر) ───
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $classType = $type->getName();
                $args[] = $classType === Request::class
                    ? $request
                    : $this->container->make($classType);

                if ($classType === Request::class) {
                    $requestInjected = true;
                }
                continue;
            }

            // ─── ۲. Route param با همون اسم ───
            if (array_key_exists($p->getName(), $params)) {
                $args[] = $params[$p->getName()];
                continue;
            }

            // ─── ۳. اولین پارامتر بدون type و Request تزریق نشده → Request ───
            if ($i === 0 && !$requestInjected && $type === null) {
                $args[] = $request;
                $requestInjected = true;
                continue;
            }

            // ─── ۴. Default value ───
            if ($p->isDefaultValueAvailable()) {
                $args[] = $p->getDefaultValue();
                continue;
            }

            // ─── ۵. null ───
            $args[] = null;
        }

        return $callable(...$args);
    }

    // ─── Error Handlers ───
    protected function handleNotFound(Request $request): Response
    {
        if ($this->notFoundHandler !== null) {
            return ($this->notFoundHandler)($request);
        }
        // اگر درخواست JSON بود، خروجی JSON بده
        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'message' => 'Not Found'], 404);
        }

        // تلاش برای رندر تمپلیت 404
        try {
            $view = \Core\Application::getInstance()->view();
            if ($view->exists('errors/404.twig')) {
                $html = $view->render('errors/404.twig', []);
                return Response::html($html, 404);
            }
        } catch (\Throwable) {}

        return Response::notFound();
    }

    protected function handleHttpException(Request $request, HttpException $e): Response
    {
        if ($request->wantsJson()) {
            return Response::json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return new Response($e->getMessage(), $e->getStatusCode(), $e->getHeaders());
    }

    protected function handleServerError(Request $request, \Throwable $e): Response
    {
        // لاگ کردن خطا
        error_log('[Router] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'message' => 'Internal Server Error'], 500);
        }

        // تلاش برای رندر تمپلیت 500
        try {
            $app = \Core\Application::getInstance();
            $view = $app->view();
            $debug = (bool) $app->config()->get('app.debug', false);

            if ($view->exists('errors/500.twig')) {
                $html = $view->render('errors/500.twig', [
                    'debug_mode'    => $debug,
                    'error_message' => $e->getMessage(),
                    'error_file'    => $e->getFile(),
                    'error_line'    => $e->getLine(),
                    'stack_trace'   => $e->getTraceAsString(),
                ]);
                return Response::html($html, 500);
            }
        } catch (\Throwable) {}

        // Fallback
        $msg = ($debug ?? false) ? $e->getMessage() : 'Internal Server Error';
        return new Response($msg, 500, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
