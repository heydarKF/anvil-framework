<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Support\Jalali;
use Core\View\View;

echo "\n📦 فاز ۱۸: View + Jalali\n";

// ═══════════════════════════════════════════
// Jalali — ارقام
// ═══════════════════════════════════════════

test('Jalali: toPersianDigits اعداد را فارسی می‌کند', function () {
    assertSame('۱۲۳', Jalali::toPersianDigits('123'));
    assertSame('۰',   Jalali::toPersianDigits('0'));
    assertSame('۹۸۷۶۵۴۳۲۱۰', Jalali::toPersianDigits('9876543210'));
});

test('Jalali: toEnglishDigits اعداد را انگلیسی می‌کند', function () {
    assertSame('123', Jalali::toEnglishDigits('۱۲۳'));
    assertSame('0',   Jalali::toEnglishDigits('۰'));
});

test('Jalali: round-trip ارقام', function () {
    $original = '0123456789';
    assertSame($original, Jalali::toEnglishDigits(Jalali::toPersianDigits($original)));
});

// ═══════════════════════════════════════════
// Jalali — تبدیل تاریخ
// ═══════════════════════════════════════════

test('Jalali: toJalali — 2024-03-20 → 1403/01/01', function () {
    [$jy, $jm, $jd] = Jalali::toJalali(2024, 3, 20);
    assertSame(1403, $jy);
    assertSame(1, $jm);
    assertSame(1, $jd);
});

test('Jalali: toGregorian — 1403/01/01 → 2024-03-20', function () {
    [$gy, $gm, $gd] = Jalali::toGregorian(1403, 1, 1);
    assertSame(2024, $gy);
    assertSame(3, $gm);
    assertSame(20, $gd);
});

test('Jalali: toJalali — 2026-01-01', function () {
    [$jy, $jm, $jd] = Jalali::toJalali(2026, 1, 1);
    assertSame(1404, $jy);
    assertSame(10, $jm);
    assertSame(11, $jd);
});

test('Jalali: toJalali — 2024-12-31', function () {
    [$jy, $jm, $jd] = Jalali::toJalali(2024, 12, 31);
    assertSame(1403, $jy);
    assertSame(10, $jm);
    assertSame(11, $jd);
});

test('Jalali: round-trip کامل', function () {
    $original = [2026, 9, 15];
    [$jy, $jm, $jd] = Jalali::toJalali(...$original);
    [$gy, $gm, $gd] = Jalali::toGregorian($jy, $jm, $jd);
    assertSame($original, [$gy, $gm, $gd]);
});

// ═══════════════════════════════════════════
// Jalali — format
// ═══════════════════════════════════════════

test('Jalali: format Y/m/d', function () {
    $ts = strtotime('2024-03-20 12:00:00');
    assertSame('1403/01/01', Jalali::format('Y/m/d', $ts));
});

test('Jalali: format j F Y', function () {
    $ts = strtotime('2024-03-20 12:00:00');
    assertSame('1 فروردین 1403', Jalali::format('j F Y', $ts));
});

test('Jalali: format با \ escape', function () {
    $ts = strtotime('2024-03-20 12:00:00');
    assertSame('تاریخ 1403/01/01', Jalali::format('تاریخ Y/m/d', $ts));
    assertSame('Y=1403', Jalali::format('\Y=Y', $ts));
});

test('Jalali: format با ساعت', function () {
    $ts = strtotime('2024-03-20 14:30:45');
    assertSame('1403/01/01 14:30:45', Jalali::format('Y/m/d H:i:s', $ts));
});

test('Jalali: format با قبل/بعد از ظهر', function () {
    $morning   = strtotime('2024-03-20 09:00:00');
    $afternoon = strtotime('2024-03-20 15:00:00');
    assertSame('قبل‌ازظهر', Jalali::format('A', $morning));
    assertSame('بعدازظهر',  Jalali::format('A', $afternoon));
});

test('Jalali: format با DateTime', function () {
    $dt = new \DateTime('2024-03-20 12:00:00');
    assertSame('1403/01/01', Jalali::format('Y/m/d', $dt));
});

test('Jalali: format با string', function () {
    assertSame('1403/01/01', Jalali::format('Y/m/d', '2024-03-20 12:00:00'));
});

test('Jalali: format با null → خالی', function () {
    assertSame('', Jalali::format('Y/m/d', null));
});

test('Jalali: format با صفر → خالی', function () {
    assertSame('', Jalali::format('Y/m/d', 0));
});

// ═══════════════════════════════════════════
// Jalali — humanDiff
// ═══════════════════════════════════════════

test('Jalali: humanDiff — همین الان', function () {
    assertSame('همین الان', Jalali::humanDiff(time() - 10));
});

test('Jalali: humanDiff — دقیقه پیش', function () {
    assertSame('۵ دقیقه پیش', Jalali::humanDiff(time() - 300));
});

test('Jalali: humanDiff — ساعت پیش', function () {
    assertSame('۲ ساعت پیش', Jalali::humanDiff(time() - 7200));
});

test('Jalali: humanDiff — روز پیش', function () {
    assertSame('۳ روز پیش', Jalali::humanDiff(time() - 86400 * 3));
});

test('Jalali: humanDiff — ماه پیش', function () {
    assertSame('۲ ماه پیش', Jalali::humanDiff(time() - 2592000 * 2));
});

test('Jalali: humanDiff — سال پیش', function () {
    assertSame('۱ سال پیش', Jalali::humanDiff(time() - 31536000));
});

test('Jalali: humanDiff — در آینده', function () {
    assertSame('در آینده', Jalali::humanDiff(time() + 3600));
});

// ═══════════════════════════════════════════
// Jalali — helpers
// ═══════════════════════════════════════════

test('Jalali: monthName', function () {
    assertSame('فروردین', Jalali::monthName(1));
    assertSame('اسفند',   Jalali::monthName(12));
    assertSame('',        Jalali::monthName(13));
});

// ═══════════════════════════════════════════
// View — render پایه
// ═══════════════════════════════════════════

function makeView(array $templates = []): array
{
    $tmp = sys_get_temp_dir() . '/omni_view_' . uniqid();
    @mkdir($tmp, 0777, true);

    foreach ($templates as $name => $content) {
        file_put_contents($tmp . '/' . $name, $content);
    }

    $view = new View([
        'paths' => [$tmp],
        'cache' => false,
        'debug' => true,
    ]);

    return [$view, $tmp];
}

function cleanupView(string $dir, array $files): void
{
    foreach ($files as $file) {
        @unlink($dir . '/' . $file);
    }
    @rmdir($dir);
}

test('View: render template ساده', function () {
    [$view, $dir] = makeView([
        'hello.twig' => 'سلام {{ name }}!',
    ]);

    assertSame('سلام حیدر!', $view->render('hello.twig', ['name' => 'حیدر']));

    cleanupView($dir, ['hello.twig']);
});

test('View: render بدون داده', function () {
    [$view, $dir] = makeView([
        'static.twig' => 'محتوای ثابت',
    ]);

    assertSame('محتوای ثابت', $view->render('static.twig'));

    cleanupView($dir, ['static.twig']);
});

// ═══════════════════════════════════════════
// View — XSS Protection
// ═══════════════════════════════════════════

test('View: autoescape XSS را خنثی می‌کند', function () {
    [$view, $dir] = makeView([
        'xss.twig' => '{{ user_input }}',
    ]);

    $result = $view->render('xss.twig', [
        'user_input' => '<script>alert(1)</script>',
    ]);

    assertFalse(strpos($result, '<script>') !== false, 'script tag باید escape شود');
    assertTrue(strpos($result, '&lt;script&gt;') !== false);

    cleanupView($dir, ['xss.twig']);
});

test('View: raw escape را دور می‌زند', function () {
    [$view, $dir] = makeView([
        'raw.twig' => '{{ html|raw }}',
    ]);

    $result = $view->render('raw.twig', ['html' => '<b>bold</b>']);
    assertSame('<b>bold</b>', $result);

    cleanupView($dir, ['raw.twig']);
});

// ═══════════════════════════════════════════
// View — فیلترهای فارسی
// ═══════════════════════════════════════════

test('View: filter fa_num', function () {
    [$view, $dir] = makeView([
        'num.twig' => '{{ "1234"|fa_num }}',
    ]);

    assertSame('۱۲۳۴', $view->render('num.twig'));

    cleanupView($dir, ['num.twig']);
});

test('View: filter fa_num روی عدد', function () {
    [$view, $dir] = makeView([
        'num.twig' => '{{ 2026|fa_num }}',
    ]);

    assertSame('۲۰۲۶', $view->render('num.twig'));

    cleanupView($dir, ['num.twig']);
});

test('View: filter en_num', function () {
    [$view, $dir] = makeView([
        'num.twig' => '{{ "۱۲۳"|en_num }}',
    ]);

    assertSame('123', $view->render('num.twig'));

    cleanupView($dir, ['num.twig']);
});

test('View: filter jalali', function () {
    [$view, $dir] = makeView([
        'date.twig' => '{{ ts|jalali }}',
    ]);

    $result = $view->render('date.twig', ['ts' => strtotime('2024-03-20')]);
    assertSame('1403/01/01', $result);

    cleanupView($dir, ['date.twig']);
});

test('View: filter jalali با فرمت', function () {
    [$view, $dir] = makeView([
        'date.twig' => '{{ ts|jalali("j F Y") }}',
    ]);

    $result = $view->render('date.twig', ['ts' => strtotime('2024-03-20')]);
    assertSame('1 فروردین 1403', $result);

    cleanupView($dir, ['date.twig']);
});

test('View: filter jalali_full', function () {
    [$view, $dir] = makeView([
        'date.twig' => '{{ ts|jalali_full }}',
    ]);

    $result = $view->render('date.twig', ['ts' => strtotime('2024-03-20')]);
    assertSame('1 فروردین 1403', $result);

    cleanupView($dir, ['date.twig']);
});

test('View: filter jalali_diff', function () {
    [$view, $dir] = makeView([
        'diff.twig' => '{{ ts|jalali_diff }}',
    ]);

    $result = $view->render('diff.twig', ['ts' => time() - 3600]);
    assertSame('۱ ساعت پیش', $result);

    cleanupView($dir, ['diff.twig']);
});

test('View: filter fa_price', function () {
    [$view, $dir] = makeView([
        'price.twig' => '{{ 1234567|fa_price }}',
    ]);

    assertSame('۱,۲۳۴,۵۶۷ تومان', $view->render('price.twig'));

    cleanupView($dir, ['price.twig']);
});

test('View: filter fa_price بدون واحد', function () {
    [$view, $dir] = makeView([
        'price.twig' => '{{ 5000|fa_price("") }}',
    ]);

    assertSame('۵,۰۰۰', $view->render('price.twig'));

    cleanupView($dir, ['price.twig']);
});

test('View: تابع now_jalali', function () {
    [$view, $dir] = makeView([
        'now.twig' => '{{ now_jalali() }}',
    ]);

    $result = $view->render('now.twig');
    assertSame(10, strlen($result));   // 1404/06/24 مثلاً

    cleanupView($dir, ['now.twig']);
});

// ═══════════════════════════════════════════
// View — Inheritance
// ═══════════════════════════════════════════

test('View: inheritance با extends', function () {
    [$view, $dir] = makeView([
        'base.twig'  => '<html><body>{% block content %}{% endblock %}</body></html>',
        'child.twig' => '{% extends "base.twig" %}{% block content %}سلام{% endblock %}',
    ]);

    $result = $view->render('child.twig');
    assertSame('<html><body>سلام</body></html>', $result);

    cleanupView($dir, ['base.twig', 'child.twig']);
});

test('View: inheritance با بلوک پیش‌فرض', function () {
    [$view, $dir] = makeView([
        'base.twig'  => '{% block title %}پیش‌فرض{% endblock %}',
        'empty.twig' => '{% extends "base.twig" %}',
    ]);

    $result = $view->render('empty.twig');
    assertSame('پیش‌فرض', $result);

    cleanupView($dir, ['base.twig', 'empty.twig']);
});

// ═══════════════════════════════════════════
// View — Include
// ═══════════════════════════════════════════

test('View: include با with', function () {
    [$view, $dir] = makeView([
        'header.twig' => '<header>{{ title }}</header>',
        'main.twig'   => '{% include "header.twig" with {title: "خانه"} %}',
    ]);

    assertSame('<header>خانه</header>', $view->render('main.twig'));

    cleanupView($dir, ['header.twig', 'main.twig']);
});

test('View: include با for', function () {
    [$view, $dir] = makeView([
        'item.twig' => '<li>{{ item }}</li>',
        'list.twig' => '<ul>{% for item in items %}{% include "item.twig" %}{% endfor %}</ul>',
    ]);

    $result = $view->render('list.twig', ['items' => ['A', 'B']]);
    assertSame('<ul><li>A</li><li>B</li></ul>', $result);

    cleanupView($dir, ['item.twig', 'list.twig']);
});

// ═══════════════════════════════════════════
// View — Embed
// ═══════════════════════════════════════════

test('View: embed با override', function () {
    [$view, $dir] = makeView([
        'card.twig' => '<div class="card">{% block body %}{% endblock %}</div>',
        'page.twig' => '{% embed "card.twig" %}{% block body %}محتوا{% endblock %}{% endembed %}',
    ]);

    $result = $view->render('page.twig');
    assertSame('<div class="card">محتوا</div>', $result);

    cleanupView($dir, ['card.twig', 'page.twig']);
});

// ═══════════════════════════════════════════
// View — share global
// ═══════════════════════════════════════════

test('View: share global data', function () {
    [$view, $dir] = makeView([
        'g.twig' => '{{ site_name }}',
    ]);

    $view->share('site_name', 'Anvil');
    assertSame('Anvil', $view->render('g.twig'));

    cleanupView($dir, ['g.twig']);
});

test('View: shareMany', function () {
    [$view, $dir] = makeView([
        'g.twig' => '{{ a }}-{{ b }}',
    ]);

    $view->shareMany(['a' => '1', 'b' => '2']);
    assertSame('1-2', $view->render('g.twig'));

    cleanupView($dir, ['g.twig']);
});

test('View: share با data override', function () {
    [$view, $dir] = makeView([
        'g.twig' => '{{ site_name }}',
    ]);

    $view->share('site_name', 'Default');
    assertSame('Custom', $view->render('g.twig', ['site_name' => 'Custom']));

    cleanupView($dir, ['g.twig']);
});

// ═══════════════════════════════════════════
// View — exists
// ═══════════════════════════════════════════

test('View: exists موجود', function () {
    [$view, $dir] = makeView([
        'exists.twig' => 'x',
    ]);

    assertTrue($view->exists('exists.twig'));

    cleanupView($dir, ['exists.twig']);
});

test('View: exists ناموجود', function () {
    [$view, $dir] = makeView([]);
    assertFalse($view->exists('missing.twig'));
    @rmdir($dir);
});

// ═══════════════════════════════════════════
// View — getTwig
// ═══════════════════════════════════════════

test('View: getTwig instance برمی‌گرداند', function () {
    [$view, $dir] = makeView([]);
    assertInstanceOf(\Twig\Environment::class, $view->getTwig());
    @rmdir($dir);
});

// ═══════════════════════════════════════════
// helpers.php — توابع global
// ═══════════════════════════════════════════

test('helpers: e() خروجی escape می‌دهد', function () {
    assertSame('&lt;b&gt;', e('<b>'));
    assertSame('&amp;',     e('&'));
    assertSame('&quot;',    e('"'));
});

test('helpers: fa_num()', function () {
    assertSame('۱۲۳', fa_num('123'));
});

test('helpers: en_num()', function () {
    assertSame('123', en_num('۱۲۳'));
});

test('helpers: jalali()', function () {
    assertSame('1403/01/01', jalali(strtotime('2024-03-20')));
    assertSame('', jalali(null));
    assertSame('', jalali(''));
});

report();