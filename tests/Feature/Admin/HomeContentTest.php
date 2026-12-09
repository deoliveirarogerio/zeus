<?php

use App\Models\BlogPost;
use App\Models\Product;
use App\Models\User;
use App\Services\HomeContentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

/** Formulário completo com os valores padrão, como o painel envia. */
function homePayload(array $overrides = []): array
{
    return array_replace_recursive(HomeContentService::defaults(), $overrides);
}

it('mostra a home com o conteúdo padrão enquanto nada foi salvo', function () {
    Product::factory()->featured()->count(9)->create();
    BlogPost::factory()->count(5)->create();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Home')
        ->where('content.features.title', 'Por que nos escolher')
        ->has('content.features.items', 4)
        ->where('content.about.years', now()->year - 1995)
        ->where('content.about.image', null)
        ->has('content.banner.thumbs', 2)
        ->has('products', 8)
        ->has('posts', 4));
});

it('libera a página inicial para administrador e editor e nega ao comercial', function () {
    foreach ([User::factory()->create(), User::factory()->editor()->create()] as $user) {
        $this->actingAs($user)->get('/admin/pagina-inicial')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Home/Edit')->has('icons', 6));
    }

    $commercial = User::factory()->commercial()->create();
    $this->actingAs($commercial)->get('/admin/pagina-inicial')->assertForbidden();
    $this->actingAs($commercial)->put('/admin/pagina-inicial', homePayload())->assertForbidden();
});

it('salva textos e esconde seções, e o site reflete na hora', function () {
    $editor = User::factory()->editor()->create();
    Product::factory()->featured()->count(5)->create();
    BlogPost::factory()->count(2)->create();
    $this->get('/');

    $this->actingAs($editor)->put('/admin/pagina-inicial', homePayload([
        'seo' => ['title' => 'Comandos para elevadores'],
        'features' => ['title' => 'Nossos diferenciais', 'items' => [['icon' => 'cpu', 'title' => 'Placas']]],
        'about' => ['founded_year' => 2000, 'paragraphs' => ['Primeiro parágrafo.', '  ', 'Terceiro.']],
        'products' => ['limit' => 4],
        'blog' => ['enabled' => false],
        'banner' => ['enabled' => '0'],
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('content.seo.title', 'Comandos para elevadores')
        ->where('content.features.title', 'Nossos diferenciais')
        ->where('content.features.items.0.icon', 'cpu')
        ->where('content.features.items.0.title', 'Placas')
        ->where('content.about.paragraphs', ['Primeiro parágrafo.', 'Terceiro.'])
        ->where('content.about.years', now()->year - 2000)
        ->where('content.banner.enabled', false)
        ->where('content.blog.enabled', false)
        ->has('products', 4)
        ->has('posts', 0));

    expect(app(HomeContentService::class)->get('about.founded_year'))->toBe(2000);
});

it('valida links, cards e ano de fundação', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload([
        'cta' => ['button_url' => 'javascript:alert(1)'],
        'about' => ['founded_year' => now()->year + 1, 'button_url' => '//outro-site.com'],
        'features' => ['items' => [3 => ['icon' => 'foguete']]],
        'products' => ['limit' => 6],
    ]))->assertSessionHasErrors(['cta.button_url', 'about.founded_year', 'about.button_url', 'features.items.3.icon', 'products.limit']);

    $payload = homePayload();
    array_pop($payload['features']['items']);
    $this->actingAs($admin)->put('/admin/pagina-inicial', $payload)->assertSessionHasErrors('features.items');
});

it('troca as fotos, exige texto alternativo e volta para a foto padrão', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload([
        'about_image' => UploadedFile::fake()->image('empresa.jpg', 1600, 1067),
    ]))->assertSessionHasErrors('about.image_alt');

    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload([
        'about' => ['image_alt' => 'Equipe no laboratório'],
        'about_image' => UploadedFile::fake()->image('empresa.jpg', 1600, 1067),
        'banner_background' => UploadedFile::fake()->image('fundo.jpg', 1920, 860),
        'banner' => ['thumb2_alt' => 'Hall'],
        'banner_thumb2' => UploadedFile::fake()->image('hall.jpg', 400, 400),
    ]))->assertSessionHasNoErrors();

    $home = app(HomeContentService::class);
    $base = $home->get('about.image');
    Storage::disk('public')->assertExists(["{$base}-800.webp", "{$base}-1200.webp", "{$base}-1536.webp"]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('content.about.image.alt', 'Equipe no laboratório')
        ->where('content.about.image.src', fn (string $src) => str_ends_with($src, "{$base}-1200.webp"))
        ->where('content.banner.background.alt', '')
        ->where('content.banner.thumbs.0', null)
        ->where('content.banner.thumbs.1.alt', 'Hall'));

    // Salvar de novo sem arquivo mantém as fotos.
    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload(['about' => ['image_alt' => 'Equipe no laboratório']]))
        ->assertSessionHasNoErrors();
    expect($home->get('about.image'))->toBe($base);

    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload(['remove_about_image' => 1]))->assertSessionHasNoErrors();
    expect($home->get('about.image'))->toBeNull();
    Storage::disk('public')->assertMissing("{$base}-1200.webp");

    $this->actingAs($admin)->put('/admin/pagina-inicial', homePayload([
        'banner_background' => UploadedFile::fake()->image('pequena.jpg', 800, 400),
    ]))->assertSessionHasErrors('banner_background');
});
