<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Hauls;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Actions\CorrectHaul;
use App\Domain\Hauls\Actions\RejectHaul;
use App\Domain\Hauls\Actions\ValidateHaul;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Exceptions\HaulLockedException;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hauls\BulkValidateRequest;
use App\Http\Requests\Hauls\CorrectHaulRequest;
use App\Http\Requests\Hauls\HaulFilterRequest;
use App\Http\Requests\Hauls\ReviewHaulRequest;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pantallas de acarreos: listado con filtros (ACA-01), detalle con foto,
 * mapa e historial (ACA-02) y validar, rechazar o corregir (ACA-03).
 */
final class HaulController extends Controller
{
    public function index(HaulFilterRequest $request): View
    {
        $timezone = $this->timezone();
        $filters = $request->filters($timezone);
        $query = $this->filtered($request, $filters, $timezone);

        $totals = [
            'trips' => (clone $query)->count(),
            'volume' => number_format((float) (clone $query)->sum('volume'), 2, '.', ''),
        ];
        $hauls = $query->with('site', 'truck', 'carrier', 'material')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return view('hauls.index', [
            'hauls' => $hauls,
            'filters' => $filters,
            'timezone' => $timezone,
            'totals' => $totals,
            'sites' => Site::query()->orderBy('name')->pluck('name', 'id')->all(),
            'trucks' => Truck::query()->orderBy('economic_number')->pluck('economic_number', 'id')->all(),
            'carriers' => Carrier::query()->orderBy('name')->pluck('name', 'id')->all(),
            'materials' => Material::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statuses' => collect(HaulStatus::cases())->mapWithKeys(fn (HaulStatus $status) => [$status->value => $status->label()])->all(),
            'flags' => collect(HaulFlag::cases())->mapWithKeys(fn (HaulFlag $flag) => [$flag->value => $flag->label()])->all(),
        ]);
    }

    public function show(Haul $haul): View
    {
        Gate::authorize('view', $haul);

        $haul->load('site', 'route.origin', 'route.destination', 'truck', 'carrier', 'driver', 'material', 'device', 'user', 'photos', 'events.user');

        return view('hauls.show', [
            'haul' => $haul,
            'timezone' => $this->timezone(),
            'trucks' => Truck::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $haul->truck_id))->orderBy('economic_number')->pluck('economic_number', 'id')->all(),
            'materials' => Material::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $haul->material_id))->orderBy('name')->pluck('name', 'id')->all(),
            'routes' => HaulRoute::query()->with('origin', 'destination')->get()->mapWithKeys(fn (HaulRoute $route) => [$route->id => $route->label()])->all(),
            'directions' => collect(HaulDirection::cases())->mapWithKeys(fn (HaulDirection $direction) => [$direction->value => $direction->label()])->all(),
        ]);
    }

    public function validateHaul(ReviewHaulRequest $request, Haul $haul, ValidateHaul $validate): RedirectResponse
    {
        return $this->guard(fn () => $validate->handle($this->actor($request), $haul, $request->validated('reason')), $haul, 'Acarreo validado.');
    }

    public function reject(ReviewHaulRequest $request, Haul $haul, RejectHaul $reject): RedirectResponse
    {
        return $this->guard(fn () => $reject->handle($this->actor($request), $haul, (string) $request->validated('reason')), $haul, 'Acarreo rechazado.');
    }

    public function correct(CorrectHaulRequest $request, Haul $haul, CorrectHaul $correct): RedirectResponse
    {
        return $this->guard(fn () => $correct->handle($this->actor($request), $haul, $request->changes(), (string) $request->validated('correction_reason')), $haul, 'Acarreo corregido.');
    }

    /**
     * Valida los acarreos marcados en el listado. Se salta los que el usuario
     * no puede revisar o que ya están en un corte.
     */
    public function bulkValidate(BulkValidateRequest $request, ValidateHaul $validate): RedirectResponse
    {
        $actor = $this->actor($request);
        $done = 0;

        /** @var list<int> $ids */
        $ids = $request->validated('hauls');
        $hauls = Haul::query()->whereKey($ids)->where('status', HaulStatus::Pending)->whereNull('settlement_id')->get();

        foreach ($hauls as $haul) {
            if ($actor->can('review', $haul)) {
                $validate->handle($actor, $haul);
                $done++;
            }
        }

        return back()->with('status', $done === 1 ? 'Se validó 1 acarreo.' : "Se validaron {$done} acarreos.");
    }

    /**
     * @param  callable(): mixed  $action
     */
    private function guard(callable $action, Haul $haul, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (HaulLockedException $exception) {
            return redirect()->route('hauls.show', $haul)->withErrors(['haul' => $exception->getMessage()]);
        }

        return redirect()->route('hauls.show', $haul)->with('status', $message);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Haul>
     */
    private function filtered(HaulFilterRequest $request, array $filters, string $timezone): Builder
    {
        $from = CarbonImmutable::createFromFormat('Y-m-d', (string) $filters['from'], $timezone)?->startOfDay()->utc();
        $to = CarbonImmutable::createFromFormat('Y-m-d', (string) $filters['to'], $timezone)?->endOfDay()->utc();

        $query = HaulVisibility::apply(Haul::query(), $this->actor($request))
            ->whereBetween('occurred_at', [$from, $to]);

        foreach (['site_id', 'truck_id', 'carrier_id', 'material_id', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['flag'])) {
            $query->whereJsonContains('flags', $filters['flag']);
        }

        return $query;
    }

    private function timezone(): string
    {
        return app(TenantContext::class)->get()->timezone ?? (string) config('app.timezone');
    }
}
