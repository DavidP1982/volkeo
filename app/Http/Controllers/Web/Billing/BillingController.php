<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Billing;

use App\Domain\Billing\Actions\IssueCfdi;
use App\Domain\Billing\Actions\OpenBillingPortal;
use App\Domain\Billing\Actions\SaveFiscalData;
use App\Domain\Billing\Actions\StartCheckout;
use App\Domain\Billing\Enums\CfdiStatus;
use App\Domain\Billing\Exceptions\BillingUnavailableException;
use App\Domain\Billing\Exceptions\FacturamaException;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Billing\Support\FacturamaClient;
use App\Domain\Billing\Support\SatCatalog;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Support\TrialStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\FiscalDataRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            'cfdis' => CfdiInvoice::query()->latest('id')->limit(24)->get(),
            'regimes' => SatCatalog::fiscalRegimes(),
            'cfdiUses' => SatCatalog::cfdiUses(),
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

    /**
     * Datos fiscales para el CFDI (COM-05). Al guardarlos se timbran los pagos que los esperaban.
     */
    public function updateFiscalData(FiscalDataRequest $request, TenantContext $context, SaveFiscalData $save): RedirectResponse
    {
        /** @var array{legal_name: string, rfc: string, fiscal_regime: string, tax_zip_code: string, cfdi_use: string, billing_email?: string|null} $data */
        $data = $request->validated();
        $save->handle($this->actor($request), $this->tenant($context), $data);

        return redirect()->route('billing.index')->with('status', 'Datos fiscales guardados.');
    }

    /**
     * Vuelve a intentar el timbrado de un CFDI pendiente o con error.
     */
    public function retryCfdi(TenantContext $context, CfdiInvoice $cfdi, IssueCfdi $issue): RedirectResponse
    {
        $tenant = $this->tenant($context);
        Gate::authorize('manageBilling', $tenant);
        abort_unless($cfdi->isRetryable(), 409);

        $cfdi = $issue->handle($tenant, $cfdi);

        return $cfdi->status === CfdiStatus::Issued
            ? redirect()->route('billing.index')->with('status', 'Factura timbrada.')
            : redirect()->route('billing.index')->withErrors(['billing' => $cfdi->error ?? 'No se pudo timbrar.']);
    }

    /**
     * Descarga el PDF o el XML de un CFDI timbrado.
     */
    public function downloadCfdi(TenantContext $context, CfdiInvoice $cfdi, string $format, FacturamaClient $facturama): Response|RedirectResponse
    {
        $tenant = $this->tenant($context);
        Gate::authorize('viewBilling', $tenant);
        abort_unless($cfdi->status === CfdiStatus::Issued && $cfdi->facturama_id !== null && in_array($format, ['pdf', 'xml'], true), 404);

        try {
            $content = $facturama->download($cfdi->facturama_id, $format);
        } catch (FacturamaException $exception) {
            return redirect()->route('billing.index')->withErrors(['billing' => $exception->getMessage()]);
        }

        $name = 'Volkeo-'.($cfdi->serie ?? '').($cfdi->folio ?? (string) $cfdi->id).'.'.$format;

        return response($content, 200, [
            'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    private function tenant(TenantContext $context): Tenant
    {
        $tenant = $context->get();
        abort_if($tenant === null, 403);

        return $tenant;
    }
}
