<?php

namespace App\Enums;

/**
 * Módulos do painel administrativo. Cada módulo vira um Gate `module:<valor>`
 * (ver AppServiceProvider) usado nas rotas, nas Policies e no menu.
 */
enum AdminModule: string
{
    case Slides = 'slides';
    case Products = 'products';
    case Quotes = 'quotes';
    case Blog = 'blog';
    case Downloads = 'downloads';
    case Pages = 'pages';
    case Settings = 'settings';
    case Users = 'users';

    public function gate(): string
    {
        return 'module:'.$this->value;
    }
}
