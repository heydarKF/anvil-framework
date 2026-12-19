# ⚒️ Anvil Framework

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Tests](https://img.shields.io/badge/Tests-527%20Passing-brightgreen.svg)](tests/)
[![Dependencies](https://img.shields.io/badge/Dependencies-Minimal-orange.svg)](composer.json)

**Anvil** is a lightweight, high-performance, and secure PHP framework built for modern web applications. Designed for developers who demand speed, security, and complete control without the bloat of heavy frameworks.

Unlike traditional frameworks, Anvil includes **native RTL (Right-to-Left) support** and **Jalali (Persian) calendar** out of the box, making it the ideal choice for Middle Eastern markets.

---

## ✨ Key Features

| Feature | Description |
|---------|-------------|
| 🚀 **Minimal Dependencies** | Only `twig/twig` required. Runs on shared hosting and cPanel. |
| 🛡️ **Security First** | CSRF, XSS, SQL Injection protection. Rate Limiting. Encrypted sessions. |
| 🧪 **Battle-Tested** | **527+ automated tests** covering core, ORM, auth, routing, middleware, queue, cache, and more. |
| 🗄️ **Powerful ORM** | Active Record with relationships, eager loading, soft deletes, scopes, events, and pagination. |
| 🎨 **RTL & Persian Native** | Twig filters for Persian numbers, Jalali dates, human-readable time diffs. |
| 🏗️ **Clean Architecture** | Manager + Driver pattern, PSR-11 Container, FastRoute-inspired router, Middleware pipeline. |
| ⚡ **Console & Queue** | Built-in CLI, migrations, seeding, background job workers with retries. |
| 🔐 **Auth & RBAC** | Session/RememberMe authentication, Role-Based Access Control with permissions. |
| ✅ **Validation** | Fluent validator with 30+ rules, custom messages, unique/exists DB checks. |

---

## 📋 Requirements

- **PHP** >= 8.2
- **Extensions**: `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `gd` (image processing)
- **Composer** (for Twig only)
- **Database**: MySQL 5.7+ / MariaDB 10.3+ / SQLite (for testing)

---

## 🚀 Installation

### Quick start (new project)

```bash
composer create-project anvil/anvil my-app
cd my-app
cp .env.example .env
php -S localhost:8000 -t public
```

Open http://localhost:8000 in your browser.

### 1. Clone & Install

```bash
git clone https://github.com/heydarKF/anvil-framework.git my-project
cd my-project
composer install
```

### 2. Environment Configuration

```bash
cp .env.example .env
# Edit .env with your credentials
```

Required `.env` variables:

```ini
APP_ENV=local              # local, development, staging, production
APP_DEBUG=true             # false in production!
APP_KEY=your-32-char-key   # Generate: php -r "echo bin2hex(random_bytes(16));"
APP_URL=http://localhost

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=anvil
DB_USER=root
DB_PASSWORD=secret

SESSION_DRIVER=file        # file, database, cookie, redis, memcached
SESSION_LIFETIME=120
SESSION_ENCRYPT=true       # Encrypt session data
SESSION_SECURE_COOKIE=true # HTTPS only cookies (set false for local HTTP)
SESSION_DOMAIN=null
```

### 3. Web Server Setup

Point your document root to `public/`:

**Nginx:**
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/anvil/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Apache** (`.htaccess` included in `public/`):
```apache
<VirtualHost *:80>
    DocumentRoot /path/to/anvil/public
    <Directory /path/to/anvil/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### 4. Local Development Server

```bash
# Using built-in PHP server
php -S localhost:8000 -t public

# Or use the console command
php bin/console serve
```

### 5. Run Migrations & Seeders

```bash
# Run migrations
php bin/console migrate run

# Seed database
php bin/console seed

# Or via composer scripts
composer migrate
composer seed
```

---

## 📁 Directory Structure

```
anvil-framework/
├── App/                      # Application code
│   ├── Controllers/          # HTTP Controllers
│   ├── Models/               # Eloquent-style Models
│   ├── Middleware/           # Custom Middleware
│   ├── Views/                # Twig Templates
│   │   ├── components/       # Reusable UI components
│   │   ├── errors/           # 404, 500 error pages
│   │   └── layouts/          # Base layouts
│   └── Database/Seeds/       # Database Seeders
├── Core/                     # Framework Core (Do not modify)
│   ├── Auth/                 # Auth, RBAC, CSRF, RememberMe
│   ├── Console/              # CLI Commands & Kernel
│   ├── Database/             # QueryBuilder, ORM, Migrations
│   ├── Errors/               # Error Handler & Debug Bar
│   ├── Logging/              # PSR-3 Logger with handlers
│   ├── Middleware/           # Built-in Middleware
│   ├── Queue/                # Job Queue & Workers
│   ├── Routing/              # Router, Request, Response
│   ├── Session/              # Session Manager
│   ├── Storage/              # File Storage (Local, S3, etc.)
│   ├── Validation/           # Validator & Rules
│   └── View/                 # Twig Integration + RTL Filters
├── Config/                   # Configuration Files
│   ├── app.php               # App, Debug, Trusted Proxies
│   ├── auth.php              # Auth Guards & Providers
│   ├── cache.php             # Cache Stores
│   ├── database.php          # DB Connections
│   ├── logging.php           # Log Channels
│   ├── queue.php             # Queue Connections
│   ├── session.php           # Session Settings
│   ├── storage.php           # Storage Disks
│   └── view.php              # View Engine Config
├── public/                   # Web Root (index.php, assets)
├── routes/
│   ├── web.php               # Web Routes (session, CSRF)
│   ├── api.php               # API Routes (stateless)
│   └── console.php           # Console Routes
├── Storage/                  # Runtime Storage
│   ├── cache/                # File Cache
│   ├── logs/                 # Log Files
│   ├── sessions/             # File Sessions
│   └── uploads/              # User Uploads
├── tests/                    # Test Suite (527 tests)
│   ├── fixtures/             # Test Controllers/Models
│   ├── helpers.php           # Test Helpers
│   └── run-all.php           # Test Runner
├── bin/                      # Console Entry Points
│   ├── console               # Main CLI
│   ├── migrate               # Migration Runner
│   ├── seed                  # Seeder Runner
│   ├── queue-worker          # Queue Worker
│   └── cron                  # Cron Runner
├── vendor/                   # Composer Dependencies
├── .env.example              # Environment Template
├── composer.json
├── phpstan.neon              # Static Analysis Config
├── .php-cs-fixer.php         # Code Style Config
└── Makefile                  # Common Tasks
```

---

## ⚡ Quick Start

### 1. Define Routes

`routes/web.php`:
```php
<?php
use Core\Request;
use Core\Response;
use App\Controllers\HomeController;

/** @var \Core\Router $router */

// Basic route
$router->get('/', [HomeController::class, 'index']);

// Route with parameter
$router->get('/users/{id}', [UserController::class, 'show']);

// Route group with prefix & middleware
$router->group(['prefix' => '/admin', 'middleware' => ['auth']], function ($r) {
    $r->get('/dashboard', [AdminController::class, 'dashboard']);
    $r->resource('users', UserController::class);
});

// Named route
$router->get('/profile', [UserController::class, 'profile'])->name('profile');
```

### 2. Create a Controller

```bash
php bin/console make:controller UserController
```

`App/Controllers/UserController.php`:
```php
<?php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\User;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::where('is_active', true)
            ->latest()
            ->paginate(15);

        return $this->render('users/index.twig', ['users' => $users]);
    }

    public function show(Request $request, int $id): Response
    {
        $user = User::with('posts')->find($id);
        
        if (!$user) {
            return $this->notFound();
        }

        return $this->render('users/show.twig', ['user' => $user]);
    }

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create($data);

        return $this->redirect()->route('users.show', ['id' => $user->id])
            ->with('success', 'User created successfully!');
    }
}
```

### 3. Create a Model

```bash
php bin/console make:model User
```

`App/Models/User.php`:
```php
<?php
namespace App\Models;

use Core\Database\Model;
use Core\Database\SoftDeletes;

class User extends Model
{
    use SoftDeletes;

    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password', 'is_active'];
    protected array $hidden = ['password', 'remember_token'];
    protected array $casts = [
        'is_active' => 'bool',
        'email_verified_at' => 'datetime',
    ];

    // Relationships
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Accessors
    public function getFullNameAttribute(): string
    {
        return $this->attributes['name'] ?? '';
    }
}
```

### 4. Create a View

`App/Views/users/index.twig`:
```twig
{% extends 'layouts/app.twig' %}

{% block content %}
<div class="container mx-auto p-4">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ __('Users') }}</h1>
        <a href="{{ url('users.create') }}" class="btn btn-primary">
            {{ __('Add User') }}
        </a>
    </div>

    {% if users.data %}
        <table class="table w-full">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                {% for user in users.data %}
                <tr>
                    <td>{{ user.name }}</td>
                    <td>{{ user.email }}</td>
                    <td>
                        <span class="badge {% if user.is_active %}badge-success{% else %}badge-error{% endif %}">
                            {{ user.is_active ? __('Active') : __('Inactive') }}
                        </span>
                    </td>
                    <td>{{ user.created_at|jalali }}</td>
                    <td>
                        <a href="{{ url('users.show', {id: user.id}) }}" class="btn btn-sm btn-outline">
                            {{ __('View') }}
                        </a>
                    </td>
                </tr>
                {% endfor %}
            </tbody>
        </table>

        {{ users|pagination }}
    {% else %}
        <div class="alert alert-info">{{ __('No users found') }}</div>
    {% endif %}
</div>
{% endblock %}
```

---

## 🔧 Core Concepts

### Routing

```php
// HTTP Verbs
$router->get($uri, $target, $name?, $middleware?);
$router->post($uri, $target, $name?, $middleware?);
$router->put($uri, $target, $name?, $middleware?);
$router->patch($uri, $target, $name?, $middleware?);
$router->delete($uri, $target, $name?, $middleware?);
$router->options($uri, $target, $name?, $middleware?);
$router->any($uri, $target, $name?, $middleware?); // All verbs

// Route Groups
$router->group(['prefix' => '/api', 'middleware' => ['api']], fn($r) => {
    $r->get('/users', [UserController::class, 'index']);
    $r->post('/users', [UserController::class, 'store']);
});

// Resource Routes (RESTful)
$router->resource('posts', PostController::class);

// Route Parameters
$router->get('/users/{id}', ...);           // Required
$router->get('/posts/{post}/comments/{comment}', ...); // Multiple

// Optional Parameters (FastRoute style)
$router->get('/search[/{query}]', ...);     // Optional
$router->get('/users[/{id:i}]', ...);       // Typed (int)

// URL Generation
$router->url('users.show', ['id' => 5]);    // /users/5
$router->url('search', ['query' => 'test']); // /search?query=test
```

### Middleware

```php
// Global Middleware (applied to all routes)
$router->middleware(\Core\Middleware\TrimStrings::class);
$router->middleware(\Core\Middleware\ConvertEmptyStringsToNull::class);

// Route Middleware
$router->get('/admin', fn() => '...', null, ['auth', 'admin']);

// Middleware with Parameters
$router->get('/posts/{id}', fn() => '...', null, ['throttle:60,1']);

// Creating Middleware
php bin/console make:middleware EnsureUserIsAdmin
```

```php
// App/Middleware/EnsureUserIsAdmin.php
namespace App\Middleware;

use Core\Middleware\MiddlewareInterface;
use Core\Request;
use Core\Response;

class EnsureUserIsAdmin implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, ...$params): mixed
    {
        if (!auth()->user()?->hasRole('admin')) {
            return Response::json(['error' => 'Forbidden'], 403);
        }
        return $next($request);
    }
}
```

### Dependency Injection

```php
// Binding in Service Provider or bootstrap
$container->bind(ServiceInterface::class, ServiceImplementation::class);
$container->singleton(ServiceInterface::class, fn($c) => new ServiceImplementation($c->make(Config::class)));
$container->instance(ServiceInterface::class, new ServiceImplementation());

// Resolution
$service = $container->make(ServiceInterface::class);
$service = app(ServiceInterface::class); // Helper
```

### Request & Response

```php
// Request
$request->getMethod();           // GET, POST, ...
$request->getPath();             // /users/5
$request->routeParams();         // ['id' => '5']
$request->param('id');           // '5'
$request->query('page', 1);      // Query string
$request->body('name');          // POST body
$request->input('name');         // Query + Body + JSON
$request->all();                 // All input
$request->only(['name', 'email']);
$request->has('name');
$request->file('avatar');        // UploadedFile
$request->header('Authorization');
$request->wantsJson();           // Accepts JSON
$request->isAjax();

// Validation
$data = $request->validate([
    'email' => 'required|email|unique:users,email',
    'password' => 'required|min:8|confirmed',
]);

// Response
Response::html('<h1>Hello</h1>');
Response::json(['data' => $users], 200);
Response::redirect('/login')->with('error', 'Invalid credentials');
Response::download($path, $name);
Response::stream($callback, 200, $headers);
```

---

## 🗄️ Database & ORM

### Query Builder

```php
use Core\Database\Database;

$db = Database::getInstance();

// Fluent Query Builder
$users = $db->table('users')
    ->select(['id', 'name', 'email'])
    ->where('is_active', true)
    ->whereIn('role', ['admin', 'editor'])
    ->whereBetween('created_at', ['2024-01-01', '2024-12-31'])
    ->orderBy('created_at', 'DESC')
    ->limit(10)
    ->get();

// Joins
$posts = $db->table('posts')
    ->select(['posts.*', 'users.name as author'])
    ->leftJoin('users', 'users.id', '=', 'posts.user_id')
    ->where('posts.status', 'published')
    ->get();

// Raw Expressions
$count = $db->table('users')
    ->selectRaw('COUNT(*) as total, DATE(created_at) as date')
    ->groupBy('date')
    ->get();
```

### ORM (Active Record)

```php
// Creating
$user = User::create([
    'name' => 'John',
    'email' => 'john@example.com',
    'password' => bcrypt('secret'),
]);

// Finding
$user = User::find(1);
$user = User::where('email', 'john@example.com')->first();
$user = User::where('is_active', true)->get();

// Updating
$user->name = 'Jane';
$user->save();

// Or mass update
User::where('is_active', false)->update(['status' => 'inactive']);

// Deleting
$user->delete();           // Soft delete (if trait used)
$user->forceDelete();      // Hard delete
User::withTrashed()->find(1)->restore(); // Restore soft deleted

// Relationships
$user->posts;              // HasMany
$post->author;             // BelongsTo
$user->roles;              // BelongsToMany
$role->users;              // BelongsToMany (inverse)

// Eager Loading
$users = User::with(['posts', 'roles'])->get();
$users = User::with('posts.comments.author')->get();

// Scopes
$activeUsers = User::active()->get();

// Pagination
$users = User::where('is_active', true)->paginate(15, $page);

// Aggregates
$count = User::count();
$exists = User::where('email', $email)->exists();
$maxId = User::max('id');
$avgAge = User::avg('age');
```

### Migrations

```bash
# Create migration
php bin/console make:migration create_users_table

# Run migrations
php bin/console migrate run

# Rollback last batch
php bin/console migrate rollback

# Reset all
php bin/console migrate reset

# Migration status
php bin/console migrate status
```

```php
// database/migrations/2024_01_01_000000_create_users_table.php
use Core\Database\Migration;
use Core\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        $this->schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        $this->schema->dropIfExists('users');
    }
};
```

### Seeders

```bash
php bin/console make:seeder UserSeeder
php bin/console seed
php bin/console seed --class=UserSeeder
```

```php
// App/Database/Seeds/UserSeeder.php
namespace App\Database\Seeds;

use Core\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        User::factory()->count(50)->create();
    }
}
```

---

## 🔐 Authentication & Authorization

### Authentication

```php
// Login
if (auth()->attempt($request->only(['email', 'password']))) {
    // Redirect to intended URL
    return redirect()->intended('/dashboard');
}

// Login with Remember Me
auth()->attempt($credentials, $request->boolean('remember'));

// Check auth
auth()->check();
auth()->guest();
auth()->user();
auth()->id();

// Logout
auth()->logout();
auth()->logoutOtherDevices($password); // Invalidate other sessions
```

### Password Hashing

```php
$hash = auth()->hashPassword('secret');
auth()->verifyPassword('secret', $hash);
auth()->needsRehash($hash); // Check if rehash needed
```

### RBAC (Role-Based Access Control)

```php
use Core\Auth\Rbac;

$rbac = app(Rbac::class);

// Roles
$rbac->assignRole($userId, $roleId);
$rbac->revokeRole($userId, $roleId);
$rbac->hasRole($userId, 'admin');
$rbac->hasAnyRole($userId, ['admin', 'editor']);
$rbac->hasAllRoles($userId, ['admin', 'editor']);
$rbac->roles($userId); // ['admin', 'editor']

// Permissions
$rbac->assignPermissionToRole($roleId, $permissionId);
$rbac->revokePermissionFromRole($roleId, $permissionId);
$rbac->hasPermission($userId, 'posts.create');
$rbac->hasAnyPermission($userId, ['posts.create', 'posts.edit']);
$rbac->permissions($userId); // ['posts.create', 'posts.edit', ...]
```

### Gates & Policies (Authorization)

```php
// Gates
Gate::define('update-post', fn($user, $post) => $user->id === $post->user_id);

// Policies
php bin/console make:policy PostPolicy --model=Post
```

```php
// App/Policies/PostPolicy.php
class PostPolicy
{
    public function view(User $user, Post $post): bool { return true; }
    public function update(User $user, Post $post): bool { return $user->id === $post->user_id; }
    public function delete(User $user, Post $post): bool { return $user->hasRole('admin'); }
}

// Usage
if (auth()->user()->can('update', $post)) { ... }
if (Gate::allows('update-post', $post)) { ... }
$this->authorize('update', $post); // In controller (throws 403)
```

---

## ✅ Validation

### Basic Validation

```php
$validator = validator()->make($request->all(), [
    'name' => 'required|string|max:100',
    'email' => 'required|email|unique:users,email',
    'password' => 'required|string|min:8|confirmed',
    'age' => 'nullable|integer|min:18|max:100',
    'avatar' => 'nullable|image|max:2048',
    'tags' => 'array',
    'tags.*' => 'string|distinct',
]);

if ($validator->fails()) {
    return redirect()->back()
        ->withErrors($validator->errors())
        ->withInput();
}
```

### Available Rules

| Rule | Description |
|------|-------------|
| `required` | Field must be present and not empty |
| `string` | Must be a string |
| `integer`, `numeric` | Numeric types |
| `email` | Valid email format |
| `url` | Valid URL |
| `ip`, `ipv4`, `ipv6` | IP address |
| `date`, `date_format:Y-m-d` | Date validation |
| `min:5`, `max:10`, `between:5,10` | Length/value bounds |
| `size:1024` | Exact size (string length, file KB, array count) |
| `unique:table,column` | Unique in database |
| `exists:table,column` | Exists in database |
| `confirmed` | Must have matching `{field}_confirmation` |
| `same:field` | Must match another field |
| `different:field` | Must not match another field |
| `in:foo,bar`, `not_in:foo,bar` | In/Not in list |
| `regex:/pattern/` | Regex match |
| `nullable` | Field can be null |
| `sometimes` | Validate only if present |
| `array`, `array:min,max` | Array validation |
| `file`, `image`, `mimes:jpg,png` | File validation |

### Custom Rules & Messages

```php
// Custom Rule
$validator = validator()->make($data, [
    'password' => ['required', new StrongPasswordRule],
]);

// Custom Messages
$validator = validator()->make($data, [
    'email' => 'required|email',
], [
    'email.required' => 'ایمیل الزامی است',
    'email.email' => 'فرمت ایمیل نامعتبر است',
]);
```

---

## 🎨 Views & RTL Support

### Twig Configuration

```php
// Config/view.php
return [
    'paths' => [base_path('App/Views')],
    'cache' => env('VIEW_CACHE', false) ? storage_path('cache/views') : false,
    'debug' => env('APP_DEBUG', false),
    'auto_reload' => true,
    'strict_variables' => false,
];
```

### RTL & Persian Filters

```twig
{# Persian Numbers #}
{{ 12345|persian_numbers }} {# ۱۲۳۴۵ #}

{# Jalali Date #}
{{ post.created_at|jalali }} {# ۱۴۰۳/۰۱/۱۵ #}
{{ post.created_at|jalali('Y/m/d H:i') }} {# ۱۴۰۳/۰۱/۱۵ ۱۴:۳۰ #}

{# Human-readable Time Diff #}
{{ post.created_at|time_ago }} {# ۲ ساعت پیش #}
{{ post.created_at|time_ago(true) }} {# ۲ ساعت بعد #}

{# RTL Text Direction #}
<div dir="rtl" class="{{ 'rtl'|rtl_class }}">
    {{ content|rtl_wrap }}
</div>
```

### Components & Slots

```twig
{# App/Views/components/card.twig #}
<div class="card">
    <div class="card-header">{{ title }}</div>
    <div class="card-body">{{ slot }}</div>
</div>

{# Usage #}
{% component 'card' with {title: 'User Profile'} %}
    <p>{{ user.bio }}</p>
{% endcomponent %}
```

### Layout Inheritance

```twig
{# layouts/app.twig #}
<!DOCTYPE html>
<html lang="{{ app.locale }}" dir="{{ app.isRTL ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{% block title %}{{ config('app.name') }}{% endblock %}</title>
    {% block styles %}{% endblock %}
</head>
<body>
    {% include 'partials/navbar.twig' %}
    <main>{% block content %}{% endblock %}</main>
    {% include 'partials/footer.twig' %}
    {% block scripts %}{% endblock %}
</body>
</html>

{# Page #}
{% extends 'layouts/app.twig' %}
{% block title %}Dashboard{% endblock %}
{% block content %}...{% endblock %}
```

---

## ⚡ Console Commands

```bash
# List all commands
php bin/console list

# Application
php bin/console serve                 # Dev server
php bin/console key:generate          # Generate APP_KEY

# Migrations
php bin/console make:migration name   # Create migration
php bin/console migrate run           # Run migrations
php bin/console migrate rollback      # Rollback last batch
php bin/console migrate reset         # Reset all
php bin/console migrate status        # Show status

# Seeding
php bin/console make:seeder name      # Create seeder
php bin/console seed                  # Run all seeders
php bin/console seed --class=UserSeeder

# Make Commands
php bin/console make:controller Name
php bin/console make:model Name
php bin/console make:middleware Name
php bin/console make:policy Name --model=Model
php bin/console make:provider Name

# Queue
php bin/console queue:work            # Start worker
php bin/console queue:work --queue=high,default,low
php bin/console queue:work --max-jobs=100 --timeout=60
php bin/console queue:failed          # List failed jobs
php bin/console queue:retry all       # Retry failed
php bin/console queue:flush           # Clear failed

# Schedule (Cron)
php bin/console cron                  # Run due tasks
* * * * * cd /path/to/project && php bin/console cron >> /dev/null 2>&1
```

### Creating Custom Commands

```bash
php bin/console make:command SendDailyReport
```

```php
// App/Console/Commands/SendDailyReport.php
namespace App\Console\Commands;

use Core\Console\Command;
use Core\Console\Input;
use Core\Console\Output;

class SendDailyReport extends Command
{
    protected string $signature = 'report:daily {--date= : Report date (Y-m-d)}';
    protected string $description = 'Send daily activity report';

    public function handle(Input $input, Output $output): int
    {
        $date = $input->getOption('date') ?? date('Y-m-d');
        
        $output->info("Generating report for {$date}...");
        
        // Your logic here
        
        $output->success('Report sent successfully!');
        return self::SUCCESS;
    }
}
```

---

## 📦 Queue & Background Jobs

### Configuration

```php
// Config/queue.php
return [
    'default' => env('QUEUE_DRIVER', 'database'),
    'connections' => [
        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
        ],
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => 'default',
        ],
    ],
    'failed' => [
        'driver' => 'database',
        'table' => 'failed_jobs',
    ],
];
```

### Creating Jobs

```bash
php bin/console make:job ProcessVideo
```

```php
// App/Jobs/ProcessVideo.php
namespace App\Jobs;

use Core\Queue\Job;
use Core\Queue\InteractsWithQueue;

class ProcessVideo extends Job
{
    use InteractsWithQueue;

    public function __construct(
        public int $videoId,
        public string $quality = '1080p'
    ) {}

    public function handle(): void
    {
        $video = Video::find($this->videoId);
        $video->process($this->quality);
        
        // Progress updates
        $this->release(30); // Re-release in 30s if not done
    }

    public function maxAttempts(): int { return 3; }
    public function backoff(): int|array { return [10, 30, 60]; } // Seconds
}
```

### Dispatching Jobs

```php
// Sync (immediate)
ProcessVideo::dispatch($videoId)->sync();

// Async (queued)
ProcessVideo::dispatch($videoId, '720p')
    ->onQueue('videos')
    ->delay(now()->addMinutes(5))
    ->chain([
        new NotifyUser($videoId),
        new UpdateStatistics($videoId),
    ]);

// Dispatch after response
dispatch_after_response(fn() => ProcessVideo::dispatch($videoId));
```

### Running Workers

```bash
# Start worker
php bin/console queue:work

# With options
php bin/console queue:work --queue=high,default,low --max-jobs=100 --timeout=60 --sleep=3

# As daemon (recommended for production)
php bin/console queue:work --daemon
```

---

## 🗂️ Cache

```php
use Core\Cache\CacheManager;

$cache = app(CacheManager::class);

// Basic operations
$cache->put('key', $value, 3600);     // Store with TTL (seconds)
$cache->get('key', $default);          // Retrieve
$cache->has('key');                    // Check existence
$cache->forget('key');                 // Delete
$cache->flush();                       // Clear all

// Remember (get or compute)
$users = $cache->remember('active_users', 3600, fn() => 
    User::active()->get()
);

// Increment/Decrement
$cache->increment('counter');
$cache->decrement('counter', 5);

// Tags (for grouped invalidation)
$cache->tags(['users', 'posts'])->put('key', $value);
$cache->tags('users')->flush(); // Flush all tagged 'users'
```

---

## 📝 Logging

```php
use Core\Logging\LogManager;

$log = app(LogManager::class);

// Log levels (PSR-3)
$log->emergency('System is down');
$log->alert('Action required immediately');
$log->critical('Critical error');
$log->error('Error occurred', ['user_id' => 1]);
$log->warning('Warning message');
$log->notice('Normal but significant');
$log->info('User logged in', ['ip' => $request->ip()]);
$log->debug('Debug data', ['sql' => $query]);

// Helpers
logger()->info('Message');
logger('Message', 'info');
```

### Configuration

```php
// Config/logging.php
return [
    'default' => env('LOG_CHANNEL', 'daily'),
    'channels' => [
        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/app.log'),
            'level' => 'debug',
        ],
        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/app.log'),
            'level' => 'debug',
            'days' => 14,
        ],
        'slack' => [
            'driver' => 'slack',
            'webhook_url' => env('LOG_SLACK_WEBHOOK'),
            'level' => 'critical',
        ],
    ],
];
```

---

## 📂 File Storage

```php
use Core\Storage\StorageManager;

$storage = app(StorageManager::class);

// Put
$storage->put('photos/avatar.jpg', $contents);
$storage->putFile('photos', $request->file('avatar'));

// Get
$contents = $storage->get('photos/avatar.jpg');
$url = $storage->url('photos/avatar.jpg'); // Public URL
$path = $storage->path('photos/avatar.jpg'); // Local path

// Existence
$storage->exists('photos/avatar.jpg');
$storage->missing('photos/avatar.jpg');

// Delete
$storage->delete('photos/avatar.jpg');
$storage->deleteDirectory('photos');

// Multiple disks
$storage->disk('local')->put(...);
$storage->disk('s3')->put(...);
```

---

## 🔒 Security Features

### CSRF Protection

```php
// Automatic on POST/PUT/PATCH/DELETE for web routes
// Token in forms:
<input type="hidden" name="_token" value="{{ csrf_token() }}">

// Or meta tag for AJAX
<meta name="csrf-token" content="{{ csrf_token() }}">

// In JavaScript:
fetch('/api/posts', {
    method: 'POST',
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    }
});
```

### Rate Limiting

```php
// Middleware: throttle:max,minutes
$router->group(['middleware' => ['throttle:60,1']], function ($r) {
    $r->post('/login', [AuthController::class, 'login']);
});

// Custom limiter
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(100)->by($request->ip());
});
```

### Trusted Proxies

```php
// Config/app.php
'trusted_proxies' => [
    'proxies' => env('TRUSTED_PROXIES', []), // e.g. ['10.0.0.0/8', '192.168.0.0/16']
    'headers' => 0xFFFF, // Trust all forwarded headers
],
```

### Secure Headers (Middleware)

```php
// Core/Middleware/SecurityHeaders.php
// Adds: X-Frame-Options, X-Content-Type-Options, X-XSS-Protection, 
// Referrer-Policy, Content-Security-Policy, etc.
```

---

## 🧪 Testing

```bash
# Run all tests
composer test
# or
php tests/run-all.php

# Run specific test file
php tests/run-all.php 16-router

# Run with filter
php tests/run-all.php --filter=unit

# Watch mode (requires entr)
ls tests/*.php | entr -c php tests/run-all.php
```

### Writing Tests

```php
// tests/16-router.php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Router;
use Core\Response;

test('Router: basic GET route', function () {
    $router = makeRouter();
    $router->get('/', fn() => Response::html('Home'));
    
    $res = $router->dispatch(makeRequest('GET', '/'));
    
    assertSame(200, $res->getStatusCode());
    assertSame('Home', $res->getContent());
});

test('Router: route parameters', function () {
    $router = makeRouter();
    $router->get('/users/{id}', fn($r) => Response::json(['id' => $r->param('id')]));
    
    $res = $router->dispatch(makeRequest('GET', '/users/42'));
    $data = json_decode($res->getContent(), true);
    
    assertSame('42', $data['id']);
});
```

### Test Helpers

```php
// tests/helpers.php
function makeRequest(string $method, string $uri, array $query = [], array $body = [], array $headers = []): Request
function makeRouter(): Router
function bootTestApplication(): Application
function makeAuthContext(): array // Returns ['auth', 'rbac', 'csrf']
```

---

## 📦 Deployment Checklist

- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate strong `APP_KEY` (32 chars)
- [ ] Set `SESSION_SECURE_COOKIE=true`
- [ ] Set `SESSION_ENCRYPT=true`
- [ ] Configure `TRUSTED_PROXIES` for load balancer
- [ ] Set `SESSION_DRIVER=database` or `redis` for multi-server
- [ ] Configure `QUEUE_DRIVER=database` or `redis`
- [ ] Set up queue worker supervisor (systemd/supervisord)
- [ ] Configure cron for scheduler: `* * * * * php bin/console cron`
- [ ] Set up log rotation (logrotate for `Storage/logs/`)
- [ ] Run `composer install --no-dev --optimize-autoloader`
- [ ] Run migrations: `php bin/console migrate run --force`
- [ ] Configure web server (Nginx/Apache) with proper SSL
- [ ] Set proper file permissions: `Storage/` writable, others read-only
- [ ] Enable OPcache in `php.ini`

---

## 🛠️ Development Tools

```bash
# Code Style (PHP-CS-Fixer)
composer lint          # Check
composer lint:fix      # Auto-fix

# Static Analysis (PHPStan)
composer analyse       # Analyze
composer analyse:ci    # CI mode

# CI Pipeline
composer ci            # Runs lint + analyse + test

# Generate IDE Helpers
php bin/console ide:generate
```

---

## 🤝 Contributing

1. **Fork** the repository
2. **Create** a feature branch: `git checkout -b feature/amazing-feature`
3. **Write** tests for your changes
4. **Ensure** all tests pass: `composer test`
5. **Run** static analysis: `composer analyse`
6. **Fix** code style: `composer lint:fix`
7. **Commit** changes: `git commit -m 'Add amazing feature'`
8. **Push** to branch: `git push origin feature/amazing-feature`
9. **Open** a Pull Request

### Code Standards

- Follow **PSR-12** coding standard
- Use **strict types** (`declare(strict_types=1);`)
- Write **PHPDoc** for public methods
- Maintain **100% test coverage** for new features
- Run `composer ci` before committing

---

## 📄 License

Distributed under the **MIT License**. See [`LICENSE`](LICENSE) for more information.

---

## 🙏 Acknowledgments

- **Twig** - Template engine
- **PHPUnit-inspired** test runner
- **Laravel** - API inspiration for ORM, Validation, Queue
- **FastRoute** - Routing algorithm inspiration
- **Persian Tools** - Jalali calendar algorithms

---

## 📞 Support

- **Issues**: [GitHub Issues](https://github.com/heydarKF/anvil-framework/issues)
- **Discussions**: [GitHub Discussions](https://github.com/heydarKF/anvil-framework/discussions)
- **Security**: Email security@heydar.dev for vulnerabilities

---

**Anvil Framework** — Built with ❤️ for PHP Developers in Iran & beyond.