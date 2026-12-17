<?php
declare(strict_types=1);

namespace Core\Auth;

use Core\Database\Database;

class Rbac
{
    public function __construct(
        private Database $db,
        private string $rolesTable          = 'roles',
        private string $permissionsTable    = 'permissions',
        private string $roleUserTable       = 'user_roles',
        private string $permissionRoleTable = 'permission_role'
    ) {}

    // ─── Read ───
    public function roles(int|string $userId): array
    {
        $rows = $this->db->table($this->rolesTable . ' AS r')
            ->select(['r.name'])
            ->join($this->roleUserTable . ' AS ru', 'ru.role_id', '=', 'r.id')
            ->where('ru.user_id', $userId)
            ->get();

        return array_column($rows, 'name');
    }

    public function permissions(int|string $userId): array
    {
        $rows = $this->db->table($this->permissionsTable . ' AS p')
            ->select(['p.name'])
            ->join($this->permissionRoleTable . ' AS pr', 'pr.permission_id', '=', 'p.id')
            ->join($this->roleUserTable . ' AS ru', 'ru.role_id', '=', 'pr.role_id')
            ->where('ru.user_id', $userId)
            ->get();

        return array_values(array_unique(array_column($rows, 'name')));
    }

    // ─── Checks ───
    public function hasRole(int|string $userId, string $role): bool
    {
        return in_array($role, $this->roles($userId), true);
    }

    public function hasAnyRole(int|string $userId, array $roles): bool
    {
        return count(array_intersect($roles, $this->roles($userId))) > 0;
    }

    public function hasAllRoles(int|string $userId, array $roles): bool
    {
        return count(array_diff($roles, $this->roles($userId))) === 0;
    }

    public function hasPermission(int|string $userId, string $permission): bool
    {
        return in_array($permission, $this->permissions($userId), true);
    }

    public function hasAnyPermission(int|string $userId, array $permissions): bool
    {
        return count(array_intersect($permissions, $this->permissions($userId))) > 0;
    }

    // ─── Mutation ───
    public function assignRole(int|string $userId, int|string $roleId): void
    {
        $exists = $this->db->table($this->roleUserTable)
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->exists();
        if ($exists) return;

        $this->db->table($this->roleUserTable)->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }

    public function revokeRole(int|string $userId, int|string $roleId): void
    {
        $this->db->table($this->roleUserTable)
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->delete();
    }

    public function assignPermissionToRole(int|string $roleId, int|string $permissionId): void
    {
        $exists = $this->db->table($this->permissionRoleTable)
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId)
            ->exists();
        if ($exists) return;

        $this->db->table($this->permissionRoleTable)->insert([
            'role_id'       => $roleId,
            'permission_id' => $permissionId,
        ]);
    }

    public function revokePermissionFromRole(int|string $roleId, int|string $permissionId): void
    {
        $this->db->table($this->permissionRoleTable)
            ->where('role_id', $roleId)
            ->where('permission_id', $permissionId)
            ->delete();
    }
}