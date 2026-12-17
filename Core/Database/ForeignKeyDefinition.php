<?php
declare(strict_types=1);

namespace Core\Database;

class ForeignKeyDefinition
{
    protected string $references = 'id';
    protected string $onTable = '';
    protected string $onDelete = 'CASCADE';
    protected string $onUpdate = 'CASCADE';
    protected bool $applied = false;

    public function __construct(
        protected Blueprint $blueprint,
        protected string $column,
        protected ?Column $col = null
    ) {}

    // ─── Column delegations (nullable, default, comment) ───
    public function nullable(bool $v = true): static
    {
        $this->col?->nullable($v);
        return $this;
    }

    public function notNull(): static
    {
        $this->col?->notNull();
        return $this;
    }

    public function default(mixed $v): static
    {
        $this->col?->default($v);
        return $this;
    }

    public function comment(string $t): static
    {
        $this->col?->comment($t);
        return $this;
    }

    // ─── FK config ───
    public function references(string $column = 'id'): static
    {
        $this->references = $column;
        return $this;
    }

    public function constrained(?string $table = null, string $column = 'id'): static
    {
        if ($table === null) {
            $base = preg_replace('/_id$/', '', $this->column);
            $table = $base . 's';
        }
        $this->onTable    = $table;
        $this->references = $column;
        // ← apply() حذف شد — فقط تو __destruct صدا زده می‌شه
        return $this;
    }

    public function onDelete(string $action): static { $this->onDelete = strtoupper($action); return $this; }
    public function onUpdate(string $action): static { $this->onUpdate = strtoupper($action); return $this; }

    protected function apply(): void
    {
        if ($this->applied || $this->onTable === '') return;
        $this->blueprint->addForeignKey(
            $this->column, $this->references, $this->onTable, $this->onDelete, $this->onUpdate
        );
        $this->applied = true;
    }

    public function __destruct() { $this->apply(); }
}