<?php
declare(strict_types=1);

namespace Core\Database\Relations;

use Core\Database\Model;

class HasMany extends Relation
{
    public function getResults(): array
    {
        $value = $this->parent->getAttribute($this->localKey);
        if ($value === null) return [];

        return $this->relatedClass::where($this->foreignKey, $value)->get();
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

        $results = $this->relatedClass::whereIn($this->foreignKey, $ids)->get();

        $grouped = [];
        foreach ($results as $r) {
            $grouped[$r->getAttribute($this->foreignKey)][] = $r;
        }

        foreach ($models as $model) {
            $key = $model->getAttribute($this->localKey);
            $model->setRelation($relationName, $grouped[$key] ?? []);
        }
    }
}