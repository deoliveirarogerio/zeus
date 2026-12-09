<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso ao comercial de um novo pedido de orçamento (responder ao e-mail cai no cliente).
 */
class NewQuoteRequestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteRequest $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Novo pedido de orçamento {$this->quote->protocol} — {$this->quote->name}",
            replyTo: [new Address($this->quote->email, $this->quote->name)],
        );
    }

    public function content(): Content
    {
        $this->quote->loadMissing(['items', 'attachments']);

        return new Content(markdown: 'mail.quotes.new', with: [
            'quote' => $this->quote,
            'url' => route('admin.quote-requests.show', $this->quote),
        ]);
    }
}
