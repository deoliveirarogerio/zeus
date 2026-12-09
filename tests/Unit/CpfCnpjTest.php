<?php

use App\Rules\CpfCnpj;

it('valida CPF e CNPJ pelos dígitos verificadores', function (string $value, bool $valid) {
    $digits = preg_replace('/\D/', '', $value);

    expect(strlen($digits) === 11 ? CpfCnpj::isCpf($digits) : CpfCnpj::isCnpj($digits))->toBe($valid);
})->with([
    ['529.982.247-25', true],
    ['529.982.247-24', false],
    ['111.111.111-11', false],
    ['11.222.333/0001-81', true],
    ['11.222.333/0001-80', false],
    ['00.000.000/0000-00', false],
]);

it('formata CPF e CNPJ', function () {
    expect(CpfCnpj::format('52998224725'))->toBe('529.982.247-25')
        ->and(CpfCnpj::format('11222333000181'))->toBe('11.222.333/0001-81')
        ->and(CpfCnpj::format(null))->toBeNull();
});
