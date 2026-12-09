<?php

use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\DownloadController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site público (seção 9). O painel fica em routes/admin.php (prefixo /admin).
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::get('a-empresa', [PageController::class, 'about'])->name('about');
Route::get('servicos', [PageController::class, 'services'])->name('services.index');
Route::get('servicos/{slug}', [PageController::class, 'service'])->name('services.show');

Route::get('produtos', [ProductController::class, 'index'])->name('products.index');
Route::get('produtos/{category}', [ProductController::class, 'category'])->name('products.category');
Route::get('produtos/{category}/{product}', [ProductController::class, 'show'])->name('products.show');

Route::get('downloads', [DownloadController::class, 'index'])->name('downloads.index');
Route::get('downloads/{download}', [DownloadController::class, 'show'])
    ->middleware('throttle:30,1')
    ->whereNumber('download')
    ->name('downloads.show');
Route::get('contato', [ContactController::class, 'show'])->name('contact');
