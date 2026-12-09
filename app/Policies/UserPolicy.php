<?php

namespace App\Policies;

use App\Enums\AdminModule;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessModule(AdminModule::Users);
    }

    public function create(User $user): bool
    {
        return $user->canAccessModule(AdminModule::Users);
    }

    public function update(User $user, User $model): bool
    {
        return $user->canAccessModule(AdminModule::Users);
    }

    /**
     * Ninguém exclui a própria conta (evita ficar sem administrador).
     */
    public function delete(User $user, User $model): bool
    {
        return $user->canAccessModule(AdminModule::Users) && $user->isNot($model);
    }
}
