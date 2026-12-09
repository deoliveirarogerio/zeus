<?php

namespace App\Http\Requests\Admin\Settings;

use App\Enums\AdminModule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(AdminModule::Settings->gate());
    }

    /**
     * Remove campos vazios da lista de telefones e deixa só dígitos no WhatsApp.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact' => [
                ...(array) $this->input('contact', []),
                'phones' => array_values(array_filter((array) $this->input('contact.phones', []), fn ($p) => filled($p))),
                'whatsapp' => preg_replace('/\D/', '', (string) $this->input('contact.whatsapp')) ?: null,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company.name' => ['required', 'string', 'max:120'],
            'company.brand' => ['required', 'string', 'max:120'],
            'company.tagline' => ['nullable', 'string', 'max:255'],
            'company.document' => ['nullable', 'string', 'max:20'],

            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.phones' => ['array', 'max:4'],
            'contact.phones.*' => ['string', 'max:30'],
            'contact.whatsapp' => ['nullable', 'digits_between:12,13'],

            'address.street' => ['nullable', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:120'],
            'address.city' => ['nullable', 'string', 'max:120'],
            'address.state' => ['nullable', 'string', 'size:2'],
            'address.zip' => ['nullable', 'string', 'max:10'],

            'social.facebook' => ['nullable', 'url:https', 'max:255'],
            'social.instagram' => ['nullable', 'url:https', 'max:255'],
            'social.linkedin' => ['nullable', 'url:https', 'max:255'],
            'social.youtube' => ['nullable', 'url:https', 'max:255'],
            'social.x' => ['nullable', 'url:https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company.name' => 'nome da empresa',
            'company.brand' => 'marca',
            'company.tagline' => 'frase de apresentação',
            'company.document' => 'CNPJ',
            'contact.email' => 'e-mail',
            'contact.phones' => 'telefones',
            'contact.phones.*' => 'telefone',
            'contact.whatsapp' => 'WhatsApp',
            'address.street' => 'endereço',
            'address.district' => 'bairro',
            'address.city' => 'cidade',
            'address.state' => 'UF',
            'address.zip' => 'CEP',
            'social.facebook' => 'Facebook',
            'social.instagram' => 'Instagram',
            'social.linkedin' => 'LinkedIn',
            'social.youtube' => 'YouTube',
            'social.x' => 'X (Twitter)',
        ];
    }

    public function messages(): array
    {
        return [
            'contact.whatsapp.digits_between' => 'Informe o WhatsApp com DDI e DDD, ex.: 55 11 99999-9999.',
        ];
    }
}
