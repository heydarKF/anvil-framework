<?php
declare(strict_types=1);

namespace Core\Support;

class Jalali
{
    private static array $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    private static array $wdays = ['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنج‌شنبه','جمعه','شنبه'];

    // Farvardin 1, Jalali year 1 = 21 March 622 AD (Gregorian) = JDN 1948320
    private const JDN_FARVARDIN_1_YEAR_1 = 1948320;

    // Jalali leap-year positions within each 33-year cycle (arithmetic Persian calendar).
    // 8 leap years per 33-year cycle; 2820-year great cycle holds 684 leap years.
    private static array $leapPositions = [1, 5, 9, 13, 17, 22, 26, 30];

    public static function toPersianDigits(string $s): string
    {
        $map = ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹'];
        return strtr($s, $map);
    }

    public static function toEnglishDigits(string $s): string
    {
        $map = ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'];
        return strtr($s, $map);
    }

    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        return self::jdnToJalali(self::gregorianToJdn($gy, $gm, $gd));
    }

    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        return self::jdnToGregorian(self::jalaliToJdn($jy, $jm, $jd));
    }

    /**
     * Convert a Gregorian date to a Julian Day Number (JDN).
     */
    private static function gregorianToJdn(int $gy, int $gm, int $gd): int
    {
        $a = (int) ((14 - $gm) / 12);
        $y = $gy + 4800 - $a;
        $m = $gm + 12 * $a - 3;
        return $gd + (int) ((153 * $m + 2) / 5) + 365 * $y + (int) ($y / 4) - (int) ($y / 100) + (int) ($y / 400) - 32045;
    }

    /**
     * Convert a Julian Day Number (JDN) to a Gregorian date.
     */
    private static function jdnToGregorian(int $jdn): array
    {
        $j = $jdn + 32044;
        $g = (int) ($j / 146097);
        $dg = $j % 146097;
        $c = (int) (((int) ($dg / 36524) + 1) * 3 / 4);
        $dc = $dg - $c * 36524;
        $b = (int) ($dc / 1461);
        $db = $dc % 1461;
        $a = (int) (((int) ($db / 365) + 1) * 3 / 4);
        $da = $db - $a * 365;
        $y = $g * 400 + $c * 100 + $b * 4 + $a;
        $m = (int) (($da * 5 + 308) / 153) - 2;
        $d = $da - (int) ((($m + 4) * 153) / 5) + 122;
        $gy = $y - 4800 + (int) (($m + 2) / 12);
        $gm = (($m + 2) % 12) + 1;
        $gd = $d + 1;
        return [(int) $gy, (int) $gm, (int) $gd];
    }

    /**
     * Convert a Jalali date to a Julian Day Number (JDN).
     */
    private static function jalaliToJdn(int $jy, int $jm, int $jd): int
    {
        $days = self::daysBeforeJalaliYear($jy);
        if ($jm < 7) {
            $days += ($jm - 1) * 31;
        } else {
            $days += 186 + ($jm - 7) * 30;
        }
        $days += $jd - 1;
        return self::JDN_FARVARDIN_1_YEAR_1 + $days;
    }

    /**
     * Convert a Julian Day Number (JDN) to a Jalali date.
     */
    private static function jdnToJalali(int $jdn): array
    {
        $days = $jdn - self::JDN_FARVARDIN_1_YEAR_1; // 0-based days since Farvardin 1 year 1

        // Locate the Jalali year containing $days.
        $jy = (int) ($days / 365.2422) + 1;
        if ($jy < 1) {
            $jy = 1;
        }
        while ($jy > 1 && self::daysBeforeJalaliYear($jy) > $days) {
            $jy--;
        }
        while (self::daysBeforeJalaliYear($jy + 1) <= $days) {
            $jy++;
        }
        $days -= self::daysBeforeJalaliYear($jy); // now 0-based day-of-year

        if ($days < 186) {
            $jm = (int) ($days / 31) + 1;
            $jd = ($days % 31) + 1;
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = (($days - 186) % 30) + 1;
        }
        return [(int) $jy, (int) $jm, (int) $jd];
    }

    /**
     * Days from Farvardin 1 year 1 to the start of Jalali year $jy (exclusive).
     */
    private static function daysBeforeJalaliYear(int $jy): int
    {
        $n = $jy - 1; // number of complete years before $jy
        $full = (int) ($n / 33);
        $rem = $n % 33;
        $count = $full * count(self::$leapPositions); // 8 leaps per 33-year cycle
        foreach (self::$leapPositions as $pos) {
            if ($pos <= $rem) {
                $count++;
            }
        }
        return $n * 365 + $count;
    }

    private static function jalaliLeap(int $jy): bool
    {
        return in_array($jy % 33, self::$leapPositions, true);
    }

    public static function format(string $format, mixed $time): string
    {
        if ($time === null || $time === '' || $time === 0 || $time === '0') return '';
        if (is_string($time) && !is_numeric($time)) $time = strtotime($time);
        if ($time instanceof \DateTimeInterface) $time = $time->getTimestamp();
        $ts = (int) $time;
        if ($ts <= 0) return '';
        $gy = (int) date('Y', $ts);
        $gm = (int) date('n', $ts);
        $gd = (int) date('j', $ts);
        [$jy, $jm, $jd] = self::toJalali($gy, $gm, $gd);
        $h = date('H', $ts); $i = date('i', $ts); $s = date('s', $ts);
        $out = '';
        $len = strlen($format);
        for ($k = 0; $k < $len; $k++) {
            $c = $format[$k];
            if ($c === '\\') { $out .= $format[++$k] ?? ''; continue; }
            switch ($c) {
                case 'Y': $out .= $jy; break;
                case 'y': $out .= substr((string)$jy, -2); break;
                case 'm': $out .= str_pad((string)$jm, 2, '0', STR_PAD_LEFT); break;
                case 'n': $out .= $jm; break;
                case 'd': $out .= str_pad((string)$jd, 2, '0', STR_PAD_LEFT); break;
                case 'j': $out .= $jd; break;
                case 'F': $out .= self::$months[$jm - 1]; break;
                case 'M': $out .= self::$months[$jm - 1]; break;
                case 'H': $out .= $h; break;
                case 'i': $out .= $i; break;
                case 's': $out .= $s; break;
                case 'A': $out .= ((int)$h < 12) ? 'قبل‌ازظهر' : 'بعدازظهر'; break;
                case 'a': $out .= ((int)$h < 12) ? 'am' : 'pm'; break;
                case 'l': $out .= self::$wdays[(int)date('w', $ts)]; break;
                case 'w': $out .= date('w', $ts); break;
                default: $out .= $c;
            }
        }
        return $out;
    }

    public static function humanDiff(int $past): string
    {
        $diff = time() - $past;
        if ($diff < 0) return 'در آینده';
        if ($diff < 60) return 'همین الان';
        if ($diff < 3600) return self::toPersianDigits((string)floor($diff / 60)) . ' دقیقه پیش';
        if ($diff < 86400) return self::toPersianDigits((string)floor($diff / 3600)) . ' ساعت پیش';
        if ($diff < 2592000) return self::toPersianDigits((string)floor($diff / 86400)) . ' روز پیش';
        if ($diff < 31536000) return self::toPersianDigits((string)floor($diff / 2592000)) . ' ماه پیش';
        return self::toPersianDigits((string)floor($diff / 31536000)) . ' سال پیش';
    }

    public static function monthName(int $m): string
    {
        if ($m < 1 || $m > 12) return '';
        return self::$months[$m - 1];
    }
}
