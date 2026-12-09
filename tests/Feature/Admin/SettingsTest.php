<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Inertia\Testing\AssertableInertia as Assert;

function validSettings(array $overrides = []): array
{
    return array_replace_recursive([
        'company' => ['name' => 'Shadow Sistemas', 'brand' => 'Zeus Comandos', 'tagline' => 'Frase', 'document' => null],
        'contact' => ['email' => 'contato@exemplo.com.br', 'phones' => ['(11) 2143-8136', ''], 'whatsapp' => '55 (11) 99475-5415'],
        'address' => ['street' => 'Rua A, 1', 'district' => 'Centro', 'city' => 'São Paulo', 'state' => 'SP', 'zip' => '01000-000'],
        'social' => ['facebook' => 'https://facebook.com/zeus', 'instagram' => null, 'linkedin' => null, 'youtube' => null],
    ], $overrides);
}

it('só o administrador acessa as configurações', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get('/admin/configuracoes')->assertForbidden();
    $this->actingAs($user)->put('/admin/configuracoes', validSettings())->assertForbidden();
})->with(['editor', 'commercial']);

it('exibe e salva as configurações, normalizando telefones e WhatsApp', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->get('/admin/configuracoes')
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Settings/Edit')->has('settings.contact'));

    $this->actingAs($admin)->put('/admin/configuracoes', validSettings())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $settings = app(SettingService::class);
    expect($settings->get('contact.whatsapp'))->toBe('5511994755415')
        ->and($settings->get('contact.phones'))->toBe(['(11) 2143-8136'])
        ->and($settings->get('social.facebook'))->toBe('https://facebook.com/zeus')
        ->and(Setting::find('contact')->updated_by)->toBe($admin->id);
});

it('valida as configurações', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->put('/admin/configuracoes', validSettings([
        'company' => ['name' => ''],
        'contact' => ['email' => 'invalido', 'whatsapp' => '123'],
        'address' => ['state' => 'São Paulo'],
        'social' => ['facebook' => 'javascript:alert(1)'],
    ]))->assertSessionHasErrors(['company.name', 'contact.email', 'contact.whatsapp', 'address.state', 'social.facebook']);
});

it('compartilha as configurações com o site e atualiza após salvar', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('site.contact')->where('site.company.brand', 'Zeus Comandos'));

    app(SettingService::class)->save(['company' => ['name' => 'Nova Razão', 'brand' => 'Zeus Comandos']]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.company.name', 'Nova Razão'));
});

it('ignora grupos e campos desconhecidos', function () {
    app(SettingService::class)->save([
        'company' => ['name' => 'X', 'brand' => 'Y', 'hack' => 'z'],
        'unknown' => ['a' => 1],
    ]);

    expect(Setting::find('unknown'))->toBeNull()
        ->and(Setting::find('company')->value)->not->toHaveKey('hack');
});
