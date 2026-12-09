<?php

namespace App\Http\Requests\Admin\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($target->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'active' => ['boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * O usuário logado não pode se desativar nem tirar o próprio perfil de administrador.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->user()->isNot($this->route('user'))) {
                    return;
                }

                if (! $this->boolean('active')) {
                    $validator->errors()->add('active', 'Você não pode desativar a sua própria conta.');
                }

                if ($this->user()->isAdmin() && $this->input('role') !== UserRole::Admin->value) {
                    $validator->errors()->add('role', 'Você não pode remover o seu próprio perfil de administrador.');
                }
            },
        ];
    }
}
