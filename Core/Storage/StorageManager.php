<?php
declare(strict_types=1);

namespace Core\Storage;

use Core\Exceptions\StorageException;
use Core\Storage\Drivers\DriverInterface;
use Core\Storage\Drivers\LocalDriver;
use Core\Validation\UploadedFile;

class StorageManager
{
    /** @var array<string, DriverInterface> */
    private array $disks = [];

    private string $default;

    public function __construct(private array $config)
    {
        $this->default = $config['default'] ?? 'public';
    }

    public function disk(?string $name = null): DriverInterface
    {
        $name ??= $this->default;

        if (isset($this->disks[$name])) {
            return $this->disks[$name];
        }

        $diskConfig = $this->config['disks'][$name] ?? null;
        if (!$diskConfig) {
            throw StorageException::diskNotConfigured($name);
        }

        return $this->disks[$name] = $this->createDriver($name, $diskConfig);
    }

    // ═══════════════════════════════════════════
    // Shortcuts روی default disk
    // ═══════════════════════════════════════════

    public function store(UploadedFile $file, string $dir = '', ?string $name = null): StorageResult
    {
        return $this->disk()->store($file, $dir, $name);
    }

    public function put(string $path, string $content): bool
    {
        return $this->disk()->put($path, $content);
    }

    public function get(string $path): ?string
    {
        return $this->disk()->get($path);
    }

    public function exists(string $path): bool
    {
        return $this->disk()->exists($path);
    }

    public function delete(string $path): bool
    {
        return $this->disk()->delete($path);
    }

    public function url(string $path): ?string
    {
        return $this->disk()->url($path);
    }

    public function path(string $path): string
    {
        return $this->disk()->absolutePath($path);
    }

    public function size(string $path): int
    {
        return $this->disk()->size($path);
    }

    public function mimeType(string $path): ?string
    {
        return $this->disk()->mimeType($path);
    }

    public function files(string $dir = ''): array
    {
        return $this->disk()->files($dir);
    }

    public function makeDirectory(string $dir): bool
    {
        return $this->disk()->makeDirectory($dir);
    }

    public function deleteDirectory(string $dir): bool
    {
        return $this->disk()->deleteDirectory($dir);
    }

    // ═══════════════════════════════════════════
    // Image
    // ═══════════════════════════════════════════

    /**
     * باز کردن یه تصویر برای manipulation.
     * مسیر نسبی از disk فعلی.
     */
    public function image(string $path): Image
    {
        return Image::open($this->disk()->absolutePath($path));
    }

    /**
     * ذخیره‌ی تصویر با variants.
     *
     * @param array<string, array{0:int,1:int,2?:string}> $variants  ['thumb' => [200, 200, 'fill']]
     */
    public function storeImage(
        UploadedFile $file,
        string $dir = '',
        array $variants = []
    ): StorageResult {
        // ذخیره‌ی اصلی
        $result = $this->disk()->store($file, $dir);

        if (empty($variants)) {
            return $result;
        }

        // ساخت variants
        $sourcePath = $this->disk()->absolutePath($result->path);
        $extension  = pathinfo($result->path, PATHINFO_EXTENSION);
        $baseName   = pathinfo($result->path, PATHINFO_FILENAME);
        $variantDir = dirname($result->path);
        if ($variantDir === '.') $variantDir = '';

        $variantResults = [];

        foreach ($variants as $name => $params) {
            $w = $params[0];
            $h = $params[1];
            $mode = $params[2] ?? 'fit';

            $variantPath = ($variantDir ? $variantDir . '/' : '') . $baseName . '_' . $name . '.' . $extension;

            $image = Image::open($sourcePath);

            match ($mode) {
                'fill'   => $image->fill($w, $h),
                'resize' => $image->resize($w, $h),
                'scale'  => $image->scale((float) $w),
                default  => $image->fit($w, $h),
            };

            $image->save($this->disk()->absolutePath($variantPath));

            $variantResults[$name] = [
                'path' => $variantPath,
                'url'  => $this->disk()->url($variantPath),
                'size' => $this->disk()->size($variantPath),
            ];
        }

        return new StorageResult(
            disk:         $result->disk,
            path:         $result->path,
            url:          $result->url,
            size:         $result->size,
            mime:         $result->mime,
            originalName: $result->originalName,
            variants:     $variantResults
        );
    }

    // ═══════════════════════════════════════════
    // Driver Factory
    // ═══════════════════════════════════════════

    protected function createDriver(string $name, array $config): DriverInterface
    {
        $driver = $config['driver'] ?? 'local';

        return match ($driver) {
            'local' => new LocalDriver(
                name:      $name,
                root:      $config['root'],
                public:    $config['public'] ?? false,
                urlPrefix: $config['url'] ?? '/uploads',
                sharding:  $config['sharding'] ?? 2,
            ),
            default => throw new StorageException("Storage driver [{$driver}] not supported."),
        };
    }
}