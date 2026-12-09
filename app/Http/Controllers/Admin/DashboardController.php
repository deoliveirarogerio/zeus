<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminModule;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Product;
use App\Models\QuoteItem;
use App\Models\QuoteRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resumo do painel (seção 10.1). Cada bloco só aparece para quem tem acesso ao módulo.
 * Artigos mais lidos entram com o blog (Etapa 7).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Dashboard', [
            'quotes' => $user->canAccessModule(AdminModule::Quotes) ? $this->quotes() : null,
            'products' => $user->canAccessModule(AdminModule::Products) ? $this->products() : null,
            'downloads' => $user->canAccessModule(AdminModule::Downloads) ? $this->downloads() : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function quotes(): array
    {
        $since = now()->subDays(30);
        $byStatus = QuoteRequest::query()->where('created_at', '>=', $since)
            ->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'by_status' => collect(QuoteStatus::cases())->map(fn (QuoteStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
                'total' => (int) ($byStatus[$s->value] ?? 0),
            ])->all(),
            'new_count' => QuoteRequest::query()->where('status', QuoteStatus::New)->count(),
            'latest' => QuoteRequest::query()->where('status', QuoteStatus::New)->latest()->limit(5)->get()
                ->map(fn (QuoteRequest $q) => [
                    'id' => $q->id,
                    'protocol' => $q->protocol,
                    'name' => $q->name,
                    'created_at' => $q->created_at->format('d/m/Y H:i'),
                ])->all(),
            // Produtos mais cotados nos últimos 90 dias (pelo snapshot, inclui produtos já excluídos).
            'top_products' => QuoteItem::query()
                ->join('quote_requests', 'quote_requests.id', '=', 'quote_items.quote_request_id')
                ->whereNull('quote_requests.deleted_at')
                ->where('quote_requests.created_at', '>=', now()->subDays(90))
                ->groupBy('quote_items.product_name_snapshot')
                ->orderByDesc('total')
                ->limit(5)
                ->get([
                    'quote_items.product_name_snapshot as name',
                    DB::raw('count(distinct quote_items.quote_request_id) as total'),
                ])
                ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
                ->all(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function products(): array
    {
        return [
            'active' => Product::query()->where('active', true)->count(),
            'inactive' => Product::query()->where('active', false)->count(),
            'without_photo' => Product::query()->whereDoesntHave('images')->count(),
        ];
    }

    /**
     * @return list<array{title: string, total: int}>
     */
    private function downloads(): array
    {
        return Download::query()->where('downloads_count', '>', 0)->orderByDesc('downloads_count')->limit(5)->get(['title', 'downloads_count'])
            ->map(fn (Download $d) => ['title' => $d->title, 'total' => $d->downloads_count])
            ->all();
    }
}
