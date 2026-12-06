<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Pantalla principal del panel. En la fase 3 mostrará las estadísticas (PAN-01).
 */
final class PanelController extends Controller
{
    public function __invoke(): View
    {
        return view('panel.home');
    }
}
