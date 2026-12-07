<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Descuento aplicado a un corte: anticipo, diésel, daño, etc.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $settlement_id
 * @property string $concept
 * @property string $amount
 * @property int $user_id
 * @property CarbonImmutable $created_at
 * @property-read Settlement $settlement
 * @property-read User $user
 */
class SettlementDeduction extends Model
{
    use BelongsToTenant;

    /** @var list<string> */
    protected $fillable = ['settlement_id', 'concept', 'amount', 'user_id'];

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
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
        return ['amount' => 'decimal:2'];
    }
}
