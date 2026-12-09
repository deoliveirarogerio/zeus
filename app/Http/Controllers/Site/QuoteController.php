<?php

namespace App\Http\Controllers\Site;

use App\Actions\CreateQuoteRequest;
use App\Http\Controllers\Controller;
use App\Http\Middleware\CaptureMarketingSource;
use App\Http\Requests\Site\StoreQuoteRequest;
use App\Models\QuoteRequest;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lista de orçamento (os itens ficam no navegador, store Pinia) e envio do pedido.
 */
class QuoteController extends Controller
{
    public const SENT_SESSION_KEY = 'quote_sent';

    public function create(TurnstileService $turnstile): Response
    {
        return Inertia::render('Site/Quote/Create', [
            'consentText' => QuoteRequest::CONSENT_TEXT,
            'elevatorFields' => collect(QuoteRequest::ELEVATOR_FIELDS)->map(fn ($label, $key) => compact('key', 'label'))->values(),
            'states' => StoreQuoteRequest::STATES,
            'maxAttachments' => StoreQuoteRequest::MAX_ATTACHMENTS,
            'turnstileSiteKey' => $turnstile->siteKey(),
            'honeypot' => StoreQuoteRequest::HONEYPOT,
        ]);
    }

    public function store(StoreQuoteRequest $request, CreateQuoteRequest $create): RedirectResponse
    {
        $quote = $create->handleWithRetry(
            $request->safe()->except(['attachments', 'consent', TurnstileService::FIELD, StoreQuoteRequest::HONEYPOT]),
            array_values($request->file('attachments', [])),
            $request->ip(),
            (array) $request->session()->get(CaptureMarketingSource::SESSION_KEY, []),
        );

        $request->session()->put(self::SENT_SESSION_KEY, $quote->protocol);

        return to_route('quotes.sent', $quote->protocol);
    }

    /**
     * Confirmação. Só abre na mesma sessão que enviou o pedido (o protocolo é sequencial).
     */
    public function sent(Request $request, string $protocol): Response
    {
        abort_unless($request->session()->get(self::SENT_SESSION_KEY) === $protocol, 404);

        return Inertia::render('Site/Quote/Sent', ['protocol' => $protocol]);
    }
}
