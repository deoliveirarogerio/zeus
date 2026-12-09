<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página de contato. O formulário (consentimento LGPD, captcha, e-mail) entra na Etapa 8.
 */
class ContactController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Site/Contact');
    }
}
