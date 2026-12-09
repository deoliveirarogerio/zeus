<?php

namespace App\Policies;

use App\Enums\AdminModule;
use App\Models\User;

class QuoteRequestPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Quotes;
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $user->canAccessModule($this->module());
    }
}
