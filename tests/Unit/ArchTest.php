<?php

arch('não deixa funções de debug no código')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die'])
    ->not->toBeUsed();

arch('controllers do site ficam no namespace Site')
    ->expect('App\Http\Controllers\Site')
    ->toHaveSuffix('Controller');
