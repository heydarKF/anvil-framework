<?php
declare(strict_types=1);

namespace Core;

class Session
{
    private bool $started = false;
    private ?string $encryptionKey = null;
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'name'           => 'anvil_session',
            'lifetime'       => 7200,
            'path'           => '/',
            'domain'         => '',
            'secure'         => false,
            'httponly'       => true,
            'same_site'      => 'Lax',
            'encrypt'        => false,
            'encryption_key' => null,
            'cipher'         => 'aes-256-cbc',
        ], $config);

        if ($this->config['encrypt']) {
            $this->encryptionKey = $this->config['encryption_key'];
            if (!$this->encryptionKey) {
                throw new \RuntimeException('Session encryption enabled but no key provided.');
            }
        }
    }

    public function start(): void
    {
        if ($this->started) return;

        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (!headers_sent()) {
            session_name($this->config['name']);
            session_set_cookie_params([
                'lifetime' => $this->config['lifetime'],
                'path'     => $this->config['path'],
                'domain'   => $this->config['domain'],
                'secure'   => $this->config['secure'],
                'httponly' => $this->config['httponly'],
                'samesite' => $this->config['same_site'],
            ]);

            if ($this->encryptionKey) {
                $this->setEncryptedSaveHandler();
            }
        } elseif ($this->encryptionKey) {
            $this->setEncryptedSaveHandler();
        }

        @session_start();
        $this->started = true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();
        return isset($_SESSION[$key]);
    }

    public function forget(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function flush(): void
    {
        $this->start();
        $_SESSION = [];
    }

    public function all(): array
    {
        $this->start();
        return $_SESSION;
    }

    public function regenerate(bool $deleteOld = true): void
    {
        $this->start();
        if (session_status() !== PHP_SESSION_ACTIVE) return;

        if (PHP_SAPI === 'cli' || headers_sent()) {
            $oldId = session_id();
            if (!$oldId) return;

            $data  = $_SESSION;
            $newId = bin2hex(random_bytes(16));

            @session_write_close();

            if ($deleteOld) {
                $path = session_save_path() ?: sys_get_temp_dir();
                @unlink($path . '/sess_' . $oldId);
            }

            @session_id($newId);
            @session_start();
            $_SESSION = $data;

            return;
        }

        session_regenerate_id($deleteOld);
    }

    public function destroy(): void
    {
        $this->start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $p['path'] ?? '/',
                $p['domain'] ?? '',
                $p['secure'] ?? false,
                $p['httponly'] ?? false
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $this->started = false;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->set('_flash.' . $key, $value);
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $this->get('_flash.' . $key, $default);
        $this->forget('_flash.' . $key);
        return $value;
    }

    public function hasFlash(string $key): bool
    {
        return $this->has('_flash.' . $key);
    }

    private function setEncryptedSaveHandler(): void
    {
        $path   = session_save_path() ?: sys_get_temp_dir();
        $key    = $this->encryptionKey;
        $cipher = $this->config['cipher'];

        $handler = new class($path, $key, $cipher) implements \SessionHandlerInterface {
            public function __construct(
                private string $path,
                private string $key,
                private string $cipher
            ) {}

            public function open(string $path, string $name): bool { return true; }
            public function close(): bool { return true; }

            public function read(string $id): string|false
            {
                $file = $this->filePath($id);
                if (!file_exists($file)) return '';
                $raw = @file_get_contents($file);
                if ($raw === '' || $raw === false) return '';
                try {
                    return $this->decrypt($raw);
                } catch (\Throwable) {
                    return '';
                }
            }

            public function write(string $id, string $data): bool
            {
                if (!is_dir($this->path)) {
                    @mkdir($this->path, 0777, true);
                }
                return @file_put_contents($this->filePath($id), $this->encrypt($data)) !== false;
            }

            public function destroy(string $id): bool
            {
                $file = $this->filePath($id);
                return !file_exists($file) || @unlink($file);
            }

            public function gc(int $max_lifetime): int|false
            {
                $count = 0;
                foreach (glob($this->path . '/sess_*') ?: [] as $f) {
                    if (filemtime($f) + $max_lifetime < time()) {
                        @unlink($f);
                        $count++;
                    }
                }
                return $count;
            }

            private function filePath(string $id): string
            {
                return $this->path . '/sess_' . $id;
            }

            private function encrypt(string $data): string
            {
                $ivLen = openssl_cipher_iv_length($this->cipher);
                $iv    = random_bytes($ivLen);
                $enc   = openssl_encrypt($data, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);
                if ($enc === false) throw new \RuntimeException('Session encrypt failed');
                $hmac = hash_hmac('sha256', $iv . $enc, $this->key, true);
                return base64_encode($iv . $hmac . $enc);
            }

            private function decrypt(string $data): string
            {
                $decoded = base64_decode($data, true);
                if ($decoded === false) throw new \RuntimeException('Invalid session payload');
                $ivLen = openssl_cipher_iv_length($this->cipher);
                $iv    = substr($decoded, 0, $ivLen);
                $hmac  = substr($decoded, $ivLen, 32);
                $enc   = substr($decoded, $ivLen + 32);
                $calc  = hash_hmac('sha256', $iv . $enc, $this->key, true);
                if (!hash_equals($hmac, $calc)) throw new \RuntimeException('Session tampered');
                $plain = openssl_decrypt($enc, $this->cipher, $this->key, OPENSSL_RAW_DATA, $iv);
                if ($plain === false) throw new \RuntimeException('Session decrypt failed');
                return $plain;
            }
        };

        session_set_save_handler($handler, true);
    }
}