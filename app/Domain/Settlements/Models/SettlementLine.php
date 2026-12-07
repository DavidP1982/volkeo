<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Models;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\RateUnit;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un acarreo dentro de un corte, con la tarifa y el importe congelados.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $settlement_id
 * @property int $haul_id
 * @property int $rate_id
 * @property RateUnit $unit
 * @property string $unit_price
 * @property string $quantity
 * @property string|null $volume
 * @property string $amount
 * @property-read Settlement $settlement
 * @property-read Haul $haul
 * @property-read Rate $rate
 */
class SettlementLine extends Model
{
    use BelongsToTenant;

    /** @var list<string> */
    protected $fillable = ['settlement_id', 'haul_id', 'rate_id', 'unit', 'unit_price', 'quantity', 'volume', 'amount'];

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    /**
     * @return BelongsTo<Haul, $this>
     */
    public function haul(): BelongsTo
    {
        return $this->belongsTo(Haul::class);
    }

    /**
     * @return BelongsTo<Rate, $this>
     */
    public function rate(): BelongsTo
    {
        return $this->belongsTo(Rate::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settlement_id' => 'integer',
            'haul_id' => 'integer',
            'rate_id' => 'integer',
            'unit' => RateUnit::class,
            'unit_price' => 'decimal:2',
            'quantity' => 'decimal:3',
            'volume' => 'decimal:3',
            'amount' => 'decimal:2',
        ];
    }
}
