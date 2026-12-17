<?php
declare(strict_types=1);

namespace Core\Errors;

use Core\Logging\LogManager;
use ErrorException;
use Throwable;

class ErrorHandler
{
    public function __construct(
        private LogManager $logger,
        private bool $debug = false
    ) {}

    public function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');

        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    public function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $severity)) return false;
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public function handleException(Throwable $e): void
    {
        $this->log($e);

        if (PHP_SAPI === 'cli') {
            $this->renderCli($e);
            return;
        }

        $this->renderHttp($e);
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) return;

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($error['type'], $fatalTypes, true)) return;

        $e = new ErrorException(
            $error['message'], 0, $error['type'],
            $error['file'], $error['line']
        );

        $this->log($e);

        if (PHP_SAPI === 'cli') {
            $this->renderCli($e);
        } else {
            $this->renderHttp($e);
        }
    }

    // ─── CLI ───
    protected function renderCli(Throwable $e): void
    {
        fwrite(STDERR, "\n");
        fwrite(STDERR, "╔══════════════════════════════════════════════════\n");
        fwrite(STDERR, "║ FATAL: " . get_class($e) . "\n");
        fwrite(STDERR, "║ " . $e->getMessage() . "\n");
        fwrite(STDERR, "║ " . $e->getFile() . ":" . $e->getLine() . "\n");
        fwrite(STDERR, "╚══════════════════════════════════════════════════\n");

        if ($this->debug) {
            fwrite(STDERR, $e->getTraceAsString() . "\n");
        }
    }

    // ─── HTTP ───
    protected function renderHttp(Throwable $e): void
    {
        if (headers_sent()) return;

        $status = $this->statusFor($e);
        http_response_code($status);

        if ($this->debug) {
            header('Content-Type: text/html; charset=utf-8');
            echo $this->debugPage($e);
        } else {
            $msg = $status === 500 ? 'خطای داخلی سرور' : $e->getMessage();
            header('Content-Type: text/html; charset=utf-8');
            echo "<!DOCTYPE html><html dir='rtl'><body style='font-family:sans-serif;padding:3rem;text-align:center;'>"
               . "<h1 style='color:#e11d48;'>{$status}</h1>"
               . "<p>" . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "</p></body></html>";
        }
    }

    protected function debugPage(Throwable $e): string
    {
        $class   = htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $file    = htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8');
        $line    = $e->getLine();
        $trace   = htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');

        $html  = '<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>Error</title></head>';
        $html .= '<body style="font-family:monospace;padding:2rem;background:#0f172a;color:#e2e8f0;">';
        $html .= '<h1 style="color:#f43f5e;">' . $class . '</h1>';
        $html .= '<p style="font-size:1.1rem;">' . $message . '</p>';
        $html .= '<p style="color:#94a3b8;">' . $file . ':' . $line . '</p>';
        $html .= '<pre style="background:#1e293b;padding:1rem;overflow:auto;border-radius:.5rem;">' . $trace . '</pre>';
        $html .= '</body></html>';

        return $html;
    }

    protected function statusFor(Throwable $e): int
    {
        $code = $e->getCode();
        if ($code >= 400 && $code < 600) return $code;
        return 500;
    }

    protected function log(Throwable $e): void
    {
        $level = method_exists($e, 'logLevel') ? $e->logLevel() : 'error';

        $context = [
            'exception' => get_class($e),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
        ];

        if (method_exists($e, 'getContext')) {
            $context = array_merge($context, $e->getContext());
        }

        $this->logger->channel('app')->log(
            $level,
            $e->getMessage(),
            $context
        );
    }
}