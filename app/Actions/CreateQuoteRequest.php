<?php

namespace App\Actions;

use App\Mail\NewQuoteRequestMail;
use App\Mail\QuoteReceivedMail;
use App\Models\Product;
use App\Models\QuoteAttachment;
use App\Models\QuoteRequest;
use App\Services\SettingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cria o pedido de orçamento (seção 10.2): itens com snapshot, protocolo, anexos e e-mails.
 */
class CreateQuoteRequest
{
    public function __construct(private SettingService $settings) {}

    /**
     * @param  array<string, mixed>  $data  Dados validados por StoreQuoteRequest.
     * @param  list<UploadedFile>  $files
     * @param  array<string, mixed>  $source  Origem (UTM, página de entrada).
     */
    public function handle(array $data, array $files, ?string $ip, array $source = []): QuoteRequest
    {
        $stored = [];

        try {
            $quote = DB::transaction(function () use ($data, $files, $ip, $source, &$stored) {
                $quote = new QuoteRequest([
                    ...collect($data)->only(['name', 'company', 'document', 'email', 'phone', 'city', 'state', 'message'])->all(),
                    'elevator_data' => collect($data['elevator'] ?? [])->map(fn ($v) => trim((string) $v))->filter()->all() ?: null,
                ]);
                $quote->forceFill([
                    'protocol' => $this->nextProtocol(),
                    'source' => $source ?: null,
                    'consent_at' => now(),
                    'consent_ip' => $ip,
                    'consent_text' => QuoteRequest::CONSENT_TEXT,
                ])->save();

                $quote->items()->createMany($this->items($data['items'] ?? []));

                foreach ($files as $file) {
                    $path = $file->storeAs("quotes/{$quote->id}", Str::uuid().'.'.$file->guessExtension(), QuoteAttachment::DISK);
                    $stored[] = $path;
                    $quote->attachments()->create([
                        'path' => $path,
                        'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                        'mime' => $file->getMimeType() ?? 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                return $quote;
            });
        } catch (\Throwable $e) {
            Storage::disk(QuoteAttachment::DISK)->delete($stored);
            throw $e;
        }

        $this->sendMails($quote);

        return $quote;
    }

    /**
     * Itens: o servidor busca o produto pelo id e grava nome e código atuais (snapshot).
     * Produtos repetidos são somados.
     *
     * @param  list<array{product_id: int, quantity: int, notes?: string|null}>  $items
     * @return list<array<string, mixed>>
     */
    private function items(array $items): array
    {
        $products = Product::query()->whereKey(collect($items)->pluck('product_id'))->get()->keyBy('id');

        return collect($items)
            ->groupBy('product_id')
            ->map(function ($rows, $productId) use ($products) {
                $product = $products[$productId];

                return [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'quantity' => min(9999, (int) $rows->sum('quantity')),
                    'notes' => $rows->pluck('notes')->map(fn ($n) => trim((string) $n))->filter()->implode(' / ') ?: null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Próximo protocolo do ano: ORC-AAAA-000001. Em caso de corrida, a chave única do banco
     * barra a duplicata e a transação inteira é refeita (até 3 tentativas).
     */
    private function nextProtocol(): string
    {
        $prefix = 'ORC-'.now()->year.'-';
        $last = QuoteRequest::withTrashed()->where('protocol', 'like', $prefix.'%')->lockForUpdate()->max('protocol');
        $number = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    private function sendMails(QuoteRequest $quote): void
    {
        $to = config('site.quote_notify_to') ?: ($this->settings->all()['contact']['email'] ?? null);

        if ($to) {
            Mail::to($to)->queue(new NewQuoteRequestMail($quote));
        }

        Mail::to($quote->email, $quote->name)->queue(new QuoteReceivedMail($quote));
    }

    /**
     * Repete a criação se dois pedidos simultâneos gerarem o mesmo protocolo.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $files
     * @param  array<string, mixed>  $source
     */
    public function handleWithRetry(array $data, array $files, ?string $ip, array $source = []): QuoteRequest
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->handle($data, $files, $ip, $source);
            } catch (QueryException $e) {
                $duplicate = str_contains($e->getMessage(), 'protocol') && in_array($e->getCode(), ['23000', '23505'], true);

                if (! $duplicate || $attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
