<?php

use Database\Seeders\CatalogSeeder;
use Database\Seeders\SlideSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed([CatalogSeeder::class, SlideSeeder::class]));

it('renderiza a home com slides, diferenciais, sobre, produtos e banner', function () {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Home')
        ->has('slides', 3)
        ->has('content.features.items', 4)
        ->where('content.about.years', now()->year - 1995)
        ->has('products', 8)
        ->has('content.banner.title')
        ->has('navCategories', 2));
});

it('renderiza as páginas institucionais', function (string $url, string $component) {
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/a-empresa', 'Site/About'],
    ['/servicos', 'Site/Services/Index'],
    ['/servicos/conserto-de-placas-eletronicas', 'Site/Services/Show'],
    ['/produtos', 'Site/Products/Index'],
    ['/produtos/indicadores', 'Site/Products/Category'],
    ['/produtos/quadros-de-comando/zeus-vvvf', 'Site/Products/Show'],
    ['/downloads', 'Site/Downloads'],
    ['/contato', 'Site/Contact'],
    ['/blog', 'Site/Blog/Index'],
]);

it('retorna 404 para serviço, categoria ou produto inexistente', function (string $url) {
    $this->get($url)->assertNotFound();
})->with([
    '/servicos/nao-existe',
    '/produtos/nao-existe',
    '/produtos/indicadores/zeus-vvvf',
]);

it('filtra produtos pela categoria', function () {
    $this->get('/produtos/quadros-de-comando')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 2)
        ->where('products.data.0.url', '/produtos/quadros-de-comando/zeus-vvvf'));
});

it('busca produtos por nome ignorando maiúsculas', function () {
    $this->get('/produtos?q=ipds')->assertInertia(fn (Assert $page) => $page->has('products.data', 4));
    $this->get('/produtos?q=anunciador')->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.slug', 'zeus-vox'));
    $this->get('/produtos?q=xyz')->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
});

it('mostra ficha técnica e relacionados da mesma categoria', function () {
    $this->get('/produtos/indicadores/ipds-20a')->assertInertia(fn (Assert $page) => $page
        ->where('product.specs.1', ['name' => 'Altura dos dígitos', 'value' => '20 mm'])
        ->has('related', 4)
        ->where('related', fn ($related) => collect($related)->every(fn ($p) => str_starts_with($p['url'], '/produtos/indicadores/'))));
});
