<?php

use App\Http\Controllers\Site\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site público
|--------------------------------------------------------------------------
| O painel fica em routes/admin.php (prefixo /admin).
*/

Route::get('/', HomeController::class)->name('home');
