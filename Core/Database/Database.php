<?php
declare(strict_types=1);

namespace Core\Database;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?Database $instance = null;

    /** @var array<string, PDO> */
    private array $connections = [];

    /** @var array<string, array> */
    private array $configs = [];

    private string $default = 'default';

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): static
    {
        return self::$instance ??= new static();
    }

    public function configure(array $configs, string $default = 'default'): static
    {
        $this->configs = $configs;
        $this->default = $default;
        return $this;
    }

    public function addConnection(string $name, array $config): void
    {
        $this->configs[$name] = $config;
    }

    public function setDefault(string $name): void
    {
        $this->default = $name;
    }

    public function connection(?string $name = null): PDO
    {
        $name ??= $this->default;

        if (isset($this->connections[$name])) {
            return $this->connections[$name];
        }

        if (!isset($this->configs[$name])) {
            throw new RuntimeException("Connection [$name] not configured.");
        }

        return $this->connections[$name] = $this->createConnection($this->configs[$name]);
    }

    public function purge(?string $name = null): void
    {
        if ($name === null) {
            $this->connections = [];
        } else {
            unset($this->connections[$name]);
        }
    }
    protected function createConnection(array $c): PDO
    {
        $driver   = $c['driver']   ?? 'mysql';
        $host     = $c['host']     ?? '127.0.0.1';
        $port     = $c['port']     ?? 3306;
        $database = $c['database'] ?? '';
        $username = $c['username'] ?? 'root';
        $password = $c['password'] ?? '';
        $charset  = $c['charset']  ?? 'utf8mb4';

        $dsn = match ($driver) {
            'mysql'  => "mysql:host={$host};port={$port};dbname={$database};charset={$charset}",
            'pgsql'  => "pgsql:host={$host};port={$port};dbname={$database}",
            'sqlite' => "sqlite:{$database}",
            default  => throw new RuntimeException("Unsupported driver: {$driver}"),
        };

        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException("DB connection failed: " . $e->getMessage(), 0, $e);
        }
    }

    // ─── Shortcuts ───
    public function table(string $table, ?string $connection = null): QueryBuilder
    {
        return new QueryBuilder($this->connection($connection), $table);
    }

    public function schema(?string $connection = null): Schema
    {
        return new Schema($this->connection($connection));
    }

    public function transaction(callable $callback, ?string $connection = null): mixed
    {
        $pdo = $this->connection($connection);
        $pdo->beginTransaction();
        try {
            $result = $callback($this);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function raw(string $sql, array $bindings = [], ?string $connection = null): array
    {
        $stmt = $this->connection($connection)->prepare($sql);
        $stmt->execute($bindings);
        return $stmt->fetchAll();
    }

    public function statement(string $sql, array $bindings = [], ?string $connection = null): bool
    {
        $stmt = $this->connection($connection)->prepare($sql);
        return $stmt->execute($bindings);
    }
}