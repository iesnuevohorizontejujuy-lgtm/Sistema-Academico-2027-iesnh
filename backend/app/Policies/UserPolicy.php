<?php

namespace App\Policies;

use App\Models\User;
use App\Support\BackendRoleAssignments;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return BackendRoleAssignments::canManageUser($user);
    }

    public function view(User $user, User $model): bool
    {
        return BackendRoleAssignments::canManageUser($user, $model);
    }

    public function create(User $user): bool
    {
        return BackendRoleAssignments::canManageUser($user);
    }

    public function update(User $user, User $model): bool
    {
        return BackendRoleAssignments::canManageUser($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return BackendRoleAssignments::canManageUser($user, $model) && ! $user->is($model);
    }
}
