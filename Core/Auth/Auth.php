<?php

declare(strict_types=1);

namespace Core\Auth;

use Core\Database\Model;
use Core\Session;

class Auth
{
    private ?Model $user = null;
    private bool $viaRemember = false;
    private array $config;
    private string $dummyHash;

    public function __construct(
        private Session $session,
        private RememberMe $remember,
        private RateLimiter $rateLimiter,
        private string $userClass,
        array $config = []
    ) {
        $this->config = array_merge([
            'identifier'   => 'email',
            'password'     => 'password',
            'session_key'  => 'auth_user_id',
            'max_attempts' => 5,
            'decay'        => 900,
            'bcrypt_cost'  => 12,
        ], $config);

        // ─── Dummy hash برای timing attack protection ───
        $this->dummyHash = password_hash(
            'dummy-for-timing-protection-' . bin2hex(random_bytes(8)),
            PASSWORD_BCRYPT,
            ['cost' => $this->config['bcrypt_cost']]
        );
    }

    // ─── Login ───
    public function attempt(string $identifier, string $password, bool $remember = false): bool
    {
        $key = 'login:' . $identifier;

        if ($this->rateLimiter->tooManyAttempts($key, $this->config['max_attempts'], $this->config['decay'])) {
            return false;
        }

        $userClass = $this->userClass;
        $user = $userClass::where($this->config['identifier'], $identifier)->first();

        // ─── Constant-time: همیشه verify اجرا می‌شه ───
        $hash = $user
            ? (string) $user->{$this->config['password']}
            : $this->dummyHash;

        $verified = $this->verifyPassword($password, $hash);

        if (!$user || !$verified) {
            $this->rateLimiter->hit($key, $this->config['decay']);
            return false;
        }

        $this->rateLimiter->clear($key);
        $this->login($user, $remember);
        return true;
    }

    public function login(Model $user, bool $remember = false): void
    {
        $this->session->regenerate();
        $this->session->set($this->config['session_key'], $user->getKey());
        $this->user = $user;

        if ($remember) {
            $this->remember->remember((int) $user->getKey());
        }
    }

    public function loginUsingId(int|string $id, bool $remember = false): bool
    {
        $userClass = $this->userClass;
        $user = $userClass::find($id);
        if (!$user) return false;
        $this->login($user, $remember);
        return true;
    }

    public function logout(): void
    {
        $userId = $this->user?->getKey() ?? $this->session->get($this->config['session_key']);

        $this->user = null;
        $this->viaRemember = false;
        $this->session->forget($this->config['session_key']);
        $this->session->regenerate();

        if ($userId !== null) {
            $this->remember->forgetForUser((int) $userId);
        } else {
            $this->remember->forget();
        }
    }

    // ─── User ───
    public function user(): ?Model
    {
        // ─── cache check ───
        if ($this->user !== null) {
            if ($this->user->exists()) {
                return $this->user;
            }
            // کاربر حذف شده — cache رو invalidate کن
            $this->user = null;
            $this->session->forget($this->config['session_key']);
            $this->remember->forget();
            return null;
        }

        $id = $this->session->get($this->config['session_key']);
        if ($id) {
            $userClass = $this->userClass;
            $this->user = $userClass::find($id);
            if ($this->user) return $this->user;

            $this->session->forget($this->config['session_key']);
            $this->remember->forget();
        }

        $rememberedId = $this->remember->recall();
        if ($rememberedId) {
            $userClass = $this->userClass;
            $user = $userClass::find($rememberedId);
            if ($user) {
                $this->viaRemember = true;
                $this->login($user, false);
                return $this->user = $user;
            }
            $this->remember->forget();
        }

        return null;
    }

    public function id(): mixed
    {
        return $this->user()?->getKey();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function viaRemember(): bool
    {
        return $this->viaRemember;
    }

    public function validateCredentials(string $identifier, string $password): ?Model
    {
        $userClass = $this->userClass;
        $user = $userClass::where($this->config['identifier'], $identifier)->first();
        if (!$user) return null;
        if (!$this->verifyPassword($password, (string) $user->{$this->config['password']})) return null;
        return $user;
    }

    // ─── Password ───
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => $this->config['bcrypt_cost']]);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => $this->config['bcrypt_cost']]);
    }
}
