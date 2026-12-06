<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveCarrier;
use App\Domain\Catalogs\Models\Carrier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\CarrierRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de transportistas (CAT-06).
 */
final class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Carrier::class);

        $search = $request->string('q')->trim()->toString();

        $carriers = Carrier::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('rfc', 'like', '%'.$search.'%')))
            ->withCount('drivers')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('catalogs.carriers.index', ['carriers' => $carriers, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Carrier::class);

        return view('catalogs.carriers.form', ['carrier' => new Carrier(['is_active' => true])]);
    }

    public function store(CarrierRequest $request, SaveCarrier $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->catalogData());

        return redirect()->route('catalogs.carriers.index')->with('status', 'Transportista creado.');
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('view', $carrier);

        return view('catalogs.carriers.form', ['carrier' => $carrier]);
    }

    public function update(CarrierRequest $request, Carrier $carrier, SaveCarrier $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->catalogData(), $carrier);

        return redirect()->route('catalogs.carriers.index')->with('status', 'Transportista actualizado.');
    }
}
