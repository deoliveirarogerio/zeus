<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use App\Services\SettingService;
use App\Services\WhatsappLinkService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirmação ao cliente, com o protocolo e o resumo do pedido.
 */
class QuoteReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteRequest $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Recebemos o seu pedido de orçamento {$this->quote->protocol}");
    }

    public function content(): Content
    {
        $this->quote->loadMissing('items');
        $settings = app(SettingService::class)->all();

        return new Content(markdown: 'mail.quotes.received', with: [
            'quote' => $this->quote,
            'company' => $settings['company']['name'] ?? config('app.name'),
            'phones' => $settings['contact']['phones'] ?? [],
            'whatsapp' => app(WhatsappLinkService::class)->link("Olá! Sobre o meu pedido de orçamento {$this->quote->protocol}."),
        ]);
    }
}
