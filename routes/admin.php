<?php

use App\Http\Controllers\Admin\Account\PasswordController;
use App\Http\Controllers\Admin\Account\ProfileController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\Auth\NewPasswordController;
use App\Http\Controllers\Admin\Auth\PasswordResetLinkController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DownloadController;
use App\Http\Controllers\Admin\HomeContentController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\QuoteRequestController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SlideController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UploadController;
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

    Route::get('orcamentos/exportar', [QuoteRequestController::class, 'export'])->name('quote-requests.export');
    Route::get('orcamentos/anexos/{attachment}', [QuoteRequestController::class, 'attachment'])->name('quote-requests.attachments.show');
    Route::resource('orcamentos', QuoteRequestController::class)
        ->only(['index', 'show', 'update', 'destroy'])
        ->parameters(['orcamentos' => 'quote_request'])
        ->names('quote-requests');

    Route::put('slides/ordem', [SlideController::class, 'reorder'])->name('slides.reorder');
    Route::resource('slides', SlideController::class)
        ->except('show')
        ->names('slides');

    Route::post('produtos/lote', [ProductController::class, 'bulk'])->name('products.bulk');
    Route::resource('produtos', ProductController::class)
        ->except('show')
        ->parameters(['produtos' => 'product'])
        ->names('products');
    Route::post('produtos/{product}/fotos', [ProductImageController::class, 'store'])->name('products.images.store');
    Route::put('produtos/{product}/fotos/ordem', [ProductImageController::class, 'reorder'])->name('products.images.reorder');
    Route::patch('fotos-de-produto/{image}', [ProductImageController::class, 'update'])->name('products.images.update');
    Route::delete('fotos-de-produto/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');

    Route::resource('categorias-de-produtos', ProductCategoryController::class)
        ->except('show')
        ->parameters(['categorias-de-produtos' => 'product_category'])
        ->names('product-categories');

    Route::resource('blog/artigos', PostController::class)
        ->except('show')
        ->parameters(['artigos' => 'post'])
        ->names('posts');
    Route::resource('blog/categorias', PostCategoryController::class)
        ->except('show')
        ->parameters(['categorias' => 'blog_category'])
        ->names('post-categories');
    Route::get('blog/tags', [TagController::class, 'index'])->name('tags.index');
    Route::put('blog/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('blog/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

    Route::post('uploads/imagem', [UploadController::class, 'store'])->middleware('throttle:60,1')->name('uploads.store');

    Route::resource('downloads', DownloadController::class)
        ->except('show')
        ->names('downloads');

    Route::get('pagina-inicial', [HomeContentController::class, 'edit'])->name('home.edit');
    Route::put('pagina-inicial', [HomeContentController::class, 'update'])->name('home.update');

    Route::get('configuracoes', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('configuracoes', [SettingController::class, 'update'])->name('settings.update');
});
