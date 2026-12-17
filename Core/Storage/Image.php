<?php
declare(strict_types=1);

namespace Core\Storage;

use Core\Exceptions\StorageException;

class Image
{
    private \GdImage $gd;
    private string $mime;
    private string $originalPath;

    private int $quality = 85;

    private function __construct(\GdImage $gd, string $mime, string $path)
    {
        $this->gd = $gd;
        $this->mime = $mime;
        $this->originalPath = $path;
    }

    // ═══════════════════════════════════════════
    // Factory
    // ═══════════════════════════════════════════

    public static function open(string $path): self
    {
        if (!extension_loaded('gd')) {
            throw StorageException::gdMissing();
        }

        if (!is_file($path)) {
            throw StorageException::notFound($path);
        }

        $info = @getimagesize($path);
        if ($info === false) {
            throw StorageException::unsupportedImage($path);
        }

        $mime = $info['mime'];

        $gd = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/gif'  => @imagecreatefromgif($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/bmp'  => @imagecreatefrombmp($path),
            default      => throw StorageException::unsupportedImage($path),
        };

        if ($gd === false) {
            throw StorageException::unsupportedImage($path);
        }

        return new self($gd, $mime, $path);
    }

    // ═══════════════════════════════════════════
    // Operations
    // ═══════════════════════════════════════════

    /**
     * داخل یه جعبه‌ی w×h متناسب کن (بدون crop).
     */
    public function fit(int $width, int $height): static
    {
        [$w, $h] = $this->calculateFit($width, $height);

        $this->resizeTo($w, $h);

        return $this;
    }

    /**
     * جعبه‌ی w×h رو پر کن (با crop).
     */
    public function fill(int $width, int $height, string $anchor = 'center'): static
    {
        $srcW = imagesx($this->gd);
        $srcH = imagesy($this->gd);

        $srcRatio = $srcW / $srcH;
        $dstRatio = $width / $height;

        if ($srcRatio > $dstRatio) {
            // عکس پهن‌تره → ارتفاع رو پر کن، عرض رو crop کن
            $newH = $height;
            $newW = (int) round($height * $srcRatio);
        } else {
            $newW = $width;
            $newH = (int) round($width / $srcRatio);
        }

        $scaled = imagecreatetruecolor($newW, $newH);
        $this->preserveAlpha($scaled);

        imagecopyresampled($scaled, $this->gd, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

        // محاسبه offset crop
        [$offsetX, $offsetY] = $this->calculateAnchor($newW, $newH, $width, $height, $anchor);

        $final = imagecreatetruecolor($width, $height);
        $this->preserveAlpha($final);

        imagecopy($final, $scaled, 0, 0, $offsetX, $offsetY, $width, $height);


        $this->gd = $final;

        return $this;
    }

    /**
     * به اندازه دقیق resize کن (ممکنه له بشه).
     */
    public function resize(int $width, int $height): static
    {
        $this->resizeTo($width, $height);
        return $this;
    }

    public function scale(float $factor): static
    {
        $w = (int) round(imagesx($this->gd) * $factor);
        $h = (int) round(imagesy($this->gd) * $factor);
        $this->resizeTo($w, $h);
        return $this;
    }

    public function rotate(int $degrees): static
    {
        $rotated = imagerotate($this->gd, $degrees, 0);
        if ($rotated === false) return $this;

        $this->gd = $rotated;
        return $this;
    }

    public function quality(int $quality): static
    {
        $this->quality = max(1, min(100, $quality));
        return $this;
    }

    // ═══════════════════════════════════════════
    // Save
    // ═══════════════════════════════════════════

    public function save(string $path): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        return match ($this->mime) {
            'image/jpeg' => imagejpeg($this->gd, $path, $this->quality),
            'image/png'  => imagepng($this->gd, $path, (int) round((100 - $this->quality) / 10)),
            'image/gif'  => imagegif($this->gd, $path),
            'image/webp' => imagewebp($this->gd, $path, $this->quality),
            'image/bmp'  => imagebmp($this->gd, $path),
            default      => false,
        };
    }

    public function output(): void
    {
        header('Content-Type: ' . $this->mime);

        match ($this->mime) {
            'image/jpeg' => imagejpeg($this->gd, null, $this->quality),
            'image/png'  => imagepng($this->gd),
            'image/gif'  => imagegif($this->gd),
            'image/webp' => imagewebp($this->gd, null, $this->quality),
            default      => null,
        };
    }

    // ═══════════════════════════════════════════
    // Info
    // ═══════════════════════════════════════════

    public function width(): int  { return imagesx($this->gd); }
    public function height(): int { return imagesy($this->gd); }
    public function mimeType(): string { return $this->mime; }

    // ═══════════════════════════════════════════
    // Internals
    // ═══════════════════════════════════════════

    private function calculateFit(int $maxW, int $maxH): array
    {
        $srcW = imagesx($this->gd);
        $srcH = imagesy($this->gd);

        $ratio = min($maxW / $srcW, $maxH / $srcH);

        return [
            max(1, (int) round($srcW * $ratio)),
            max(1, (int) round($srcH * $ratio)),
        ];
    }

    private function resizeTo(int $width, int $height): void
    {
        $srcW = imagesx($this->gd);
        $srcH = imagesy($this->gd);

        $dst = imagecreatetruecolor($width, $height);
        $this->preserveAlpha($dst);

        imagecopyresampled(
            $dst, $this->gd,
            0, 0, 0, 0,
            $width, $height,
            $srcW, $srcH
        );

        $this->gd = $dst;
    }

    private function preserveAlpha(\GdImage $img): void
    {
        if ($this->mime === 'image/png' || $this->mime === 'image/webp' || $this->mime === 'image/gif') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
            imagefill($img, 0, 0, $transparent);
        }
    }

    private function calculateAnchor(int $srcW, int $srcH, int $dstW, int $dstH, string $anchor): array
    {
        $diffX = $srcW - $dstW;
        $diffY = $srcH - $dstH;

        return match ($anchor) {
            'top-left'     => [0, 0],
            'top'          => [(int) ($diffX / 2), 0],
            'top-right'    => [$diffX, 0],
            'left'         => [0, (int) ($diffY / 2)],
            'center'       => [(int) ($diffX / 2), (int) ($diffY / 2)],
            'right'        => [$diffX, (int) ($diffY / 2)],
            'bottom-left'  => [0, $diffY],
            'bottom'       => [(int) ($diffX / 2), $diffY],
            'bottom-right' => [$diffX, $diffY],
            default        => [(int) ($diffX / 2), (int) ($diffY / 2)],
        };
    }

    public function __destruct()
    {
        if (isset($this->gd) && $this->gd instanceof \GdImage) {
        }
    }
}