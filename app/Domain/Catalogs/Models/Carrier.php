<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\CarrierFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Transportista (CAT-06): empresa o persona dueña de camiones a la que se le paga.
 *
 * La cuenta bancaria se guarda cifrada con la llave de la aplicación.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $rfc
 * @property string|null $contact_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $bank_account
 * @property int|null $user_id
 * @property bool $is_active
 */
#[UseFactory(CarrierFactory::class)]
class Carrier extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<CarrierFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'legal_name', 'rfc', 'contact_name', 'phone', 'email', 'bank_account', 'is_active',
    ];

    protected $hidden = ['bank_account'];

    /**
     * Choferes del transportista.
     *
     * @return HasMany<Driver, $this>
     */
    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    /**
     * Solo transportistas activos.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Últimos 4 dígitos de la cuenta, para mostrar sin exponerla completa.
     */
    public function maskedBankAccount(): ?string
    {
        if ($this->bank_account === null || $this->bank_account === '') {
            return null;
        }

        return '•••• '.substr($this->bank_account, -4);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bank_account' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }
}
