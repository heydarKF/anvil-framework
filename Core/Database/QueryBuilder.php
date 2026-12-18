<?php
declare(strict_types=1);

namespace Core\Database;

use PDO;
use RuntimeException;
use InvalidArgumentException;

class QueryBuilder
{
    protected array $columns  = ['*'];
    protected array $wheres   = [];
    protected array $bindings = [];
    protected array $joins    = [];
    protected array $orders   = [];
    protected array $groups   = [];
    protected ?array $having  = null;
    protected ?int $limit     = null;
    protected ?int $offset    = null;
    protected string $alias   = '';

    public function __construct(
        protected PDO $pdo,
        protected string $table
    ) {
        $this->table = $this->parseTableWithAlias($table);
    }

    /**
     * Validate a SQL identifier (table name, column name, alias)
     * Allows: simple names, qualified names (table.column), wildcards (*, table.*)
     */
    protected function validateIdentifier(string $identifier): string
    {
        // Allow wildcard *
        if ($identifier === '*') {
            return $identifier;
        }

        // Allow qualified wildcard table.*
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*\.\*$/', $identifier)) {
            return $identifier;
        }

        // Allow qualified names like "table.column" or "schema.table"
        $parts = explode('.', $identifier);
        foreach ($parts as $part) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $part)) {
                throw new InvalidArgumentException("Invalid identifier: {$identifier}");
            }
        }
        return $identifier;
    }

    /**
     * Validate and normalize a column name (can include table prefix)
     */
    protected function validateColumn(string $column): string
    {
        return $this->validateIdentifier($column);
    }

    /**
     * Validate a table name
     */
    protected function validateTable(string $table): string
    {
        return $this->validateIdentifier($table);
    }

    /**
     * Validate a JOIN operator. Only comparison operators are allowed.
     */
    protected function validateJoinOperator(string $op): string
    {
        $allowed = ['=', '<', '>', '<=', '>=', '<>', '!=', 'LIKE', 'NOT LIKE', 'ILIKE', 'NOT ILIKE', 'IN', 'NOT IN'];
        $normalized = strtoupper(trim($op));
        if (!in_array($normalized, $allowed, true)) {
            throw new InvalidArgumentException("Invalid join operator: {$op}");
        }
        return $normalized;
    }

    /**
     * Validate a JOIN type.
     */
    protected function validateJoinType(string $type): string
    {
        $allowed = ['INNER', 'LEFT', 'RIGHT', 'CROSS', 'FULL', 'LEFT OUTER', 'RIGHT OUTER', 'FULL OUTER'];
        $normalized = strtoupper(trim($type));
        if (!in_array($normalized, $allowed, true)) {
            throw new InvalidArgumentException("Invalid join type: {$type}");
        }
        return $normalized;
    }

    // ─── Select / Alias ───
    public function select(string|array $columns = ['*']): static
    {
        $cols = is_array($columns) ? $columns : func_get_args();
        $this->columns = array_map(function ($c) {
            if ($c === '*') return '*';
            return $this->validateColumn($c);
        }, $cols);
        return $this;
    }

    /**
     * Add a raw SQL column expression. The caller is responsible for
     * ensuring the SQL is safe (no untrusted user input).
     */
    public function selectRaw(string $sql): static
    {
        $this->columns[] = $sql;
        return $this;
    }

    public function as(string $alias): static
    {
        $this->alias = $this->validateIdentifier($alias);
        return $this;
    }

    // ─── Where ───
    public function where(string $column, mixed $operator = null, mixed $value = null): static
    {
        $column = $this->validateColumn($column);
        if (func_num_args() === 2) {
            [$value, $operator] = [$operator, '='];
        }
        if (is_array($value) && strtolower((string)$operator) === 'in') {
            return $this->whereIn($column, $value);
        }
        $this->wheres[] = ['raw' => false, 'bool' => 'AND', 'col' => $column, 'op' => $operator];
        $this->bindings[] = $value;
        return $this;
    }

    public function orWhere(string $column, mixed $operator = null, mixed $value = null): static
    {
        $column = $this->validateColumn($column);
        if (func_num_args() === 2) {
            [$value, $operator] = [$operator, '='];
        }
        $this->wheres[] = ['raw' => false, 'bool' => 'OR', 'col' => $column, 'op' => $operator];
        $this->bindings[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): static
    {
        $column = $this->validateColumn($column);
        if (empty($values)) {
            $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => '1 = 0'];
            return $this;
        }
        $ph = implode(',', array_fill(0, count($values), '?'));
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => "{$column} IN ({$ph})"];
        array_push($this->bindings, ...array_values($values));
        return $this;
    }

    public function whereNotIn(string $column, array $values): static
    {
        $column = $this->validateColumn($column);
        if (empty($values)) return $this;
        $ph = implode(',', array_fill(0, count($values), '?'));
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => "{$column} NOT IN ({$ph})"];
        array_push($this->bindings, ...array_values($values));
        return $this;
    }

    public function whereNull(string $column): static
    {
        $column = $this->validateColumn($column);
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => "{$column} IS NULL"];
        return $this;
    }

    public function whereNotNull(string $column): static
    {
        $column = $this->validateColumn($column);
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => "{$column} IS NOT NULL"];
        return $this;
    }

    public function whereBetween(string $column, mixed $min, mixed $max): static
    {
        $column = $this->validateColumn($column);
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => "{$column} BETWEEN ? AND ?"];
        $this->bindings[] = $min;
        $this->bindings[] = $max;
        return $this;
    }

    public function whereRaw(string $sql, array $bindings = []): static
    {
        $this->wheres[] = ['raw' => true, 'bool' => 'AND', 'sql' => $sql];
        array_push($this->bindings, ...$bindings);
        return $this;
    }

    // ─── Join ───
    public function join(string $table, string $first, string $op, string $second, string $type = 'INNER'): static
    {
        // Parse table with optional alias: "table", "table AS alias", "table alias"
        $table = $this->parseTableWithAlias($table);
        $first  = $this->validateColumn($first);
        $second = $this->validateColumn($second);
        $op     = $this->validateJoinOperator($op);
        $type   = $this->validateJoinType($type);
        $this->joins[] = $type . " JOIN {$table} ON {$first} {$op} {$second}";
        return $this;
    }
    public function leftJoin(string $t, string $a, string $op, string $b): static  { return $this->join($t, $a, $op, $b, 'LEFT'); }
    public function rightJoin(string $t, string $a, string $op, string $b): static { return $this->join($t, $a, $op, $b, 'RIGHT'); }

    /**
     * Parse table name with optional alias
     * Supports: "table", "table AS alias", "table alias"
     */
    protected function parseTableWithAlias(string $table): string
    {
        // Check for "AS alias" pattern
        if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_\.]*)\s+AS\s+([a-zA-Z_][a-zA-Z0-9_]*)$/i', $table, $m)) {
            $tableName = $this->validateTable($m[1]);
            $alias = $this->validateIdentifier($m[2]);
            return "{$tableName} AS {$alias}";
        }
        // Check for "table alias" pattern (without AS)
        if (preg_match('/^([a-zA-Z_][a-zA-Z0-9_\.]*)\s+([a-zA-Z_][a-zA-Z0-9_]*)$/', $table, $m)) {
            $tableName = $this->validateTable($m[1]);
            $alias = $this->validateIdentifier($m[2]);
            return "{$tableName} {$alias}";
        }
        // Simple table name
        return $this->validateTable($table);
    }

    // ─── Order / Group / Limit ───
    public function orderBy(string $column, string $dir = 'ASC'): static
    {
        $column = $this->validateColumn($column);
        $this->orders[] = $column . ' ' . (strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC');
        return $this;
    }

    public function groupBy(string ...$columns): static
    {
        $validated = array_map(fn($c) => $this->validateColumn($c), $columns);
        array_push($this->groups, ...$validated);
        return $this;
    }

    public function having(string $sql, array $bindings = []): static
    {
        $this->having = ['sql' => $sql, 'bindings' => $bindings];
        return $this;
    }

    public function limit(int $n): static  { $this->limit = $n; return $this; }
    public function offset(int $n): static { $this->offset = $n; return $this; }
    public function take(int $n): static   { return $this->limit($n); }
    public function skip(int $n): static   { return $this->offset($n); }

    // ─── Read ───
    public function get(): array
    {
        [$sql, $bindings] = $this->compileSelect();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    public function first()
    {
        return $this->limit(1)->get()[0] ?? null;
    }

    public function find(int|string $id, string $column = 'id')
    {
        return $this->where($column, $id)->first();
    }

    public function value(string $column): mixed
    {
        return $this->select($column)->first()[$column] ?? null;
    }

    public function pluck(string $column, ?string $key = null): array
    {
        $rows = $this->select($key ? [$key, $column] : [$column])->get();
        if (!$key) return array_column($rows, $column);

        $out = [];
        foreach ($rows as $r) $out[$r[$key]] = $r[$column];
        return $out;
    }

    public function count(string $column = '*'): int
    {
        if ($column !== '*') {
            $column = $this->validateColumn($column);
        }
        $this->selectRaw("COUNT({$column}) as aggregate");
        $row = $this->first();
        return (int) ($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $page  = max(1, $page);
        $total = $this->count();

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

    // ─── Write ───
    public function insert(array $data): int
    {
        if (empty($data)) throw new RuntimeException('Insert data empty.');
        if (is_array(reset($data))) return $this->insertMany($data);

        $cols = array_map(fn($c) => $this->validateColumn($c), array_keys($data));
        $ph   = implode(', ', array_fill(0, count($cols), '?'));
        $sql  = sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->table, implode(', ', $cols), $ph);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function insertMany(array $rows): int
    {
        if (empty($rows)) return 0;

        $cols  = array_map(fn($c) => $this->validateColumn($c), array_keys($rows[0]));
        $tuple = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $sql   = sprintf(
            'INSERT INTO %s (%s) VALUES %s',
            $this->table,
            implode(', ', $cols),
            implode(', ', array_fill(0, count($rows), $tuple))
        );

        $bindings = [];
        foreach ($rows as $row) {
            foreach ($cols as $c) $bindings[] = $row[$c] ?? null;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->rowCount();
    }

    public function update(array $data): int
    {
        if (empty($data)) return 0;
        $cols = array_map(fn($c) => $this->validateColumn($c), array_keys($data));
        $set  = implode(', ', array_map(fn($c) => "$c = ?", $cols));
        $sql = "UPDATE {$this->table} SET $set" . $this->compileWheres();
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge(array_values($data), $this->bindings));
        return $stmt->rowCount();
    }

    public function delete(): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table}" . $this->compileWheres());
        $stmt->execute($this->bindings);
        return $stmt->rowCount();
    }

    public function increment(string $column, int $amount = 1): int
    {
        $column = $this->validateColumn($column);
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET {$column} = {$column} + ?" . $this->compileWheres());
        $stmt->execute(array_merge([$amount], $this->bindings));
        return $stmt->rowCount();
    }

    public function decrement(string $column, int $amount = 1): int
    {
        return $this->increment($column, -$amount);
    }

    // ─── Compile ───
    protected function compileSelect(): array
    {
        $table = $this->alias ? "{$this->table} AS {$this->alias}" : $this->table;
        $sql   = 'SELECT ' . implode(', ', $this->columns) . " FROM {$table}";

        if ($this->joins) $sql .= ' ' . implode(' ', $this->joins);

        $sql .= $this->compileWheres();

        if ($this->groups) $sql .= ' GROUP BY ' . implode(', ', $this->groups);
        if ($this->having) $sql .= ' HAVING ' . $this->having['sql'];
        if ($this->orders) $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        if ($this->limit !== null)  $sql .= ' LIMIT '  . $this->limit;
        if ($this->offset !== null) $sql .= ' OFFSET ' . $this->offset;

        $bindings = $this->bindings;
        if ($this->having) $bindings = array_merge($bindings, $this->having['bindings']);

        return [$sql, $bindings];
    }

    protected function compileWheres(): string
    {
        if (empty($this->wheres)) return '';

        $parts = [];
        foreach ($this->wheres as $i => $w) {
            $clause = $w['raw'] ? $w['sql'] : "{$w['col']} {$w['op']} ?";
            $parts[] = $i === 0 ? $clause : "{$w['bool']} $clause";
        }
        return ' WHERE ' . implode(' ', $parts);
    }

    public function toSql(): string { return $this->compileSelect()[0]; }
    public function getBindings(): array { return $this->bindings; }
}