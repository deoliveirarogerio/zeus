<?php

use App\Models\Product;
use App\Models\QuoteAttachment;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('libera orçamentos para administrador e comercial e nega ao editor', function () {
    $quote = QuoteRequest::factory()->create();

    $this->actingAs(User::factory()->create())->get('/admin/orcamentos')->assertOk();
    $this->actingAs(User::factory()->commercial()->create())->get("/admin/orcamentos/{$quote->id}")->assertOk();

    $editor = User::factory()->editor()->create();
    $this->actingAs($editor)->get('/admin/orcamentos')->assertForbidden();
    $this->actingAs($editor)->get("/admin/orcamentos/{$quote->id}")->assertForbidden();
    $this->actingAs($editor)->put("/admin/orcamentos/{$quote->id}", ['status' => 'won'])->assertForbidden();
    $this->actingAs($editor)->get('/admin/orcamentos/exportar')->assertForbidden();
});

it('filtra por situação, busca e responsável', function () {
    $admin = User::factory()->create();
    $seller = User::factory()->commercial()->create();
    // Empresa e e-mail fixos: a busca também olha esses campos, e os valores aleatórios do Faker podiam conter "ana".
    QuoteRequest::factory()->create(['name' => 'Ana', 'company' => 'Elevadores Alfa', 'email' => 'contato1@exemplo.com', 'status' => 'new']);
    QuoteRequest::factory()->create([
        'name' => 'Bruno',
        'company' => 'Condomínio Beta',
        'email' => 'contato2@exemplo.com',
        'status' => 'won',
        'assigned_to' => $seller->id,
    ]);

    $this->actingAs($admin)->get('/admin/orcamentos?status=won')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/QuoteRequests/Index')
        ->has('quotes.data', 1)
        ->where('quotes.data.0.name', 'Bruno')
        ->where('counts.new', 1));

    $this->actingAs($admin)->get('/admin/orcamentos?q=ana')->assertInertia(fn (Assert $page) => $page->has('quotes.data', 1));
    $this->actingAs($admin)->get('/admin/orcamentos?assigned=none')->assertInertia(fn (Assert $page) => $page->has('quotes.data', 1)->where('quotes.data.0.name', 'Ana'));
    $this->actingAs($admin)->get("/admin/orcamentos?assigned={$seller->id}")->assertInertia(fn (Assert $page) => $page->has('quotes.data', 1));
});

it('mostra o pedido e atualiza situação, responsável e notas', function () {
    $seller = User::factory()->commercial()->create();
    $quote = QuoteRequest::factory()->create();
    $quote->items()->create(['product_id' => Product::factory()->create()->id, 'product_name_snapshot' => 'Zeus VVVF', 'quantity' => 2]);

    $this->actingAs($seller)->get("/admin/orcamentos/{$quote->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/QuoteRequests/Show')
        ->where('quote.items.0.name', 'Zeus VVVF')
        ->has('users', 1));

    $this->actingAs($seller)->put("/admin/orcamentos/{$quote->id}", [
        'status' => 'in_analysis',
        'assigned_to' => $seller->id,
        'internal_notes' => 'Ligar amanhã.',
    ])->assertSessionHas('success');

    $quote->refresh();
    expect($quote->status->value)->toBe('in_analysis')
        ->and($quote->assigned_to)->toBe($seller->id)
        ->and($quote->internal_notes)->toBe('Ligar amanhã.')
        ->and($quote->updated_by)->toBe($seller->id);
});

it('só atribui o pedido a quem atende orçamentos', function () {
    $admin = User::factory()->create();
    $editor = User::factory()->editor()->create();
    $quote = QuoteRequest::factory()->create();

    $this->actingAs($admin)->put("/admin/orcamentos/{$quote->id}", ['status' => 'sent', 'assigned_to' => $editor->id])
        ->assertSessionHasErrors('assigned_to');
    $this->actingAs($admin)->put("/admin/orcamentos/{$quote->id}", ['status' => 'xpto'])->assertSessionHasErrors('status');
});

it('baixa os anexos pelo painel', function () {
    Storage::fake(QuoteAttachment::DISK);
    $quote = QuoteRequest::factory()->create();
    Storage::disk(QuoteAttachment::DISK)->put('quotes/1/a.pdf', '%PDF');
    $attachment = $quote->attachments()->create(['path' => 'quotes/1/a.pdf', 'original_name' => 'foto-placa.pdf', 'mime' => 'application/pdf', 'size' => 4]);

    $this->get("/admin/orcamentos/anexos/{$attachment->id}")->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->commercial()->create())->get("/admin/orcamentos/anexos/{$attachment->id}")->assertDownload('foto-placa.pdf');
    $this->actingAs(User::factory()->editor()->create())->get("/admin/orcamentos/anexos/{$attachment->id}")->assertForbidden();
});

it('exporta CSV com os filtros aplicados', function () {
    $admin = User::factory()->create();
    $quote = QuoteRequest::factory()->create(['name' => 'Cliente Exportado', 'status' => 'won']);
    $quote->items()->create(['product_name_snapshot' => 'IPDS 20A', 'quantity' => 3]);
    QuoteRequest::factory()->create(['name' => 'Fora do filtro', 'status' => 'new']);

    $csv = $this->actingAs($admin)->get('/admin/orcamentos/exportar?status=won')->assertOk()->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Protocolo;Data;Situação')
        ->toContain($quote->protocol)
        ->toContain('3x IPDS 20A')
        ->not->toContain('Fora do filtro');
});

it('exclui o pedido com soft delete', function () {
    $quote = QuoteRequest::factory()->create();

    $this->actingAs(User::factory()->create())->delete("/admin/orcamentos/{$quote->id}")->assertRedirect('/admin/orcamentos');

    expect(QuoteRequest::count())->toBe(0)->and(QuoteRequest::withTrashed()->count())->toBe(1);
});

it('mostra indicadores de orçamentos no painel só para quem tem acesso', function () {
    $quote = QuoteRequest::factory()->create();
    $quote->items()->create(['product_name_snapshot' => 'Zeus VVVF', 'quantity' => 1]);

    $this->actingAs(User::factory()->create())->get('/admin')->assertInertia(fn (Assert $page) => $page
        ->where('quotes.new_count', 1)
        ->where('quotes.top_products.0.name', 'Zeus VVVF')
        ->has('products'));

    $this->actingAs(User::factory()->editor()->create())->get('/admin')->assertInertia(fn (Assert $page) => $page
        ->where('quotes', null)
        ->where('products', null)
        ->has('downloads'));
});
