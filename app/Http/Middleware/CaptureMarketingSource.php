<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda na sessão a origem da primeira visita (UTM, site de origem e página de entrada)
 * para gravar junto com o pedido de orçamento (campo `source`). Primeiro toque vence.
 */
class CaptureMarketingSource
{
    public const SESSION_KEY = 'marketing_source';

    private const UTM = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('admin', 'admin/*') && ! $request->session()->has(self::SESSION_KEY)) {
            $source = collect($request->only(self::UTM))->map(fn ($v) => Str::limit((string) $v, 100, ''))->filter()->all();

            $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            if ($referrer && $referrer !== $request->getHost()) {
                $source['referrer'] = Str::limit($referrer, 100, '');
            }

            if ($source !== [] || ! $request->header('X-Inertia')) {
                $request->session()->put(self::SESSION_KEY, $source + ['landing' => Str::limit('/'.ltrim($request->path(), '/'), 200, '')]);
            }
        }

        return $next($request);
    }
}
