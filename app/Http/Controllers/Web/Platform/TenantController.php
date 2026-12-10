<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Platform;

use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Platform\Actions\AdjustTenantCredits;
use App\Domain\Platform\Actions\ReactivateTenant;
use App\Domain\Platform\Actions\SuspendTenant;
use App\Domain\Platform\Support\TenantDirectory;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Support\TrialStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\AdjustCreditsRequest;
use App\Http\Requests\Platform\ReasonRequest;
use App\Support\Tenancy\TenantContext;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Clientes de Volkeo para MASTER y soporte (MAS-01, MAS-02): listado con
 * plan, consumo, saldo y estatus; suspender, reactivar y ajustar créditos.
 *
 * Solo muestra datos comerciales. Los datos operativos de un cliente (sitios,
 * acarreos, cortes) no se ven aquí (fase 0: acceso de soporte autorizado).
 */
final class TenantController extends Controller
{
    public function index(Request $request, TenantDirectory $directory): View
    {
        $status = TenantStatus::tryFrom((string) $request->query('estatus'));
        $search = trim((string) $request->query('q'));

        return view('platform.tenants.index', [
            'tenants' => $directory->paginate($search, $status),
            'status' => $status,
            'search' => $search,
            'statuses' => TenantStatus::cases(),
        ]);
    }

    public function show(Tenant $tenant, TenantContext $context): View
    {
        return view('platform.tenants.show', [
            'tenant' => $tenant,
            'trial' => TrialStatus::for($tenant),
            'billing' => BillingStatus::for($tenant),
            'users' => $tenant->users()->orderBy('name')->get(['id', 'name', 'email', 'created_at']),
            'entries' => $context->run($tenant, fn () => CreditLedgerEntry::query()->latest('id')->limit(20)->get()),
        ]);
    }

    public function suspend(ReasonRequest $request, Tenant $tenant, SuspendTenant $suspend): RedirectResponse
    {
        return $this->guard(fn () => $suspend->handle($this->actor($request), $tenant, $request->reason()), $tenant, 'Cliente suspendido. Sus dispositivos ya no registran acarreos.');
    }

    public function reactivate(ReasonRequest $request, Tenant $tenant, ReactivateTenant $reactivate): RedirectResponse
    {
        return $this->guard(fn () => $reactivate->handle($this->actor($request), $tenant, $request->reason()), $tenant, 'Cliente reactivado.');
    }

    public function adjustCredits(AdjustCreditsRequest $request, Tenant $tenant, AdjustTenantCredits $adjust): RedirectResponse
    {
        $adjust->handle($this->actor($request), $tenant, (int) $request->validated('quantity'), trim((string) $request->validated('reason')));

        return redirect()->route('platform.tenants.show', $tenant)->with('status', 'Créditos ajustados.');
    }

    /**
     * @param  callable(): void  $action
     */
    private function guard(callable $action, Tenant $tenant, string $done): RedirectResponse
    {
        try {
            $action();
        } catch (DomainException $exception) {
            return redirect()->route('platform.tenants.show', $tenant)->withErrors(['reason' => $exception->getMessage()]);
        }

        return redirect()->route('platform.tenants.show', $tenant)->with('status', $done);
    }
}
