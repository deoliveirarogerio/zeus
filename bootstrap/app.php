<?php

use App\Http\Middleware\CaptureMarketingSource;
use App\Http\Middleware\DisableInertiaSsr;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

            // Pedidos de orçamento: 5 por minuto e 20 por dia por IP (seção 12).
            RateLimiter::for('quote', fn (Request $request) => [
                Limit::perMinute(5)->by('quote-min:'.$request->ip()),
                Limit::perDay(20)->by('quote-day:'.$request->ip()),
            ]);

            Route::middleware(['web', DisableInertiaSsr::class])
                ->prefix('admin')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            CaptureMarketingSource::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Painel: registro que não existe mais (ex.: excluído em outra aba ou por outra pessoa).
        // Em vez da página 404, volta para a tela anterior (que é recarregada) com um aviso.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $e->getPrevious() instanceof ModelNotFoundException || ! $request->is('admin', 'admin/*') || ! $request->user()) {
                return null;
            }

            $referer = $request->headers->get('referer') ? url($request->headers->get('referer')) : '';
            $target = str_starts_with($referer, url('/admin')) && $referer !== $request->fullUrl()
                ? $referer
                : route('admin.dashboard');

            return redirect()->to($target, 303)
                ->with('error', 'Este registro não existe mais (pode ter sido excluído). A tela foi atualizada.');
        });
    })->create();
