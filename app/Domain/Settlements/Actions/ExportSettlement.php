<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Settlements\Exports\SettlementExport;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Descarga la relación de pago de un corte en Excel o PDF (COR-04) y lo deja
 * en la bitácora de exportaciones.
 */
final readonly class ExportSettlement
{
    public function __construct(
        private AuditLogger $audit,
        private TenantContext $context,
    ) {}

    public function excel(User $actor, Settlement $settlement): BinaryFileResponse
    {
        $this->load($settlement);
        $this->record($actor, $settlement, 'xlsx');

        return Excel::download(new SettlementExport($settlement, $this->timezone()), $this->fileName($settlement, 'xlsx'), ExcelFormat::XLSX);
    }

    public function pdf(User $actor, Settlement $settlement): Response
    {
        $this->load($settlement);
        $this->record($actor, $settlement, 'pdf');

        return Pdf::loadView('settlements.exports.pdf', [
            'settlement' => $settlement,
            'tenant' => $this->context->get(),
            'timezone' => $this->timezone(),
            'generatedAt' => now($this->timezone()),
        ])->setPaper('letter', 'portrait')->download($this->fileName($settlement, 'pdf'));
    }

    /**
     * Nombre del archivo, por ejemplo "corte-C-0007.xlsx".
     */
    public function fileName(Settlement $settlement, string $extension): string
    {
        return 'corte-'.$settlement->folio().'.'.$extension;
    }

    private function load(Settlement $settlement): void
    {
        $settlement->load([
            'carrier', 'driver', 'authorizer', 'deductions',
            'lines' => fn ($query) => $query->with('haul.truck', 'haul.material', 'haul.site', 'haul.route.origin', 'haul.route.destination')->orderBy('id'),
        ]);
    }

    private function timezone(): string
    {
        return $this->context->get()->timezone ?? 'UTC';
    }

    private function record(User $actor, Settlement $settlement, string $format): void
    {
        $this->audit->record(
            event: 'settlement_exported',
            description: "Descargó la relación de pago del corte {$settlement->folio()} en ".strtoupper($format),
            causer: $actor,
            subject: $settlement,
            properties: ['format' => $format],
            log: AuditLogger::EXPORTS,
        );
    }
}
