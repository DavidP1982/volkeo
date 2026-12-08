<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Plan de suscripción de Volkeo (COM-03). Catálogo de la plataforma, no de un
 * cliente: lo administra MASTER (MAS-02).
 *
 * @property int $id
 * @property string $name
 * @property string $stripe_price_id Precio recurrente en Stripe (price_...).
 * @property string $interval month | year
 * @property string $price
 * @property string $currency
 * @property int $hauls_included Acarreos incluidos por mes.
 * @property bool $is_active
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class Plan extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'stripe_price_id', 'interval', 'price', 'currency', 'hauls_included', 'is_active'];

    /**
     * Periodo de cobro en español.
     */
    public function intervalLabel(): string
    {
        return $this->interval === 'year' ? 'al año' : 'al mes';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'hauls_included' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
