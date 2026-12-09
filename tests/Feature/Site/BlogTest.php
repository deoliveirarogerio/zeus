<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use Database\Seeders\BlogSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('lista só artigos publicados, do mais novo para o mais antigo', function () {
    $category = BlogCategory::factory()->create(['name' => 'Notícias']);
    BlogPost::factory()->for($category, 'category')->create(['title' => 'Antigo', 'published_at' => now()->subDays(5)]);
    BlogPost::factory()->for($category, 'category')->create(['title' => 'Novo', 'published_at' => now()->subDay()]);
    BlogPost::factory()->for($category, 'category')->draft()->create(['title' => 'Rascunho']);
    BlogPost::factory()->for($category, 'category')->scheduled()->create(['title' => 'Agendado']);
    BlogPost::factory()->for(BlogCategory::factory()->inactive(), 'category')->create(['title' => 'Categoria inativa']);
    BlogPost::factory()->for($category, 'category')->create(['title' => 'Excluído'])->delete();

    $this->get('/blog')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Blog/Index')
        ->has('posts.data', 2)
        ->where('posts.data.0.title', 'Novo')
        ->where('posts.data.1.title', 'Antigo')
        ->has('categories', 1));
});

it('publica o agendado quando chega a data', function () {
    $post = BlogPost::factory()->scheduled()->create(['published_at' => now()->addHour()]);

    $this->get($post->url())->assertNotFound();

    $this->travel(2)->hours();
    $this->get($post->url())->assertOk();
});

it('filtra por categoria, tag e busca', function () {
    [$news, $trivia] = BlogCategory::factory()->count(2)->sequence(['name' => 'Notícias'], ['name' => 'Curiosidades'])->create();
    $tag = BlogTag::factory()->create(['name' => 'VVVF']);
    $a = BlogPost::factory()->for($news, 'category')->create(['title' => 'Lançamento do comando']);
    BlogPost::factory()->for($trivia, 'category')->create(['title' => 'Como funciona o indicador']);
    $a->tags()->attach($tag);

    $this->get('/blog/categoria/curiosidades')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 1)
        ->where('category.name', 'Curiosidades'));
    $this->get('/blog/tag/vvvf')->assertInertia(fn (Assert $page) => $page
        ->has('posts.data', 1)
        ->where('posts.data.0.title', 'Lançamento do comando'));
    $this->get('/blog?q=indicador')->assertInertia(fn (Assert $page) => $page->has('posts.data', 1)->where('q', 'indicador'));

    $this->get('/blog/categoria/nao-existe')->assertNotFound();
    BlogCategory::factory()->inactive()->create(['name' => 'Oculta']);
    $this->get('/blog/categoria/oculta')->assertNotFound();
});

it('mostra o artigo com SEO, JSON-LD, relacionados e contador de leituras', function () {
    $category = BlogCategory::factory()->create();
    $post = BlogPost::factory()->for($category, 'category')->create([
        'title' => 'O que é VVVF',
        'content' => '<h2>Como funciona</h2><p>'.str_repeat('palavra ', 450).'</p>',
    ]);
    BlogPost::factory()->for($category, 'category')->count(4)->create();

    $this->get('/blog/o-que-e-vvvf')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Blog/Show')
        ->where('post.title', 'O que é VVVF')
        ->where('post.reading_time', 3)
        ->where('jsonLd.@graph.0.@type', 'Article')
        ->where('jsonLd.@graph.1.@type', 'BreadcrumbList')
        ->has('related', 3));

    expect($post->fresh()->views_count)->toBe(1);

    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/blog/o-que-e-vvvf');
    expect($post->fresh()->views_count)->toBe(1);
});

it('gera o RSS com os artigos publicados', function () {
    BlogPost::factory()->create(['title' => 'Artigo no feed']);
    BlogPost::factory()->draft()->create(['title' => 'Rascunho fora do feed']);

    $this->get('/blog/feed.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertSee('Artigo no feed')
        ->assertDontSee('Rascunho fora do feed');
});

it('semeia as categorias e os artigos de demonstração com capa', function () {
    Storage::fake('public');
    $this->seed(BlogSeeder::class);

    expect(BlogCategory::pluck('name')->all())->toBe(['Notícias', 'Curiosidades'])
        ->and(BlogPost::query()->published()->count())->toBe(6);

    $post = BlogPost::query()->first();
    Storage::disk('public')->assertExists("{$post->cover_path}-1200.webp");
    Storage::disk('public')->assertExists("{$post->cover_path}-share.jpg");

    $this->get($post->url())->assertInertia(fn (Assert $page) => $page
        ->where('post.share_image', fn (string $url) => str_ends_with($url, "{$post->cover_path}-share.jpg")));

    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('posts', 4));
});
