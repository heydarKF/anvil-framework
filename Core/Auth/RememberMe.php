<?php

declare(strict_types=1);

namespace Core\Auth;

use Core\Database\Database;

class RememberMe
{
    public function __construct(
        private Database $db,
        private string $cookieName = 'remember_token',
        private int $lifetime = 2592000,   // 30 days
        private string $table = 'remember_tokens'
    ) {}

    public function remember(int $userId): void
    {
        $plain   = bin2hex(random_bytes(32));
        $hash    = hash('sha256', $plain);
        $expires = date('Y-m-d H:i:s', time() + $this->lifetime);

        // پاک‌سازی توکن‌های قبلی این کاربر
        $this->db->table($this->table)->where('user_id', $userId)->delete();

        $this->db->table($this->table)->insert([
            'user_id'    => $userId,
            'token_hash' => $hash,
            'expires_at' => $expires,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->setCookie($plain, time() + $this->lifetime);
    }

    public function recall(): ?int
    {
        $plain = $_COOKIE[$this->cookieName] ?? null;
        if (!$plain) return null;

        $hash = hash('sha256', $plain);
        $row  = $this->db->table($this->table)
            ->where('token_hash', $hash)
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->first();

        if (!$row) {
            $this->clearCookie();
            return null;
        }

        $userId = (int) $row['user_id'];

        // ─── Token Rotation ───
        // توکن قدیمی حذف، توکن جدید بساز (Defense against token theft)
        $this->db->table($this->table)->where('id', $row['id'])->delete();
        $this->remember($userId);

        return $userId;
    }

    public function forget(): void
    {
        $plain = $_COOKIE[$this->cookieName] ?? null;
        if ($plain) {
            $hash = hash('sha256', $plain);
            $this->db->table($this->table)->where('token_hash', $hash)->delete();
        }
        $this->clearCookie();
    }

    /**
     * حذف همه توکن‌های یک کاربر (بدون نیاز به cookie).
     */
    public function forgetForUser(int $userId): void
    {
        $this->db->table($this->table)->where('user_id', $userId)->delete();
        $this->clearCookie();
    }

    public function purgeExpired(): int
    {
        return $this->db->table($this->table)
            ->where('expires_at', '<', date('Y-m-d H:i:s'))
            ->delete();
    }

    private function setCookie(string $value, int $expires): void
    {
        setcookie($this->cookieName, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearCookie(): void
    {
        setcookie($this->cookieName, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
