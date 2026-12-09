<?php

use App\Enums\PostStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

it('libera o blog para administrador e editor e nega ao comercial', function () {
    $post = BlogPost::factory()->create();
    $category = $post->category;
    $tag = BlogTag::factory()->create();

    foreach ([User::factory()->create(), User::factory()->editor()->create()] as $user) {
        $this->actingAs($user)->get('/admin/blog/artigos')->assertOk();
        $this->actingAs($user)->get('/admin/blog/artigos/novo')->assertOk();
        $this->actingAs($user)->get("/admin/blog/artigos/{$post->id}/editar")->assertOk();
        $this->actingAs($user)->get('/admin/blog/categorias')->assertOk();
        $this->actingAs($user)->get('/admin/blog/tags')->assertOk();
    }

    $commercial = User::factory()->commercial()->create();
    $this->actingAs($commercial)->get('/admin/blog/artigos')->assertForbidden();
    $this->actingAs($commercial)->post('/admin/blog/artigos', [])->assertForbidden();
    $this->actingAs($commercial)->delete("/admin/blog/artigos/{$post->id}")->assertForbidden();
    $this->actingAs($commercial)->get('/admin/blog/categorias')->assertForbidden();
    $this->actingAs($commercial)->delete("/admin/blog/categorias/{$category->id}")->assertForbidden();
    $this->actingAs($commercial)->get('/admin/blog/tags')->assertForbidden();
    $this->actingAs($commercial)->delete("/admin/blog/tags/{$tag->id}")->assertForbidden();
});

it('publica artigo com capa, tags e html limpo', function () {
    $admin = User::factory()->create();
    $category = BlogCategory::factory()->create(['active' => true]);
    BlogTag::factory()->create(['name' => 'Elevadores', 'slug' => 'elevadores']);

    $this->actingAs($admin)->post('/admin/blog/artigos', [
        'blog_category_id' => $category->id,
        'title' => 'Como funciona um inversor de frequência',
        'excerpt' => 'Resumo do artigo.',
        'content' => '<h2>Seção</h2><p>Texto <strong>forte</strong>.</p><script>alert(1)</script><img src="/storage/editor/a.webp" alt="Placa" onerror="x()">',
        'status' => PostStatus::Published->value,
        'cover' => UploadedFile::fake()->image('capa.jpg', 1200, 675),
        'cover_alt' => 'Placa de comando',
        'tags' => ['elevadores', ' Manutenção ', 'manutenção'],
    ])->assertSessionHasNoErrors();

    $post = BlogPost::query()->where('title', 'Como funciona um inversor de frequência')->firstOrFail();

    expect($post->slug)->toBe('como-funciona-um-inversor-de-frequencia')
        ->and($post->author_id)->toBe($admin->id)
        ->and($post->published_at)->not->toBeNull()
        ->and($post->content)->not->toContain('<script')
        ->and($post->content)->not->toContain('onerror')
        ->and($post->content)->toContain('<img src="/storage/editor/a.webp" alt="Placa"')
        ->and($post->tags->pluck('slug')->sort()->values()->all())->toBe(['elevadores', 'manutencao'])
        ->and(BlogTag::count())->toBe(2);

    Storage::disk('public')->assertExists("{$post->cover_path}-1200.webp");

    // Prévia do link nas redes: JPEG 1200×630 gerado da capa.
    $share = Storage::disk('public')->path("{$post->cover_path}-share.jpg");
    expect(getimagesize($share))->toMatchArray([0 => 1200, 1 => 630, 'mime' => 'image/jpeg'])
        ->and($post->shareImageUrl())->toEndWith("{$post->cover_path}-share.jpg");

    $this->get($post->url())->assertOk();
});

it('exige capa e texto alternativo para publicar, mas não para rascunho', function () {
    $admin = User::factory()->create();
    $category = BlogCategory::factory()->create(['active' => true]);

    $this->actingAs($admin)->post('/admin/blog/artigos', [
        'blog_category_id' => $category->id,
        'title' => 'Sem capa',
        'status' => PostStatus::Published->value,
    ])->assertSessionHasErrors(['cover', 'cover_alt']);

    $this->actingAs($admin)->post('/admin/blog/artigos', [
        'blog_category_id' => $category->id,
        'title' => 'Rascunho sem capa',
        'status' => PostStatus::Draft->value,
    ])->assertSessionHasNoErrors();

    $draft = BlogPost::query()->where('title', 'Rascunho sem capa')->firstOrFail();
    $this->get($draft->url())->assertNotFound();
});

it('agenda artigo só com data futura e ele entra no site na hora marcada', function () {
    $admin = User::factory()->create();
    $category = BlogCategory::factory()->create(['active' => true]);
    $data = [
        'blog_category_id' => $category->id,
        'title' => 'Artigo agendado',
        'status' => PostStatus::Scheduled->value,
        'cover' => UploadedFile::fake()->image('capa.jpg', 1200, 675),
        'cover_alt' => 'Capa',
    ];

    $this->actingAs($admin)->post('/admin/blog/artigos', $data)->assertSessionHasErrors('published_at');
    $this->actingAs($admin)->post('/admin/blog/artigos', [...$data, 'published_at' => now()->subDay()->format('Y-m-d\TH:i')])
        ->assertSessionHasErrors('published_at');

    $this->actingAs($admin)->post('/admin/blog/artigos', [...$data, 'published_at' => now()->addDay()->format('Y-m-d\TH:i')])
        ->assertSessionHasNoErrors();

    $post = BlogPost::query()->where('title', 'Artigo agendado')->firstOrFail();
    $this->get($post->url())->assertNotFound();

    $this->travel(2)->days();
    $this->get($post->url())->assertOk();
});

it('atualiza artigo, troca e remove imagens e mostra o formulário', function () {
    $admin = User::factory()->create();
    $post = BlogPost::factory()->create(['status' => PostStatus::Draft]);

    $this->actingAs($admin)->get("/admin/blog/artigos/{$post->id}/editar")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Posts/Form')
        ->where('post.id', $post->id)
        ->has('categories')
        ->has('statuses', 3)
        ->has('tagSuggestions'));

    $this->actingAs($admin)->put("/admin/blog/artigos/{$post->id}", [
        'blog_category_id' => $post->blog_category_id,
        'title' => 'Título novo',
        'slug' => $post->slug,
        'status' => PostStatus::Draft->value,
        'og_image' => UploadedFile::fake()->image('og.jpg', 1200, 630),
    ])->assertSessionHasNoErrors()->assertRedirect("/admin/blog/artigos/{$post->id}/editar");

    $post->refresh();
    expect($post->title)->toBe('Título novo')
        ->and($post->og_image_path)->not->toBeNull()
        ->and($post->updated_by)->toBe($admin->id);
    $og = $post->og_image_path;
    Storage::disk('public')->assertExists("{$og}-1200.webp");
    Storage::disk('public')->assertExists("{$og}-share.jpg");
    expect($post->shareImageUrl())->toEndWith("{$og}-share.jpg");

    $this->actingAs($admin)->put("/admin/blog/artigos/{$post->id}", [
        'blog_category_id' => $post->blog_category_id,
        'title' => 'Título novo',
        'status' => PostStatus::Draft->value,
        'remove_og_image' => 1,
    ])->assertSessionHasNoErrors();

    expect($post->refresh()->og_image_path)->toBeNull();
    Storage::disk('public')->assertMissing("{$og}-1200.webp");
    Storage::disk('public')->assertMissing("{$og}-share.jpg");
});

it('filtra a lista e exclui artigo (vai para a lixeira)', function () {
    $admin = User::factory()->create();
    $match = BlogPost::factory()->create(['title' => 'Tudo sobre quadros de comando']);
    BlogPost::factory()->create(['title' => 'Outro assunto']);

    $this->actingAs($admin)->get('/admin/blog/artigos?q=quadros')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Posts/Index')
        ->has('posts.data', 1)
        ->where('posts.data.0.id', $match->id));

    $this->actingAs($admin)->delete("/admin/blog/artigos/{$match->id}")->assertRedirect();
    expect($match->fresh()->trashed())->toBeTrue();
});

it('não exclui categoria com artigos e exclui categoria vazia', function () {
    $admin = User::factory()->create();
    $post = BlogPost::factory()->create();
    $post->delete();
    $empty = BlogCategory::factory()->create();

    $this->actingAs($admin)->delete("/admin/blog/categorias/{$post->blog_category_id}")->assertSessionHas('error');
    expect(BlogCategory::find($post->blog_category_id))->not->toBeNull();

    $this->actingAs($admin)->delete("/admin/blog/categorias/{$empty->id}")->assertSessionHas('success');
    expect(BlogCategory::find($empty->id))->toBeNull();

    $this->actingAs($admin)->post('/admin/blog/categorias', ['name' => 'Dicas técnicas', 'active' => 1])
        ->assertRedirect('/admin/blog/categorias');
    expect(BlogCategory::query()->where('slug', 'dicas-tecnicas')->exists())->toBeTrue();
});

it('renomeia e exclui tags sem afetar os artigos', function () {
    $admin = User::factory()->create();
    $post = BlogPost::factory()->create();
    $tag = BlogTag::factory()->create(['name' => 'Elevadoress', 'slug' => 'elevadoress']);
    BlogTag::factory()->create(['name' => 'Inversores', 'slug' => 'inversores']);
    $post->tags()->attach($tag);

    $this->actingAs($admin)->put("/admin/blog/tags/{$tag->id}", ['name' => 'Inversores'])->assertSessionHasErrors('name');

    $this->actingAs($admin)->put("/admin/blog/tags/{$tag->id}", ['name' => 'Elevadores'])->assertSessionHasNoErrors();
    expect($tag->refresh()->slug)->toBe('elevadores');

    $this->actingAs($admin)->delete("/admin/blog/tags/{$tag->id}")->assertSessionHas('success');
    expect(BlogTag::find($tag->id))->toBeNull()
        ->and($post->fresh())->not->toBeNull()
        ->and($post->tags()->count())->toBe(0);
});

it('envia imagem do editor e devolve a url em WebP', function () {
    $editor = User::factory()->editor()->create();

    $response = $this->actingAs($editor)->postJson('/admin/uploads/imagem', [
        'image' => UploadedFile::fake()->image('foto.png', 1600, 900),
    ])->assertCreated();

    expect($response->json('url'))->toEndWith('-1200.webp');

    $this->actingAs($editor)->postJson('/admin/uploads/imagem', [
        'image' => UploadedFile::fake()->create('arquivo.pdf', 10, 'application/pdf'),
    ])->assertUnprocessable();

    // Comercial também usa o editor (descrição de produtos).
    $this->actingAs(User::factory()->commercial()->create())->postJson('/admin/uploads/imagem', [
        'image' => UploadedFile::fake()->image('foto.jpg', 800, 600),
    ])->assertCreated();
});
