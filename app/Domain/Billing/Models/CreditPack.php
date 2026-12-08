<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Paquete de créditos de pago único (COM-03). Un crédito = un acarreo fuera de
 * lo incluido en el plan. Catálogo de la plataforma (MAS-02).
 *
 * @property int $id
 * @property string $name
 * @property string $stripe_price_id Precio de pago único en Stripe (price_...).
 * @property int $credits
 * @property string $price
 * @property string $currency
 * @property bool $is_active
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class CreditPack extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'stripe_price_id', 'credits', 'price', 'currency', 'is_active'];

    /**
     * Precio en centavos, como lo reporta Stripe en amount_total.
     */
    public function priceInCents(): int
    {
        return (int) round(((float) $this->price) * 100);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'credits' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
