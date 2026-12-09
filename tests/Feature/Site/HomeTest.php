<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renderiza a home do site público', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Site/Home'));
});

it('define o idioma do documento como pt-BR', function () {
    $this->get('/')->assertSee('<html lang="pt-BR">', escape: false);
});
