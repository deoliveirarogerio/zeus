<?php

namespace App\Http\Requests\Site;

use App\Models\QuoteRequest;
use App\Rules\CpfCnpj;
use App\Services\TurnstileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Formulário público /orcamento (seção 10.2). Itens são opcionais (pedido de orçamento geral).
 * O servidor não confia nos dados dos itens: só usa o id e a quantidade; nome e código vêm do banco.
 */
class StoreQuoteRequest extends FormRequest
{
    public const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

    public const MAX_ATTACHMENTS = 3;

    /** Campo-isca: invisível para pessoas; robôs costumam preencher. */
    public const HONEYPOT = 'website';

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'state' => mb_strtoupper(trim((string) $this->input('state'))),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')),
            'document' => preg_replace('/\D/', '', (string) $this->input('document')) ?: null,
            'items' => collect($this->input('items', []))->filter(fn ($item) => is_array($item))->values()->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            self::HONEYPOT => ['prohibited'],
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'document' => ['nullable', 'string', new CpfCnpj],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:13'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['required', Rule::in(self::STATES)],
            'message' => ['nullable', 'string', 'max:5000'],
            'elevator' => ['nullable', 'array:'.implode(',', array_keys(QuoteRequest::ELEVATOR_FIELDS))],
            'elevator.*' => ['nullable', 'string', 'max:120'],
            'items' => ['array', 'max:50'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'attachments' => ['array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'consent' => ['accepted'],
            TurnstileService::FIELD => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! app(TurnstileService::class)->verify($this->input(TurnstileService::FIELD), $this->ip())) {
                    $validator->errors()->add('captcha', 'Confirme que você não é um robô e envie de novo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'company' => 'empresa',
            'document' => 'CPF/CNPJ',
            'phone' => 'telefone',
            'city' => 'cidade',
            'state' => 'UF',
            'message' => 'observações',
            'items.*.quantity' => 'quantidade',
            'items.*.product_id' => 'produto',
            'attachments' => 'anexos',
            'attachments.*' => 'anexo',
            'consent' => 'consentimento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            self::HONEYPOT.'.prohibited' => 'Não foi possível enviar o pedido.',
            'consent.accepted' => 'Para enviar, autorize o uso dos seus dados para o orçamento.',
            'items.*.product_id.exists' => 'Um dos produtos da lista não está mais disponível. Remova-o e envie de novo.',
        ];
    }
}
