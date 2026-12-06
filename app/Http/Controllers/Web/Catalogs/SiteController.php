<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveSite;
use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Site;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\SiteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de sitios y sus frentes (CAT-01).
 */
final class SiteController extends Controller
{
    /**
     * Lista de sitios con búsqueda por nombre o ciudad.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Site::class);

        $search = $request->string('q')->trim()->toString();

        $sites = Site::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('city', 'like', '%'.$search.'%')))
            ->withCount('faces')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('catalogs.sites.index', ['sites' => $sites, 'search' => $search]);
    }

    public function create(): View
    {
        Gate::authorize('create', Site::class);

        return view('catalogs.sites.form', ['site' => new Site(['is_active' => true]), 'types' => SiteType::cases()]);
    }

    public function store(SiteRequest $request, SaveSite $save): RedirectResponse
    {
        $site = $save->handle($this->actor($request), $request->validated());

        return redirect()->route('catalogs.sites.edit', $site)->with('status', 'Sitio creado. Ahora puedes agregar sus frentes.');
    }

    public function edit(Site $site): View
    {
        Gate::authorize('view', $site);

        return view('catalogs.sites.form', ['site' => $site->load(['faces' => fn ($query) => $query->orderBy('name')]), 'types' => SiteType::cases()]);
    }

    public function update(SiteRequest $request, Site $site, SaveSite $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $site);

        return redirect()->route('catalogs.sites.index')->with('status', 'Sitio actualizado.');
    }
}
