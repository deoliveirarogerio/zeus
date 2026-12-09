<?php

namespace App\Policies;

use App\Enums\AdminModule;
use App\Models\User;

/**
 * Policy padrão de um módulo do painel: quem acessa o módulo pode listar, criar, editar e excluir.
 */
abstract class ModulePolicy
{
    abstract protected function module(): AdminModule;

    public function viewAny(User $user): bool
    {
        return $user->canAccessModule($this->module());
    }

    public function create(User $user): bool
    {
        return $user->canAccessModule($this->module());
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $user->canAccessModule($this->module());
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $user->canAccessModule($this->module());
    }
}
