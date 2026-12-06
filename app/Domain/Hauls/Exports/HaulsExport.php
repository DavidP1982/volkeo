<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Exports;

use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Models\Haul;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Hoja de Excel con los acarreos filtrados (ACA-04).
 *
 * La consulta ya viene limitada a lo que el usuario puede ver y al cliente
 * activo. Fechas en la zona horaria del cliente; cantidades como números
 * para poder sumarlas en Excel.
 */
final readonly class HaulsExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithTitle
{
    /**
     * @param  Builder<Haul>  $query
     */
    public function __construct(
        private Builder $query,
        private string $timezone,
    ) {}

    /**
     * @return Builder<Haul>
     */
    public function query(): Builder
    {
        return $this->query
            ->with('site', 'route.origin', 'route.destination', 'truck', 'carrier', 'driver', 'material', 'user', 'device')
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function title(): string
    {
        return 'Acarreos';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Folio', 'Fecha y hora', 'Sitio', 'Ruta', 'Camión', 'Placa', 'Tag', 'Transportista', 'Chofer',
            'Material', 'Sentido', 'Llenado %', 'Capacidad m³', 'Volumen m³', 'Estado', 'Marcas',
            'Origen', 'Dispositivo', 'Checador',
        ];
    }

    /**
     * @param  Haul  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        $local = $row->occurred_at->setTimezone($this->timezone);

        return [
            $row->id,
            ExcelDate::dateTimeToExcel(new \DateTimeImmutable($local->format('Y-m-d H:i:s'))),
            $row->site->name,
            $row->route?->label(),
            $row->truck?->economic_number,
            $row->truck?->plate,
            $row->truck_tag,
            $row->carrier?->name,
            $row->driver?->name,
            $row->material?->name,
            $row->direction?->label(),
            (float) $row->fill_percentage,
            $row->capacity === null ? null : (float) $row->capacity,
            $row->volume === null ? null : (float) $row->volume,
            $row->status->label(),
            implode(', ', array_map(fn (string $flag): string => HaulFlag::tryFrom($flag)?->label() ?? $flag, $row->flags ?? [])),
            $row->source->label(),
            $row->device?->name,
            $row->user?->name,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => 'dd/mm/yyyy hh:mm',
            'L' => NumberFormat::FORMAT_NUMBER_00,
            'M' => NumberFormat::FORMAT_NUMBER_00,
            'N' => NumberFormat::FORMAT_NUMBER_00,
        ];
    }
}
