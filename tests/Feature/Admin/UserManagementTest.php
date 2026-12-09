<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('nega o módulo de usuários a quem não é administrador', function (string $state) {
    $user = User::factory()->{$state}()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->get('/admin/usuarios')->assertForbidden();
    $this->actingAs($user)->get('/admin/usuarios/create')->assertForbidden();
    $this->actingAs($user)->post('/admin/usuarios', [])->assertForbidden();
    $this->actingAs($user)->get("/admin/usuarios/{$other->id}/edit")->assertForbidden();
    $this->actingAs($user)->delete("/admin/usuarios/{$other->id}")->assertForbidden();
})->with(['editor', 'commercial']);

it('lista, busca e filtra usuários', function () {
    $admin = User::factory()->create(['name' => 'Ana Admin']);
    User::factory()->editor()->create(['name' => 'Bruno Editor']);
    User::factory()->commercial()->inactive()->create(['name' => 'Carla Comercial']);

    $this->actingAs($admin)->get('/admin/usuarios')
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Index')->has('users.data', 3));

    $this->actingAs($admin)->get('/admin/usuarios?q=Bruno')
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Bruno Editor'));

    $this->actingAs($admin)->get('/admin/usuarios?role=commercial&status=inactive')
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Carla Comercial'));
});

it('cria usuário', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/usuarios', [
        'name' => 'Novo Editor',
        'email' => 'editor@exemplo.com.br',
        'role' => 'editor',
        'active' => true,
        'password' => 'senha-segura-1',
        'password_confirmation' => 'senha-segura-1',
    ])->assertRedirect('/admin/usuarios');

    $created = User::where('email', 'editor@exemplo.com.br')->firstOrFail();
    expect($created->role)->toBe(UserRole::Editor)
        ->and($created->active)->toBeTrue()
        ->and($created->email_verified_at)->not->toBeNull();
});

it('valida o cadastro de usuário', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/usuarios', [
        'name' => '',
        'email' => $admin->email,
        'role' => 'superuser',
        'password' => '123',
        'password_confirmation' => '456',
    ])->assertSessionHasErrors(['name', 'email', 'role', 'password']);
});

it('edita usuário mantendo a senha quando não informada', function () {
    $admin = User::factory()->create();
    $user = User::factory()->editor()->create();
    $oldHash = $user->password;

    $this->actingAs($admin)->put("/admin/usuarios/{$user->id}", [
        'name' => 'Nome Editado',
        'email' => $user->email,
        'role' => 'commercial',
        'active' => false,
        'password' => '',
        'password_confirmation' => '',
    ])->assertRedirect('/admin/usuarios');

    $user->refresh();
    expect($user->name)->toBe('Nome Editado')
        ->and($user->role)->toBe(UserRole::Commercial)
        ->and($user->active)->toBeFalse()
        ->and($user->password)->toBe($oldHash);
});

it('impede o administrador de se desativar ou perder o próprio perfil', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->put("/admin/usuarios/{$admin->id}", [
        'name' => $admin->name,
        'email' => $admin->email,
        'role' => 'editor',
        'active' => false,
    ])->assertSessionHasErrors(['active', 'role']);
});

it('exclui usuário, mas não a própria conta', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)->delete("/admin/usuarios/{$user->id}")->assertSessionHas('success');
    expect(User::find($user->id))->toBeNull();

    $this->actingAs($admin)->delete("/admin/usuarios/{$admin->id}")->assertForbidden();
});
