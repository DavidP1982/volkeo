<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Capture;

use App\Domain\Capture\Actions\IssuePairingCode;
use App\Domain\Capture\Actions\RevokeDevice;
use App\Domain\Capture\Actions\SaveDevice;
use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Site;
use App\Http\Controllers\Controller;
use App\Http\Requests\Capture\DeviceRequest;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de dispositivos de captura (CAP-05): alta, código de
 * vinculación y revocación.
 */
final class DeviceController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Device::class);

        $devices = Device::query()->with('site', 'user')->orderBy('status')->orderBy('name')->paginate(50);

        return view('capture.devices.index', [
            'devices' => $devices,
            'timezone' => app(TenantContext::class)->get()->timezone ?? config('app.timezone'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Device::class);

        return view('capture.devices.form', $this->formData(new Device(['type' => DeviceType::App])));
    }

    public function store(DeviceRequest $request, SaveDevice $save, IssuePairingCode $issue): RedirectResponse
    {
        $actor = $this->actor($request);
        $device = $save->handle($actor, $request->validated());
        $code = $issue->handle($actor, $device);

        return redirect()->route('catalogs.devices.edit', $device)
            ->with('status', 'Dispositivo dado de alta. Vincúlalo con el código.')
            ->with('pairing_code', $code);
    }

    public function edit(Device $device): View
    {
        Gate::authorize('view', $device);

        return view('capture.devices.form', $this->formData($device));
    }

    public function update(DeviceRequest $request, Device $device, SaveDevice $save): RedirectResponse
    {
        $save->handle($this->actor($request), $request->validated(), $device);

        return redirect()->route('catalogs.devices.index')->with('status', 'Dispositivo actualizado.');
    }

    /**
     * Genera un código nuevo. Si el dispositivo estaba vinculado, su llave deja de servir.
     */
    public function pairingCode(Request $request, Device $device, IssuePairingCode $issue): RedirectResponse
    {
        Gate::authorize('pair', $device);

        $code = $issue->handle($this->actor($request), $device);

        return redirect()->route('catalogs.devices.edit', $device)
            ->with('status', 'Código generado.')
            ->with('pairing_code', $code);
    }

    /**
     * Revoca el dispositivo de inmediato.
     */
    public function revoke(Request $request, Device $device, RevokeDevice $revoke): RedirectResponse
    {
        Gate::authorize('revoke', $device);

        $revoke->handle($this->actor($request), $device);

        return redirect()->route('catalogs.devices.index')->with('status', 'Dispositivo revocado. Ya no puede registrar acarreos.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Device $device): array
    {
        return [
            'device' => $device,
            'timezone' => app(TenantContext::class)->get()->timezone ?? config('app.timezone'),
            'types' => DeviceType::cases(),
            'sites' => Site::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $device->site_id))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'users' => User::query()
                ->where('tenant_id', app(TenantContext::class)->id())
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ];
    }
}
