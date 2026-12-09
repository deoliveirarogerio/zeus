<?php

use App\Services\SettingService;
use App\Services\WhatsappLinkService;

it('monta o link do WhatsApp com mensagem codificada', function () {
    $settings = Mockery::mock(SettingService::class);
    $settings->shouldReceive('get')->with('contact.whatsapp')->andReturn('55 (11) 99475-5415');

    $service = new WhatsappLinkService($settings);

    expect($service->link('Olá, quero o Zeus VVVF & manual'))
        ->toBe('https://wa.me/5511994755415?text=Ol%C3%A1%2C%20quero%20o%20Zeus%20VVVF%20%26%20manual');
});

it('retorna nulo sem número configurado', function () {
    $settings = Mockery::mock(SettingService::class);
    $settings->shouldReceive('get')->andReturn(null);

    expect((new WhatsappLinkService($settings))->link())->toBeNull();
});
