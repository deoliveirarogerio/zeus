<x-mail::message>
# Olá, {{ $quote->name }}!

Recebemos o seu pedido de orçamento. O número do protocolo é **{{ $quote->protocol }}**.

A nossa equipe comercial vai analisar o pedido e responder pelo e-mail ou telefone informados.

@if ($quote->items->isNotEmpty())
<x-mail::table>
| Produto | Qtd. |
|:--------|-----:|
@foreach ($quote->items as $item)
| {{ $item->product_name_snapshot }}{{ $item->sku_snapshot ? ' ('.$item->sku_snapshot.')' : '' }} | {{ $item->quantity }} |
@endforeach
</x-mail::table>
@endif

@if ($whatsapp)
<x-mail::button :url="$whatsapp" color="success">
Falar no WhatsApp
</x-mail::button>
@endif

@if ($phones)
Telefone: {{ implode(' / ', $phones) }}
@endif

Obrigado,<br>
{{ $company }}

<x-mail::subcopy>
Você recebeu esta mensagem porque enviou um pedido de orçamento pelo site da {{ $company }}. Se não foi você, ignore este e-mail.
</x-mail::subcopy>
</x-mail::message>
