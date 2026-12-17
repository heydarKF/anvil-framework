<?php

declare(strict_types=1);

namespace Core\Database;

use BadMethodCallException;

class ModelQueryBuilder extends QueryBuilder
{
    protected string $modelClass;
    protected array  $eagerLoad  = [];
    protected bool   $withTrashed = false;
    protected bool   $onlyTrashed = false;
    protected bool   $softDeleteApplied    = false;
    protected bool   $workspaceScopeApplied = false;
    protected bool   $withoutWorkspace      = false;
    protected bool   $hydrate = true;

    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;

        parent::__construct(
            Database::getInstance()->connection($modelClass::getConnection()),
            $modelClass::getTable()
        );
    }

    // ─────────── Eager Loading ───────────
    public function with(string|array $relations): static
    {
        foreach ((array) $relations as $rel) {
            $this->eagerLoad[] = $rel;
        }
        return $this;
    }

    // ─────────── Soft Delete ───────────
    public function withTrashed(): static
    {
        $this->withTrashed = true;
        $this->onlyTrashed = false;
        return $this;
    }

    public function onlyTrashed(): static
    {
        $this->onlyTrashed = true;
        $this->withTrashed = false;
        return $this;
    }

    // ─────────── Workspace Scope ───────────
    /**
     * بدون اعمال workspace scope.
     * فقط برای admin / reports / migration.
     */
    public function withoutWorkspaceScope(): static
    {
        $this->withoutWorkspace = true;
        return $this;
    }

    // ─────────── Read ───────────
    public function get(): array
    {
        $this->applySoftDeletes();
        $this->applyWorkspaceScope();

        $rows = parent::get();

        if (!$this->hydrate) return $rows;

        $models = array_map(fn($r) => $this->makeModel($r), $rows);

        if ($this->eagerLoad && $models) {
            $this->runEagerLoad($models);
        }

        return $models;
    }

    public function find(int|string $id, string $column = 'id'): ?Model
    {
        // اگه پارامتر دوم پاس داده نشده بود، از Primary Key مدل استفاده کن
        if ($column === 'id') {
            $column = $this->modelClass::getPrimaryKey();
        }

        return $this->where($column, $id)->first();
    }

    public function first(): ?Model
    {
        $originalHydrate = $this->hydrate;
        $this->hydrate = false;

        try {
            // $this->get() polymorphic → ModelQueryBuilder::get()
            // که hydrate=false رو چک می‌کنه و array خام برمی‌گردونه
            $rows = $this->get();
        } finally {
            $this->hydrate = $originalHydrate;
        }

        $row = $rows[0] ?? null;

        if ($row === null) return null;

        return $this->makeModel($row);
    }

    public function value(string $column): mixed
    {
        $this->applySoftDeletes();
        $this->applyWorkspaceScope();
        $this->hydrate = false;
        try {
            return parent::value($column);
        } finally {
            $this->hydrate = true;
        }
    }

    public function count(string $column = '*'): int
    {
        $this->applySoftDeletes();
        $this->applyWorkspaceScope();

        $originalColumns = $this->columns;
        $this->columns   = ["COUNT({$column}) as aggregate"];

        // مستقیم SQL بزن (بدون first())
        [$sql, $bindings] = $this->compileSelect();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->columns = $originalColumns;

        return (int) ($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        $this->applySoftDeletes();
        $this->applyWorkspaceScope();
        $this->hydrate = false;
        try {
            return parent::exists();
        } finally {
            $this->hydrate = true;
        }
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $page = max(1, $page);
        $originalColumns = $this->columns;

        $this->applySoftDeletes();
        $this->applyWorkspaceScope();
        $total = $this->count();

        // parent::count() ستون‌ها را تغییر می‌دهد — بازگردانی
        $this->columns = $originalColumns;

        $items = (clone $this)
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->get();

        return [
            'data'         => $items,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / max(1, $perPage)),
        ];
    }

    // ─────────── Write ───────────
    public function insert(array $data): int
    {
        // Auto-fill workspace_id اگه null یا 0 باشه (نه فقط اگه key نباشه)
        if ($this->modelUsesWorkspaceScope()) {
            $current = $data['workspace_id'] ?? null;

            if ($current === null || $current === 0 || $current === '0') {
                $wsId = $this->resolveCurrentWorkspaceId();
                if ($wsId !== null) {
                    $data['workspace_id'] = $wsId;
                }
            }
        }

        return parent::insert($data);
    }
    public function insertMany(array $rows): int
    {
        if ($this->modelUsesWorkspaceScope()) {
            $wsId = $this->resolveCurrentWorkspaceId();

            if ($wsId !== null) {
                foreach ($rows as &$row) {
                    $current = $row['workspace_id'] ?? null;
                    if ($current === null || $current === 0 || $current === '0') {
                        $row['workspace_id'] = $wsId;
                    }
                }
                unset($row);
            }
        }

        return parent::insertMany($rows);
    }

    public function update(array $data): int
    {
        $class  = $this->modelClass;
        $casted = [];
        foreach ($data as $k => $v) {
            $casted[$k] = $class::castForStorage($k, $v);
        }

        $this->applyWorkspaceScope();

        return parent::update($casted);
    }

    public function delete(): int
    {
        $this->applyWorkspaceScope();

        if ($this->modelClass::hasSoftDelete()) {
            return parent::update(['deleted_at' => date('Y-m-d H:i:s')]);
        }
        return parent::delete();
    }

    public function forceDelete(): int
    {
        $this->applyWorkspaceScope();
        return parent::delete();
    }

    // ─────────── Scope ───────────
    public function __call(string $method, array $args): mixed
    {
        $scopeMethod = 'scope' . ucfirst($method);

        if (method_exists($this->modelClass, $scopeMethod)) {
            $instance = new $this->modelClass;
            $result = $instance->$scopeMethod($this, ...$args);
            return $result ?? $this;
        }

        throw new BadMethodCallException(
            "Method {$method} does not exist on " . static::class
        );
    }

    // ─────────── Internals ───────────
    protected function applySoftDeletes(): void
    {
        if ($this->softDeleteApplied) return;
        $this->softDeleteApplied = true;

        if (!$this->modelClass::hasSoftDelete()) return;

        if ($this->onlyTrashed) {
            $this->whereNotNull('deleted_at');
        } elseif (!$this->withTrashed) {
            $this->whereNull('deleted_at');
        }
    }

    /**
     * اعمال workspace scope اگه:
     *   ۱. Model از hasWorkspaceScope استفاده کنه
     *   ۲. بدون withoutWorkspaceScope صدا زده شده
     *   ۳. WorkspaceContext فعلی داشته باشه
     */
    protected function applyWorkspaceScope(): void
    {
        if ($this->workspaceScopeApplied) return;
        $this->workspaceScopeApplied = true;

        if ($this->withoutWorkspace) return;
        if (!$this->modelUsesWorkspaceScope()) return;

        $wsId = $this->resolveCurrentWorkspaceId();
        if ($wsId === null) return;

        $table = $this->modelClass::getTable();

        // اگه قبلاً where روی workspace_id باشه، دوباره اضافه نکن
        // (ساده‌ساز: بی‌خیال — همون where اضافه می‌شه)
        $this->where("{$table}.workspace_id", $wsId);
    }

    protected function modelUsesWorkspaceScope(): bool
    {
        if (!method_exists($this->modelClass, 'hasWorkspaceScope')) {
            return false;
        }

        return (bool) $this->modelClass::hasWorkspaceScope();
    }

    protected function resolveCurrentWorkspaceId(): ?int
    {
        try {
            $ctx = \Core\Application::getInstance()
                ->make(\App\Services\WorkspaceContext::class);

            return $ctx->id();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function makeModel(array $row): Model
    {
        $model = new $this->modelClass;
        $model->forceFill($row);
        $model->setExists(true);
        $model->syncOriginal();
        return $model;
    }

    protected function runEagerLoad(array $models): void
    {
        foreach ($this->eagerLoad as $name) {
            $first = $models[0];

            if (!method_exists($first, $name)) continue;

            $relation = $first->$name();
            if (!$relation instanceof Relations\Relation) continue;

            $relation->eagerLoad($models, $name);
        }
    }
    public function all(): array
    {
        return $this->get();
    }
}
