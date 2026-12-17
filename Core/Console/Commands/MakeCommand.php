<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};

class MakeCommand extends Command
{
    protected string $name        = 'make';
    protected string $description = 'ساخت فایل scaffold';
    protected string $signature   = 'make {type} {name} {--force}';

    public function handle(Input $input, Output $output): int
    {
        $this->currentInput = $input;
        $type = (string) $input->argument('type', '');
        $name = (string) $input->argument('name', '');

        if (!$type || !$name) {
            $output->error('Usage: php bin/console make <type> <name>');
            $output->muted('Types: controller, model, migration, seeder, middleware');
            return 1;
        }

        return match ($type) {
            'controller' => $this->makeController($name, $output),
            'model'      => $this->makeModel($name, $output),
            'migration'  => $this->makeMigration($name, $output),
            'seeder'     => $this->makeSeeder($name, $output),
            'middleware' => $this->makeMiddleware($name, $output),
            default      => $this->unknownType($type, $output),
        };
    }

    private function makeController(string $name, Output $output): int
    {
        $name = str_contains($name, 'Controller') ? $name : $name . 'Controller';
        $file = $this->app->basePath() . '/App/Controllers/' . $name . '.php';

        if (file_exists($file) && !$this->force()) {
            $output->error("فایل [{$file}] وجود دارد. از --force استفاده کن.");
            return 1;
        }

        $this->ensureDir(dirname($file));

        $class = $this->shortClass($name);
        $ns    = $this->namespaceFor('Controllers', $name);

        $stub = $this->stub('controller', [
            'namespace' => $ns,
            'class'     => $class,
        ]);

        file_put_contents($file, $stub);
        $output->success("Controller ساخته شد: {$file}");
        return 0;
    }

    private function makeModel(string $name, Output $output): int
    {
        $file = $this->app->basePath() . '/App/Models/' . $name . '.php';

        if (file_exists($file) && !$this->force()) {
            $output->error("فایل [{$file}] وجود دارد. از --force استفاده کن.");
            return 1;
        }

        $this->ensureDir(dirname($file));

        $class  = $this->shortClass($name);
        $ns     = $this->namespaceFor('Models', $name);
        $table  = $this->guessTable($class);

        $stub = $this->stub('model', [
            'namespace' => $ns,
            'class'     => $class,
            'table'     => $table,
        ]);

        file_put_contents($file, $stub);
        $output->success("Model ساخته شد: {$file}");
        return 0;
    }

    private function makeMigration(string $name, Output $output): int
    {
        $ts   = date('Y_m_d_His');
        $file = $this->app->basePath() . '/database/migrations/' . $ts . '_' . $name . '.php';

        $this->ensureDir(dirname($file));

        $stub = $this->stub('migration', []);
        file_put_contents($file, $stub);
        $output->success("Migration ساخته شد: {$file}");
        return 0;
    }

    private function makeSeeder(string $name, Output $output): int
    {
        $file = $this->app->basePath() . '/App/Database/Seeds/' . $name . '.php';

        $this->ensureDir(dirname($file));

        $class = $this->shortClass($name);
        $stub  = $this->stub('seeder', ['class' => $class]);
        file_put_contents($file, $stub);
        $output->success("Seeder ساخته شد: {$file}");
        return 0;
    }

    private function makeMiddleware(string $name, Output $output): int
    {
        $name = str_contains($name, 'Middleware') ? $name : $name . 'Middleware';
        $file = $this->app->basePath() . '/App/Middleware/' . $name . '.php';

        $this->ensureDir(dirname($file));

        $class = $this->shortClass($name);
        $stub  = $this->stub('middleware', [
            'namespace' => 'App\\Middleware',
            'class'     => $class,
        ]);

        file_put_contents($file, $stub);
        $output->success("Middleware ساخته شد: {$file}");
        return 0;
    }

    private function unknownType(string $type, Output $output): int
    {
        $output->error("type [{$type}] پشتیبانی نمی‌شود.");
        $output->muted('انواع مجاز: controller, model, migration, seeder, middleware');
        return 1;
    }

    // ─── Helpers ───

    private function force(): bool
    {
        return $this->currentInput?->hasFlag('force') ?? false;
    }

    private ?Input $currentInput = null;

    private function shortClass(string $name): string
    {
        $parts = explode('\\', $name);
        return end($parts);
    }

    private function namespaceFor(string $sub, string $name): string
    {
        if (str_contains($name, '\\')) {
            $parts = explode('\\', $name);
            array_pop($parts);
            return 'App\\' . $sub . '\\' . implode('\\', $parts);
        }
        return 'App\\' . $sub;
    }

    private function guessTable(string $class): string
    {
        // User → users, BlogPost → blog_posts
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
        return $snake . 's';
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
    }

    private function stub(string $name, array $vars): string
    {
        $map = [
            'controller' => <<<'PHP'
<?php
declare(strict_types=1);

namespace {{namespace}};

use Core\{Controller, Request, Response};

class {{class}} extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render('{{class}}.index.twig');
    }
}
PHP,
            'model' => <<<'PHP'
<?php
declare(strict_types=1);

namespace {{namespace}};

use Core\Database\Model;

class {{class}} extends Model
{
    protected static string $table = '{{table}}';
    protected static array  $fillable = [];
    protected static array  $casts = [];
}
PHP,
            'migration' => <<<'PHP'
<?php
declare(strict_types=1);

use Core\Database\{Migration, Schema, Blueprint};

return new class extends Migration {
    public function up(Schema $s): void
    {
        $s->create('table_name', function (Blueprint $t) {
            $t->id();
            $t->timestamps();
        });
    }

    public function down(Schema $s): void
    {
        $s->dropIfExists('table_name');
    }
};
PHP,
            'seeder' => <<<'PHP'
<?php
declare(strict_types=1);

namespace App\Database\Seeds;

use Core\Database\Database;

class {{class}}
{
    public function __construct(private Database $db) {}

    public function run(): void
    {
        // ...
    }
}
PHP,
            'middleware' => <<<'PHP'
<?php
declare(strict_types=1);

namespace {{namespace}};

use Core\Middleware\MiddlewareInterface;
use Core\{Request, Response};

class {{class}} implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, string ...$params): Response
    {
        return $next($request);
    }
}
PHP,
        ];

        $stub = $map[$name] ?? '';

        foreach ($vars as $key => $value) {
            $stub = str_replace('{{' . $key . '}}', $value, $stub);
        }

        return $stub;
    }
}