<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateSettingsRequest;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(SettingService $settings): Response
    {
        Gate::authorize(AdminModule::Settings->gate());

        return Inertia::render('Admin/Settings/Edit', [
            'settings' => $settings->all(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingService $settings): RedirectResponse
    {
        $settings->save($request->validated(), $request->user()->id);

        return back()->with('success', 'Configurações salvas.');
    }
}
