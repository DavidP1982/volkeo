<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Hauls\Data\PanelSummary;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Support\Decimal;
use App\Domain\Settlements\Support\RateResolver;
use App\Domain\Settlements\Support\SettlementVisibility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Calcula los indicadores del panel (PAN-01): viajes, m³ y toneladas,
 * camiones activos e importe por pagar del periodo.
 *
 * Cuenta solo los acarreos que el usuario puede ver (HaulVisibility) y deja
 * fuera los rechazados. El importe solo se calcula para quien ve tarifas.
 */
final readonly class BuildPanelSummary
{
    public function __construct(private RateResolver $rates) {}

    /**
     * @param  string  $from  Primer día (Y-m-d) en la zona del cliente.
     * @param  string  $to  Último día, incluido.
     */
    public function handle(User $user, string $from, string $to, string $timezone, ?int $siteId = null): PanelSummary
    {
        $start = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $end = CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->utc();

        $base = fn () => HaulVisibility::apply(Haul::query(), $user)
            ->where('hauls.occurred_at', '>=', $start)
            ->where('hauls.occurred_at', '<', $end)
            ->whereIn('hauls.status', [HaulStatus::Validated, HaulStatus::Pending])
            ->when($siteId !== null, fn ($query) => $query->where('hauls.site_id', $siteId));

        $validated = $base()->where('hauls.status', HaulStatus::Validated)->count();
        $pending = $base()->where('hauls.status', HaulStatus::Pending)->count();

        $volumeMilli = 0;
        $tonnesMilli = 0;
        foreach ($base()->with('material:id,density')->select(['hauls.id', 'hauls.volume', 'hauls.material_id'])->lazyById(500, 'hauls.id', 'id') as $haul) {
            if ($haul->volume === null) {
                continue;
            }
            $milli = Decimal::toScaled($haul->volume, 3);
            $volumeMilli += $milli;
            $density = $haul->material?->density;
            if ($density !== null) {
                $tonnesMilli += Decimal::divRound($milli * Decimal::toScaled($density, 3), 1000);
            }
        }

        $activeTrucks = $base()->whereNotNull('hauls.truck_id')->distinct()->count('hauls.truck_id');

        [$toSettle, $withoutRate, $inOpen] = [null, 0, null];
        if ($user->can('viewAny', Rate::class)) {
            [$toSettle, $withoutRate] = $this->toSettle($base()->where('hauls.status', HaulStatus::Validated)->whereNull('hauls.settlement_id'));
            $inOpen = $this->inOpenSettlements($user);
        }

        return new PanelSummary(
            trips: $validated + $pending,
            validated: $validated,
            pending: $pending,
            volume: Decimal::fromScaled($volumeMilli, 3),
            tonnes: Decimal::fromScaled($tonnesMilli, 3),
            activeTrucks: $activeTrucks,
            toSettle: $toSettle,
            withoutRate: $withoutRate,
            inOpenSettlements: $inOpen,
        );
    }

    /**
     * Importe estimado de los acarreos validados que aún no están en un corte.
     *
     * @param  Builder<Haul>  $query
     * @return array{0: string, 1: int} Importe y cuántos acarreos no tienen importe.
     */
    private function toSettle(Builder $query): array
    {
        $cents = 0;
        $missing = 0;

        foreach ($query->with('route', 'material')->lazyById(500, 'hauls.id', 'id') as $haul) {
            $amount = $this->rates->quote($haul)?->amount;
            if ($amount === null) {
                $missing++;

                continue;
            }
            $cents += Decimal::toScaled($amount, 2);
        }

        return [Decimal::fromScaled($cents, 2), $missing];
    }

    /**
     * Neto de los cortes que ya se generaron y aún no se pagan.
     */
    private function inOpenSettlements(User $user): string
    {
        $cents = 0;
        $open = SettlementVisibility::apply(Settlement::query(), $user)
            ->whereIn('status', [SettlementStatus::Draft, SettlementStatus::Reviewed, SettlementStatus::Authorized])
            ->pluck('net_amount');

        foreach ($open as $net) {
            $cents += Decimal::toScaled((string) $net, 2);
        }

        return Decimal::fromScaled($cents, 2);
    }
}
