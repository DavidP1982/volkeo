<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Exceptions\TooManyRowsException;
use App\Domain\Hauls\Exports\HaulsExport;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\HaulQuery;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exporta el listado de acarreos filtrado a Excel o PDF (ACA-04).
 *
 * Usa exactamente la misma consulta que la pantalla (HaulQuery), así que el
 * archivo trae lo que el usuario ve: su cliente, su alcance por rol y sus
 * filtros. Cada exportación queda en la bitácora.
 */
final readonly class ExportHauls
{
    /** Renglones máximos del PDF; dompdf tarda demasiado con más. */
    public const int PDF_MAX_ROWS = 1500;

    public function __construct(
        private AuditLogger $audit,
        private TenantContext $context,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  Validados por HaulFilterRequest.
     */
    public function excel(User $actor, array $filters, string $timezone): BinaryFileResponse
    {
        $query = HaulQuery::filtered($actor, $filters, $timezone);
        $this->record($actor, 'xlsx', $filters, (clone $query)->count());

        return Excel::download(new HaulsExport($query, $timezone), $this->fileName($filters, 'xlsx'), ExcelFormat::XLSX);
    }

    /**
     * @param  array<string, mixed>  $filters  Validados por HaulFilterRequest.
     *
     * @throws TooManyRowsException Si el filtro trae más de PDF_MAX_ROWS acarreos.
     */
    public function pdf(User $actor, array $filters, string $timezone): Response
    {
        $query = HaulQuery::filtered($actor, $filters, $timezone);
        $count = (clone $query)->count();

        if ($count > self::PDF_MAX_ROWS) {
            throw TooManyRowsException::forPdf($count, self::PDF_MAX_ROWS);
        }

        $hauls = $query->with('site', 'truck', 'carrier', 'material')->orderBy('occurred_at')->orderBy('id')->get();
        $this->record($actor, 'pdf', $filters, $count);

        $byCarrier = $hauls->groupBy(fn (Haul $haul): string => $haul->carrier_id === null ? 'Sin transportista' : $haul->carrier->name)
            ->map(fn ($group) => ['trips' => $group->count(), 'volume' => $group->sum(fn ($haul) => (float) $haul->volume)])
            ->sortKeys();

        return Pdf::loadView('hauls.exports.pdf', [
            'hauls' => $hauls,
            'filters' => $filters,
            'filterLabels' => $this->filterLabels($filters),
            'timezone' => $timezone,
            'tenant' => $this->context->get(),
            'byCarrier' => $byCarrier,
            'totalVolume' => $hauls->sum(fn ($haul) => (float) $haul->volume),
            'generatedAt' => now($timezone),
            'actor' => $actor,
        ])->setPaper('letter', 'landscape')->download($this->fileName($filters, 'pdf'));
    }

    /**
     * Filtros aplicados con nombres legibles, para el encabezado del PDF.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    private function filterLabels(array $filters): array
    {
        $labels = [
            'Sitio' => isset($filters['site_id']) ? Site::query()->find((int) $filters['site_id'])?->name : null,
            'Camión' => isset($filters['truck_id']) ? Truck::query()->find((int) $filters['truck_id'])?->economic_number : null,
            'Transportista' => isset($filters['carrier_id']) ? Carrier::query()->find((int) $filters['carrier_id'])?->name : null,
            'Material' => isset($filters['material_id']) ? Material::query()->find((int) $filters['material_id'])?->name : null,
            'Estado' => isset($filters['status']) ? HaulStatus::tryFrom((string) $filters['status'])?->label() : null,
            'Marca' => isset($filters['flag']) ? HaulFlag::tryFrom((string) $filters['flag'])?->label() : null,
        ];

        return array_filter($labels, fn (?string $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fileName(array $filters, string $extension): string
    {
        return "acarreos-{$filters['from']}-a-{$filters['to']}.{$extension}";
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function record(User $actor, string $format, array $filters, int $rows): void
    {
        $this->audit->record(
            event: 'hauls_exported',
            description: 'Exportó '.$rows.' acarreos a '.strtoupper($format),
            causer: $actor,
            properties: ['format' => $format, 'rows' => $rows, 'filters' => $filters],
            log: AuditLogger::EXPORTS,
        );
    }
}
