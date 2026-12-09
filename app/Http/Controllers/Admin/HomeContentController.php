<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Home\UpdateHomeContentRequest;
use App\Models\Setting;
use App\Services\HomeContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página inicial do site: textos, imagens e seções visíveis (Etapa 6). Os slides têm módulo próprio.
 */
class HomeContentController extends Controller
{
    public function edit(HomeContentService $home): Response
    {
        Gate::authorize(AdminModule::Pages->gate());

        $setting = Setting::query()->with('updatedBy:id,name')->find(HomeContentService::KEY);

        return Inertia::render('Admin/Home/Edit', [
            'content' => $home->all(),
            'images' => $home->imageUrls(),
            'icons' => collect(HomeContentService::ICONS)->map(fn (string $label, string $value) => compact('value', 'label'))->values(),
            'updated' => $setting ? [
                'at' => $setting->updated_at?->format('d/m/Y H:i'),
                'by' => $setting->updatedBy?->name,
            ] : null,
        ]);
    }

    public function update(UpdateHomeContentRequest $request, HomeContentService $home): RedirectResponse
    {
        $home->save($request->sections(), $request->uploads(), $request->removals(), $request->user()->id);

        return back()->with('success', 'Página inicial salva. As mudanças já estão no site.');
    }
}
