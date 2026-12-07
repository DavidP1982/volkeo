<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Exports;

use App\Domain\Settlements\Models\Settlement;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Relación de pago de un corte en Excel (COR-04).
 *
 * Una hoja: encabezado con a quién y qué periodo, el detalle por acarreo con
 * la tarifa congelada, los descuentos y los totales. Los importes van como
 * números para que el transportista pueda sumarlos o cruzarlos.
 */
final readonly class SettlementExport implements FromArray, ShouldAutoSize, WithTitle
{
    public function __construct(
        private Settlement $settlement,
        private string $timezone,
    ) {}

    public function title(): string
    {
        return $this->settlement->folio();
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        $s = $this->settlement;
        $rows = [
            ['Relación de pago', $s->folio()],
            [$s->carrier_id !== null ? 'Transportista' : 'Chofer', $s->payeeName()],
            ['Periodo', $s->period_from->format('d/m/Y').' al '.$s->period_to->format('d/m/Y')],
            ['Estatus', $s->status->label()],
            [],
            ['Acarreo', 'Fecha y hora', 'Camión', 'Sitio / ruta', 'Material', 'Volumen m³', 'Tarifa', 'Unidad', 'Cantidad', 'Importe'],
        ];

        foreach ($s->lines as $line) {
            $haul = $line->haul;
            $rows[] = [
                $haul->id,
                $haul->occurred_at->setTimezone($this->timezone)->format('d/m/Y H:i'),
                $haul->truck->economic_number ?? $haul->truck_tag,
                $haul->route?->label() ?? $haul->site->name,
                $haul->material->name ?? null,
                $line->volume === null ? null : (float) $line->volume,
                (float) $line->unit_price,
                $line->unit->short(),
                (float) $line->quantity,
                (float) $line->amount,
            ];
        }

        $rows[] = [];
        foreach ($s->deductions as $deduction) {
            $rows[] = ['Descuento', $deduction->concept, null, null, null, null, null, null, null, -1 * (float) $deduction->amount];
        }

        $rows[] = [];
        $rows[] = ['Viajes', $s->trips, null, null, null, (float) $s->volume, null, null, 'Importe bruto', (float) $s->gross_amount];
        $rows[] = [null, null, null, null, null, null, null, null, 'Descuentos', -1 * (float) $s->deductions_amount];
        $rows[] = [null, null, null, null, null, null, null, null, 'Neto a pagar', (float) $s->net_amount];

        return $rows;
    }
}
