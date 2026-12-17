<?php
declare(strict_types=1);

namespace Core\View;

use Core\Support\Jalali;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class PersianExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('fa_num',      [Jalali::class, 'toPersianDigits']),
            new TwigFilter('en_num',      [Jalali::class, 'toEnglishDigits']),
            new TwigFilter('jalali',      [$this, 'jalali']),
            new TwigFilter('jalali_full', [$this, 'jalaliFull']),
            new TwigFilter('jalali_diff', [Jalali::class, 'humanDiff']),
            new TwigFilter('fa_price',    [$this, 'persianPrice']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('jalali',     [$this, 'jalali']),
            new TwigFunction('now_jalali', [$this, 'nowJalali']),
        ];
    }

    public function jalali(mixed $time, string $format = 'Y/m/d'): string
    {
        if ($time === null || $time === '' || $time === 0) return '';
        return Jalali::format($format, $time);
    }

    public function jalaliFull(mixed $time): string
    {
        return $this->jalali($time, 'j F Y');
    }

    public function nowJalali(string $format = 'Y/m/d'): string
    {
        return Jalali::format($format, time());
    }

    public function persianPrice(mixed $value, string $unit = 'تومان'): string
    {
        $formatted = number_format((float) $value, 0, '.', ',');
        $persian   = Jalali::toPersianDigits($formatted);

        return $unit !== '' ? "{$persian} {$unit}" : $persian;
    }
}