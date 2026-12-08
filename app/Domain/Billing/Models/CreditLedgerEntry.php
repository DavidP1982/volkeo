<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Hauls\Models\Haul;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimiento de créditos de un cliente (COM-03). Nunca se edita ni se borra:
 * el saldo vigente está en tenants.credit_balance y cada renglón guarda el
 * saldo que dejó. Se crea solo con App\Domain\Billing\Support\CreditLedger.
 *
 * @property int $id
 * @property int $tenant_id
 * @property CreditEntryType $type
 * @property int $quantity Positivo suma, negativo resta.
 * @property int $balance Saldo después del movimiento.
 * @property string|null $reference
 * @property int|null $haul_id
 * @property int|null $credit_pack_id
 * @property int|null $user_id
 * @property string|null $note
 * @property CarbonImmutable $created_at
 * @property-read Haul|null $haul
 * @property-read CreditPack|null $creditPack
 * @property-read User|null $user
 */
class CreditLedgerEntry extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $table = 'credit_ledger';

    /**
     * @return BelongsTo<Haul, $this>
     */
    public function haul(): BelongsTo
    {
        return $this->belongsTo(Haul::class);
    }

    /**
     * @return BelongsTo<CreditPack, $this>
     */
    public function creditPack(): BelongsTo
    {
        return $this->belongsTo(CreditPack::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CreditEntryType::class,
            'quantity' => 'integer',
            'balance' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
