<?php

namespace App\Policies;

use App\Enums\AdminModule;

class ProductCategoryPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Products;
    }
}
