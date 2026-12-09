<?php

use App\Enums\AdminModule;
use App\Enums\UserRole;

it('libera todos os módulos para o administrador', function () {
    expect(UserRole::Admin->modules())->toBe(AdminModule::cases());
});

it('restringe o editor a blog, páginas e downloads', function () {
    expect(UserRole::Editor->canAccess(AdminModule::Blog))->toBeTrue()
        ->and(UserRole::Editor->canAccess(AdminModule::Pages))->toBeTrue()
        ->and(UserRole::Editor->canAccess(AdminModule::Downloads))->toBeTrue()
        ->and(UserRole::Editor->canAccess(AdminModule::Quotes))->toBeFalse()
        ->and(UserRole::Editor->canAccess(AdminModule::Users))->toBeFalse();
});

it('restringe o comercial a orçamentos e produtos', function () {
    expect(UserRole::Commercial->canAccess(AdminModule::Quotes))->toBeTrue()
        ->and(UserRole::Commercial->canAccess(AdminModule::Products))->toBeTrue()
        ->and(UserRole::Commercial->canAccess(AdminModule::Blog))->toBeFalse()
        ->and(UserRole::Commercial->canAccess(AdminModule::Settings))->toBeFalse();
});
