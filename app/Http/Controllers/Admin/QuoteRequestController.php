<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminModule;
use App\Enums\QuoteStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quotes\UpdateQuoteRequest;
use App\Models\QuoteAttachment;
use App\Models\QuoteItem;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Rules\CpfCnpj;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', QuoteRequest::class);

        $filters = $this->filters($request);

        $quotes = $this->query($filters)
            ->withCount('items')
            ->with('assignee:id,name')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (QuoteRequest $q) => [
                'id' => $q->id,
                'protocol' => $q->protocol,
                'name' => $q->name,
                'company' => $q->company,
                'city' => "{$q->city}/{$q->state}",
                'status' => $q->status->value,
                'status_label' => $q->status->label(),
                'items_count' => $q->items_count,
                'assignee' => $q->assignee?->name,
                'created_at' => $q->created_at->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Admin/QuoteRequests/Index', [
            'quotes' => $quotes,
            'filters' => $filters,
            'statuses' => QuoteStatus::options(),
            'users' => $this->assignableUsers(),
            'counts' => QuoteRequest::query()->toBase()->selectRaw('status, count(*) as total')->whereNull('deleted_at')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(QuoteRequest $quoteRequest): Response
    {
        $this->authorize('view', $quoteRequest);

        $quoteRequest->load(['items.product.category', 'attachments', 'assignee:id,name', 'updatedBy:id,name']);

        return Inertia::render('Admin/QuoteRequests/Show', [
            'quote' => [
                ...$quoteRequest->only(['id', 'protocol', 'name', 'company', 'email', 'phone', 'city', 'state', 'message', 'internal_notes', 'assigned_to', 'consent_ip', 'consent_text']),
                'document' => CpfCnpj::format($quoteRequest->document),
                'status' => $quoteRequest->status->value,
                'status_label' => $quoteRequest->status->label(),
                'elevator' => $quoteRequest->elevatorDetails(),
                'source' => $quoteRequest->source ?? [],
                'created_at' => $quoteRequest->created_at->format('d/m/Y H:i'),
                'updated_at' => $quoteRequest->updated_at->format('d/m/Y H:i'),
                'updated_by' => $quoteRequest->updatedBy?->name,
                'consent_at' => $quoteRequest->consent_at->format('d/m/Y H:i:s'),
                'items' => $quoteRequest->items->map(fn (QuoteItem $item) => [
                    'id' => $item->id,
                    'name' => $item->product_name_snapshot,
                    'sku' => $item->sku_snapshot,
                    'quantity' => $item->quantity,
                    'notes' => $item->notes,
                    'edit_url' => $item->product && ! $item->product->trashed() ? route('admin.products.edit', $item->product) : null,
                ]),
                'attachments' => $quoteRequest->attachments->map(fn (QuoteAttachment $a) => [
                    'id' => $a->id,
                    'name' => $a->original_name,
                    'size' => $a->size,
                    'is_image' => str_starts_with($a->mime, 'image/'),
                    'url' => route('admin.quote-requests.attachments.show', $a),
                ]),
            ],
            'statuses' => QuoteStatus::options(),
            'users' => $this->assignableUsers(),
        ]);
    }

    public function update(UpdateQuoteRequest $request, QuoteRequest $quoteRequest): RedirectResponse
    {
        $quoteRequest->fill($request->validated());
        $quoteRequest->forceFill(['updated_by' => $request->user()->id])->save();

        return back()->with('success', 'Pedido atualizado.');
    }

    public function destroy(QuoteRequest $quoteRequest): RedirectResponse
    {
        $this->authorize('delete', $quoteRequest);

        $quoteRequest->delete();

        return to_route('admin.quote-requests.index')->with('success', "Pedido {$quoteRequest->protocol} excluído.");
    }

    public function attachment(QuoteAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment->quoteRequest);

        abort_unless(Storage::disk(QuoteAttachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(QuoteAttachment::DISK)->download($attachment->path, $attachment->original_name);
    }

    /**
     * Exportação CSV com os mesmos filtros da lista (separador ";" e BOM para abrir no Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', QuoteRequest::class);

        $query = $this->query($this->filters($request))->with(['items', 'assignee:id,name'])->latest();
        $filename = 'orcamentos-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Protocolo', 'Data', 'Situação', 'Nome', 'Empresa', 'CPF/CNPJ', 'E-mail', 'Telefone', 'Cidade', 'UF', 'Itens', 'Responsável', 'Origem'], ';');

            $query->chunk(200, function ($quotes) use ($out) {
                foreach ($quotes as $q) {
                    fputcsv($out, [
                        $q->protocol,
                        $q->created_at->format('d/m/Y H:i'),
                        $q->status->label(),
                        $q->name,
                        $q->company,
                        CpfCnpj::format($q->document),
                        $q->email,
                        $q->phone,
                        $q->city,
                        $q->state,
                        $q->items->map(fn (QuoteItem $i) => "{$i->quantity}x {$i->product_name_snapshot}")->implode(' | '),
                        $q->assignee?->name,
                        collect($q->source ?? [])->map(fn ($v, $k) => "{$k}={$v}")->implode(' '),
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(QuoteStatus::class)],
            'assigned' => ['nullable', 'string', 'max:20'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<QuoteRequest>
     */
    private function query(array $filters): Builder
    {
        return QuoteRequest::query()
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['assigned'] ?? null, fn ($q, $assigned) => $assigned === 'none'
                ? $q->whereNull('assigned_to')
                : $q->where('assigned_to', (int) $assigned))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }

    /**
     * Usuários ativos que podem atender orçamentos.
     *
     * @return list<array{value: int, label: string}>
     */
    private function assignableUsers(): array
    {
        $roles = array_filter(UserRole::cases(), fn (UserRole $r) => $r->canAccess(AdminModule::Quotes));

        return User::query()->where('active', true)->whereIn('role', $roles)->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name])
            ->all();
    }
}
