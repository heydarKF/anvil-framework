<?php
declare(strict_types=1);

namespace Core\Storage;

class StorageResult
{
    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly ?string $url,
        public readonly int $size,
        public readonly string $mime,
        public readonly string $originalName = '',
        public readonly array $variants = []   // ['thumb' => ['path' => ..., 'url' => ...]]
    ) {}

    public function toArray(): array
    {
        return [
            'disk'          => $this->disk,
            'path'          => $this->path,
            'url'           => $this->url,
            'size'          => $this->size,
            'mime'          => $this->mime,
            'original_name' => $this->originalName,
            'variants'      => $this->variants,
        ];
    }

    public function variant(string $name): ?array
    {
        return $this->variants[$name] ?? null;
    }
}