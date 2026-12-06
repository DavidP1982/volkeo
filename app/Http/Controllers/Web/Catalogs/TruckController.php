<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\RegenerateTruckQr;
use App\Domain\Catalogs\Actions\SaveTruck;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\TruckRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de camiones (CAT-03) y su QR imprimible (CAT-04).
 */
final class TruckController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Truck::class);

        $search = $request->string('q')->trim()->toString();

        $trucks = Truck::query()
            ->with('carrier')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('economic_number', 'like', '%'.$search.'%')
                ->orWhere('plate', 'like', '%'.strtoupper(str_replace([' ', '-'], '', $search)).'%')
                ->orWhere('tag', 'like', '%'.$search.'%')))
            ->orderByDesc('is_active')
            ->orderBy('economic_number')
            ->paginate(25)
            ->withQueryString();

        return view('catalogs.trucks.index', ['trucks' => $trucks, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Truck::class);

        return view('catalogs.trucks.form', ['truck' => new Truck(['is_active' => true])] + $this->options());
    }

    public function store(TruckRequest $request, SaveTruck $save): RedirectResponse
    {
        $truck = $save->handle($this->actor($request), $request->truckData(), $request->photo());

        return redirect()->route('catalogs.trucks.edit', $truck)->with('status', 'Camión creado. Ya puedes imprimir su QR.');
    }

    public function edit(Truck $truck): View
    {
        Gate::authorize('view', $truck);

        return view('catalogs.trucks.form', ['truck' => $truck] + $this->options());
    }

    public function update(TruckRequest $request, Truck $truck, SaveTruck $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->truckData(), $request->photo(), $truck);

        return redirect()->route('catalogs.trucks.index')->with('status', 'Camión actualizado.');
    }

    /**
     * Hoja imprimible con el QR firmado del camión.
     */
    public function qr(Truck $truck, TruckQrCode $qr): View
    {
        Gate::authorize('view', $truck);

        return view('catalogs.trucks.qr', ['truck' => $truck->load('carrier'), 'svg' => $qr->svg($truck)]);
    }

    /**
     * Invalida el QR impreso y genera uno nuevo.
     */
    public function regenerateQr(Request $request, Truck $truck, RegenerateTruckQr $regenerate): RedirectResponse
    {
        Gate::authorize('update', $truck);

        $regenerate->handle($this->actor($request), $truck);

        return redirect()->route('catalogs.trucks.edit', $truck)->with('status', 'QR nuevo generado. Imprímelo y reemplaza el anterior: ya no es válido.');
    }

    /**
     * Opciones de los selectores.
     *
     * @return array{carriers: array<int, string>, drivers: array<int, string>, materials: array<int, string>}
     */
    private function options(): array
    {
        return [
            'carriers' => Carrier::query()->active()->orderBy('name')->pluck('name', 'id')->all(),
            'drivers' => Driver::query()->active()->orderBy('name')->pluck('name', 'id')->all(),
            'materials' => Material::query()->active()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }
}
