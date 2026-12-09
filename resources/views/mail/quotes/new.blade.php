<x-mail::message>
# Novo pedido de orçamento

**Protocolo:** {{ $quote->protocol }}
**Recebido em:** {{ $quote->created_at->format('d/m/Y H:i') }}

## Cliente

**Nome:** {{ $quote->name }}
@if ($quote->company)
**Empresa:** {{ $quote->company }}
@endif
@if ($quote->document)
**CPF/CNPJ:** {{ \App\Rules\CpfCnpj::format($quote->document) }}
@endif
**E-mail:** {{ $quote->email }}
**Telefone:** {{ $quote->phone }}
**Cidade:** {{ $quote->city }}/{{ $quote->state }}

## Itens

@if ($quote->items->isEmpty())
Pedido sem produtos (orçamento geral).
@else
<x-mail::table>
| Produto | Código | Qtd. | Observação |
|:--------|:-------|-----:|:-----------|
@foreach ($quote->items as $item)
| {{ $item->product_name_snapshot }} | {{ $item->sku_snapshot ?? '—' }} | {{ $item->quantity }} | {{ $item->notes ?? '—' }} |
@endforeach
</x-mail::table>
@endif

@if ($quote->elevatorDetails())
## Dados do elevador

@foreach ($quote->elevatorDetails() as $detail)
**{{ $detail['label'] }}:** {{ $detail['value'] }}
@endforeach
@endif

@if ($quote->message)
## Observações

{{ $quote->message }}
@endif

@if ($quote->attachments->isNotEmpty())
**Anexos:** {{ $quote->attachments->count() }} arquivo(s), disponíveis no painel.
@endif

<x-mail::button :url="$url">
Abrir no painel
</x-mail::button>

Responda a este e-mail para falar direto com o cliente.
</x-mail::message>
