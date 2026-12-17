<?php
declare(strict_types=1);

namespace Core\Auth;

use Core\Session;

class Csrf
{
    public function __construct(
        private Session $session,
        private string $key = '_csrf_token'
    ) {}

    public function token(): string
    {
        $token = $this->session->get($this->key);
        if (!$token) {
            $token = $this->generate();
        }
        return $token;
    }

    public function verify(?string $token): bool
    {
        if (!$token) return false;
        $stored = $this->session->get($this->key);
        if (!$stored) return false;
        return hash_equals($stored, $token);
    }

    public function rotate(): string
    {
        return $this->generate();
    }

    private function generate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set($this->key, $token);
        return $token;
    }
}