<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Platform;

use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Platform\Actions\SaveCatalogItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\CreditPackRequest;
use App\Http\Requests\Platform\PlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Catálogo comercial (MAS-02): planes y paquetes de créditos ligados a
 * precios de Stripe. Soporte lo consulta; solo MASTER lo cambia.
 */
final class CatalogController extends Controller
{
    public function index(): View
    {
        return view('platform.catalog.index', [
            'plans' => Plan::query()->orderByDesc('is_active')->orderBy('price')->get(),
            'packs' => CreditPack::query()->orderByDesc('is_active')->orderBy('credits')->get(),
        ]);
    }

    public function createPlan(): View
    {
        Gate::authorize('platform.manage');

        return view('platform.catalog.plan', ['plan' => new Plan(['interval' => 'month', 'currency' => 'mxn', 'is_active' => true])]);
    }

    public function storePlan(PlanRequest $request, SaveCatalogItem $save): RedirectResponse
    {
        $save->handle($this->actor($request), new Plan, $request->catalogData());

        return redirect()->route('platform.catalog.index')->with('status', 'Plan creado.');
    }

    public function editPlan(Plan $plan): View
    {
        return view('platform.catalog.plan', ['plan' => $plan]);
    }

    public function updatePlan(PlanRequest $request, Plan $plan, SaveCatalogItem $save): RedirectResponse
    {
        $save->handle($this->actor($request), $plan, $request->catalogData());

        return redirect()->route('platform.catalog.index')->with('status', 'Plan guardado.');
    }

    public function createPack(): View
    {
        Gate::authorize('platform.manage');

        return view('platform.catalog.pack', ['pack' => new CreditPack(['currency' => 'mxn', 'is_active' => true])]);
    }

    public function storePack(CreditPackRequest $request, SaveCatalogItem $save): RedirectResponse
    {
        $save->handle($this->actor($request), new CreditPack, $request->catalogData());

        return redirect()->route('platform.catalog.index')->with('status', 'Paquete creado.');
    }

    public function editPack(CreditPack $pack): View
    {
        return view('platform.catalog.pack', ['pack' => $pack]);
    }

    public function updatePack(CreditPackRequest $request, CreditPack $pack, SaveCatalogItem $save): RedirectResponse
    {
        $save->handle($this->actor($request), $pack, $request->catalogData());

        return redirect()->route('platform.catalog.index')->with('status', 'Paquete guardado.');
    }
}
