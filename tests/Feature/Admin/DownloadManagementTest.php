<?php

use App\Models\Download;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(Download::disk()));

it('libera downloads para administrador e editor e nega ao comercial', function () {
    $this->actingAs(User::factory()->create())->get('/admin/downloads')->assertOk();
    $this->actingAs(User::factory()->editor()->create())->get('/admin/downloads')->assertOk();
    $this->actingAs(User::factory()->commercial()->create())->get('/admin/downloads')->assertForbidden();
    $this->actingAs(User::factory()->commercial()->create())->post('/admin/downloads', [])->assertForbidden();
});

it('envia arquivo para disco privado com nome gerado e vincula produtos', function () {
    $editor = User::factory()->editor()->create();
    $product = Product::factory()->create();

    $this->actingAs($editor)->post('/admin/downloads', [
        'title' => 'Manual do Zeus VVVF',
        'type' => 'manual',
        'active' => 1,
        'file' => UploadedFile::fake()->create('Manual Zeus.pdf', 120, 'application/pdf'),
        'product_ids' => [$product->id],
    ])->assertRedirect('/admin/downloads');

    $download = Download::firstOrFail();
    expect($download->original_name)->toBe('Manual Zeus.pdf')
        ->and($download->file_path)->not->toContain('Manual')
        ->and($download->products()->pluck('products.id')->all())->toBe([$product->id]);

    Storage::disk(Download::disk())->assertExists($download->file_path);
});

it('troca e remove o arquivo apagando o anterior', function () {
    $admin = User::factory()->create();
    $download = Download::factory()->withFile()->create();
    $old = $download->fresh()->file_path;

    $this->actingAs($admin)->put("/admin/downloads/{$download->id}", [
        'title' => $download->title,
        'type' => 'catalog',
        'file' => UploadedFile::fake()->create('catalogo.pdf', 50, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    Storage::disk(Download::disk())->assertMissing($old);
    $new = $download->fresh()->file_path;
    Storage::disk(Download::disk())->assertExists($new);

    $this->actingAs($admin)->put("/admin/downloads/{$download->id}", ['title' => $download->title, 'type' => 'catalog', 'remove_file' => 1]);

    Storage::disk(Download::disk())->assertMissing($new);
    expect($download->fresh()->file_path)->toBeNull();
});

it('recusa tipos de arquivo não permitidos', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/downloads', [
        'title' => 'Script',
        'type' => 'software',
        'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
    ])->assertSessionHasErrors('file');
});

it('apaga o arquivo ao excluir o download', function () {
    $admin = User::factory()->create();
    $download = Download::factory()->withFile()->create();
    $path = $download->fresh()->file_path;

    $this->actingAs($admin)->delete("/admin/downloads/{$download->id}")->assertSessionHas('success');

    Storage::disk(Download::disk())->assertMissing($path);
    expect(Download::count())->toBe(0);
});
