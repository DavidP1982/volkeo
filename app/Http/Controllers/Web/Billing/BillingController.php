<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Billing;

use App\Domain\Billing\Actions\OpenBillingPortal;
use App\Domain\Billing\Actions\StartCheckout;
use App\Domain\Billing\Exceptions\BillingUnavailableException;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Support\TrialStatus;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Plan y créditos del cliente (COM-03): situación actual, contratar un plan,
 * comprar créditos, ver los últimos movimientos y abrir el portal de
 * facturación de Stripe (COM-04).
 */
final class BillingController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $tenant = $this->tenant($context);
        Gate::authorize('viewBilling', $tenant);

        return view('billing.index', [
            'tenant' => $tenant,
            'trial' => TrialStatus::for($tenant),
            'billing' => BillingStatus::for($tenant),
            'subscription' => $tenant->subscription('default'),
            'plans' => Plan::query()->where('is_active', true)->orderBy('price')->get(),
            'packs' => CreditPack::query()->where('is_active', true)->orderBy('credits')->get(),
            'entries' => CreditLedgerEntry::query()->latest('id')->limit(30)->get(),
            'canManage' => $this->actor($request)->can('manageBilling', $tenant),
            'returned' => $request->query('pago'),
        ]);
    }

    public function subscribe(Request $request, TenantContext $context, Plan $plan, StartCheckout $checkout): RedirectResponse
    {
        $tenant = $this->tenant($context);
        Gate::authorize('manageBilling', $tenant);

        try {
            return $checkout->subscribe($this->actor($request), $tenant, $plan)->redirect();
        } catch (BillingUnavailableException $exception) {
            return redirect()->route('billing.index')->withErrors(['billing' => $exception->getMessage()]);
        }
    }

    public function buyCredits(Request $request, TenantContext $context, CreditPack $pack, StartCheckout $checkout): RedirectResponse
    {
        $tenant = $this->tenant($context);
        Gate::authorize('manageBilling', $tenant);

        try {
            return $checkout->buyCredits($this->actor($request), $tenant, $pack)->redirect();
        } catch (BillingUnavailableException $exception) {
            return redirect()->route('billing.index')->withErrors(['billing' => $exception->getMessage()]);
        }
    }

    /**
     * Portal de Stripe para la tarjeta, los pagos y las facturas (COM-04).
     */
    public function portal(Request $request, TenantContext $context, OpenBillingPortal $portal): RedirectResponse
    {
        $tenant = $this->tenant($context);
        Gate::authorize('manageBilling', $tenant);

        try {
            return redirect()->away($portal->handle($this->actor($request), $tenant));
        } catch (BillingUnavailableException $exception) {
            return redirect()->route('billing.index')->withErrors(['billing' => $exception->getMessage()]);
        }
    }

    private function tenant(TenantContext $context): Tenant
    {
        $tenant = $context->get();
        abort_if($tenant === null, 403);

        return $tenant;
    }
}
