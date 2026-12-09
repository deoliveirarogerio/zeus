<?php

use App\Models\Slide;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

it('cria slide com imagem em WebP nos tamanhos do hero e coloca no fim da lista', function () {
    $admin = User::factory()->create();
    Slide::factory()->create(['position' => 4]);

    $this->actingAs($admin)->post('/admin/slides', [
        'eyebrow' => 'LANÇAMENTO',
        'title' => 'Novo comando',
        'subtitle' => 'Texto de apoio',
        'button_label' => 'Ver produto',
        'button_url' => '/produtos',
        'active' => 1,
        'image' => UploadedFile::fake()->image('hero.jpg', 1920, 720),
        'image_mobile' => UploadedFile::fake()->image('hero-celular.jpg', 768, 1024),
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/slides');

    $slide = Slide::query()->where('title', 'Novo comando')->firstOrFail();
    expect($slide->position)->toBe(5)
        ->and($slide->updated_by)->toBe($admin->id);

    foreach (Slide::WIDTHS as $width) {
        Storage::disk('public')->assertExists("{$slide->image_path}-{$width}.webp");
    }
    Storage::disk('public')->assertExists("{$slide->image_mobile_path}-480.webp");

    $this->actingAs($admin)->get('/admin/slides')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Slides/Index')
        ->has('slides', 2)
        ->where('slides.1.status', 'active'));
});

it('valida imagem obrigatória, tamanho mínimo, link e período', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/slides', ['title' => 'Sem imagem'])
        ->assertSessionHasErrors('image');

    $this->actingAs($admin)->post('/admin/slides', [
        'title' => 'Imagem pequena',
        'image' => UploadedFile::fake()->image('pequena.jpg', 800, 300),
    ])->assertSessionHasErrors('image');

    $this->actingAs($admin)->post('/admin/slides', [
        'title' => 'Link inválido',
        'button_label' => 'Clique',
        'button_url' => 'javascript:alert(1)',
        'starts_at' => '2027-01-10T10:00',
        'ends_at' => '2027-01-05T10:00',
        'image' => UploadedFile::fake()->image('hero.jpg', 1920, 720),
    ])->assertSessionHasErrors(['button_url', 'ends_at']);

    $this->actingAs($admin)->post('/admin/slides', [
        'title' => 'Botão sem link',
        'button_label' => 'Clique',
        'image' => UploadedFile::fake()->image('hero.jpg', 1920, 720),
    ])->assertSessionHasErrors('button_url');

    expect(Slide::count())->toBe(0);
});

it('aceita link externo e edita sem trocar a imagem', function () {
    $admin = User::factory()->create();
    $slide = Slide::factory()->create(['image_path' => 'slides/existente']);
    $semImagem = Slide::factory()->create();

    $this->actingAs($admin)->put("/admin/slides/{$slide->id}", [
        'title' => 'Título novo',
        'button_label' => 'Catálogo',
        'button_url' => 'https://exemplo.com.br/catalogo.pdf',
        'active' => 0,
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/slides');

    $slide->refresh();
    expect($slide->title)->toBe('Título novo')
        ->and($slide->image_path)->toBe('slides/existente')
        ->and($slide->active)->toBeFalse()
        ->and($slide->status())->toBe('inactive');

    // Slides iniciais (sem imagem) também podem ser editados sem enviar foto.
    $this->actingAs($admin)->put("/admin/slides/{$semImagem->id}", ['title' => 'Sem foto ainda', 'active' => 1])
        ->assertSessionHasNoErrors();
    expect($semImagem->fresh()->title)->toBe('Sem foto ainda');
});

it('reordena e exclui com as imagens', function () {
    $admin = User::factory()->create();
    [$a, $b, $c] = Slide::factory()->count(3)->sequence(['position' => 1], ['position' => 2], ['position' => 3])->create();

    $this->actingAs($admin)->put('/admin/slides/ordem', ['ids' => [$c->id, $a->id, $b->id]])->assertSessionHasNoErrors();
    expect(Slide::query()->ordered()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);

    $this->actingAs($admin)->post('/admin/slides', [
        'title' => 'Para excluir',
        'image' => UploadedFile::fake()->image('hero.jpg', 1920, 720),
    ]);
    $slide = Slide::query()->where('title', 'Para excluir')->firstOrFail();

    $this->actingAs($admin)->delete("/admin/slides/{$slide->id}")->assertRedirect();
    expect(Slide::find($slide->id))->toBeNull();
    Storage::disk('public')->assertMissing("{$slide->image_path}-1920.webp");
});

it('libera os slides só para quem tem o módulo', function () {
    $slide = Slide::factory()->create();

    $this->actingAs(User::factory()->editor()->create())->get('/admin/slides')->assertForbidden();
    $this->actingAs(User::factory()->commercial()->create())->put("/admin/slides/{$slide->id}", ['title' => 'x'])->assertForbidden();
    $this->actingAs(User::factory()->commercial()->create())->put('/admin/slides/ordem', ['ids' => [$slide->id]])->assertForbidden();
});

it('mostra na home só os slides ativos e dentro do período, na ordem', function () {
    $this->travelTo(now()->setTime(12, 0));

    Slide::factory()->create(['title' => 'Segundo', 'position' => 2]);
    Slide::factory()->create(['title' => 'Primeiro', 'position' => 1, 'ends_at' => now()->addDay()]);
    Slide::factory()->inactive()->create(['title' => 'Inativo']);
    Slide::factory()->create(['title' => 'Agendado', 'starts_at' => now()->addHour()]);
    Slide::factory()->create(['title' => 'Encerrado', 'ends_at' => now()->subMinute()]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('slides', 2)
        ->where('slides.0.title', 'Primeiro')
        ->where('slides.1.title', 'Segundo'));

    // Salvar um slide limpa o cache da home.
    Slide::query()->where('title', 'Agendado')->firstOrFail()->update(['starts_at' => null]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('slides', 3));
});

it('volta para a lista com aviso ao abrir, salvar ou excluir um slide que já foi excluído', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->from('/admin/slides')->get('/admin/slides/999/editar')
        ->assertRedirect('/admin/slides')
        ->assertSessionHas('error');

    $this->actingAs($admin)->from('/admin/slides/999/editar')->put('/admin/slides/999', ['title' => 'x'])
        ->assertStatus(303)
        ->assertRedirect('/admin/slides/999/editar');

    $this->actingAs($admin)->from('/admin/slides')->delete('/admin/slides/999')->assertRedirect('/admin/slides');

    // Sem página anterior do painel, vai para o painel inicial.
    $this->flushHeaders()->actingAs($admin)->get('/admin/slides/999/editar')->assertRedirect('/admin');

    // No site, continua 404.
    $this->get('/produtos/indicadores/nao-existe')->assertNotFound();
});
