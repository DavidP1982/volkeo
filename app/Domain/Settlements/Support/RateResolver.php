<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Support;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;

/**
 * Elige la tarifa de un acarreo y calcula su importe (COR-01).
 *
 * Candidatas: tarifas activas del cliente, vigentes el día del acarreo (en la
 * zona horaria del cliente), cuyas dimensiones vacías o iguales coinciden con
 * el acarreo. Gana la más específica (ruta > transportista > material >
 * sitio); si empatan, la de vigencia más reciente.
 *
 * Importe = precio × cantidad, con enteros y redondeo medio hacia arriba al
 * centavo. Cantidad según la unidad: 1 viaje, el volumen en m³, volumen ×
 * densidad del material en toneladas, o la distancia de la ruta en km.
 *
 * Carga las tarifas una vez por instancia: para un corte se reutiliza la
 * misma instancia con todos sus acarreos.
 */
final class RateResolver
{
    /** @var Collection<int, Rate>|null */
    private ?Collection $rates = null;

    public function __construct(private readonly TenantContext $context) {}

    /**
     * Tarifa e importe del acarreo; nulo si ninguna tarifa le aplica.
     */
    public function quote(Haul $haul): ?RateQuote
    {
        $rate = $this->find($haul);

        if ($rate === null) {
            return null;
        }

        $priceCents = Decimal::toScaled($rate->price, 2);
        [$quantityMilli, $problem] = $this->quantity($rate->unit, $haul);

        if ($quantityMilli === null) {
            return new RateQuote($rate, null, null, $problem);
        }

        $amountCents = Decimal::divRound($priceCents * $quantityMilli, 1000);

        return new RateQuote($rate, Decimal::fromScaled($quantityMilli, 3), Decimal::fromScaled($amountCents, 2));
    }

    /**
     * La tarifa más específica vigente para el acarreo.
     */
    public function find(Haul $haul): ?Rate
    {
        $timezone = $this->context->get()->timezone ?? 'UTC';
        $day = $haul->occurred_at->setTimezone($timezone)->toDateString();

        return $this->rates()
            ->filter(function (Rate $rate) use ($haul, $day): bool {
                if ($rate->valid_from->toDateString() > $day) {
                    return false;
                }
                if ($rate->valid_to !== null && $rate->valid_to->toDateString() < $day) {
                    return false;
                }
                foreach (Rate::DIMENSIONS as $column) {
                    $value = $rate->getAttribute($column);
                    if ($value !== null && (int) $value !== (int) $haul->getAttribute($column)) {
                        return false;
                    }
                }

                return true;
            })
            ->sort(fn (Rate $a, Rate $b): int => [$b->specificity(), $b->valid_from->toDateString(), $b->id]
                <=> [$a->specificity(), $a->valid_from->toDateString(), $a->id])
            ->first();
    }

    /**
     * Cantidad cobrada en milésimas, o el motivo por el que no se puede calcular.
     *
     * @return array{0: int|null, 1: string|null}
     */
    private function quantity(RateUnit $unit, Haul $haul): array
    {
        if ($unit === RateUnit::Trip) {
            return [1000, null];
        }

        if ($unit === RateUnit::Kilometer) {
            $distance = $haul->route?->distance_km;

            return $distance === null
                ? [null, 'La tarifa es por km y el acarreo no tiene ruta con distancia.']
                : [Decimal::toScaled($distance, 3), null];
        }

        if ($haul->volume === null) {
            return [null, 'El acarreo no tiene volumen.'];
        }

        $volumeMilli = Decimal::toScaled($haul->volume, 3);

        if ($unit === RateUnit::CubicMeter) {
            return [$volumeMilli, null];
        }

        $density = $haul->material?->density;

        return $density === null
            ? [null, 'La tarifa es por tonelada y el material no tiene densidad.']
            : [Decimal::divRound($volumeMilli * Decimal::toScaled($density, 3), 1000), null];
    }

    /**
     * @return Collection<int, Rate>
     */
    private function rates(): Collection
    {
        return $this->rates ??= Rate::query()->where('is_active', true)->get();
    }
}
