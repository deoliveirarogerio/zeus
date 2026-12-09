<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

it('cria categoria e subcategoria com imagem convertida para WebP', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/categorias-de-produtos', [
        'name' => 'Quadros de comando',
        'active' => 1,
        'image' => UploadedFile::fake()->image('capa.jpg', 900, 600),
    ])->assertRedirect('/admin/categorias-de-produtos');

    $root = ProductCategory::firstOrFail();
    expect($root->slug)->toBe('quadros-de-comando');
    Storage::disk('public')->assertExists("{$root->image_path}-800.webp");

    $this->actingAs($admin)->post('/admin/categorias-de-produtos', ['name' => 'Acessórios', 'parent_id' => $root->id, 'active' => 1])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)->get('/admin/categorias-de-produtos')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/ProductCategories/Index')
        ->has('categories', 1)
        ->has('categories.0.children', 1));
});

it('limita as categorias a 2 níveis', function () {
    $admin = User::factory()->create();
    $root = ProductCategory::factory()->create();
    $child = ProductCategory::factory()->create(['parent_id' => $root->id]);
    $other = ProductCategory::factory()->create();

    // Subcategoria não pode ser mãe.
    $this->actingAs($admin)->post('/admin/categorias-de-produtos', ['name' => 'Neta', 'parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');

    // Categoria com filhas não pode virar subcategoria.
    $this->actingAs($admin)->put("/admin/categorias-de-produtos/{$root->id}", ['name' => $root->name, 'slug' => $root->slug, 'parent_id' => $other->id])
        ->assertSessionHasErrors('parent_id');

    // Nem ser mãe de si mesma.
    $this->actingAs($admin)->put("/admin/categorias-de-produtos/{$other->id}", ['name' => $other->name, 'slug' => $other->slug, 'parent_id' => $other->id])
        ->assertSessionHasErrors('parent_id');
});

it('não exclui categoria com produtos ou subcategorias', function () {
    $admin = User::factory()->create();
    $withProducts = Product::factory()->create()->category;
    $withChildren = ProductCategory::factory()->create();
    ProductCategory::factory()->create(['parent_id' => $withChildren->id]);
    $empty = ProductCategory::factory()->create();

    $this->actingAs($admin)->delete("/admin/categorias-de-produtos/{$withProducts->id}")->assertSessionHas('error');
    $this->actingAs($admin)->delete("/admin/categorias-de-produtos/{$withChildren->id}")->assertSessionHas('error');
    $this->actingAs($admin)->delete("/admin/categorias-de-produtos/{$empty->id}")->assertSessionHas('success');

    expect(ProductCategory::count())->toBe(3);
});

it('atualiza o submenu do site quando a categoria muda', function () {
    $admin = User::factory()->create();
    $category = ProductCategory::factory()->create(['name' => 'Antes']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('navCategories.0.name', 'Antes'));

    $this->actingAs($admin)->put("/admin/categorias-de-produtos/{$category->id}", ['name' => 'Depois', 'slug' => $category->slug, 'active' => 1]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('navCategories.0.name', 'Depois'));
});
