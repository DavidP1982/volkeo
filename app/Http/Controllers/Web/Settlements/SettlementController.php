<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Settlements;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Actions\AddSettlementDeduction;
use App\Domain\Settlements\Actions\AuthorizeSettlement;
use App\Domain\Settlements\Actions\CancelSettlement;
use App\Domain\Settlements\Actions\ExportSettlement;
use App\Domain\Settlements\Actions\GenerateSettlement;
use App\Domain\Settlements\Actions\MarkSettlementPaid;
use App\Domain\Settlements\Actions\RemoveSettlementDeduction;
use App\Domain\Settlements\Actions\ReopenSettlement;
use App\Domain\Settlements\Actions\ReviewSettlement;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Models\SettlementDeduction;
use App\Domain\Settlements\Support\SettlementVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settlements\GenerateSettlementRequest;
use App\Http\Requests\Settlements\SettlementDeductionRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Pantallas de cortes (COR-02, COR-03): lista, generar, detalle, descuentos y
 * flujo borrador → revisado → autorizado → pagado, o cancelado.
 *
 * Solo orquesta: los cálculos y reglas están en las Actions de Settlements.
 */
final class SettlementController extends Controller
{
    /**
     * Lista de cortes, los más recientes arriba; filtro opcional por estatus.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Settlement::class);

        $status = SettlementStatus::tryFrom($request->string('estatus')->toString());

        $settlements = SettlementVisibility::apply(Settlement::query(), $this->actor($request))
            ->with('carrier', 'driver')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('number')
            ->paginate(50)
            ->withQueryString();

        return view('settlements.index', [
            'settlements' => $settlements,
            'status' => $status,
            'statuses' => SettlementVisibility::isPortalUser($this->actor($request)) ? SettlementVisibility::PORTAL_STATUSES : SettlementStatus::cases(),
        ]);
    }

    /**
     * Formulario para generar un corte; por omisión, el mes en curso.
     */
    public function create(TenantContext $context): View
    {
        Gate::authorize('create', Settlement::class);

        $today = now($context->get()->timezone ?? 'UTC');

        return view('settlements.create', [
            'carriers' => Carrier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'drivers' => Driver::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'from' => $today->startOfMonth()->toDateString(),
            'to' => $today->toDateString(),
        ]);
    }

    public function store(GenerateSettlementRequest $request, GenerateSettlement $generate): RedirectResponse
    {
        $byCarrier = $request->validated('payee') === 'carrier';

        $settlement = $generate->handle(
            $this->actor($request),
            $byCarrier ? (int) $request->validated('carrier_id') : null,
            $byCarrier ? null : (int) $request->validated('driver_id'),
            (string) $request->validated('period_from'),
            (string) $request->validated('period_to'),
            $request->filled('notes') ? (string) $request->validated('notes') : null,
        );

        return redirect()->route('settlements.show', $settlement)
            ->with('status', "Corte {$settlement->folio()} generado en borrador con {$settlement->trips} acarreos.");
    }

    /**
     * Detalle del corte con sus acarreos, descuentos y totales.
     */
    public function show(Request $request, Settlement $settlement, TenantContext $context, AuthorizeSettlement $authorize): View
    {
        Gate::authorize('view', $settlement);

        $settlement->load([
            'carrier', 'driver', 'generator', 'reviewer', 'authorizer', 'payer', 'canceller', 'deductions.user',
            'lines' => fn ($query) => $query->with('haul.truck', 'haul.material', 'haul.site', 'haul.route.origin', 'haul.route.destination')->orderBy('id'),
        ]);

        return view('settlements.show', [
            'settlement' => $settlement,
            'timezone' => $context->get()->timezone ?? 'UTC',
            'pendingInPeriod' => $settlement->isDraft() ? $this->pendingInPeriod($settlement, $context) : 0,
            'needsTwoFactor' => $authorize->needsTwoFactor($this->actor($request), $settlement),
        ]);
    }

    public function storeDeduction(SettlementDeductionRequest $request, Settlement $settlement, AddSettlementDeduction $add): RedirectResponse
    {
        $add->handle($this->actor($request), $settlement, [
            'concept' => (string) $request->validated('concept'),
            'amount' => (string) $request->validated('amount'),
        ]);

        return redirect()->route('settlements.show', $settlement)->with('status', 'Descuento agregado.');
    }

    public function destroyDeduction(Request $request, Settlement $settlement, SettlementDeduction $deduction, RemoveSettlementDeduction $remove): RedirectResponse
    {
        Gate::authorize('update', $settlement);

        $remove->handle($this->actor($request), $settlement, $deduction);

        return redirect()->route('settlements.show', $settlement)->with('status', 'Descuento quitado.');
    }

    /**
     * Borrador → revisado: ya no admite descuentos y queda listo para autorizar.
     */
    public function review(Request $request, Settlement $settlement, ReviewSettlement $review): RedirectResponse
    {
        Gate::authorize('review', $settlement);

        $review->handle($this->actor($request), $settlement);

        return redirect()->route('settlements.show', $settlement)->with('status', 'Corte marcado como revisado. Falta que un administrador lo autorice.');
    }

    /**
     * Revisado → borrador, para corregirlo.
     */
    public function reopen(Request $request, Settlement $settlement, ReopenSettlement $reopen): RedirectResponse
    {
        Gate::authorize('reopen', $settlement);

        $reopen->handle($this->actor($request), $settlement, $this->reason($request));

        return redirect()->route('settlements.show', $settlement)->with('status', 'El corte regresó a borrador.');
    }

    /**
     * Revisado → autorizado, con separación de funciones.
     */
    public function approve(Request $request, Settlement $settlement, AuthorizeSettlement $authorize): RedirectResponse
    {
        Gate::authorize('approve', $settlement);

        $data = $request->validate(['code' => ['nullable', 'string', 'max:20']], [], ['code' => 'el código']);
        $code = isset($data['code']) ? (string) $data['code'] : null;

        $authorize->handle($this->actor($request), $settlement, $code);

        return redirect()->route('settlements.show', $settlement)->with('status', 'Corte autorizado. Ya no se puede modificar.');
    }

    /**
     * Autorizado → pagado.
     */
    public function markPaid(Request $request, Settlement $settlement, MarkSettlementPaid $markPaid): RedirectResponse
    {
        Gate::authorize('markPaid', $settlement);

        $data = $request->validate(
            ['payment_reference' => ['nullable', 'string', 'max:100']],
            [],
            ['payment_reference' => 'la referencia del pago'],
        );
        $reference = isset($data['payment_reference']) && $data['payment_reference'] !== '' ? (string) $data['payment_reference'] : null;

        $markPaid->handle($this->actor($request), $settlement, $reference);

        return redirect()->route('settlements.show', $settlement)->with('status', 'Corte marcado como pagado.');
    }

    /**
     * Descarta un borrador o revisado, o cancela uno autorizado; libera sus acarreos.
     */
    public function cancel(Request $request, Settlement $settlement, CancelSettlement $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $settlement);

        $cancel->handle($this->actor($request), $settlement, $this->reason($request));

        return redirect()->route('settlements.show', $settlement)->with('status', 'Corte cancelado. Sus acarreos quedaron libres para otro corte.');
    }

    /**
     * Relación de pago en Excel (COR-04).
     */
    public function exportExcel(Request $request, Settlement $settlement, ExportSettlement $export): BinaryFileResponse
    {
        Gate::authorize('export', $settlement);

        return $export->excel($this->actor($request), $settlement);
    }

    /**
     * Relación de pago en PDF (COR-04).
     */
    public function exportPdf(Request $request, Settlement $settlement, ExportSettlement $export): Response
    {
        Gate::authorize('export', $settlement);

        return $export->pdf($this->actor($request), $settlement);
    }

    /**
     * Motivo obligatorio para regresar a borrador o cancelar.
     */
    private function reason(Request $request): string
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:255']],
            [],
            ['reason' => 'el motivo'],
        );

        return (string) $data['reason'];
    }

    /**
     * Acarreos del mismo transportista o chofer y periodo que siguen por
     * validar: no entraron al corte y conviene avisarlo.
     */
    private function pendingInPeriod(Settlement $settlement, TenantContext $context): int
    {
        $timezone = $context->get()->timezone ?? 'UTC';

        return Haul::query()
            ->where('status', HaulStatus::Pending)
            ->where($settlement->carrier_id !== null ? 'carrier_id' : 'driver_id', $settlement->carrier_id ?? $settlement->driver_id)
            ->where('occurred_at', '>=', $settlement->period_from->shiftTimezone($timezone)->startOfDay()->utc())
            ->where('occurred_at', '<', $settlement->period_to->shiftTimezone($timezone)->addDay()->startOfDay()->utc())
            ->count();
    }
}
