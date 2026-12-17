<?php
declare(strict_types=1);

namespace Core\Database;

use PDO;
use PDOException;

class Schema
{
    public function __construct(protected PDO $pdo) {}

    public function create(string $table, callable $callback): void
    {
        $bp = new Blueprint($table, 'create');
        $callback($bp);
        foreach ($bp->toSql() as $sql) $this->pdo->exec($sql);
    }

    public function table(string $table, callable $callback): void
    {
        $bp = new Blueprint($table, 'alter');
        $callback($bp);
        foreach ($bp->toSql() as $sql) $this->pdo->exec($sql);
    }

    public function drop(string $table): void           { $this->pdo->exec("DROP TABLE {$table}"); }
    public function dropIfExists(string $table): void   { $this->pdo->exec("DROP TABLE IF EXISTS {$table}"); }
    public function rename(string $from, string $to): void { $this->pdo->exec("RENAME TABLE {$from} TO {$to}"); }

    public function hasTable(string $table): bool
    {
        try { $this->pdo->query("SELECT 1 FROM {$table} LIMIT 1"); return true; }
        catch (PDOException) { return false; }
    }

    public function hasColumn(string $table, string $column): bool
    {
        try { $this->pdo->query("SELECT {$column} FROM {$table} LIMIT 1"); return true; }
        catch (PDOException) { return false; }
    }

    public function getTables(): array
    {
        $rows = $this->pdo->query('SHOW TABLES')->fetchAll();
        return array_map(fn($r) => array_values($r)[0], $rows);
    }
}