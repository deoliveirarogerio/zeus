<?php

use App\Http\Controllers\Admin\Account\PasswordController;
use App\Http\Controllers\Admin\Account\ProfileController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\Auth\NewPasswordController;
use App\Http\Controllers\Admin\Auth\PasswordResetLinkController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Painel administrativo (/admin)
|--------------------------------------------------------------------------
| URIs em português; nomes de rota em inglês (admin.*).
| Carregado em bootstrap/app.php com o grupo `web` + DisableInertiaSsr.
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:admin-login');

    Route::get('esqueci-a-senha', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('esqueci-a-senha', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('redefinir-senha/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('redefinir-senha', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth', 'verified', 'active'])->name('admin.')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('minha-conta', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('minha-conta', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('minha-conta/senha', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('minha-conta/senha', [PasswordController::class, 'update'])->name('password.update');

    Route::resource('usuarios', UserController::class)
        ->except('show')
        ->parameters(['usuarios' => 'user'])
        ->names('users');

    Route::get('configuracoes', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('configuracoes', [SettingController::class, 'update'])->name('settings.update');
});
