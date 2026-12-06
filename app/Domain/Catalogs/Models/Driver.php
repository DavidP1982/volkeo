<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\DriverFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Chofer (CAT-06). Aparece en los cortes; su acceso a la plataforma es opcional.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $carrier_id
 * @property string $name
 * @property string|null $license_number
 * @property string|null $phone
 * @property int|null $user_id
 * @property bool $is_active
 */
#[UseFactory(DriverFactory::class)]
class Driver extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<DriverFactory> */
    use HasFactory;

    protected $fillable = ['carrier_id', 'name', 'license_number', 'phone', 'is_active'];

    /**
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /**
     * Solo choferes activos.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
