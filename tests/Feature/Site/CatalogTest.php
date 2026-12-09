<?php

use App\Models\Product;
use App\Models\ProductCategory;
use Inertia\Testing\AssertableInertia as Assert;

it('não mostra produto inativo nem produto de categoria inativa', function () {
    $category = ProductCategory::factory()->create(['slug' => 'comandos']);
    $hiddenCategory = ProductCategory::factory()->inactive()->create(['slug' => 'oculta']);

    Product::factory()->for($category, 'category')->create(['name' => 'Visível']);
    Product::factory()->for($category, 'category')->inactive()->create(['name' => 'Inativo', 'slug' => 'inativo']);
    Product::factory()->for($hiddenCategory, 'category')->create(['name' => 'Em categoria oculta', 'slug' => 'em-oculta']);

    $this->get('/produtos')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.name', 'Visível'));

    $this->get('/produtos/comandos/inativo')->assertNotFound();
    $this->get('/produtos/oculta')->assertNotFound();
    $this->get('/produtos/oculta/em-oculta')->assertNotFound();
});

it('lista na categoria principal também os produtos das subcategorias', function () {
    $root = ProductCategory::factory()->create(['slug' => 'indicadores']);
    $child = ProductCategory::factory()->create(['slug' => 'setas', 'parent_id' => $root->id]);

    Product::factory()->for($root, 'category')->create();
    Product::factory()->for($child, 'category')->create(['slug' => 'seta-x']);

    $this->get('/produtos/indicadores')->assertInertia(fn (Assert $page) => $page
        ->component('Site/Products/Category')
        ->has('products.data', 2)
        ->has('subcategories', 1));

    $this->get('/produtos/setas')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('category.parent.slug', 'indicadores')
        ->where('rootSlug', 'indicadores'));

    $this->get('/produtos/setas/seta-x')->assertOk();

    // Subcategoria de categoria inativa também some.
    $root->update(['active' => false]);
    $this->get('/produtos/setas')->assertNotFound();
});

it('pagina a listagem de 12 em 12 e filtra por ?categoria=', function () {
    $category = ProductCategory::factory()->create(['slug' => 'a']);
    Product::factory()->count(13)->for($category, 'category')->create();
    Product::factory()->for(ProductCategory::factory()->create(['slug' => 'b']), 'category')->create();

    $this->get('/produtos')->assertInertia(fn (Assert $page) => $page->has('products.data', 12)->where('products.total', 14));
    $this->get('/produtos?page=2')->assertInertia(fn (Assert $page) => $page->has('products.data', 2));
    $this->get('/produtos?categoria=b')->assertInertia(fn (Assert $page) => $page->where('products.total', 1)->where('activeCategory', 'b'));
});

it('busca por código (SKU)', function () {
    Product::factory()->create(['name' => 'Indicador', 'sku' => 'IPDS 20A']);
    Product::factory()->create(['name' => 'Outro', 'sku' => 'XYZ']);

    $this->get('/produtos?q=20a')->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.sku', 'IPDS 20A'));
});

it('entrega JSON-LD Product sem preço e com ficha técnica', function () {
    $product = Product::factory()->create(['name' => 'Zeus VVVF', 'sku' => 'ZEUS-VVVF']);
    $product->specs()->create(['name' => 'Paradas', 'value' => 'Até 32', 'position' => 1]);

    $this->get($product->load('category')->url())->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('jsonLd.@graph.0.@type', 'Product')
        ->where('jsonLd.@graph.0.sku', 'ZEUS-VVVF')
        ->where('jsonLd.@graph.0.additionalProperty.0.name', 'Paradas')
        ->missing('jsonLd.@graph.0.offers')
        ->where('jsonLd.@graph.1.@type', 'BreadcrumbList'));
});

it('conta visualizações, exceto de robôs', function () {
    $product = Product::factory()->create();
    $url = $product->load('category')->url();

    $this->get($url);
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get($url);

    expect($product->fresh()->views_count)->toBe(1);
});

it('mostra só produtos em destaque e visíveis na home', function () {
    Product::factory()->featured()->count(2)->create();
    Product::factory()->featured()->inactive()->create();
    Product::factory()->create();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('products', 2));
});

it('monta o submenu de categorias com subcategorias ativas', function () {
    $root = ProductCategory::factory()->create(['name' => 'Indicadores', 'slug' => 'indicadores']);
    ProductCategory::factory()->create(['name' => 'Setas', 'slug' => 'setas', 'parent_id' => $root->id]);
    ProductCategory::factory()->inactive()->create(['parent_id' => $root->id]);
    ProductCategory::factory()->inactive()->create();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('navCategories', 1)
        ->where('navCategories.0.href', '/produtos/indicadores')
        ->has('navCategories.0.children', 1)
        ->where('navCategories.0.children.0.href', '/produtos/setas'));
});
