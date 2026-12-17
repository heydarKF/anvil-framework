<?php
declare(strict_types=1);

namespace App\Models;

use Core\Database\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'name', 'email', 'password', 'is_active', 'meta',
        'email_verified_at', 'last_login_at', 'last_login_ip',
    ];
    protected static array $hidden = ['password', 'remember_token'];
    protected static array $casts = [
        'is_active'         => 'bool',
        'meta'              => 'json',
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
    ];
    protected static bool $softDelete = true;

    // ─── Relations ───
    public function profile()
    {
        return $this->hasOne(Profile::class, 'user_id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    // ─── Relations RBAC ───
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    // ─── Relations Workspace ───
    /** Workspaceهایی که این کاربر مالکشونه */
    public function ownedWorkspaces()
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    /** Workspaceهایی که این کاربر عضوشونه */
    public function workspaces()
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user', 'user_id', 'workspace_id');
    }

    // ─── Scopes ───
    public function scopeActive($q) { return $q->where('is_active', true); }
    public function scopeEmail($q, string $e) { return $q->where('email', $e); }
    public function scopeVerified($q) { return $q->whereNotNull('email_verified_at'); }

    // ─── Workspace Scope Support ───
    public static function hasWorkspaceScope(): bool
    {
        return true;
    }
}