<?php

namespace App\Http\Requests\Admin\Quotes;

use App\Enums\AdminModule;
use App\Enums\QuoteStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Atendimento do pedido no painel: situação, responsável e notas internas.
 */
class UpdateQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('quote_request'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $roles = array_map(fn (UserRole $r) => $r->value, array_filter(UserRole::cases(), fn (UserRole $r) => $r->canAccess(AdminModule::Quotes)));

        return [
            'status' => ['required', Rule::enum(QuoteStatus::class)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', $roles)->where('active', true)],
            'internal_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['status' => 'situação', 'assigned_to' => 'responsável', 'internal_notes' => 'notas internas'];
    }
}
