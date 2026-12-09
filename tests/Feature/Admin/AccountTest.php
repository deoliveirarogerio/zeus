<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('qualquer perfil acessa o painel e a própria conta', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get('/admin')->assertOk();
    $this->actingAs($user)->get('/admin/minha-conta')->assertOk();
    $this->actingAs($user)->get('/admin/minha-conta/senha')->assertOk();
})->with(['admin', 'editor', 'commercial']);

it('atualiza nome e e-mail', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/admin/minha-conta', ['name' => 'Novo Nome', 'email' => 'novo@exemplo.com.br'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($user->fresh())->name->toBe('Novo Nome')->email->toBe('novo@exemplo.com.br');
});

it('altera a senha exigindo a senha atual', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/admin/minha-conta/senha', [
            'current_password' => 'errada',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])
        ->assertSessionHasErrors('current_password');

    $this->actingAs($user)
        ->put('/admin/minha-conta/senha', [
            'current_password' => 'password',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('nova-senha-123', $user->fresh()->password))->toBeTrue();
});
