<?php
declare(strict_types=1);

namespace App\Database\Seeds;

use Core\Database\Database;

class PlatformSeeder
{
    public function __construct(
        protected Database $db
    ) {}

    public function run(): void
    {
        $this->seedRoles();
        $this->seedPermissions();
        $this->seedAdminUser();
        $this->seedDefaultWorkspace();
        $this->seedSystemSettings();
        $this->seedEmailTemplates();
    }

    protected function seedRoles(): void
    {
        $roles = [
            ['name' => 'super_admin', 'label' => 'مدیر ارشد', 'description' => 'دسترسی کامل به تمام بخش‌ها', 'is_system' => true, 'level' => 100],
            ['name' => 'admin', 'label' => 'مدیر', 'description' => 'مدیریت سیستم و کاربران', 'is_system' => true, 'level' => 80],
            ['name' => 'manager', 'label' => 'مدیر پروژه', 'description' => 'مدیریت پروژه‌ها و تیم', 'is_system' => true, 'level' => 50],
            ['name' => 'user', 'label' => 'کاربر', 'description' => 'کاربر عادی سیستم', 'is_system' => true, 'level' => 10],
        ];

        foreach ($roles as $role) {
            $this->db->table('roles')->insert($role);
        }
    }

    protected function seedPermissions(): void
    {
        $permissions = [
            // User Management
            ['name' => 'users.view', 'label' => 'مشاهده کاربران', 'group_name' => 'users', 'description' => 'مشاهده لیست و جزئیات کاربران', 'is_system' => true],
            ['name' => 'users.create', 'label' => 'ایجاد کاربر', 'group_name' => 'users', 'description' => 'ایجاد کاربر جدید', 'is_system' => true],
            ['name' => 'users.edit', 'label' => 'ویرایش کاربر', 'group_name' => 'users', 'description' => 'ویرایش اطلاعات کاربران', 'is_system' => true],
            ['name' => 'users.delete', 'label' => 'حذف کاربر', 'group_name' => 'users', 'description' => 'حذف کاربران', 'is_system' => true],
            ['name' => 'users.impersonate', 'label' => 'ورود به عنوان کاربر', 'group_name' => 'users', 'description' => 'ورود به حساب کاربری دیگران', 'is_system' => true],

            // Role & Permission Management
            ['name' => 'roles.view', 'label' => 'مشاهده نقش‌ها', 'group_name' => 'roles', 'description' => 'مشاهده لیست نقش‌ها', 'is_system' => true],
            ['name' => 'roles.create', 'label' => 'ایجاد نقش', 'group_name' => 'roles', 'description' => 'ایجاد نقش جدید', 'is_system' => true],
            ['name' => 'roles.edit', 'label' => 'ویرایش نقش', 'group_name' => 'roles', 'description' => 'ویرایش نقش‌ها', 'is_system' => true],
            ['name' => 'roles.delete', 'label' => 'حذف نقش', 'group_name' => 'roles', 'description' => 'حذف نقش‌ها', 'is_system' => true],
            ['name' => 'permissions.view', 'label' => 'مشاهده مجوزها', 'group_name' => 'roles', 'description' => 'مشاهده لیست مجوزها', 'is_system' => true],
            ['name' => 'permissions.assign', 'label' => 'اختصاص مجوز', 'group_name' => 'roles', 'description' => 'اختصاص مجوز به نقش', 'is_system' => true],

            // Workspace Management
            ['name' => 'workspaces.view', 'label' => 'مشاهده Workspaceها', 'group_name' => 'workspaces', 'description' => 'مشاهده لیست workspaceها', 'is_system' => true],
            ['name' => 'workspaces.create', 'label' => 'ایجاد workspace', 'group_name' => 'workspaces', 'description' => 'ایجاد workspace جدید', 'is_system' => true],
            ['name' => 'workspaces.edit', 'label' => 'ویرایش workspace', 'group_name' => 'workspaces', 'description' => 'ویرایش workspaceها', 'is_system' => true],
            ['name' => 'workspaces.delete', 'label' => 'حذف workspace', 'group_name' => 'workspaces', 'description' => 'حذف workspaceها', 'is_system' => true],
            ['name' => 'workspaces.members', 'label' => 'مدیریت اعضا', 'group_name' => 'workspaces', 'description' => 'مدیریت اعضای workspace', 'is_system' => true],

            // Project Management
            ['name' => 'projects.view', 'label' => 'مشاهده پروژه‌ها', 'group_name' => 'projects', 'description' => 'مشاهده لیست پروژه‌ها', 'is_system' => true],
            ['name' => 'projects.create', 'label' => 'ایجاد پروژه', 'group_name' => 'projects', 'description' => 'ایجاد پروژه جدید', 'is_system' => true],
            ['name' => 'projects.edit', 'label' => 'ویرایش پروژه', 'group_name' => 'projects', 'description' => 'ویرایش پروژه‌ها', 'is_system' => true],
            ['name' => 'projects.delete', 'label' => 'حذف پروژه', 'group_name' => 'projects', 'description' => 'حذف پروژه‌ها', 'is_system' => true],

            // System Settings
            ['name' => 'settings.view', 'label' => 'مشاهده تنظیمات', 'group_name' => 'settings', 'description' => 'مشاهده تنظیمات سیستم', 'is_system' => true],
            ['name' => 'settings.edit', 'label' => 'ویرایش تنظیمات', 'group_name' => 'settings', 'description' => 'ویرایش تنظیمات سیستم', 'is_system' => true],

            // Audit Logs
            ['name' => 'audit.view', 'label' => 'مشاهده لاگ‌های سیستمی', 'group_name' => 'audit', 'description' => 'مشاهده لاگ‌های بررسی', 'is_system' => true],

            // Email Templates
            ['name' => 'emails.view', 'label' => 'مشاهده قالب‌های ایمیل', 'group_name' => 'emails', 'description' => 'مشاهده لیست قالب‌های ایمیل', 'is_system' => true],
            ['name' => 'emails.edit', 'label' => 'ویرایش قالب‌های ایمیل', 'group_name' => 'emails', 'description' => 'ویرایش قالب‌های ایمیل', 'is_system' => true],

            // Backups
            ['name' => 'backups.view', 'label' => 'مشاهده بک‌آپ‌ها', 'group_name' => 'backups', 'description' => 'مشاهده لیست بک‌آپ‌ها', 'is_system' => true],
            ['name' => 'backups.create', 'label' => 'ایجاد بک‌آپ', 'group_name' => 'backups', 'description' => 'ایجاد بک‌آپ دستی', 'is_system' => true],
            ['name' => 'backups.delete', 'label' => 'حذف بک‌آپ', 'group_name' => 'backups', 'description' => 'حذف بک‌آپ‌ها', 'is_system' => true],
        ];

        foreach ($permissions as $perm) {
            $this->db->table('permissions')->insert($perm);
        }

        // Assign all permissions to super_admin
        $superAdminRoleId = $this->db->table('roles')->where('name', 'super_admin')->value('id');
        if ($superAdminRoleId) {
            $permIds = $this->db->table('permissions')->pluck('id');
            foreach ($permIds as $pid) {
                $this->db->table('permission_role')->insert([
                    'permission_id' => $pid,
                    'role_id' => $superAdminRoleId,
                ]);
            }
        }

        // Assign basic permissions to admin
        $adminRoleId = $this->db->table('roles')->where('name', 'admin')->value('id');
        if ($adminRoleId) {
            $adminPerms = [
                'users.view', 'users.create', 'users.edit', 'users.delete',
                'roles.view', 'roles.create', 'roles.edit',
                'permissions.view', 'permissions.assign',
                'workspaces.view', 'workspaces.create', 'workspaces.edit', 'workspaces.members',
                'projects.view', 'projects.create', 'projects.edit', 'projects.delete',
                'settings.view', 'settings.edit',
                'audit.view',
                'emails.view', 'emails.edit',
                'backups.view', 'backups.create',
            ];
            foreach ($adminPerms as $permName) {
                $pid = $this->db->table('permissions')->where('name', $permName)->value('id');
                if ($pid) {
                    $this->db->table('permission_role')->insert([
                        'permission_id' => $pid,
                        'role_id' => $adminRoleId,
                    ]);
                }
            }
        }

        // Assign manager permissions
        $managerRoleId = $this->db->table('roles')->where('name', 'manager')->value('id');
        if ($managerRoleId) {
            $managerPerms = [
                'users.view',
                'workspaces.view', 'workspaces.members',
                'projects.view', 'projects.create', 'projects.edit',
            ];
            foreach ($managerPerms as $permName) {
                $pid = $this->db->table('permissions')->where('name', $permName)->value('id');
                if ($pid) {
                    $this->db->table('permission_role')->insert([
                        'permission_id' => $pid,
                        'role_id' => $managerRoleId,
                    ]);
                }
            }
        }

        // Assign user permissions
        $userRoleId = $this->db->table('roles')->where('name', 'user')->value('id');
        if ($userRoleId) {
            $userPerms = [
                'projects.view', 'projects.create', 'projects.edit',
            ];
            foreach ($userPerms as $permName) {
                $pid = $this->db->table('permissions')->where('name', $permName)->value('id');
                if ($pid) {
                    $this->db->table('permission_role')->insert([
                        'permission_id' => $pid,
                        'role_id' => $userRoleId,
                    ]);
                }
            }
        }
    }

    protected function seedAdminUser(): void
    {
        // Check if admin user already exists
        $exists = $this->db->table('users')->where('email', 'admin@example.com')->exists();
        if ($exists) {
            return;
        }

        // Create admin user without Auth service (direct password hashing)
        $passwordHash = password_hash('password123', PASSWORD_BCRYPT, ['cost' => 12]);

        $user = \App\Models\User::create([
            'name' => 'مدیر سیستم',
            'email' => 'admin@example.com',
            'password' => $passwordHash,
            'is_active' => true,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ]);

        // Assign super_admin role
        $superAdminRoleId = $this->db->table('roles')->where('name', 'super_admin')->value('id');
        if ($superAdminRoleId && $user) {
            $this->db->table('user_roles')->insert([
                'user_id' => $user->getKey(),
                'role_id' => $superAdminRoleId,
                'assigned_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function seedDefaultWorkspace(): void
    {
        $userId = $this->db->table('users')->where('email', 'admin@example.com')->value('id');
        if (!$userId) return;

        $exists = $this->db->table('workspaces')->where('slug', 'default')->exists();
        if ($exists) return;

        $workspaceId = $this->db->table('workspaces')->insert([
            'name' => 'Workspace پیش‌فرض',
            'slug' => 'default',
            'owner_id' => $userId,
            'plan' => 'free',
            'is_personal' => true,
            'settings' => json_encode(['timezone' => 'Asia/Tehran', 'locale' => 'fa']),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Add owner as member
        $this->db->table('workspace_user')->insert([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function seedSystemSettings(): void
    {
        $settings = [
            ['setting_key' => 'app.name', 'value' => 'Anvil Framework', 'setting_group' => 'general', 'type' => 'string'],
            ['setting_key' => 'app.url', 'value' => 'http://localhost', 'setting_group' => 'general', 'type' => 'string'],
            ['setting_key' => 'app.timezone', 'value' => 'Asia/Tehran', 'setting_group' => 'general', 'type' => 'string'],
            ['setting_key' => 'app.locale', 'value' => 'fa', 'setting_group' => 'general', 'type' => 'string'],
            ['setting_key' => 'app.maintenance_mode', 'value' => 'false', 'setting_group' => 'general', 'type' => 'boolean'],
            ['setting_key' => 'mail.driver', 'value' => 'log', 'setting_group' => 'mail', 'type' => 'string'],
            ['setting_key' => 'mail.from_address', 'value' => 'noreply@example.com', 'setting_group' => 'mail', 'type' => 'string'],
            ['setting_key' => 'mail.from_name', 'value' => 'Anvil Framework', 'setting_group' => 'mail', 'type' => 'string'],
            ['setting_key' => 'cache.default', 'value' => 'file', 'setting_group' => 'cache', 'type' => 'string'],
            ['setting_key' => 'session.driver', 'value' => 'file', 'setting_group' => 'session', 'type' => 'string'],
            ['setting_key' => 'queue.default', 'value' => 'database', 'setting_group' => 'queue', 'type' => 'string'],
            ['setting_key' => 'storage.default', 'value' => 'local', 'setting_group' => 'storage', 'type' => 'string'],
        ];

        foreach ($settings as $setting) {
            $exists = $this->db->table('system_settings')
                ->where('setting_key', $setting['setting_key'])
                ->exists();
            if (!$exists) {
                $this->db->table('system_settings')->insert($setting);
            }
        }
    }

    protected function seedEmailTemplates(): void
    {
        $templates = [
            [
                'template_key' => 'welcome',
                'subject' => 'خوش آمدید به {{app_name}}',
                'body' => "<h1>خوش آمدید {{name}}!</h1><p>حساب کاربری شما با موفقیت ایجاد شد.</p><p>برای فعال‌سازی ایمیل خود، روی لینک زیر کلیک کنید:</p><p><a href=\"{{verification_url}}\">فعال‌سازی ایمیل</a></p>",
                'variables' => json_encode(['name', 'verification_url', 'app_name']),
                'is_active' => true,
            ],
            [
                'template_key' => 'password_reset',
                'subject' => 'بازنشانی رمز عبور',
                'body' => "<h1>درخواست بازنشانی رمز عبور</h1><p>برای بازنشانی رمز عبور خود، روی لینک زیر کلیک کنید:</p><p><a href=\"{{reset_url}}\">بازنشانی رمز عبور</a></p><p>این لینک تا {{expires_in}} دقیقه معتبر است.</p>",
                'variables' => json_encode(['reset_url', 'expires_in']),
                'is_active' => true,
            ],
            [
                'template_key' => 'email_verification',
                'subject' => 'تایید آدرس ایمیل',
                'body' => "<h1>تایید ایمیل</h1><p>برای تایید آدرس ایمیل خود، روی لینک زیر کلیک کنید:</p><p><a href=\"{{verification_url}}\">تایید ایمیل</a></p>",
                'variables' => json_encode(['verification_url']),
                'is_active' => true,
            ],
            [
                'template_key' => 'workspace_invitation',
                'subject' => 'دعوت به {{workspace_name}}',
                'body' => "<h1>شما به workspace {{workspace_name}} دعوت شده‌اید</h1><p>{{inviter_name}} شما را به workspace {{workspace_name}} دعوت کرده است.</p><p><a href=\"{{accept_url}}\">پذیرش دعوت</a></p>",
                'variables' => json_encode(['workspace_name', 'inviter_name', 'accept_url']),
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            $exists = $this->db->table('email_templates')
                ->where('template_key', $template['template_key'])
                ->exists();
            if (!$exists) {
                $this->db->table('email_templates')->insert($template);
            }
        }
    }
}