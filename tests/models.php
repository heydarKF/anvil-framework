<?php
use Core\Database\Model;

// ═══════════════════════════════════════════
// User (آپدیت‌شده فاز ۲)
// ═══════════════════════════════════════════

class User extends Model {
    protected static string $table    = 'users';
    protected static array  $fillable = [
        'name', 'email', 'password', 'is_active', 'meta',
        'email_verified_at', 'last_login_at', 'last_login_ip',
    ];
    protected static array  $hidden   = ['password', 'remember_token'];
    protected static array  $casts    = [
        'is_active'         => 'bool',
        'meta'              => 'json',
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
    ];
    protected static bool   $softDelete = true;

    // ─── Relations قدیمی ───
    public function profile()  { return $this->hasOne(Profile::class, 'user_id'); }
    public function posts()    { return $this->hasMany(Post::class, 'user_id'); }
    public function comments() { return $this->hasMany(Comment::class, 'user_id'); }

    // ─── Relations RBAC ───
    public function roles() {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    // ─── Relations Workspace (جدید فاز ۲) ───
    /** Workspaceهایی که این کاربر مالکشونه */
    public function ownedWorkspaces() {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    /** Workspaceهایی که این کاربر عضوشونه */
    public function workspaces() {
        return $this->belongsToMany(Workspace::class, 'workspace_user', 'user_id', 'workspace_id');
    }

    // ─── Scopes ───
    public function scopeActive($q) { return $q->where('is_active', true); }
    public function scopeEmail($q, string $e) { return $q->where('email', $e); }
    public function scopeVerified($q) { return $q->whereNotNull('email_verified_at'); }
}

// ═══════════════════════════════════════════
// Profile
// ═══════════════════════════════════════════

class Profile extends Model {
    protected static string $table = 'profiles';
    protected static array  $fillable = ['user_id', 'avatar', 'bio'];
    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}

// ═══════════════════════════════════════════
// Post
// ═══════════════════════════════════════════

class Post extends Model {
    protected static string $table = 'posts';
    protected static array  $fillable = ['user_id', 'title', 'body', 'status', 'is_featured', 'views'];
    protected static array  $casts = ['is_featured' => 'bool', 'views' => 'int'];
    protected static bool   $softDelete = true;

    public function author()   { return $this->belongsTo(User::class, 'user_id'); }
    public function comments() { return $this->hasMany(Comment::class, 'post_id'); }

    public function scopePublished($q) { return $q->where('status', 'published'); }
}

// ═══════════════════════════════════════════
// Comment
// ═══════════════════════════════════════════

class Comment extends Model {
    protected static string $table = 'comments';
    protected static array  $fillable = ['post_id', 'user_id', 'body'];
    public function post()   { return $this->belongsTo(Post::class, 'post_id'); }
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
}

// ═══════════════════════════════════════════
// Role (آپدیت‌شده فاز ۲)
// ═══════════════════════════════════════════

class Role extends Model {
    protected static string $table = 'roles';
    protected static array  $fillable = ['name', 'label', 'description', 'is_system', 'level'];
    protected static array  $casts = ['is_system' => 'bool', 'level' => 'int'];
    // توجه: برخلاف فاز ۱، الان timestamps داره
    protected static bool   $timestamps = true;

    public function users() {
        return $this->belongsToMany(User::class, 'user_roles', 'role_id', 'user_id');
    }

    public function permissions() {
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id');
    }

    public function scopeSystem($q) { return $q->where('is_system', true); }
    public function scopeLevelAtLeast($q, int $level) { return $q->where('level', '>=', $level); }
}

// ═══════════════════════════════════════════
// Permission (جدید فاز ۲)
// ═══════════════════════════════════════════

class Permission extends Model {
    protected static string $table = 'permissions';
    protected static array  $fillable = ['name', 'label', 'group_name', 'description', 'is_system'];
    protected static array  $casts = ['is_system' => 'bool'];
    protected static bool   $timestamps = true;

    public function roles() {
        return $this->belongsToMany(Role::class, 'permission_role', 'permission_id', 'role_id');
    }

    public function scopeGroup($q, string $group) {
        return $q->where('group_name', $group);   // ← group → group_name
    }

    public function scopeName($q, string $name) {
        return $q->where('name', $name);
    }
}

// ═══════════════════════════════════════════
// Workspace (جدید فاز ۲)
// ═══════════════════════════════════════════

class Workspace extends Model {
    protected static string $table = 'workspaces';
    protected static array  $fillable = [
        'name', 'slug', 'owner_id', 'plan', 'is_personal', 'settings',
    ];
    protected static array  $casts = [
        'is_personal' => 'bool',
        'settings'    => 'json',
    ];
    protected static bool   $softDelete = true;

    public function owner() {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members() {
        return $this->belongsToMany(User::class, 'workspace_user', 'workspace_id', 'user_id');
    }

    public function scopePersonal($q) { return $q->where('is_personal', true); }
    public function scopeTeam($q)     { return $q->where('is_personal', false); }
    public function scopePlan($q, string $plan) { return $q->where('plan', $plan); }
}