<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveHaulRoute;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Site;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\HaulRouteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de rutas origen-destino (CAT-07).
 */
final class HaulRouteController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', HaulRoute::class);

        $routes = HaulRoute::query()
            ->with(['origin', 'destination'])
            ->orderByDesc('is_active')
            ->latest('id')
            ->paginate(50);

        return view('catalogs.routes.index', ['routes' => $routes]);
    }

    public function create(): View
    {
        Gate::authorize('create', HaulRoute::class);

        return view('catalogs.routes.form', ['haulRoute' => new HaulRoute(['is_active' => true]), 'sites' => $this->sites()]);
    }

    public function store(HaulRouteRequest $request, SaveHaulRoute $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated());

        return redirect()->route('catalogs.routes.index')->with('status', 'Ruta creada.');
    }

    public function edit(HaulRoute $haulRoute): View
    {
        Gate::authorize('view', $haulRoute);

        return view('catalogs.routes.form', ['haulRoute' => $haulRoute, 'sites' => $this->sites()]);
    }

    public function update(HaulRouteRequest $request, HaulRoute $haulRoute, SaveHaulRoute $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $haulRoute);

        return redirect()->route('catalogs.routes.index')->with('status', 'Ruta actualizada.');
    }

    /**
     * Sitios activos para los selectores de origen y destino.
     *
     * @return array<int, string>
     */
    private function sites(): array
    {
        return Site::query()->active()->orderBy('name')->pluck('name', 'id')->all();
    }
}
