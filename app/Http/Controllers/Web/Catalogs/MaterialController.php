<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveMaterial;
use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Models\Material;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\MaterialRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de materiales (CAT-05).
 */
final class MaterialController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Material::class);

        $materials = Material::query()->orderByDesc('is_active')->orderBy('name')->paginate(50);

        return view('catalogs.materials.index', ['materials' => $materials]);
    }

    public function create(): View
    {
        Gate::authorize('create', Material::class);

        return view('catalogs.materials.form', ['material' => new Material(['is_active' => true, 'unit' => MaterialUnit::CubicMeters]), 'units' => MaterialUnit::cases()]);
    }

    public function store(MaterialRequest $request, SaveMaterial $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated());

        return redirect()->route('catalogs.materials.index')->with('status', 'Material creado.');
    }

    public function edit(Material $material): View
    {
        Gate::authorize('view', $material);

        return view('catalogs.materials.form', ['material' => $material, 'units' => MaterialUnit::cases()]);
    }

    public function update(MaterialRequest $request, Material $material, SaveMaterial $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $material);

        return redirect()->route('catalogs.materials.index')->with('status', 'Material actualizado.');
    }
}
