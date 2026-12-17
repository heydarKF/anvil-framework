<?php

declare(strict_types=1);

namespace Core\Database;

use Core\Database\Relations\{BelongsTo, BelongsToMany, HasMany, HasOne};
use ReflectionClass;

abstract class Model
{
    // ─────────── Config (قابل override در هر مدل) ───────────
    protected static string  $table      = '';
    protected static string  $primaryKey = 'id';
    protected static ?string $connection = null;
    protected static bool    $timestamps = true;
    protected static bool    $softDelete = false;
    protected static bool    $incrementing = true; // ← این خط جدید
    protected static array   $fillable   = [];
    protected static array   $guarded    = ['id'];
    protected static array   $hidden     = [];
    protected static array   $casts      = [];
    protected static array   $listeners  = [];

    // ─────────── State ───────────
    protected array $attributes = [];
    protected array $original   = [];
    protected array $relations  = [];
    protected bool  $exists     = false;

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    // ═══════════ Static Getters ═══════════
    public static function getTable(): string
    {
        if (static::$table !== '') return static::$table;

        // UserProfile → user_profiles
        $name = (new ReflectionClass(static::class))->getShortName();
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name)) . 's';
    }

    public static function getPrimaryKey(): string
    {
        return static::$primaryKey;
    }
    public static function getConnection(): ?string
    {
        return static::$connection;
    }
    public static function hasTimestamps(): bool
    {
        return static::$timestamps;
    }
    public static function hasSoftDelete(): bool
    {
        return static::$softDelete;
    }

    // ═══════════ Static Entry Points ═══════════
    public static function query(): ModelQueryBuilder
    {
        return new ModelQueryBuilder(static::class);
    }

    public static function with(string|array $relations): ModelQueryBuilder
    {
        return static::query()->with($relations);
    }

    public static function withTrashed(): ModelQueryBuilder
    {
        return static::query()->withTrashed();
    }

    public static function onlyTrashed(): ModelQueryBuilder
    {
        return static::query()->onlyTrashed();
    }

    public static function create(array $attributes = []): static
    {
        $model = new static($attributes);
        $model->save();
        return $model;
    }

    // ═══════════ Magic Methods ═══════════
    public function __get(string $name): mixed
    {
        // 1) attribute
        if (array_key_exists($name, $this->attributes)) {
            return $this->getAttribute($name);
        }
        // 2) relation قبلاً لود شده
        if (array_key_exists($name, $this->relations)) {
            return $this->relations[$name];
        }
        // 3) lazy load relation
        if (method_exists($this, $name)) {
            $relation = $this->$name();
            if ($relation instanceof Relations\Relation) {
                return $this->relations[$name] = $relation->getResults();
            }
        }
        return null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]) || isset($this->relations[$name]);
    }

    public function __unset(string $name): void
    {
        unset($this->attributes[$name], $this->relations[$name]);
    }

    public function __call(string $method, array $args): mixed
    {
        return $this->newQuery()->$method(...$args);
    }

    public static function __callStatic(string $method, array $args): mixed
    {
        return static::query()->$method(...$args);
    }

    // ═══════════ Attributes ═══════════
    public function getAttribute(string $name): mixed
    {
        return $this->castAttribute($name, $this->attributes[$name] ?? null);
    }

    public function setAttribute(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }

    protected function castAttribute(string $name, mixed $value): mixed
    {
        if (!isset(static::$casts[$name]) || $value === null) return $value;

        return match (static::$casts[$name]) {
            'int', 'integer'             => (int) $value,
            'float', 'double', 'decimal' => (float) $value,
            'bool', 'boolean'            => (bool) $value,
            'string'                     => (string) $value,
            'array', 'json'              => is_string($value) ? json_decode($value, true) : $value,
            'date', 'datetime'           => new \DateTime((string) $value),
            default                      => $value,
        };
    }

    public static function castForStorage(string $name, mixed $value): mixed
    {
        if (!isset(static::$casts[$name]) || $value === null) return $value;

        return match (static::$casts[$name]) {
            'array', 'json'    => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value,
            'date', 'datetime' => $value instanceof \DateTime ? $value->format('Y-m-d H:i:s') : $value,
            'bool', 'boolean'  => $value ? 1 : 0,
            default            => $value,
        };
    }

    // ═══════════ Mass Assignment ═══════════
    public function fill(array $attributes): static
    {
        foreach ($attributes as $k => $v) {
            if ($this->isFillable($k)) $this->attributes[$k] = $v;
        }
        return $this;
    }

    public function forceFill(array $attributes): static
    {
        foreach ($attributes as $k => $v) $this->attributes[$k] = $v;
        return $this;
    }

    protected function isFillable(string $key): bool
    {
        if (!empty(static::$fillable)) {
            return in_array($key, static::$fillable, true);
        }
        return !in_array($key, static::$guarded, true);
    }

    // ═══════════ Relations (تعریف) ═══════════
    protected function hasOne(string $related, string $foreignKey, string $localKey = ''): HasOne
    {
        return new HasOne($this, $related, $foreignKey, $localKey ?: static::$primaryKey);
    }

    protected function hasMany(string $related, string $foreignKey, string $localKey = ''): HasMany
    {
        return new HasMany($this, $related, $foreignKey, $localKey ?: static::$primaryKey);
    }

    protected function belongsTo(string $related, string $foreignKey, string $ownerKey = ''): BelongsTo
    {
        return new BelongsTo($this, $related, $foreignKey, $ownerKey ?: $related::getPrimaryKey());
    }

    protected function belongsToMany(
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        string $localKey = ''
    ): BelongsToMany {
        return new BelongsToMany(
            $this,
            $related,
            $pivotTable,
            $foreignPivotKey,
            $relatedPivotKey,
            $localKey ?: static::$primaryKey
        );
    }

    // ═══════════ CRUD ═══════════
    public function save(): bool
    {
        $event = $this->exists ? 'updating' : 'creating';
        if ($this->fireEvent($event) === false) return false;
        if ($this->fireEvent('saving') === false) return false;

        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            if (!$this->exists && !isset($this->attributes['created_at'])) {
                $this->attributes['created_at'] = $now;
            }
            $this->attributes['updated_at'] = $now;
        }

        // ─── Auto-fill workspace_id (اگه model از WorkspaceAware استفاده کنه) ───
        if (!$this->exists && method_exists($this, 'fillWorkspaceIdForInsert')) {
            $this->fillWorkspaceIdForInsert();
        }

        $data = $this->prepareForStorage();

        if ($this->exists) {
            $this->newQuery()
                ->where(static::$primaryKey, $this->getKey())
                ->update($data);
            $this->fireEvent('updated');
        } else {
            $id = $this->newQuery()->insert($data);
            
            // ← این باگ برای کلیدهای غیر Auto-Increment (مثل String) فیکس شد
            if (static::$incrementing) {
                $this->attributes[static::$primaryKey] = $id;
            }
            
            $this->exists = true;
            $this->fireEvent('created');
        }

        $this->original = $this->attributes;
        $this->fireEvent('saved');
        return true;
    }

    public function update(array $attributes = []): bool
    {
        if ($attributes) $this->fill($attributes);
        return $this->save();
    }

    public function delete(): bool
    {
        if (!$this->exists) return false;
        if ($this->fireEvent('deleting') === false) return false;

        if (static::$softDelete) {
            $now = date('Y-m-d H:i:s');
            $this->newQuery()
                ->where(static::$primaryKey, $this->getKey())
                ->update(['deleted_at' => $now]);
            $this->attributes['deleted_at'] = $now;
        } else {
            $this->newQuery()
                ->where(static::$primaryKey, $this->getKey())
                ->delete();
            $this->exists = false;
        }

        $this->fireEvent('deleted');
        return true;
    }

    public function restore(): bool
    {
        if (!static::$softDelete || !$this->exists) return false;

        $this->newQuery()
            ->withTrashed()
            ->where(static::$primaryKey, $this->getKey())
            ->update(['deleted_at' => null]);

        $this->attributes['deleted_at'] = null;
        return true;
    }

    public function forceDelete(): bool
    {
        if (!$this->exists) return false;

        $this->newQuery()->forceDelete();
        $this->exists = false;
        return true;
    }

    public function refresh(): static
    {
        $fresh = static::query()->find($this->getKey());
        if ($fresh) {
            $this->attributes = $fresh->attributes;
            $this->relations  = $fresh->relations;
            $this->exists     = true;
        }
        return $this;
    }

    // ═══════════ Helpers ═══════════
    public function getKey(): mixed
    {
        return $this->attributes[static::$primaryKey] ?? null;
    }
    public function getKeyName(): string
    {
        return static::$primaryKey;
    }
    public function exists(): bool
    {
        return $this->exists;
    }
    public function setExists(bool $v): void
    {
        $this->exists = $v;
    }
    public function isDirty(): bool
    {
        return $this->attributes !== $this->original;
    }
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function setRelation(string $name, mixed $value): void
    {
        $this->relations[$name] = $value;
    }

    public function getRelation(string $name): mixed
    {
        return $this->relations[$name] ?? null;
    }

    public function toArray(): array
    {
        $data = $this->attributes;

        foreach (static::$hidden as $k) unset($data[$k]);

        foreach ($this->relations as $name => $value) {
            $data[$name] = match (true) {
                is_array($value)           => array_map(fn($m) => $m instanceof Model ? $m->toArray() : $m, $value),
                $value instanceof Model    => $value->toArray(),
                default                    => $value,
            };
        }

        return $data;
    }

    protected function newQuery(): ModelQueryBuilder
    {
        return new ModelQueryBuilder(static::class);
    }

    protected function prepareForStorage(): array
    {
        $data = [];
        foreach ($this->attributes as $k => $v) {
            // ← این باگ برای کلیدهای غیر Auto-Increment فیکس شد
            if (static::$incrementing && $k === static::$primaryKey && !$this->exists) {
                continue;
            }
            $data[$k] = static::castForStorage($k, $v);
        }
        return $data;
    }

    // ═══════════ Events ═══════════
    protected function fireEvent(string $event): bool
    {
        if (method_exists($this, $event)) {
            if ($this->$event() === false) return false;
        }

        foreach (static::$listeners[$event] ?? [] as $listener) {
            if ($listener($this) === false) return false;
        }

        return true;
    }

    public static function on(string $event, callable $listener): void
    {
        static::$listeners[$event][] = $listener;
    }

    public function syncOriginal(): static
    {
        $this->original = $this->attributes;
        return $this;
    }
}