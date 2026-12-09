<?php

namespace App\Policies;

use App\Enums\AdminModule;

class ProductPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Products;
    }
}
