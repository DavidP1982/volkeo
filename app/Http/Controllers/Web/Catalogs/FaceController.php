<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\SaveFace;
use App\Domain\Catalogs\Models\Face;
use App\Domain\Catalogs\Models\Site;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\FaceRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Alta y edición de frentes dentro de un sitio (CAT-01).
 */
final class FaceController extends Controller
{
    public function store(FaceRequest $request, Site $site, SaveFace $save): RedirectResponse
    {
        $save->handle($this->actor($request), $site, $request->faceData());

        return redirect()->route('catalogs.sites.edit', $site)->with('status', 'Frente agregado.');
    }

    public function update(FaceRequest $request, Face $face, SaveFace $save): RedirectResponse
    {
        $save->handle($this->actor($request), $face->site, $request->faceData(), $face);

        return redirect()->route('catalogs.sites.edit', $face->site)->with('status', 'Frente actualizado.');
    }
}
