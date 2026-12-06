<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveDriver;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\DriverRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de choferes (CAT-06).
 */
final class DriverController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Driver::class);

        $search = $request->string('q')->trim()->toString();

        $drivers = Driver::query()
            ->with('carrier')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('catalogs.drivers.index', ['drivers' => $drivers, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Driver::class);

        return view('catalogs.drivers.form', ['driver' => new Driver(['is_active' => true]), 'carriers' => $this->carriers()]);
    }

    public function store(DriverRequest $request, SaveDriver $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated());

        return redirect()->route('catalogs.drivers.index')->with('status', 'Chofer creado.');
    }

    public function edit(Driver $driver): View
    {
        Gate::authorize('view', $driver);

        return view('catalogs.drivers.form', ['driver' => $driver, 'carriers' => $this->carriers()]);
    }

    public function update(DriverRequest $request, Driver $driver, SaveDriver $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $driver);

        return redirect()->route('catalogs.drivers.index')->with('status', 'Chofer actualizado.');
    }

    /**
     * Transportistas activos para el selector.
     *
     * @return array<int, string>
     */
    private function carriers(): array
    {
        return Carrier::query()->active()->orderBy('name')->pluck('name', 'id')->all();
    }
}
