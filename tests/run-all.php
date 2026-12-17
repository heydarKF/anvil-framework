<?php
declare(strict_types=1);

/**
 * Anvil Test Runner
 * اجرای کامل همه تست‌ها با گزارش
 */

$base = __DIR__;
$startTime = microtime(true);

// ─── رنگ‌ها ───
$c = [
    'reset'   => "\033[0m",
    'bold'    => "\033[1m",
    'dim'     => "\033[2m",
    'red'     => "\033[31m",
    'green'   => "\033[32m",
    'yellow'  => "\033[33m",
    'blue'    => "\033[34m",
    'magenta' => "\033[35m",
    'cyan'    => "\033[36m",
    'white'   => "\033[37m",
    'bgRed'   => "\033[41m",
    'bgGreen' => "\033[42m",
];

function line(string $char = '─', int $len = 70): void {
    echo str_repeat($char, $len) . "\n";
}

function sectionHeader(string $text): void {
    global $c;
    echo "\n";
    line('═');
    echo "{$c['bold']}{$c['cyan']}  {$text}{$c['reset']}\n";
    line('═');
}

// ─── بنر ───
echo "\n";
line('═');
echo "{$c['bold']}{$c['magenta']}     Anvil — Full Test Suite{$c['reset']}\n";
echo "{$c['dim']}     PHP " . PHP_VERSION . " | " . date('Y-m-d H:i:s') . "{$c['reset']}\n";
line('═');

// ─── مرحله ۱: Schema ───
sectionHeader('مرحله ۱: آماده‌سازی دیتابیس');

$schemaOutput = [];
$schemaCode = 0;
exec('php ' . escapeshellarg($base . '/schema.php') . ' 2>&1', $schemaOutput, $schemaCode);

if ($schemaCode === 0) {
    echo "{$c['green']}  ✓ schema.php با موفقیت اجرا شد{$c['reset']}\n";
} else {
    echo "{$c['red']}  ✗ schema.php با خطا مواجه شد{$c['reset']}\n";
    echo implode("\n", $schemaOutput) . "\n";
    exit(1);
}

// ─── مرحله ۲: تست‌ها ───
sectionHeader('مرحله ۲: اجرای تست‌ها');

$testFiles = glob($base . '/[0-9][0-9]-*.php');
sort($testFiles);

$results = [];
$totalPassed = 0;
$totalFailed = 0;
$totalDuration = 0;

foreach ($testFiles as $file) {
    $name = basename($file, '.php');

    $output = [];
    $code = 0;
    $start = microtime(true);
    exec('php ' . escapeshellarg($file) . ' 2>&1', $output, $code);
    $duration = microtime(true) - $start;

    $text = implode("\n", $output);

    // پارس نتایج
    preg_match('/Passed:\s*(\d+)/u', $text, $passMatch);
    preg_match('/Failed:\s*(\d+)/u', $text, $failMatch);

    $passed = (int) ($passMatch[1] ?? 0);
    $failed = (int) ($failMatch[1] ?? 0);

    $totalPassed += $passed;
    $totalFailed += $failed;
    $totalDuration += $duration;

    $results[] = [
        'name'     => $name,
        'passed'   => $passed,
        'failed'   => $failed,
        'duration' => $duration,
        'output'   => $text,
        'code'     => $code,
    ];

    $icon = ($failed === 0 && $code === 0) ? "{$c['green']}✓{$c['reset']}" : "{$c['red']}✗{$c['reset']}";
    $status = ($failed === 0 && $code === 0)
        ? "{$c['green']}{$passed} پاس{$c['reset']}"
        : "{$c['red']}{$passed} پاس، {$failed} خطا{$c['reset']}";

    printf("  %s  %-25s %-25s %s%.2fs%s\n",
        $icon,
        $name,
        $status,
        $c['dim'],
        $duration,
        $c['reset']
    );

    // اگه خطایی بود، جزئیات رو نشون بده
    if ($failed > 0 || $code !== 0) {
        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            if (str_starts_with($line, '❌') || str_contains($line, '→')) {
                echo "      {$c['red']}{$line}{$c['reset']}\n";
            }
        }
    }
}

// ─── مرحله ۳: گزارش نهایی ───
sectionHeader('گزارش نهایی');

$totalTests = $totalPassed + $totalFailed;
$successRate = $totalTests > 0 ? ($totalPassed / $totalTests) * 100 : 0;

echo "  {$c['bold']}کل تست‌ها:{$c['reset']}      {$totalTests}\n";
echo "  {$c['bold']}موفق:{$c['reset']}           {$c['green']}{$totalPassed}{$c['reset']}\n";

if ($totalFailed > 0) {
    echo "  {$c['bold']}ناموفق:{$c['reset']}         {$c['red']}{$totalFailed}{$c['reset']}\n";
}

echo "  {$c['bold']}نرخ موفقیت:{$c['reset']}     ";

if ($successRate === 100.0) {
    echo "{$c['green']}{$c['bold']}{$successRate}%{$c['reset']}\n";
} elseif ($successRate >= 90) {
    echo "{$c['yellow']}{$successRate}%{$c['reset']}\n";
} else {
    echo "{$c['red']}{$successRate}%{$c['reset']}\n";
}

echo "  {$c['bold']}زمان کل:{$c['reset']}       " . number_format($totalDuration, 2) . " ثانیه\n";

// ─── نتیجه نهایی ───
echo "\n";
if ($totalFailed === 0 && $totalTests > 0) {
    line('═');
    echo "{$c['bgGreen']}{$c['bold']}                                                                      {$c['reset']}\n";
    echo "{$c['bgGreen']}{$c['bold']}              ✓  همه‌ی تست‌ها با موفقیت پاس شدند  ✓                {$c['reset']}\n";
    echo "{$c['bgGreen']}{$c['bold']}                                                                      {$c['reset']}\n";
    line('═');
    exit(0);
} else {
    line('═');
    echo "{$c['bgRed']}{$c['bold']}                                                                      {$c['reset']}\n";
    echo "{$c['bgRed']}{$c['bold']}              ✗  {$totalFailed} تست با خطا مواجه شد  ✗                    {$c['reset']}\n";
    echo "{$c['bgRed']}{$c['bold']}                                                                      {$c['reset']}\n";
    line('═');
    exit(1);
}