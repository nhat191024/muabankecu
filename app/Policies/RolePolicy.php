<?php

namespace App\Policies;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Spatie\Permission\Models\Role;

/**
 * Roles are managed by super admins only. The super admin role itself cannot be
 * renamed or deleted, otherwise everyone would lose access.
 */
class RolePolicy
{
    public function viewAny(User $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Role');
    }

    public function view(User $authUser, Role $role): bool
    {
        return $this->allows($authUser, 'View:Role');
    }

    public function create(User $authUser): bool
    {
        return $this->allows($authUser, 'Create:Role');
    }

    public function update(User $authUser, Role $role): bool
    {
        return $this->allows($authUser, 'Update:Role') && $role->name !== Utils::getSuperAdminName();
    }

    public function delete(User $authUser, Role $role): bool
    {
        return $this->allows($authUser, 'Delete:Role') && $role->name !== Utils::getSuperAdminName();
    }

    /**
     * Bulk deletion would skip the protection of the super admin role.
     */
    public function deleteAny(): bool
    {
        return false;
    }

    private function allows(User $authUser, string $permission): bool
    {
        return $authUser->isSuperAdmin() && $authUser->can($permission);
    }
}
