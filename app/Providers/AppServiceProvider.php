<?php

namespace App\Providers;

use App\Enums\AdminModule;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // URIs do painel em português: /admin/produtos/novo e /admin/produtos/{id}/editar.
        Route::resourceVerbs(['create' => 'novo', 'edit' => 'editar']);

        // Política de senha (seção 12).
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        // Um Gate por módulo do painel: `module:blog`, `module:quotes`...
        foreach (AdminModule::cases() as $module) {
            Gate::define($module->gate(), fn (User $user) => $user->canAccessModule($module));
        }

        ResetPassword::createUrlUsing(fn (User $user, string $token) => route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]));
    }
}
