<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Domain\Billing\Enums\CfdiStatus;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * CFDI de un pago a Volkeo (COM-05). Se crea cuando Stripe confirma el pago
 * y se timbra en Facturama con los datos fiscales del cliente.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $stripe_invoice_id
 * @property string $concept
 * @property string $total Importe cobrado con IVA.
 * @property string $currency
 * @property CfdiStatus $status
 * @property string|null $facturama_id
 * @property string|null $uuid Folio fiscal del SAT.
 * @property string|null $serie
 * @property string|null $folio
 * @property array<string, string>|null $receiver
 * @property string|null $error
 * @property int $attempts
 * @property CarbonImmutable $paid_at
 * @property CarbonImmutable|null $issued_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class CfdiInvoice extends Model
{
    use BelongsToTenant;

    /** @var list<string> Solo lo que llega del pago; el resultado del timbrado se guarda con forceFill. */
    protected $fillable = ['stripe_invoice_id', 'concept', 'total', 'currency', 'status', 'paid_at'];

    /**
     * Indica si se puede volver a intentar el timbrado.
     */
    public function isRetryable(): bool
    {
        return $this->status !== CfdiStatus::Issued;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CfdiStatus::class,
            'total' => 'decimal:2',
            'receiver' => 'array',
            'attempts' => 'integer',
            'paid_at' => 'immutable_datetime',
            'issued_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
