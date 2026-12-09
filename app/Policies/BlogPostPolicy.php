<?php

namespace App\Policies;

use App\Enums\AdminModule;

class BlogPostPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Blog;
    }
}
