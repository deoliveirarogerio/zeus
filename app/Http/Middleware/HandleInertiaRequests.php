<?php

namespace App\Http\Middleware;

use App\Enums\AdminModule;
use App\Services\SettingService;
use App\Services\SiteContentService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * Template raiz carregado na primeira visita.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props globais compartilhadas com todas as páginas.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => fn () => $request->user()
                    ? [
                        ...$request->user()->only(['id', 'name', 'email']),
                        'role' => $request->user()->role->value,
                        'role_label' => $request->user()->role->label(),
                    ]
                    : null,
                // Módulos do painel liberados para o usuário (filtra o menu).
                'modules' => fn () => $request->user()
                    ? array_map(fn (AdminModule $m) => $m->value, $request->user()->role->modules())
                    : [],
            ],
            // Dados de contato, endereço e redes (editáveis em /admin/configuracoes).
            'site' => fn () => app(SettingService::class)->all(),
            // Categorias do submenu Produtos e do rodapé.
            'navCategories' => fn () => app(SiteContentService::class)->navCategories(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ziggy' => fn (): array => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
