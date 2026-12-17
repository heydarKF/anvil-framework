<?php
declare(strict_types=1);

namespace Core\Database;

class Column
{
    protected bool $nullable = false;
    protected bool $hasDefault = false;
    protected mixed $default = null;
    protected ?string $comment = null;
    protected bool $uniqueFlag = false;
    protected bool $indexFlag = false;
    protected bool $primaryFlag = false;

    public function __construct(
        protected string $name,
        protected string $type
    ) {}

    public function nullable(bool $v = true): static { $this->nullable = $v; return $this; }
    public function notNull(): static                { $this->nullable = false; return $this; }

    public function default(mixed $v): static { $this->default = $v; $this->hasDefault = true; return $this; }
    public function comment(string $t): static { $this->comment = $t; return $this; }
    public function unique(): static           { $this->uniqueFlag = true; return $this; }
    public function index(): static            { $this->indexFlag = true; return $this; }

    public function primaryKey(): static
    {
        $this->primaryFlag = true;
        return $this;
    }

    public function primary(): static
    {
        return $this->primaryKey();
    }

    public function toSql(): string
    {
        // ─── اسم ستون تو backtick ───
        $sql = "`{$this->name}` {$this->type}";
        $sql .= $this->nullable ? ' NULL' : ' NOT NULL';

        if ($this->primaryFlag && !str_contains($this->type, 'PRIMARY KEY')) {
            $sql .= ' PRIMARY KEY';
        }

        if ($this->hasDefault) {
            $sql .= ' DEFAULT ' . $this->formatDefault($this->default);
        }
        if ($this->comment !== null) {
            $sql .= " COMMENT '" . addslashes($this->comment) . "'";
        }
        return $sql;
    }

    protected function formatDefault(mixed $v): string
    {
        if ($v === null) return 'NULL';
        if (is_bool($v)) return $v ? '1' : '0';
        if (is_int($v) || is_float($v)) return (string) $v;
        if (is_string($v) && strtoupper($v) === 'CURRENT_TIMESTAMP') return 'CURRENT_TIMESTAMP';
        return "'" . addslashes((string) $v) . "'";
    }

    public function getName(): string { return $this->name; }
    public function isUnique(): bool { return $this->uniqueFlag; }
    public function isIndex(): bool { return $this->indexFlag; }
}