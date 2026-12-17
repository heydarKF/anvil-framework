<?php
declare(strict_types=1);

namespace Core\Database\Relations;

use Core\Database\Model;

class BelongsToMany extends Relation
{
    protected string $pivotTable;
    protected string $foreignPivotKey;   // سمت این مدل (مثلاً user_id)
    protected string $relatedPivotKey;   // سمت مدل مقابل (مثلاً role_id)

    public function __construct(
        Model  $parent,
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        string $localKey
    ) {
        parent::__construct($parent, $related, $foreignPivotKey, $localKey);
        $this->pivotTable      = $pivotTable;
        $this->foreignPivotKey = $foreignPivotKey;
        $this->relatedPivotKey = $relatedPivotKey;
    }

    public function getResults(): array
    {
        $value = $this->parent->getAttribute($this->localKey);
        if ($value === null) return [];

        return $this->baseQuery()
            ->where("{$this->pivotTable}.{$this->foreignPivotKey}", $value)
            ->get();
    }

    public function eagerLoad(array $models, string $relationName): void
    {
        $ids = array_values(array_unique(array_filter(array_map(
            fn(Model $m) => $m->getAttribute($this->localKey), $models
        ))));

        if (empty($ids)) {
            foreach ($models as $m) $m->setRelation($relationName, []);
            return;
        }

        $relatedTable = $this->relatedClass::getTable();

        $rows = $this->baseQuery()
            ->select([
                "{$relatedTable}.*",
                "{$this->pivotTable}.{$this->foreignPivotKey} AS _pivot_parent_id",
            ])
            ->whereIn("{$this->pivotTable}.{$this->foreignPivotKey}", $ids)
            ->get();

        $grouped = [];
        foreach ($rows as $r) {
            $parentId = $r->getAttribute('_pivot_parent_id');
            $grouped[$parentId][] = $r;
        }

        foreach ($models as $model) {
            $key = $model->getAttribute($this->localKey);
            $model->setRelation($relationName, $grouped[$key] ?? []);
        }
    }

    /** SELECT {related}.* FROM {related} INNER JOIN {pivot} ON ... */
    protected function baseQuery()
    {
        $relatedTable = $this->relatedClass::getTable();
        $relatedKey   = $this->relatedClass::getPrimaryKey();

        return $this->relatedClass::query()
            ->select("{$relatedTable}.*")
            ->join(
                $this->pivotTable,
                "{$this->pivotTable}.{$this->relatedPivotKey}",
                '=',
                "{$relatedTable}.{$relatedKey}"
            );
    }
}