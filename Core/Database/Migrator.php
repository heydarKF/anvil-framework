<?php
declare(strict_types=1);

namespace Core\Database;

use RuntimeException;

class Migrator
{
    public function __construct(
        protected Database $db,
        protected string $path,
        protected string $table = 'migrations'
    ) {}

    public function run(): array
    {
        $this->ensureTable();
        $ran = $this->getRan();
        $executed = [];

        foreach ($this->getFiles() as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $ran, true)) continue;

            /** @var Migration $migration */
            $migration = require $file;
            if (!$migration instanceof Migration) {
                throw new RuntimeException("Migration {$file} must return a Migration instance.");
            }

            $migration->up($this->db->schema());
            $this->log($name);
            $executed[] = $name;
        }

        return $executed;
    }

    public function rollback(int $steps = 1): array
    {
        $this->ensureTable();
        $ran = array_reverse($this->getRan());
        $ran = array_slice($ran, 0, $steps);
        $rolledBack = [];

        foreach ($ran as $name) {
            $file = "{$this->path}/{$name}.php";
            if (!file_exists($file)) continue;

            $migration = require $file;
            $migration->down($this->db->schema());

            $this->db->table($this->table)->where('migration', $name)->delete();
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    public function reset(): array { return $this->rollback(PHP_INT_MAX); }

    protected function getFiles(): array
    {
        $files = glob($this->path . '/*.php') ?: [];
        sort($files);
        return $files;
    }

    protected function getRan(): array
    {
        return $this->db->table($this->table)->orderBy('id')->pluck('migration');
    }

    protected function log(string $name): void
    {
        $this->db->table($this->table)->insert([
            'migration' => $name,
            'batch'     => 1,
            'ran_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    protected function ensureTable(): void
    {
        $schema = $this->db->schema();
        if ($schema->hasTable($this->table)) return;

        $schema->create($this->table, function (Blueprint $t) {
            $t->id();
            $t->string('migration');
            $t->integer('batch')->default(1);
            $t->timestamp('ran_at')->nullable();
        });
    }
}