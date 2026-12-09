<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

it('exibe a tela de login do painel', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));
});

it('redireciona visitante do painel para o login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/usuarios')->assertRedirect('/admin/login');
});

it('autentica com e-mail e senha e registra o último acesso', function () {
    $user = User::factory()->create();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('recusa senha incorreta', function () {
    $user = User::factory()->create();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'errada'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('recusa usuário desativado', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);

    $this->assertGuest();
});

it('bloqueia após 5 tentativas erradas', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'errada']);
    }

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(session('errors')->first('email'))->toContain('Muitas tentativas');
});

it('desconecta usuário desativado durante a sessão', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->update(['active' => false]);

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('faz logout', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/logout')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('não oferece cadastro público', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/admin/register')->assertNotFound();
});

it('envia link de redefinição de senha', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/admin/esqueci-a-senha', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->get("/admin/redefinir-senha/{$notification->token}?email={$user->email}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/ResetPassword'));

        $this->post('/admin/redefinir-senha', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertRedirect('/admin/login');

        return true;
    });

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'nova-senha-123']);
    $this->assertAuthenticatedAs($user);
});

it('não revela se o e-mail existe ao pedir redefinição', function () {
    $this->post('/admin/esqueci-a-senha', ['email' => 'ninguem@exemplo.com'])
        ->assertSessionHas('status', __('passwords.sent'))
        ->assertSessionHasNoErrors();
});

it('não usa SSR nas páginas do painel', function () {
    $this->get('/admin/login');

    expect(config('inertia.ssr.enabled'))->toBeFalse();
});
