<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Database\Database;
use Core\Database\Blueprint;

$schema = Database::getInstance()->schema();

echo "🔨 ساخت جداول...\n";

// ═══════════════════════════════════════════
// Drop همه جداول (ترتیب معکوس وابستگی)
// ═══════════════════════════════════════════
foreach ([
    'failed_jobs',
    'jobs',
    'cache',
    'user_widgets',
    'notifications',
    'projects',
    'email_verifications',
    'workspace_invitations',
    'workspace_subscriptions',
    'workspace_user',
    'workspaces',
    'permission_role',
    'user_roles',
    'permissions',
    'roles',
    'comments',
    'posts',
    'profiles',
    'user_sessions',
    'user_settings',
    'user_ai_providers',
    'audit_logs',
    'system_settings',
    'email_templates',
    'backups',
    'rate_limits',
    'remember_tokens',
    'migrations',
    'users',
] as $t) {
    $schema->dropIfExists($t);
}

// ═══════════════════════════════════════════
// 1. Users
// ═══════════════════════════════════════════
$schema->create('users', function (Blueprint $t) {
    $t->id();
    $t->string('name', 100);
    $t->string('email', 191)->unique();
    $t->string('password');
    $t->boolean('is_active')->default(true);
    $t->timestamp('email_verified_at')->nullable();
    $t->timestamp('last_login_at')->nullable();
    $t->string('last_login_ip', 45)->nullable();
    $t->json('meta')->nullable();

    $t->text('bio')->nullable();
    $t->string('phone', 20)->nullable();
    $t->string('avatar_path', 255)->nullable();
    $t->string('avatar_thumb', 255)->nullable();
    $t->string('avatar_medium', 255)->nullable();

    $t->timestamps();
    $t->softDeletes();

    $t->index(['is_active', 'deleted_at']);
    $t->index('email_verified_at');
    $t->index('created_at');
});

// ═══════════════════════════════════════════
// 2. Profiles
// ═══════════════════════════════════════════
$schema->create('profiles', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('avatar')->nullable();
    $t->text('bio')->nullable();
    $t->timestamps();
});

// ═══════════════════════════════════════════
// 3. Posts
// ═══════════════════════════════════════════
$schema->create('posts', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('title');
    $t->text('body')->nullable();
    $t->enum('status', ['draft', 'published'])->default('draft');
    $t->boolean('is_featured')->default(false);
    $t->integer('views')->default(0);
    $t->timestamps();
    $t->softDeletes();
});

// ═══════════════════════════════════════════
// 4. Comments
// ═══════════════════════════════════════════
$schema->create('comments', function (Blueprint $t) {
    $t->id();
    $t->foreignId('post_id')->constrained()->onDelete('cascade');
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->text('body');
    $t->timestamps();
});

// ═══════════════════════════════════════════
// 5. Roles
// ═══════════════════════════════════════════
$schema->create('roles', function (Blueprint $t) {
    $t->id();
    $t->string('name', 50)->unique();
    $t->string('label', 100);
    $t->text('description')->nullable();
    $t->boolean('is_system')->default(false);
    $t->tinyInteger('level')->default(0);
    $t->timestamps();
    $t->index('level');
});

// ═══════════════════════════════════════════
// 6. Permissions
// ═══════════════════════════════════════════
$schema->create('permissions', function (Blueprint $t) {
    $t->id();
    $t->string('name', 100)->unique();
    $t->string('label', 150);
    $t->string('group_name', 50)->nullable();
    $t->text('description')->nullable();
    $t->boolean('is_system')->default(true);
    $t->timestamps();
    $t->index('group_name');
});

// ═══════════════════════════════════════════
// 7. User ↔ Roles
// ═══════════════════════════════════════════
$schema->create('user_roles', function (Blueprint $t) {
    $t->unsignedBigInteger('user_id');
    $t->unsignedBigInteger('role_id');
    $t->unsignedBigInteger('assigned_by')->nullable();
    $t->timestamp('assigned_at')->default('CURRENT_TIMESTAMP');
    $t->timestamp('expires_at')->nullable();
    $t->primary(['user_id', 'role_id']);
    $t->index('role_id');
    $t->index('expires_at');
});

// ═══════════════════════════════════════════
// 8. Permission ↔ Role
// ═══════════════════════════════════════════
$schema->create('permission_role', function (Blueprint $t) {
    $t->unsignedBigInteger('permission_id');
    $t->unsignedBigInteger('role_id');
    $t->primary(['permission_id', 'role_id']);
    $t->index('role_id');
});

// ═══════════════════════════════════════════
// 9. Rate Limits
// ═══════════════════════════════════════════
$schema->create('rate_limits', function (Blueprint $t) {
    $t->id();
    $t->string('key_hash', 64)->unique();
    $t->integer('attempts')->default(1);
    $t->datetime('expires_at');
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index('expires_at');
});

// ═══════════════════════════════════════════
// 10. Remember Tokens
// ═══════════════════════════════════════════
$schema->create('remember_tokens', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('user_id');
    $t->string('token_hash', 64)->unique();
    $t->datetime('expires_at');
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index('user_id');
});

// ═══════════════════════════════════════════
// 11. Email Verifications
// ═══════════════════════════════════════════
$schema->create('email_verifications', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('token_hash', 64)->unique();
    $t->datetime('expires_at');
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index('user_id');
    $t->index('expires_at');
});

// ═══════════════════════════════════════════
// 12. Workspaces
// ═══════════════════════════════════════════
$schema->create('workspaces', function (Blueprint $t) {
    $t->id();
    $t->string('name', 100);
    $t->string('slug', 100)->unique();
    $t->unsignedBigInteger('owner_id');
    $t->string('plan', 20)->default('free');
    $t->boolean('is_personal')->default(false);
    $t->json('settings')->nullable();
    $t->timestamps();
    $t->softDeletes();
    $t->index('owner_id');
    $t->index('plan');
    $t->index('is_personal');
    $t->index('deleted_at');
});

// ═══════════════════════════════════════════
// 13. Workspace ↔ User
// ═══════════════════════════════════════════
$schema->create('workspace_user', function (Blueprint $t) {
    $t->unsignedBigInteger('workspace_id');
    $t->unsignedBigInteger('user_id');
    $t->string('role', 20)->default('member');
    $t->string('status', 20)->default('active');
    $t->unsignedBigInteger('invited_by')->nullable();
    $t->timestamp('invited_at')->nullable();
    $t->timestamp('joined_at')->nullable();
    $t->primary(['workspace_id', 'user_id']);
    $t->index('user_id');
    $t->index(['workspace_id', 'role']);
    $t->index('status');
});

// ═══════════════════════════════════════════
// 14. Workspace Invitations
// ═══════════════════════════════════════════
$schema->create('workspace_invitations', function (Blueprint $t) {
    $t->id();
    $t->foreignId('workspace_id')->constrained()->onDelete('cascade');
    $t->string('email', 191)->nullable();
    $t->string('role', 20)->default('member');
    $t->string('token_hash', 64)->unique();
    $t->unsignedBigInteger('invited_by')->nullable();
    $t->timestamp('expires_at')->nullable();
    $t->timestamp('accepted_at')->nullable();
    $t->unsignedBigInteger('accepted_by')->nullable();
    $t->integer('max_uses')->nullable();
    $t->integer('uses_count')->default(0);
    $t->timestamps();
    $t->index(['workspace_id', 'email']);
    $t->index('expires_at');
});

// ═══════════════════════════════════════════
// 15. Projects
// ═══════════════════════════════════════════
$schema->create('projects', function (Blueprint $t) {
    $t->id();
    $t->foreignId('workspace_id')->constrained()->onDelete('cascade');
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('name', 150);
    $t->string('slug', 150);
    $t->text('description')->nullable();
    $t->enum('status', ['draft', 'generating', 'ready', 'failed'])->default('draft');
    $t->json('meta')->nullable();
    $t->timestamps();
    $t->softDeletes();
    $t->unique(['workspace_id', 'slug']);
    $t->index(['user_id', 'status']);
    $t->index('created_at');
    $t->index('deleted_at');
});

// ═══════════════════════════════════════════
// 16. Notifications
// ═══════════════════════════════════════════
$schema->create('notifications', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->enum('type', ['info', 'success', 'warning', 'error'])->default('info');
    $t->string('title', 200);
    $t->text('body')->nullable();
    $t->string('icon', 50)->nullable();
    $t->string('action_url', 500)->nullable();
    $t->timestamp('read_at')->nullable();
    $t->json('meta')->nullable();
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index(['user_id', 'read_at']);
    $t->index('created_at');
});

// ═══════════════════════════════════════════
// 17. User Widgets
// ═══════════════════════════════════════════
$schema->create('user_widgets', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('widget_key', 50);
    $t->integer('position')->default(0);
    $t->boolean('enabled')->default(true);
    $t->json('settings')->nullable();
    $t->timestamps();
    $t->unique(['user_id', 'widget_key']);
    $t->index(['user_id', 'position']);
});

// ═══════════════════════════════════════════
// 18. User Sessions
// ═══════════════════════════════════════════
$schema->create('user_sessions', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('session_id', 128)->unique();
    $t->string('ip_address', 45)->nullable();
    $t->string('user_agent', 500)->nullable();
    $t->string('device', 100)->nullable();
    $t->timestamp('last_activity')->default('CURRENT_TIMESTAMP');
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index(['user_id', 'last_activity']);
});

// ═══════════════════════════════════════════
// 19. User Settings
// ═══════════════════════════════════════════
$schema->create('user_settings', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->boolean('notify_email')->default(true);
    $t->boolean('notify_sms')->default(false);
    $t->boolean('notify_projects')->default(true);
    $t->boolean('notify_security')->default(true);
    $t->boolean('notify_newsletter')->default(false);
    $t->json('meta')->nullable();
    $t->timestamps();
    $t->unique(['user_id']);
});

// ═══════════════════════════════════════════
// 20. User AI Providers
// ═══════════════════════════════════════════
$schema->create('user_ai_providers', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained()->onDelete('cascade');
    $t->string('provider', 50);
    $t->string('name', 100);
    $t->text('api_key_enc');
    $t->string('model', 100);
    $t->boolean('is_default')->default(false);
    $t->boolean('is_active')->default(true);
    $t->datetime('last_used_at')->nullable();
    $t->text('last_error')->nullable();
    $t->timestamps();
    $t->unique(['user_id', 'provider', 'name'], 'uniq_user_provider_name');
    $t->index(['user_id', 'is_default']);
    $t->index('provider');
});

// ═══════════════════════════════════════════
// 21. Workspace Subscriptions
// ═══════════════════════════════════════════
$schema->create('workspace_subscriptions', function (Blueprint $t) {
    $t->id();
    $t->foreignId('workspace_id')->constrained()->onDelete('cascade');
    $t->string('plan', 20)->default('free');
    $t->string('status', 20)->default('active');
    $t->decimal('price', 12, 0)->default(0);
    $t->string('currency', 3)->default('IRT');
    $t->string('billing_cycle', 20)->nullable();
    $t->timestamp('starts_at')->default('CURRENT_TIMESTAMP');
    $t->timestamp('ends_at')->nullable();
    $t->json('meta')->nullable();
    $t->timestamps();
    $t->index(['workspace_id', 'status']);
});

// ═══════════════════════════════════════════
// 22. Audit Logs
// ═══════════════════════════════════════════
$schema->create('audit_logs', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('user_id')->nullable();
    $t->string('action', 100);
    $t->string('target_type', 100)->nullable();
    $t->unsignedBigInteger('target_id')->nullable();
    $t->string('ip_address', 45)->nullable();
    $t->json('meta')->nullable();
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
    $t->index('user_id');
    $t->index('action');
    $t->index(['target_type', 'target_id']);
    $t->index('created_at');
});

// ═══════════════════════════════════════════
// 23. System Settings
// ═══════════════════════════════════════════
$schema->create('system_settings', function (Blueprint $t) {
    $t->string('setting_key', 100)->primaryKey();
    $t->longText('value');
    $t->string('setting_group', 50)->default('general');
    $t->string('type', 20)->default('string');
    $t->timestamps();
    $t->index('setting_group');
});

// ═══════════════════════════════════════════
// 24. Email Templates
// ═══════════════════════════════════════════
$schema->create('email_templates', function (Blueprint $t) {
    $t->string('template_key', 100)->primaryKey();
    $t->string('subject', 200);
    $t->longText('body');
    $t->json('variables')->nullable();
    $t->boolean('is_active')->default(true);
    $t->timestamps();
});

// ═══════════════════════════════════════════
// 25. Backups
// ═══════════════════════════════════════════
$schema->create('backups', function (Blueprint $t) {
    $t->id();
    $t->string('filename', 255);
    $t->bigInteger('size')->default(0);
    $t->string('type', 20)->default('full');
    $t->string('status', 20)->default('completed');
    $t->text('notes')->nullable();
    $t->timestamp('created_at')->default('CURRENT_TIMESTAMP');
});

// ═══════════════════════════════════════════
// 26. Cache
// ═══════════════════════════════════════════
$schema->create('cache', function (Blueprint $t) {
    $t->string('key', 255)->primaryKey();
    $t->longText('value');
    $t->integer('expires_at')->default(0);
    $t->string('tags', 500)->default('');
    $t->index('expires_at');
});

// ═══════════════════════════════════════════
// 27. Jobs
// ═══════════════════════════════════════════
$schema->create('jobs', function (Blueprint $t) {
    $t->string('id', 32)->primaryKey();
    $t->string('queue', 50)->default('default');
    $t->longText('payload');
    $t->integer('attempts')->default(0);
    $t->integer('max_attempts')->default(3);
    $t->integer('backoff')->default(5);
    $t->integer('timeout')->default(60);
    $t->integer('available_at');
    $t->integer('created_at');
    $t->integer('reserved_at')->default(0);
    $t->index(['queue', 'reserved_at', 'available_at']);
});

// ═══════════════════════════════════════════
// 28. Failed Jobs
// ═══════════════════════════════════════════
$schema->create('failed_jobs', function (Blueprint $t) {
    $t->string('id', 32)->primaryKey();
    $t->string('queue', 50);
    $t->longText('payload');
    $t->longText('exception');
    $t->timestamp('failed_at')->default('CURRENT_TIMESTAMP');
    $t->index('queue');
    $t->index('failed_at');
});

echo "✅ جداول ساخته شد\n";