<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Models\SettlementLine;
use App\Domain\Settlements\Support\Decimal;
use App\Domain\Settlements\Support\RateResolver;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Genera un corte en borrador para un transportista o un chofer (COR-02).
 *
 * Toma los acarreos validados del periodo que aún no están en otro corte,
 * calcula el importe de cada uno con la tarifa vigente y congela tarifa e
 * importe en settlement_lines. Si algún acarreo no tiene importe, no genera
 * nada: un corte nunca se paga incompleto.
 */
final readonly class GenerateSettlement
{
    /** Acarreos sin importe que se listan en el mensaje de error. */
    private const int MAX_LISTED = 5;

    public function __construct(
        private RateResolver $rates,
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  int|null  $carrierId  Transportista al que se le paga; nulo si es por chofer.
     * @param  int|null  $driverId  Chofer al que se le paga, cuando no hay transportista.
     * @param  string  $from  Primer día del periodo (Y-m-d, zona del cliente).
     * @param  string  $to  Último día, incluido.
     *
     * @throws ValidationException Si no hay acarreos o alguno no tiene importe.
     * @throws InvalidArgumentException Si no se indica exactamente uno: transportista o chofer.
     */
    public function handle(User $actor, ?int $carrierId, ?int $driverId, string $from, string $to, ?string $notes = null): Settlement
    {
        if (($carrierId === null) === ($driverId === null)) {
            throw new InvalidArgumentException('El corte es para un transportista o para un chofer.');
        }

        $timezone = $this->context->get()->timezone ?? 'UTC';
        $start = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $end = CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->utc();

        return DB::transaction(function () use ($actor, $carrierId, $driverId, $from, $to, $notes, $start, $end): Settlement {
            $hauls = Haul::query()
                ->with('route', 'material', 'truck')
                ->where('status', HaulStatus::Validated)
                ->whereNull('settlement_id')
                ->when($carrierId !== null, fn ($query) => $query->where('carrier_id', $carrierId))
                ->when($carrierId === null, fn ($query) => $query->where('driver_id', $driverId))
                ->where('occurred_at', '>=', $start)
                ->where('occurred_at', '<', $end)
                ->orderBy('occurred_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($hauls->isEmpty()) {
                throw ValidationException::withMessages([
                    'period_from' => 'No hay acarreos validados sin corte en ese periodo. Revisa las fechas o valida los acarreos pendientes.',
                ]);
            }

            $lines = [];
            $missing = [];
            $volumeMilli = 0;
            $grossCents = 0;

            foreach ($hauls as $haul) {
                $quote = $this->rates->quote($haul);

                if ($quote === null || $quote->amount === null || $quote->quantity === null) {
                    $missing[] = $this->describe($haul, $quote?->problem ?? 'Ninguna tarifa le aplica.');

                    continue;
                }

                $volumeMilli += $haul->volume === null ? 0 : Decimal::toScaled($haul->volume, 3);
                $grossCents += Decimal::toScaled($quote->amount, 2);
                $lines[] = [
                    'haul_id' => $haul->id,
                    'rate_id' => $quote->rate->id,
                    'unit' => $quote->rate->unit,
                    'unit_price' => $quote->rate->price,
                    'quantity' => $quote->quantity,
                    'volume' => $haul->volume,
                    'amount' => $quote->amount,
                ];
            }

            if ($missing !== []) {
                $listed = array_slice($missing, 0, self::MAX_LISTED);
                $more = count($missing) - count($listed);

                throw ValidationException::withMessages([
                    'period_from' => count($missing).' acarreo(s) no tienen importe y el corte no se generó. '
                        .implode(' ', $listed).($more > 0 ? " Y {$more} más." : '')
                        .' Agrega o ajusta las tarifas y vuelve a generarlo.',
                ]);
            }

            $settlement = Settlement::query()->create([
                'number' => $this->nextNumber(),
                'carrier_id' => $carrierId,
                'driver_id' => $driverId,
                'period_from' => $from,
                'period_to' => $to,
                'status' => SettlementStatus::Draft,
                'trips' => count($lines),
                'volume' => Decimal::fromScaled($volumeMilli, 3),
                'gross_amount' => Decimal::fromScaled($grossCents, 2),
                'deductions_amount' => '0.00',
                'net_amount' => Decimal::fromScaled($grossCents, 2),
                'notes' => $notes,
                'generated_by' => $actor->id,
            ]);

            foreach ($lines as $line) {
                SettlementLine::query()->create(['settlement_id' => $settlement->id, ...$line]);
            }

            $linked = Haul::query()
                ->whereKey(array_column($lines, 'haul_id'))
                ->whereNull('settlement_id')
                ->update(['settlement_id' => $settlement->id]);

            if ($linked !== count($lines)) {
                // Otro corte tomó alguno de estos acarreos al mismo tiempo.
                throw ValidationException::withMessages([
                    'period_from' => 'Algunos acarreos entraron a otro corte mientras se generaba este. Inténtalo de nuevo.',
                ]);
            }

            $this->audit->record(
                event: 'settlement_generated',
                description: "Generó el corte {$settlement->folio()} de {$settlement->payeeName()} por \${$settlement->gross_amount}",
                causer: $actor,
                subject: $settlement,
                properties: [
                    'trips' => $settlement->trips,
                    'gross_amount' => $settlement->gross_amount,
                    'period' => [$from, $to],
                ],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }

    /**
     * Siguiente folio del cliente.
     */
    private function nextNumber(): int
    {
        $last = Settlement::query()->lockForUpdate()->max('number');

        return (is_numeric($last) ? (int) $last : 0) + 1;
    }

    /**
     * Texto corto para identificar un acarreo sin importe.
     */
    private function describe(Haul $haul, string $reason): string
    {
        $timezone = $this->context->get()->timezone ?? 'UTC';
        $truck = $haul->truck->economic_number ?? $haul->truck_tag ?? 'sin camión';

        return "Acarreo {$haul->id} ({$truck}, {$haul->occurred_at->setTimezone($timezone)->format('d/m/Y H:i')}): {$reason}";
    }
}
