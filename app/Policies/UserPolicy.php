<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:User');
    }

    public function view(User $authUser): bool
    {
        return $authUser->can('View:User');
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:User');
    }

    public function update(User $authUser, User $user): bool
    {
        return $authUser->can('Update:User') && $this->mayManage($authUser, $user);
    }

    public function delete(User $authUser, User $user): bool
    {
        return $authUser->can('Delete:User') && ! $authUser->is($user) && $this->mayManage($authUser, $user);
    }

    /**
     * Bulk deletion would skip the per-account rules above.
     */
    public function deleteAny(): bool
    {
        return false;
    }

    /**
     * Only a super admin may change another super admin.
     */
    private function mayManage(User $authUser, User $user): bool
    {
        return $authUser->isSuperAdmin() || ! $user->isSuperAdmin();
    }
}
