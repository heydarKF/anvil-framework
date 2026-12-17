<?php
declare(strict_types=1);

namespace Core\Logging;

class LogLevel
{
    public const EMERGENCY = 'emergency';
    public const ALERT     = 'alert';
    public const CRITICAL  = 'critical';
    public const ERROR     = 'error';
    public const WARNING   = 'warning';
    public const NOTICE    = 'notice';
    public const INFO      = 'info';
    public const DEBUG     = 'debug';

    public const WEIGHTS = [
        self::EMERGENCY => 0,
        self::ALERT     => 1,
        self::CRITICAL  => 2,
        self::ERROR     => 3,
        self::WARNING   => 4,
        self::NOTICE    => 5,
        self::INFO      => 6,
        self::DEBUG     => 7,
    ];

    public static function weight(string $level): int
    {
        return self::WEIGHTS[strtolower($level)] ?? 7;
    }

    public static function isAtLeast(string $level, string $minLevel): bool
    {
        return self::weight($level) <= self::weight($minLevel);
    }
}