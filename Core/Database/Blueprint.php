<?php

declare(strict_types=1);

namespace Core\Database;

class Blueprint
{
    protected array $columns     = [];
    protected array $indexes     = [];
    protected array $foreignKeys = [];
    protected array $drops       = [];

    public function __construct(
        protected string $table,
        protected string $mode = 'create'
    ) {}

    // ─── Column Types ───
    public function id(string $name = 'id'): Column
    {
        return $this->addColumn($name, 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY');
    }

    public function increments(string $name): Column
    {
        return $this->addColumn($name, 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY');
    }

    public function string(string $name, int $len = 255): Column
    {
        return $this->addColumn($name, "VARCHAR({$len})");
    }
    public function char(string $name, int $len = 1): Column
    {
        return $this->addColumn($name, "CHAR({$len})");
    }
    public function text(string $name): Column
    {
        return $this->addColumn($name, 'TEXT');
    }
    public function longText(string $name): Column
    {
        return $this->addColumn($name, 'LONGTEXT');
    }
    public function integer(string $name): Column
    {
        return $this->addColumn($name, 'INT');
    }
    public function bigInteger(string $name): Column
    {
        return $this->addColumn($name, 'BIGINT');
    }
    public function unsignedInteger(string $n): Column
    {
        return $this->addColumn($n, 'INT UNSIGNED');
    }
    public function unsignedBigInteger(string $n): Column
    {
        return $this->addColumn($n, 'BIGINT UNSIGNED');
    }
    public function tinyInteger(string $name): Column
    {
        return $this->addColumn($name, 'TINYINT');
    }
    public function boolean(string $name): Column
    {
        return $this->addColumn($name, 'TINYINT(1)');
    }
    public function decimal(string $n, int $p = 10, int $s = 2): Column
    {
        return $this->addColumn($n, "DECIMAL({$p}, {$s})");
    }
    public function float(string $name): Column
    {
        return $this->addColumn($name, 'FLOAT');
    }
    public function double(string $name): Column
    {
        return $this->addColumn($name, 'DOUBLE');
    }
    public function date(string $name): Column
    {
        return $this->addColumn($name, 'DATE');
    }
    public function datetime(string $name): Column
    {
        return $this->addColumn($name, 'DATETIME');
    }
    public function time(string $name): Column
    {
        return $this->addColumn($name, 'TIME');
    }
    public function timestamp(string $name): Column
    {
        return $this->addColumn($name, 'TIMESTAMP');
    }
    public function json(string $name): Column
    {
        return $this->addColumn($name, 'JSON');
    }
    public function uuid(string $name = 'uuid'): Column
    {
        return $this->addColumn($name, 'CHAR(36)');
    }

    public function enum(string $name, array $values): Column
    {
        $esc = implode(', ', array_map(fn($v) => "'" . addslashes((string)$v) . "'", $values));
        return $this->addColumn($name, "ENUM({$esc})");
    }

    public function timestamps(): void
    {
        $this->timestamp('created_at')->nullable();
        $this->timestamp('updated_at')->nullable();
    }

    public function softDeletes(): void
    {
        $this->timestamp('deleted_at')->nullable();
    }

    // ─── Foreign Key ───
    // ─── Foreign Key ───
    public function foreignId(string $name): ForeignKeyDefinition
    {
        $column = $this->addColumn($name, 'BIGINT UNSIGNED');   // ← column رو نگه دار
        return new ForeignKeyDefinition($this, $name, $column);
    }

    public function addForeignKey(string $column, string $references, string $on, string $onDelete = 'CASCADE', string $onUpdate = 'CASCADE'): void
    {
        $name = "fk_{$this->table}_{$column}";
        $this->foreignKeys[] = "CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `{$on}` (`{$references}`) ON DELETE {$onDelete} ON UPDATE {$onUpdate}";
    }

    // ─── Indexes ───
    public function index(array|string $columns, ?string $name = null): void
    {
        $columns = (array) $columns;
        $name ??= "idx_{$this->table}_" . implode('_', $columns);
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
        $this->indexes[] = "INDEX `{$name}` ({$cols})";
    }

    public function unique(array|string $columns, ?string $name = null): void
    {
        $columns = (array) $columns;
        $name ??= "uniq_{$this->table}_" . implode('_', $columns);
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
        $this->indexes[] = "UNIQUE `{$name}` ({$cols})";
    }

    public function primary(array|string $columns): void
    {
        $columns = (array) $columns;
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
        $this->indexes[] = "PRIMARY KEY ({$cols})";
    }
    // ─── Alter ───
    public function dropColumn(string $name): void
    {
        $this->drops[] = "DROP COLUMN {$name}";
    }

    // ─── Internal ───
    protected function addColumn(string $name, string $type): Column
    {
        $c = new Column($name, $type);
        $this->columns[] = $c;
        return $c;
    }

    public function toSql(): array
    {
        return $this->mode === 'create' ? $this->compileCreate() : $this->compileAlter();
    }

    protected function compileCreate(): array
    {
        $defs = [];
        foreach ($this->columns as $col) {
            $defs[] = $col->toSql();
            if ($col->isUnique()) {
                $defs[] = "UNIQUE `uniq_{$this->table}_{$col->getName()}` (`{$col->getName()}`)";
            } elseif ($col->isIndex()) {
                $defs[] = "INDEX `idx_{$this->table}_{$col->getName()}` (`{$col->getName()}`)";
            }
        }
        foreach ($this->indexes as $i)     $defs[] = $i;
        foreach ($this->foreignKeys as $f) $defs[] = $f;

        $body = implode(",\n  ", $defs);

        return ["CREATE TABLE `{$this->table}` (\n  {$body}\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"];
    }

    protected function compileAlter(): array
    {
        $adds = [];
        foreach ($this->columns as $c)     $adds[] = 'ADD COLUMN ' . $c->toSql();
        foreach ($this->indexes as $i)     $adds[] = 'ADD ' . $i;
        foreach ($this->foreignKeys as $f) $adds[] = 'ADD ' . $f;
        foreach ($this->drops as $d)       $adds[] = $d;

        return empty($adds) ? [] : ["ALTER TABLE {$this->table} " . implode(', ', $adds)];
    }
}
