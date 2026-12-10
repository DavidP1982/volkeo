<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Actions\BuildPanelSummary;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\Permission;
use App\Domain\Tenants\Support\OnboardingSteps;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PanelRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantalla principal con los indicadores del periodo (PAN-01).
 *
 * Quien no tiene dashboard.view (checador) ve solo el saludo. Cada usuario
 * ve los números de los acarreos que puede ver; el importe, solo quien ve
 * tarifas.
 */
final class PanelController extends Controller
{
    public function __invoke(PanelRequest $request, TenantContext $context, BuildPanelSummary $build, OnboardingSteps $onboarding): View|RedirectResponse
    {
        $user = $this->actor($request);

        // El equipo de Volkeo no tiene cliente: su inicio es el panel de plataforma (MAS-01).
        if ($user->isPlatformUser()) {
            return redirect()->route('platform.tenants.index');
        }
        $steps = $user->can(Permission::UsersManage->value) && $context->has() ? $onboarding->all() : [];
        $pendingSteps = array_filter($steps, fn (array $step): bool => ! $step['done']);
        $onboardingSteps = $pendingSteps === [] ? [] : $steps;

        if (! $user->can(Permission::DashboardView->value)) {
            return view('panel.home', ['summary' => null, 'onboarding' => $onboardingSteps]);
        }

        $timezone = $context->get()->timezone ?? 'UTC';
        [$from, $to] = $request->period($timezone);
        $siteIds = HaulVisibility::siteIds($user);

        return view('panel.home', [
            'onboarding' => $onboardingSteps,
            'summary' => $build->handle($user, $from, $to, $timezone, $request->siteId()),
            'from' => $from,
            'to' => $to,
            'siteId' => $request->siteId(),
            'sites' => Site::query()
                ->when($siteIds !== null, fn ($query) => $query->whereIn('id', $siteIds))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ]);
    }
}
