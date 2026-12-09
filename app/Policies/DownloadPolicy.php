<?php

namespace App\Policies;

use App\Enums\AdminModule;

class DownloadPolicy extends ModulePolicy
{
    protected function module(): AdminModule
    {
        return AdminModule::Downloads;
    }
}
