<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Captcha Cloudflare Turnstile (seção 12). Sem chaves no .env o captcha fica desligado
 * (desenvolvimento); em produção as chaves são obrigatórias.
 */
class TurnstileService
{
    public const FIELD = 'cf-turnstile-response';

    public function enabled(): bool
    {
        return filled(config('services.turnstile.secret_key')) && filled(config('services.turnstile.site_key'));
    }

    public function siteKey(): ?string
    {
        return $this->enabled() ? config('services.turnstile.site_key') : null;
    }

    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]));

            return $response->ok() && $response->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Falha ao validar o Turnstile.', ['erro' => $e->getMessage()]);

            return false;
        }
    }
}
