<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Indicadores (orçamentos, produtos mais cotados, artigos, downloads)
     * entram conforme os módulos forem implementados (seção 10.1).
     */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard');
    }
}
