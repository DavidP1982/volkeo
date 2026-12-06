<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * App del checador (CAP-01, CAP-02): página instalable en el celular.
 *
 * La página es pública y no lleva datos de ningún cliente: todo lo obtiene
 * después de vincularse, por la API de dispositivos firmada. Así puede
 * guardarse para abrir sin señal.
 *
 * Ojo: no debe existir una carpeta public/checador. Apache la serviría en
 * lugar de esta ruta y respondería 403. El manifiesto y los íconos viven
 * en public/pwa.
 */
final class CheckerAppController extends Controller
{
    /**
     * GET /checador: la app.
     */
    public function show(): View
    {
        return view('checker.app');
    }

    /**
     * GET /checador/sw.js: service worker que guarda la app para usarla sin señal.
     *
     * Se sirve desde Laravel para poder declarar el alcance "/checador"
     * (Service-Worker-Allowed) y que el navegador no lo guarde en su caché.
     */
    public function serviceWorker(): Response
    {
        return new Response((string) file_get_contents(resource_path('js/checker/sw.js')), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/checador',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
