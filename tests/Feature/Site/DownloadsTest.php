<?php

use App\Enums\DownloadType;
use App\Models\Download;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake(Download::disk()));

it('lista downloads ativos e filtra por tipo e produto', function () {
    $product = Product::factory()->create(['slug' => 'zeus-vvvf']);
    Download::factory()->withFile()->create(['title' => 'Manual Zeus'])->products()->attach($product);
    Download::factory()->create(['title' => 'Catálogo', 'type' => DownloadType::Catalog]);
    Download::factory()->create(['title' => 'Oculto', 'active' => false]);

    $this->get('/downloads')->assertInertia(fn (Assert $page) => $page
        ->component('Site/Downloads')
        ->has('downloads', 2)
        ->has('types', 2)
        ->has('products', 1));

    $this->get('/downloads?tipo=catalog')->assertInertia(fn (Assert $page) => $page->has('downloads', 1)->where('downloads.0.title', 'Catálogo'));
    $this->get('/downloads?produto=zeus-vvvf')->assertInertia(fn (Assert $page) => $page->has('downloads', 1)->where('downloads.0.title', 'Manual Zeus'));
});

it('entrega o arquivo com o nome original e conta o download', function () {
    $download = Download::factory()->withFile('manual-zeus.pdf')->create();

    $this->get("/downloads/{$download->id}")
        ->assertOk()
        ->assertDownload('manual-zeus.pdf');

    expect($download->fresh()->downloads_count)->toBe(1);
});

it('retorna 404 para download inativo ou sem arquivo', function () {
    $inactive = Download::factory()->withFile()->create(['active' => false]);
    $withoutFile = Download::factory()->create();

    $this->get("/downloads/{$inactive->id}")->assertNotFound();
    $this->get("/downloads/{$withoutFile->id}")->assertNotFound();
});

it('lista os downloads ativos na página do produto', function () {
    $product = Product::factory()->create();
    $product->downloads()->attach(Download::factory()->withFile()->create(['title' => 'Manual']));
    $product->downloads()->attach(Download::factory()->create(['active' => false]));

    $this->get($product->load('category')->url())->assertInertia(fn (Assert $page) => $page
        ->has('product.downloads', 1)
        ->where('product.downloads.0.title', 'Manual'));
});
