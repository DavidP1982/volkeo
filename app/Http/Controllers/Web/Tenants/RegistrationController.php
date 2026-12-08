<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenants;

use App\Domain\Tenants\Actions\RegisterTenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\RegisterTenantRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Registro en línea de un cliente nuevo (COM-01).
 */
final class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['trialDays' => (int) config('volkeo.trial.days'), 'trialHauls' => (int) config('volkeo.trial.hauls')]);
    }

    public function store(RegisterTenantRequest $request, RegisterTenant $register): RedirectResponse
    {
        $user = $register->handle(
            $request->string('company')->trim()->toString(),
            $request->string('name')->trim()->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
