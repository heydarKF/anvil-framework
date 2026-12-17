<?php
declare(strict_types=1);

use Core\Database\Blueprint;
use Core\Database\Migration;
use Core\Database\Schema;

return new class extends Migration
{
    public function up(Schema $schema): void
    {
        // ═══════════════════════════════════════════
        // 1. Users
        // ═══════════════════════════════════════════
        $schema->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->json('meta')->nullable();

            $table->text('bio')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->string('avatar_thumb', 255)->nullable();
            $table->string('avatar_medium', 255)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'deleted_at']);
            $table->index('email_verified_at');
            $table->index('created_at');
        });

        // ═══════════════════════════════════════════
        // 2. Profiles
        // ═══════════════════════════════════════════
        $schema->create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('avatar')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        // ═══════════════════════════════════════════
        // 3. Posts
        // ═══════════════════════════════════════════
        $schema->create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('body')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->integer('views')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // ═══════════════════════════════════════════
        // 4. Comments
        // ═══════════════════════════════════════════
        $schema->create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('body');
            $table->timestamps();
        });

        // ═══════════════════════════════════════════
        // 5. Roles
        // ═══════════════════════════════════════════
        $schema->create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('label', 100);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->tinyInteger('level')->default(0);
            $table->timestamps();
            $table->index('level');
        });

        // ═══════════════════════════════════════════
        // 6. Permissions
        // ═══════════════════════════════════════════
        $schema->create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('label', 150);
            $table->string('group_name', 50)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
            $table->index('group_name');
        });

        // ═══════════════════════════════════════════
        // 7. User ↔ Roles
        // ═══════════════════════════════════════════
        $schema->create('user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->default('CURRENT_TIMESTAMP');
            $table->timestamp('expires_at')->nullable();
            $table->primary(['user_id', 'role_id']);
            $table->index('role_id');
            $table->index('expires_at');
        });

        // ═══════════════════════════════════════════
        // 8. Permission ↔ Role
        // ═══════════════════════════════════════════
        $schema->create('permission_role', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
            $table->index('role_id');
        });

        // ═══════════════════════════════════════════
        // 9. Rate Limits
        // ═══════════════════════════════════════════
        $schema->create('rate_limits', function (Blueprint $table) {
            $table->id();
            $table->string('key_hash', 64)->unique();
            $table->integer('attempts')->default(1);
            $table->datetime('expires_at');
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index('expires_at');
        });

        // ═══════════════════════════════════════════
        // 10. Remember Tokens
        // ═══════════════════════════════════════════
        $schema->create('remember_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token_hash', 64)->unique();
            $table->datetime('expires_at');
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index('user_id');
        });

        // ═══════════════════════════════════════════
        // 11. Email Verifications
        // ═══════════════════════════════════════════
        $schema->create('email_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('token_hash', 64)->unique();
            $table->datetime('expires_at');
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index('user_id');
            $table->index('expires_at');
        });

        // ═══════════════════════════════════════════
        // 12. Workspaces
        // ═══════════════════════════════════════════
        $schema->create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedBigInteger('owner_id');
            $table->string('plan', 20)->default('free');
            $table->boolean('is_personal')->default(false);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('owner_id');
            $table->index('plan');
            $table->index('is_personal');
            $table->index('deleted_at');
        });

        // ═══════════════════════════════════════════
        // 13. Workspace ↔ User
        // ═══════════════════════════════════════════
        $schema->create('workspace_user', function (Blueprint $table) {
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20)->default('member');
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->primary(['workspace_id', 'user_id']);
            $table->index('user_id');
            $table->index(['workspace_id', 'role']);
            $table->index('status');
        });

        // ═══════════════════════════════════════════
        // 14. Workspace Invitations
        // ═══════════════════════════════════════════
        $schema->create('workspace_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->onDelete('cascade');
            $table->string('email', 191)->nullable();
            $table->string('role', 20)->default('member');
            $table->string('token_hash', 64)->unique();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->unsignedBigInteger('accepted_by')->nullable();
            $table->integer('max_uses')->nullable();
            $table->integer('uses_count')->default(0);
            $table->timestamps();
            $table->index(['workspace_id', 'email']);
            $table->index('expires_at');
        });

        // ═══════════════════════════════════════════
        // 15. Projects
        // ═══════════════════════════════════════════
        $schema->create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name', 150);
            $table->string('slug', 150);
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'generating', 'ready', 'failed'])->default('draft');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['workspace_id', 'slug']);
            $table->index(['user_id', 'status']);
            $table->index('created_at');
            $table->index('deleted_at');
        });

        // ═══════════════════════════════════════════
        // 16. Notifications
        // ═══════════════════════════════════════════
        $schema->create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['info', 'success', 'warning', 'error'])->default('info');
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('icon', 50)->nullable();
            $table->string('action_url', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['user_id', 'read_at']);
            $table->index('created_at');
        });

        // ═══════════════════════════════════════════
        // 17. User Widgets
        // ═══════════════════════════════════════════
        $schema->create('user_widgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('widget_key', 50);
            $table->integer('position')->default(0);
            $table->boolean('enabled')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'widget_key']);
            $table->index(['user_id', 'position']);
        });

        // ═══════════════════════════════════════════
        // 18. User Sessions
        // ═══════════════════════════════════════════
        $schema->create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('session_id', 128)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('device', 100)->nullable();
            $table->timestamp('last_activity')->default('CURRENT_TIMESTAMP');
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index(['user_id', 'last_activity']);
        });

        // ═══════════════════════════════════════════
        // 19. User Settings
        // ═══════════════════════════════════════════
        $schema->create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_sms')->default(false);
            $table->boolean('notify_projects')->default(true);
            $table->boolean('notify_security')->default(true);
            $table->boolean('notify_newsletter')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['user_id']);
        });

        // ═══════════════════════════════════════════
        // 20. User AI Providers
        // ═══════════════════════════════════════════
        $schema->create('user_ai_providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('provider', 50);
            $table->string('name', 100);
            $table->text('api_key_enc');
            $table->string('model', 100);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->datetime('last_used_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'provider', 'name'], 'uniq_user_provider_name');
            $table->index(['user_id', 'is_default']);
            $table->index('provider');
        });

        // ═══════════════════════════════════════════
        // 21. Workspace Subscriptions
        // ═══════════════════════════════════════════
        $schema->create('workspace_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->onDelete('cascade');
            $table->string('plan', 20)->default('free');
            $table->string('status', 20)->default('active');
            $table->decimal('price', 12, 0)->default(0);
            $table->string('currency', 3)->default('IRT');
            $table->string('billing_cycle', 20)->nullable();
            $table->timestamp('starts_at')->default('CURRENT_TIMESTAMP');
            $table->timestamp('ends_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'status']);
        });

        // ═══════════════════════════════════════════
        // 22. Audit Logs
        // ═══════════════════════════════════════════
        $schema->create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
            $table->index('user_id');
            $table->index('action');
            $table->index(['target_type', 'target_id']);
            $table->index('created_at');
        });

        // ═══════════════════════════════════════════
        // 23. System Settings
        // ═══════════════════════════════════════════
        $schema->create('system_settings', function (Blueprint $table) {
            $table->string('setting_key', 100)->primaryKey();
            $table->longText('value');
            $table->string('setting_group', 50)->default('general');
            $table->string('type', 20)->default('string');
            $table->timestamps();
            $table->index('setting_group');
        });

        // ═══════════════════════════════════════════
        // 24. Email Templates
        // ═══════════════════════════════════════════
        $schema->create('email_templates', function (Blueprint $table) {
            $table->string('template_key', 100)->primaryKey();
            $table->string('subject', 200);
            $table->longText('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ═══════════════════════════════════════════
        // 25. Backups
        // ═══════════════════════════════════════════
        $schema->create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename', 255);
            $table->bigInteger('size')->default(0);
            $table->string('type', 20)->default('full');
            $table->string('status', 20)->default('completed');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->default('CURRENT_TIMESTAMP');
        });

        // ═══════════════════════════════════════════
        // 26. Cache
        // ═══════════════════════════════════════════
        $schema->create('cache', function (Blueprint $table) {
            $table->string('key', 255)->primaryKey();
            $table->longText('value');
            $table->integer('expires_at')->default(0);
            $table->string('tags', 500)->default('');
            $table->index('expires_at');
        });

        // ═══════════════════════════════════════════
        // 27. Jobs
        // ═══════════════════════════════════════════
        $schema->create('jobs', function (Blueprint $table) {
            $table->string('id', 32)->primaryKey();
            $table->string('queue', 50)->default('default');
            $table->longText('payload');
            $table->integer('attempts')->default(0);
            $table->integer('max_attempts')->default(3);
            $table->integer('backoff')->default(5);
            $table->integer('timeout')->default(60);
            $table->integer('available_at');
            $table->integer('created_at');
            $table->integer('reserved_at')->default(0);
            $table->index(['queue', 'reserved_at', 'available_at']);
        });

        // ═══════════════════════════════════════════
        // 28. Failed Jobs
        // ═══════════════════════════════════════════
        $schema->create('failed_jobs', function (Blueprint $table) {
            $table->string('id', 32)->primaryKey();
            $table->string('queue', 50);
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->default('CURRENT_TIMESTAMP');
            $table->index('queue');
            $table->index('failed_at');
        });

        // ═══════════════════════════════════════════
        // Migrations table (created by Migrator)
        // ═══════════════════════════════════════════
        // The Migrator class automatically creates the 'migrations' table
    }

    public function down(Schema $schema): void
    {
        // Drop in reverse order to respect foreign key constraints
        $tables = [
            'failed_jobs',
            'jobs',
            'cache',
            'backups',
            'email_templates',
            'system_settings',
            'audit_logs',
            'workspace_subscriptions',
            'user_ai_providers',
            'user_settings',
            'user_sessions',
            'user_widgets',
            'notifications',
            'projects',
            'workspace_invitations',
            'workspace_user',
            'workspaces',
            'email_verifications',
            'remember_tokens',
            'rate_limits',
            'permission_role',
            'user_roles',
            'permissions',
            'roles',
            'comments',
            'posts',
            'profiles',
            'users',
        ];

        foreach ($tables as $table) {
            $schema->dropIfExists($table);
        }
    }
};