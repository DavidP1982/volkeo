<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Material que se acarrea (CAT-05): tepetate, grava, mineral, etc.
 *
 * La densidad (t/m³) es opcional y sirve para convertir entre unidades.
 * Se guarda como DECIMAL y se lee como texto para no perder precisión.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property MaterialUnit $unit
 * @property string|null $density
 * @property bool $is_active
 */
#[UseFactory(MaterialFactory::class)]
class Material extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<MaterialFactory> */
    use HasFactory;

    protected $fillable = ['name', 'unit', 'density', 'is_active'];

    /**
     * Solo materiales activos.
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
        return [
            'unit' => MaterialUnit::class,
            'density' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }
}
