<?php

use App\Mail\NewQuoteRequestMail;
use App\Mail\QuoteReceivedMail;
use App\Models\Product;
use App\Models\QuoteAttachment;
use App\Models\QuoteRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
    Storage::fake(QuoteAttachment::DISK);
    config(['site.quote_notify_to' => 'comercial@exemplo.com.br', 'services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
});

function quotePayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Maria Síndica',
        'company' => 'Conservadora Alfa',
        'document' => '11.222.333/0001-81',
        'email' => 'Maria@Exemplo.com.br',
        'phone' => '(11) 99475-5415',
        'city' => 'São Paulo',
        'state' => 'sp',
        'message' => 'Elevador parando entre andares.',
        'elevator' => ['stops' => '12', 'speed' => '', 'current_brand' => 'Zeus'],
        'consent' => 1,
    ], $overrides);
}

it('mostra o formulário de orçamento', function () {
    $this->get('/orcamento')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Quote/Create')
        ->has('consentText')
        ->has('states', 27)
        ->where('turnstileSiteKey', null));
});

it('cria o pedido com snapshot dos produtos, protocolo, e-mails e página de confirmação', function () {
    $product = Product::factory()->create(['name' => 'Zeus VVVF', 'sku' => 'ZEUS-VVVF']);
    $year = now()->year;

    $response = $this->post('/orcamento', quotePayload([
        'items' => [
            // Nome enviado pelo navegador é ignorado: vale o do banco.
            ['product_id' => $product->id, 'quantity' => 2, 'notes' => 'Duplex', 'name' => 'Produto falso'],
        ],
    ]));

    $quote = QuoteRequest::with('items')->sole();

    $response->assertRedirect("/orcamento/enviado/ORC-{$year}-000001");

    expect($quote->protocol)->toBe("ORC-{$year}-000001")
        ->and($quote->email)->toBe('maria@exemplo.com.br')
        ->and($quote->state)->toBe('SP')
        ->and($quote->phone)->toBe('11994755415')
        ->and($quote->document)->toBe('11222333000181')
        ->and($quote->elevator_data)->toBe(['stops' => '12', 'current_brand' => 'Zeus'])
        ->and($quote->consent_at)->not->toBeNull()
        ->and($quote->consent_text)->toBe(QuoteRequest::CONSENT_TEXT)
        ->and($quote->items)->toHaveCount(1)
        ->and($quote->items[0]->product_name_snapshot)->toBe('Zeus VVVF')
        ->and($quote->items[0]->sku_snapshot)->toBe('ZEUS-VVVF')
        ->and($quote->items[0]->quantity)->toBe(2);

    Mail::assertQueued(NewQuoteRequestMail::class, fn ($mail) => $mail->hasTo('comercial@exemplo.com.br') && $mail->quote->is($quote));
    Mail::assertQueued(QuoteReceivedMail::class, fn ($mail) => $mail->hasTo('maria@exemplo.com.br'));

    $this->get("/orcamento/enviado/ORC-{$year}-000001")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Site/Quote/Sent')
        ->where('protocol', "ORC-{$year}-000001"));
});

it('gera protocolos únicos e sequenciais', function () {
    $this->post('/orcamento', quotePayload());
    $this->post('/orcamento', quotePayload());

    $year = now()->year;
    expect(QuoteRequest::orderBy('id')->pluck('protocol')->all())->toBe(["ORC-{$year}-000001", "ORC-{$year}-000002"]);
});

it('não mostra a confirmação de outro pedido', function () {
    $other = QuoteRequest::factory()->create();

    $this->get("/orcamento/enviado/{$other->protocol}")->assertNotFound();
});

it('aceita pedido sem itens e soma produtos repetidos', function () {
    $this->post('/orcamento', quotePayload())->assertSessionHasNoErrors();
    expect(QuoteRequest::sole()->items()->count())->toBe(0);

    $product = Product::factory()->create();
    $this->post('/orcamento', quotePayload(['items' => [
        ['product_id' => $product->id, 'quantity' => 1],
        ['product_id' => $product->id, 'quantity' => 3],
    ]]));

    expect(QuoteRequest::latest('id')->first()->items()->sole()->quantity)->toBe(4);
});

it('valida os campos obrigatórios, CPF/CNPJ, UF, consentimento e produtos', function () {
    $deleted = Product::factory()->create();
    $deleted->delete();

    $this->post('/orcamento', [
        'document' => '123.456.789-00',
        'state' => 'XX',
        'items' => [['product_id' => $deleted->id, 'quantity' => 0]],
    ])->assertSessionHasErrors(['name', 'email', 'phone', 'city', 'state', 'document', 'consent', 'items.0.product_id', 'items.0.quantity']);

    expect(QuoteRequest::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rejeita o envio com o campo-isca preenchido', function () {
    $this->post('/orcamento', quotePayload(['website' => 'http://spam.example']))->assertSessionHasErrors('website');

    expect(QuoteRequest::count())->toBe(0);
});

it('exige o captcha quando o Turnstile está configurado', function () {
    config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()
        ->push(['success' => false])
        ->push(['success' => true])]);

    $this->get('/orcamento')->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', 'site'));

    $this->post('/orcamento', quotePayload())->assertSessionHasErrors('captcha');
    $this->post('/orcamento', quotePayload(['cf-turnstile-response' => 'invalido']))->assertSessionHasErrors('captcha');
    $this->post('/orcamento', quotePayload(['cf-turnstile-response' => 'valido']))->assertSessionHasNoErrors();

    expect(QuoteRequest::count())->toBe(1);
    Http::assertSentCount(2);
});

it('limita a quantidade de envios por minuto', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/orcamento', quotePayload())->assertRedirect();
    }

    $this->post('/orcamento', quotePayload())->assertTooManyRequests();
});

it('guarda anexos no disco privado e recusa tipos não permitidos', function () {
    $this->post('/orcamento', quotePayload(['attachments' => [
        UploadedFile::fake()->image('placa.jpg'),
        UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
    ]]))->assertSessionHasNoErrors();

    $attachments = QuoteRequest::sole()->attachments;
    expect($attachments)->toHaveCount(2)->and($attachments[0]->original_name)->toBe('placa.jpg');
    Storage::disk(QuoteAttachment::DISK)->assertExists($attachments[0]->path);

    $this->post('/orcamento', quotePayload(['attachments' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]]))
        ->assertSessionHasErrors('attachments.0');

    $this->post('/orcamento', quotePayload(['attachments' => array_fill(0, 4, UploadedFile::fake()->image('a.jpg'))]))
        ->assertSessionHasErrors('attachments');
});

it('grava a origem da visita (UTM e página de entrada)', function () {
    $this->get('/produtos?utm_source=google&utm_campaign=vvvf');
    $this->post('/orcamento', quotePayload());

    expect(QuoteRequest::sole()->source)->toMatchArray([
        'utm_source' => 'google',
        'utm_campaign' => 'vvvf',
        'landing' => '/produtos',
    ]);
});

it('mostra o botão de adicionar ao orçamento com id do produto nos cards', function () {
    Product::factory()->featured()->create();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('products.0.id'));
});

it('renderiza os e-mails do comercial e do cliente', function () {
    $quote = QuoteRequest::factory()->create(['document' => '11222333000181', 'elevator_data' => ['stops' => '8']]);
    $quote->items()->create(['product_name_snapshot' => 'Indicador IPDS 20A', 'sku_snapshot' => 'IPDS 20A', 'quantity' => 2]);

    $toSales = (new NewQuoteRequestMail($quote))->render();
    expect($toSales)->toContain($quote->protocol)->toContain('Indicador IPDS 20A')->toContain('11.222.333/0001-81')->toContain('Número de paradas');

    $toCustomer = (new QuoteReceivedMail($quote))->render();
    expect($toCustomer)->toContain($quote->protocol)->toContain('Indicador IPDS 20A')->not->toContain('11.222.333');
});
