<?php

namespace App\Policies;

use App\Enums\AdminModule;

class BlogCategoryPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Blog;
    }
}
