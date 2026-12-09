<?php

namespace App\Policies;

use App\Enums\AdminModule;

class SlidePolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Slides;
    }
}
