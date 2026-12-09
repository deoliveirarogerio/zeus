<?php

namespace App\Policies;

use App\Enums\AdminModule;

class BlogTagPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Blog;
    }
}
