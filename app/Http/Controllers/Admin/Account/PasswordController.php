<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Account\PasswordUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Account/Password');
    }

    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->string('password')->toString()]);

        return back()->with('success', 'Senha alterada.');
    }
}
