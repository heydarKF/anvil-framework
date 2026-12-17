<?php
declare(strict_types=1);

namespace Core\Errors;

use Core\Logging\Handlers\HandlerInterface;
use Core\Logging\LogLevel;

class DebugBar implements HandlerInterface
{
    private static array $logs   = [];
    private static array $queries = [];
    private static array $timeline = [];
    private static bool $isEnabled = false;   // ← عوض شد
    private static float $startTime = 0;

    public function __construct(private bool $enabled = true)   // ← param دست‌نخورده
    {
        self::$isEnabled = $enabled;
        self::$startTime = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    }

    // ─── API برای componentها ───
    public static function recordQuery(string $sql, array $bindings, float $ms): void
    {
        if (!self::$isEnabled) return;
        self::$queries[] = ['sql' => $sql, 'bindings' => $bindings, 'ms' => $ms];
    }

    public static function recordTimeline(string $label, ?float $start = null): void
    {
        if (!self::$isEnabled) return;
        self::$timeline[] = [
            'label' => $label,
            'time'  => $start ? (microtime(true) - $start) * 1000 : null,
            'at'    => (microtime(true) - self::$startTime) * 1000,
        ];
    }

    public static function isEnabled(): bool { return self::$isEnabled; }

    // ─── Handler Interface ───
    public function handle(string $level, string $message, array $context, string $channel): void
    {
        if (!self::$isEnabled) return;
        self::$logs[] = [
            'level'   => $level,
            'channel' => $channel,
            'message' => $message,
            'context' => $context,
            'at'      => (microtime(true) - self::$startTime) * 1000,
        ];
    }

    public function getMinLevel(): string { return LogLevel::DEBUG; }

    // ─── Render ───
    public static function render(): string
    {
        if (!self::$isEnabled) return '';

        $totalMs = (microtime(true) - self::$startTime) * 1000;
        $memMB   = memory_get_peak_usage(true) / 1048576;
        $logCnt  = count(self::$logs);
        $qryCnt  = count(self::$queries);

        $logsJson     = json_encode(self::$logs,     JSON_UNESCAPED_UNICODE);
        $queriesJson  = json_encode(self::$queries,  JSON_UNESCAPED_UNICODE);
        $timelineJson = json_encode(self::$timeline, JSON_UNESCAPED_UNICODE);

        $totalFmt = number_format($totalMs, 2, '.', '');
        $memFmt   = number_format($memMB, 2, '.', '');

        // ═══ HTML ═══
        $html  = '<div id="anvil-debugbar" style="position:fixed;bottom:0;left:0;right:0;background:#0f172a;color:#e2e8f0;font-family:monospace;font-size:12px;z-index:999999;border-top:2px solid #84cc16;">';
        $html .= '<div style="display:flex;gap:1rem;padding:.5rem 1rem;align-items:center;">';
        $html .= '<strong style="color:#84cc16;">🐛 DebugBar</strong>';
        $html .= '<span>⏱ <b>' . $totalFmt . '</b>ms</span>';
        $html .= '<span>💾 <b>' . $memFmt . '</b> MB</span>';
        $html .= '<button onclick="odShow(\'logs\')" style="background:#1e293b;color:#e2e8f0;border:1px solid #334155;padding:.2rem .6rem;border-radius:.3rem;cursor:pointer;">📝 Logs (' . $logCnt . ')</button>';
        $html .= '<button onclick="odShow(\'queries\')" style="background:#1e293b;color:#e2e8f0;border:1px solid #334155;padding:.2rem .6rem;border-radius:.3rem;cursor:pointer;">🔍 Queries (' . $qryCnt . ')</button>';
        $html .= '<button onclick="odShow(\'timeline\')" style="background:#1e293b;color:#e2e8f0;border:1px solid #334155;padding:.2rem .6rem;border-radius:.3rem;cursor:pointer;">⏱ Timeline</button>';
        $html .= '<button onclick="document.getElementById(\'anvil-debugbar\').remove()" style="background:#7f1d1d;color:#fecaca;border:none;padding:.2rem .6rem;border-radius:.3rem;cursor:pointer;margin-right:auto;">✕</button>';
        $html .= '</div>';
        $html .= '<div id="od-panel" style="display:none;max-height:400px;overflow:auto;background:#1e293b;padding:1rem;border-top:1px solid #334155;"></div>';
        $html .= '</div>';

        // ═══ JS ═══
        $js  = '<script>';
        $js .= 'window.OD = {';
        $js .= 'logs: '     . $logsJson . ',';
        $js .= 'queries: '  . $queriesJson . ',';
        $js .= 'timeline: ' . $timelineJson;
        $js .= '};';
        $js .= 'function odShow(type) {';
        $js .= '  var panel = document.getElementById("od-panel");';
        $js .= '  var data = window.OD[type];';
        $js .= '  var out = "";';
        $js .= '  if (type === "logs") {';
        $js .= '    for (var i = 0; i < data.length; i++) {';
        $js .= '      var l = data[i];';
        $js .= '      out += "<div style=\'border-bottom:1px solid #334155;padding:.3rem 0;\'>";';
        $js .= '      out += "<span style=\'color:#84cc16;\'>[" + l.at.toFixed(1) + "ms]</span> ";';
        $js .= '      out += "<b style=\'color:#f59e0b;\'>" + l.channel + "." + l.level.toUpperCase() + "</b> ";';
        $js .= '      out += "<span>" + escHtml(l.message) + "</span></div>";';
        $js .= '    }';
        $js .= '    panel.innerHTML = out || "<p>هیچ لاگی نیست</p>";';
        $js .= '  }';
        $js .= '  if (type === "queries") {';
        $js .= '    for (var i = 0; i < data.length; i++) {';
        $js .= '      var q = data[i];';
        $js .= '      out += "<div style=\'border-bottom:1px solid #334155;padding:.3rem 0;\'>";';
        $js .= '      out += "<span style=\'color:#f59e0b;\'>" + q.ms.toFixed(2) + "ms</span> ";';
        $js .= '      out += "<code>" + escHtml(q.sql) + "</code></div>";';
        $js .= '    }';
        $js .= '    panel.innerHTML = out || "<p>هیچ کوئری‌ای نیست</p>";';
        $js .= '  }';
        $js .= '  if (type === "timeline") {';
        $js .= '    for (var i = 0; i < data.length; i++) {';
        $js .= '      var t = data[i];';
        $js .= '      out += "<div style=\'padding:.3rem 0;\'>";';
        $js .= '      out += "<span style=\'color:#84cc16;\'>" + t.at.toFixed(1) + "ms</span> ";';
        $js .= '      if (t.time !== null) out += "<span style=\'color:#f59e0b;\'>(" + t.time.toFixed(1) + "ms)</span> ";';
        $js .= '      out += "<b>" + t.label + "</b></div>";';
        $js .= '    }';
        $js .= '    panel.innerHTML = out || "<p>timeline خالی</p>";';
        $js .= '  }';
        $js .= '  panel.style.display = panel.style.display === "none" ? "block" : "none";';
        $js .= '}';
        $js .= 'function escHtml(s) {';
        $js .= '  return String(s).replace(/[&<>"]/g, function(c) {';
        $js .= '    return {"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c];';
        $js .= '  });';
        $js .= '}';
        $js .= '</script>';

        return $html . $js;
    }
}