<?php
declare(strict_types=1);

namespace Core\Database\Relations;

use Core\Database\Model;

class HasOne extends Relation
{
    public function getResults(): ?Model
    {
        $value = $this->parent->getAttribute($this->localKey);
        if ($value === null) return null;

        return $this->relatedClass::where($this->foreignKey, $value)->first();
    }

    public function eagerLoad(array $models, string $relationName): void
    {
        $ids = $this->collectKeys($models, $this->localKey);

        if (empty($ids)) {
            foreach ($models as $m) $m->setRelation($relationName, null);
            return;
        }

        $results = $this->relatedClass::whereIn($this->foreignKey, $ids)->get();

        $dictionary = [];
        foreach ($results as $r) {
            $key = $r->getAttribute($this->foreignKey);
            $dictionary[$key] ??= $r;   // فقط اولین
        }

        foreach ($models as $model) {
            $key = $model->getAttribute($this->localKey);
            $model->setRelation($relationName, $dictionary[$key] ?? null);
        }
    }

    protected function collectKeys(array $models, string $key): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn(Model $m) => $m->getAttribute($key), $models
        ))));
    }
}