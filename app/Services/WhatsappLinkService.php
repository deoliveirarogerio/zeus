<?php

namespace App\Services;

/**
 * Monta links do WhatsApp (https://wa.me/<número>?text=<mensagem>).
 */
class WhatsappLinkService
{
    public function __construct(private SettingService $settings) {}

    public function number(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->settings->get('contact.whatsapp'));

        return $digits !== '' ? $digits : null;
    }

    public function link(?string $message = null): ?string
    {
        $number = $this->number();

        if (! $number) {
            return null;
        }

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }
}
