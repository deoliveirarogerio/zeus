<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

it('libera produtos para administrador e comercial e nega ao editor', function () {
    $product = Product::factory()->create();

    foreach ([User::factory()->create(), User::factory()->commercial()->create()] as $user) {
        $this->actingAs($user)->get('/admin/produtos')->assertOk();
        $this->actingAs($user)->get('/admin/categorias-de-produtos')->assertOk();
    }

    $editor = User::factory()->editor()->create();
    $this->actingAs($editor)->get('/admin/produtos')->assertForbidden();
    $this->actingAs($editor)->get('/admin/produtos/novo')->assertForbidden();
    $this->actingAs($editor)->post('/admin/produtos', [])->assertForbidden();
    $this->actingAs($editor)->get("/admin/produtos/{$product->id}/editar")->assertForbidden();
    $this->actingAs($editor)->delete("/admin/produtos/{$product->id}")->assertForbidden();
    $this->actingAs($editor)->get('/admin/categorias-de-produtos')->assertForbidden();
});

it('exige login no painel de produtos', function () {
    $this->get('/admin/produtos')->assertRedirect('/admin/login');
});

it('cria produto com ficha técnica, slug automático, HTML limpo e autoria', function () {
    $user = User::factory()->commercial()->create();
    $category = ProductCategory::factory()->create();

    $this->actingAs($user)->post('/admin/produtos', [
        'category_id' => $category->id,
        'name' => 'Indicador IPDS 20A',
        'sku' => 'IPDS 20A',
        'summary' => 'Resumo',
        'description' => '<h2>Funções</h2><p onclick="x()">Texto <script>alert(1)</script><a href="javascript:alert(1)">link</a></p>',
        'active' => true,
        'featured' => true,
        'specs' => [
            ['name' => 'Tipo', 'value' => 'Alfanumérico'],
            ['name' => '', 'value' => ''],
            ['name' => 'Altura', 'value' => '20 mm'],
        ],
    ])->assertRedirect();

    $product = Product::with('specs')->firstOrFail();

    expect($product->slug)->toBe('indicador-ipds-20a')
        ->and($product->created_by)->toBe($user->id)
        ->and($product->updated_by)->toBe($user->id)
        ->and($product->specs->pluck('name')->all())->toBe(['Tipo', 'Altura'])
        ->and($product->description)->toContain('<h2>Funções</h2>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:');
});

it('valida campos obrigatórios, slug único e linhas incompletas da ficha', function () {
    $admin = User::factory()->create();
    Product::factory()->create(['slug' => 'ja-existe']);

    $this->actingAs($admin)->post('/admin/produtos', [
        'name' => '',
        'slug' => 'Já Existe',
        'specs' => [['name' => 'Tipo', 'value' => '']],
    ])->assertSessionHasErrors(['name', 'category_id', 'slug', 'specs.0.value']);
});

it('edita produto e mantém o slug quando o nome muda', function () {
    $admin = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Antigo', 'slug' => 'antigo']);
    $product->specs()->create(['name' => 'X', 'value' => '1', 'position' => 1]);

    $this->actingAs($admin)->get("/admin/produtos/{$product->id}/editar")
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Products/Form')->where('product.specs.0.name', 'X'));

    $this->actingAs($admin)->put("/admin/produtos/{$product->id}", [
        'category_id' => $product->category_id,
        'name' => 'Novo nome',
        'slug' => 'antigo',
        'active' => false,
        'specs' => [['name' => 'Y', 'value' => '2']],
    ])->assertRedirect()->assertSessionHas('success');

    $product->refresh()->load('specs');
    expect($product->name)->toBe('Novo nome')
        ->and($product->slug)->toBe('antigo')
        ->and($product->active)->toBeFalse()
        ->and($product->specs->pluck('name')->all())->toBe(['Y']);
});

it('exclui produto com soft delete', function () {
    $admin = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)->delete("/admin/produtos/{$product->id}")->assertRedirect('/admin/produtos');

    expect(Product::count())->toBe(0)->and(Product::withTrashed()->count())->toBe(1);
});

it('aplica ações em lote', function () {
    $admin = User::factory()->create();
    $products = Product::factory()->count(3)->create();
    $ids = $products->take(2)->pluck('id')->all();

    $this->actingAs($admin)->post('/admin/produtos/lote', ['action' => 'deactivate', 'ids' => $ids])->assertSessionHas('success');
    expect(Product::where('active', false)->count())->toBe(2);

    $this->actingAs($admin)->post('/admin/produtos/lote', ['action' => 'feature', 'ids' => $ids]);
    expect(Product::where('featured', true)->count())->toBe(2);

    $this->actingAs($admin)->post('/admin/produtos/lote', ['action' => 'delete', 'ids' => $ids]);
    expect(Product::count())->toBe(1);

    $this->actingAs($admin)->post('/admin/produtos/lote', ['action' => 'hackear', 'ids' => $ids])->assertSessionHasErrors('action');
});

it('filtra a lista do painel por busca, categoria e situação', function () {
    $admin = User::factory()->create();
    $category = ProductCategory::factory()->create();
    Product::factory()->for($category, 'category')->create(['name' => 'Seta 50MP', 'sku' => 'SETA']);
    Product::factory()->inactive()->create(['name' => 'Zeus Vox']);

    $this->actingAs($admin)->get('/admin/produtos?q=seta')->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    $this->actingAs($admin)->get("/admin/produtos?category={$category->id}")->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    $this->actingAs($admin)->get('/admin/produtos?status=inactive')->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'Zeus Vox'));
});

it('converte as fotos enviadas para WebP em vários tamanhos e usa a primeira como capa', function () {
    $admin = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)->post("/admin/produtos/{$product->id}/fotos", [
        'images' => [UploadedFile::fake()->image('frente.jpg', 1600, 1200), UploadedFile::fake()->image('lado.png', 300, 300)],
    ])->assertSessionHasNoErrors();

    $images = $product->images()->get();
    expect($images)->toHaveCount(2);

    foreach ([400, 800, 1200] as $width) {
        Storage::disk('public')->assertExists("{$images[0]->path}-{$width}.webp");
    }

    $mime = Storage::disk('public')->mimeType("{$images[0]->path}-1200.webp");
    expect($mime)->toBe('image/webp')
        ->and(getimagesizefromstring(Storage::disk('public')->get("{$images[0]->path}-400.webp"))[0])->toBe(400)
        ->and($product->fresh()->cover->id)->toBe($images[0]->id);

    // Reordena: a segunda vira capa.
    $this->actingAs($admin)->put("/admin/produtos/{$product->id}/fotos/ordem", ['ids' => [$images[1]->id, $images[0]->id]]);
    expect($product->fresh()->cover->id)->toBe($images[1]->id);

    // Texto alternativo e exclusão (apaga os arquivos).
    $this->actingAs($admin)->patch("/admin/fotos-de-produto/{$images[0]->id}", ['alt' => 'Vista frontal']);
    expect($images[0]->fresh()->alt)->toBe('Vista frontal');

    $this->actingAs($admin)->delete("/admin/fotos-de-produto/{$images[0]->id}");
    expect(ProductImage::count())->toBe(1);
    Storage::disk('public')->assertMissing("{$images[0]->path}-800.webp");
});

it('recusa arquivo que não é imagem na galeria', function () {
    $admin = User::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)->post("/admin/produtos/{$product->id}/fotos", [
        'images' => [UploadedFile::fake()->create('foto.jpg', 10, 'application/pdf')],
    ])->assertSessionHasErrors('images.0');

    expect(ProductImage::count())->toBe(0);
});

it('não reordena fotos de outro produto', function () {
    $admin = User::factory()->create();
    $product = Product::factory()->create();
    $other = Product::factory()->create();
    $foreign = $other->images()->create(['path' => 'products/x', 'position' => 1]);

    $this->actingAs($admin)->put("/admin/produtos/{$product->id}/fotos/ordem", ['ids' => [$foreign->id]])
        ->assertSessionHasErrors('ids.0');
});
