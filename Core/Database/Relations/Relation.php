<?php
declare(strict_types=1);

namespace Core\Database\Relations;

use Core\Database\Model;

abstract class Relation
{
    protected Model  $parent;
    protected string $relatedClass;
    protected string $foreignKey;
    protected string $localKey;

    public function __construct(
        Model  $parent,
        string $related,
        string $foreignKey,
        string $localKey
    ) {
        $this->parent       = $parent;
        $this->relatedClass = $related;
        $this->foreignKey   = $foreignKey;
        $this->localKey     = $localKey;
    }

    /** Lazy load — یک والد */
    abstract public function getResults(): mixed;

    /** Eager load — چند والد */
    abstract public function eagerLoad(array $models, string $relationName): void;

    public function getRelatedClass(): string { return $this->relatedClass; }
}