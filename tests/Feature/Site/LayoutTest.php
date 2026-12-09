<?php

use App\Services\SettingService;

it('mostra dados de contato das configurações no HTML renderizado pelo servidor', function () {
    app(SettingService::class)->save([
        'contact' => ['email' => 'vendas@exemplo.com.br', 'phones' => ['(11) 2143-8136'], 'whatsapp' => '5511994755415'],
    ]);

    // Sem SSR nos testes, os dados chegam nas props da página.
    $this->get('/')
        ->assertOk()
        ->assertSee('vendas@exemplo.com.br')
        ->assertSee('5511994755415');
});
