<?php

declare(strict_types=1);

namespace Core;

use Core\Auth\{Auth, Csrf, RateLimiter, RememberMe, Rbac};
use Core\Cache\CacheManager;
use Core\Database\Database;
use Core\Errors\DebugBar;
use Core\Errors\ErrorHandler;
use Core\Logging\LogManager;
use Core\Queue\QueueManager;
use Core\Storage\StorageManager;
use Core\View\View;

class Application
{
    protected static ?self $instance = null;

    protected Container $container;
    protected Config $config;
    protected Router $router;

    protected function __construct(protected string $basePath)
    {
        $this->container = new Container();
        $this->config    = new Config($basePath . '/Config', $this->getEnvironment());

        $this->container->instance(Container::class, $this->container);
        $this->container->instance(Config::class, $this->config);
        $this->container->instance(Application::class, $this);

        $this->router = new Router($this->container);
        $this->container->instance(Router::class, $this->router);

        $this->registerServices();
        $this->registerErrorHandling();
    }

    public static function boot(string $basePath): static
    {
        return self::$instance ??= new static($basePath);
    }

    /**
     * Resolve the application environment from $_ENV with a safe default.
     * Production is assumed unless explicitly set to something else.
     */
    protected function getEnvironment(): string
    {
        return (string) ($_ENV['APP_ENV'] ?? 'local');
    }

    public static function getInstance(): static
    {
        if (!self::$instance) {
            throw new \RuntimeException('Application not booted.');
        }
        return self::$instance;
    }

    protected function registerServices(): void
    {
        // ─── Database ───
        $db = Database::getInstance()->configure(
            $this->config->get('database.connections', []),
            $this->config->get('database.default', 'default')
        );
        $this->container->instance(Database::class, $db);

        // ─── Logging ───
        $this->container->singleton(LogManager::class, function () {
            return new LogManager($this->config->get('logging', []));
        });
        $this->container->alias('log', LogManager::class);

        // ─── DebugBar ───
        if ($this->config->get('app.debug', false)) {
            $debugBar = new DebugBar(enabled: true);
            $this->container->instance(DebugBar::class, $debugBar);

            $logger = $this->container->make(LogManager::class);
            foreach (['app', 'auth', 'db', 'queue', 'ai', 'security'] as $ch) {
                try {
                    $logger->channel($ch)->addHandler($debugBar);
                } catch (\Throwable) {
                }
            }
        }

        // ─── Cache ───
        $this->container->singleton(CacheManager::class, function () {
            return new CacheManager($this->config->get('cache', []));
        });
        $this->container->alias('cache', CacheManager::class);

        // ─── Queue ───
        $this->container->singleton(QueueManager::class, function (Container $c) {
            return new QueueManager(
                $this->config->get('queue', []),
                $c->make(Database::class)
            );
        });
        $this->container->alias('queue', QueueManager::class);

        // ─── Storage ───
        $this->container->singleton(StorageManager::class, function () {
            return new StorageManager($this->config->get('storage', []));
        });
        $this->container->alias('storage', StorageManager::class);

        // ─── Session ───
        $this->container->singleton(Session::class, function () {
            return new Session($this->config->get('session', []));
        });

        // ─── Auth Layer ───
        $this->container->singleton(Csrf::class, fn(Container $c) => new Csrf($c->make(Session::class)));
        $this->container->singleton(RateLimiter::class, fn(Container $c) => new RateLimiter($c->make(Database::class)));
        $this->container->singleton(RememberMe::class, fn(Container $c) => new RememberMe($c->make(Database::class)));
        $this->container->singleton(Rbac::class, fn(Container $c) => new Rbac(
            db: $c->make(Database::class),
            rolesTable: 'roles',
            permissionsTable: 'permissions',
            roleUserTable: 'user_roles',
            permissionRoleTable: 'permission_role',
        ));
        $this->container->singleton(Auth::class, fn(Container $c) => new Auth(
            session: $c->make(Session::class),
            remember: $c->make(RememberMe::class),
            rateLimiter: $c->make(RateLimiter::class),
            userClass: $this->config->get('auth.user_class', \App\Models\User::class),
            config: $this->config->get('auth', [])
        ));

        // ─── Router global middleware ───
        // CSRF protection is applied globally; CsrfMiddleware internally
        // skips safe methods (GET/HEAD/OPTIONS) and validates mutating ones.
        $this->router->middleware(\Core\Middleware\CsrfMiddleware::class);

        // ─── View ───
        $this->container->singleton(View::class, fn() => new View($this->config->get('view', [])));

        // ════════════════════════════════════════════
        // Workspace
        // ═══════════════════════════════════════════
        $this->container->singleton(\App\Services\WorkspaceContext::class, function () {
            return new \App\Services\WorkspaceContext();
        });
        $this->container->alias('workspace.context', \App\Services\WorkspaceContext::class);

        $this->container->singleton(\App\Services\WorkspaceService::class, function (Container $c) {
            return new \App\Services\WorkspaceService(
                \Core\Database\Database::getInstance(),
                $c->make(\App\Services\WorkspaceContext::class),
            );
        });
        $this->container->alias('workspace', \App\Services\WorkspaceService::class);

        $this->container->singleton(\App\Services\WorkspaceMemberService::class, function (Container $c) {
            return new \App\Services\WorkspaceMemberService(
                \Core\Database\Database::getInstance(),
                $c->make(\App\Services\WorkspaceService::class),
            );
        });
        $this->container->alias('workspace.members', \App\Services\WorkspaceMemberService::class);

        $this->container->singleton(\App\Services\WorkspaceInvitationService::class, function (Container $c) {
            return new \App\Services\WorkspaceInvitationService(
                \Core\Database\Database::getInstance(),
                $c->make(\App\Services\WorkspaceService::class),
                $c->make(\App\Services\WorkspaceMemberService::class),
                $c->make(\App\Services\Mailer::class),
            );
        });

        // ─── Profile ───
        $this->container->singleton(\App\Services\ProfileService::class, function (Container $c) {
            return new \App\Services\ProfileService(
                $c->make(Auth::class),
                $c->make(StorageManager::class),
            );
        });

        $this->container->singleton(\App\Services\SessionService::class, function () {
            return new \App\Services\SessionService(\Core\Database\Database::getInstance());
        });

        // ─── AI Provider ───
        $this->container->singleton(\App\Services\AiProviderService::class, function () {
            return new \App\Services\AiProviderService(
                $this->config,
                \Core\Database\Database::getInstance(),
            );
        });

        // ─── Dashboard ───
        $this->container->singleton(\App\Services\DashboardService::class, function () {
            return new \App\Services\DashboardService(\Core\Database\Database::getInstance());
        });

        // ─── Email Verification ───
        $this->container->singleton(\App\Services\EmailVerificationService::class, function (Container $c) {
            return new \App\Services\EmailVerificationService(
                \Core\Database\Database::getInstance(),
                $c->make(\App\Services\Mailer::class),
            );
        });

        // ─── Mailer ───
        $this->container->singleton(\App\Services\Mailer::class, function (Container $c) {
            return new \App\Services\Mailer($c->make(View::class));
        });

        // ═══════════════════════════════════════════
        // Admin / System Services
        // ═══════════════════════════════════════════

        // Audit
        $this->container->singleton(\App\Services\AuditService::class, function (Container $c) {
            return new \App\Services\AuditService(
                \Core\Database\Database::getInstance(),
                $c->make(Auth::class)
            );
        });

        // Billing
        $this->container->singleton(\App\Services\BillingService::class, function () {
            return new \App\Services\BillingService(\Core\Database\Database::getInstance());
        });
    }

    protected function registerErrorHandling(): void
    {
        $logger = $this->container->make(LogManager::class);
        $debug  = (bool) $this->config->get('app.debug', false);

        $handler = new ErrorHandler($logger, $debug);
        $handler->register();
    }

    // ─── Accessors ───
    public function container(): Container
    {
        return $this->container;
    }
    public function config(): Config
    {
        return $this->config;
    }
    public function router(): Router
    {
        return $this->router;
    }
    public function view(): View
    {
        return $this->container->make(View::class);
    }
    public function cache(): CacheManager
    {
        return $this->container->make(CacheManager::class);
    }
    public function queue(): QueueManager
    {
        return $this->container->make(QueueManager::class);
    }
    public function storage(): StorageManager
    {
        return $this->container->make(StorageManager::class);
    }
    public function log(): LogManager
    {
        return $this->container->make(LogManager::class);
    }
    public function basePath(): string
    {
        return $this->basePath;
    }
    public function make(string $abstract): mixed
    {
        return $this->container->make($abstract);
    }
}