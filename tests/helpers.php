<?php
$GLOBALS['__stats'] = ['pass' => 0, 'fail' => 0];

function test(string $name, callable $fn): void {
    try {
        $fn();
        $GLOBALS['__stats']['pass']++;
        echo "✅ $name\n";
    } catch (\Throwable $e) {
        $GLOBALS['__stats']['fail']++;
        echo "❌ $name\n   → {$e->getMessage()}\n";
    }
}

function assertSame($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        throw new \Exception($msg ?: "Expected " . var_export($expected, true) . ", got " . var_export($actual, true));
    }
}

function assertNotSame($expected, $actual, string $msg = ''): void {
    if ($expected === $actual) {
        throw new \Exception($msg ?: "Expected values to differ, both are " . var_export($expected, true));
    }
}

function assertTrue($v, string $msg = ''): void {
    if ($v !== true) throw new \Exception($msg ?: "Expected true");
}

function assertFalse($v, string $msg = ''): void {
    if ($v !== false) throw new \Exception($msg ?: "Expected false");
}

function assertNull($v, string $msg = ''): void {
    if ($v !== null) throw new \Exception($msg ?: "Expected null");
}

function assertCount(int $n, array $arr, string $msg = ''): void {
    if (count($arr) !== $n) throw new \Exception($msg ?: "Expected count $n, got " . count($arr));
}

function assertInstanceOf(string $class, $obj, string $msg = ''): void {
    if (!($obj instanceof $class)) throw new \Exception($msg ?: "Expected instance of $class");
}

function report(): void {
    $s = $GLOBALS['__stats'];
    echo "\n" . str_repeat('─', 50) . "\n";
    echo "✅ Passed: {$s['pass']}\n";
    echo "❌ Failed: {$s['fail']}\n";
    echo str_repeat('─', 50) . "\n";
    exit($s['fail'] > 0 ? 1 : 0);
}