<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Settlements;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Settlements\Actions\SaveRate;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settlements\RateRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tarifas de acarreo (COR-01). No se borran: se desactivan o se cierra su vigencia.
 */
final class RateController extends Controller
{
    /**
     * Lista de tarifas: activas primero, las más recientes arriba.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', Rate::class);

        $rates = Rate::query()
            ->with('route.origin', 'route.destination', 'site', 'carrier', 'material')
            ->orderByDesc('is_active')
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->paginate(50);

        return view('settlements.rates.index', ['rates' => $rates]);
    }

    public function create(TenantContext $context): View
    {
        Gate::authorize('create', Rate::class);

        $today = now($context->get()->timezone ?? 'UTC')->toDateString();

        return view('settlements.rates.form', [
            ...$this->options(),
            'rate' => new Rate(['unit' => RateUnit::CubicMeter, 'valid_from' => $today, 'is_active' => true]),
        ]);
    }

    public function store(RateRequest $request, SaveRate $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated());

        return redirect()->route('rates.index')->with('status', 'Tarifa creada.');
    }

    public function edit(Rate $rate): View
    {
        Gate::authorize('view', $rate);

        return view('settlements.rates.form', [...$this->options(), 'rate' => $rate]);
    }

    public function update(RateRequest $request, Rate $rate, SaveRate $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $rate);

        return redirect()->route('rates.index')->with('status', 'Tarifa actualizada.');
    }

    /**
     * Opciones de los selects del formulario.
     *
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'routes' => HaulRoute::query()->with('origin', 'destination')->get()
                ->mapWithKeys(fn (HaulRoute $route): array => [$route->id => $route->label()])->sort()->all(),
            'sites' => Site::query()->orderBy('name')->pluck('name', 'id')->all(),
            'carriers' => Carrier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'materials' => Material::query()->orderBy('name')->pluck('name', 'id')->all(),
            'units' => collect(RateUnit::cases())->mapWithKeys(fn (RateUnit $unit): array => [$unit->value => $unit->label()])->all(),
        ];
    }
}
