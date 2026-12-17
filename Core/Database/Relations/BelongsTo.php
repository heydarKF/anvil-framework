<?php
declare(strict_types=1);

namespace Core\Database\Relations;

use Core\Database\Model;

class BelongsTo extends Relation
{
    public function getResults(): ?Model
    {
        $value = $this->parent->getAttribute($this->foreignKey);
        if ($value === null) return null;

        return $this->relatedClass::where($this->localKey, $value)->first();
    }

    public function eagerLoad(array $models, string $relationName): void
    {
        $ids = array_values(array_unique(array_filter(array_map(
            fn(Model $m) => $m->getAttribute($this->foreignKey), $models
        ))));

        if (empty($ids)) {
            foreach ($models as $m) $m->setRelation($relationName, null);
            return;
        }

        $results = $this->relatedClass::whereIn($this->localKey, $ids)->get();

        $dictionary = [];
        foreach ($results as $r) {
            $dictionary[$r->getAttribute($this->localKey)] = $r;
        }

        foreach ($models as $model) {
            $key = $model->getAttribute($this->foreignKey);
            $model->setRelation($relationName, $dictionary[$key] ?? null);
        }
    }
}