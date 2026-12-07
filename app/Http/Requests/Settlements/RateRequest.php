<?php

declare(strict_types=1);

namespace App\Http\Requests\Settlements;

use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use App\Http\Requests\Catalogs\CatalogRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Alta o edición de una tarifa (COR-01).
 *
 * Ruta, sitio, transportista y material son opcionales (vacío = cualquiera)
 * y deben ser del cliente activo. Precio en pesos con hasta 2 decimales.
 */
final class RateRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $rate = $this->route('rate');

        return $rate instanceof Rate ? $rate : null;
    }

    protected function modelClass(): string
    {
        return Rate::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'route_id' => ['nullable', 'integer', $this->existsInTenant('routes')],
            'site_id' => ['nullable', 'integer', $this->existsInTenant('sites')],
            'carrier_id' => ['nullable', 'integer', $this->existsInTenant('carriers')],
            'material_id' => ['nullable', 'integer', $this->existsInTenant('materials')],
            'unit' => ['required', Rule::enum(RateUnit::class)],
            'price' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'route_id' => 'la ruta',
            'site_id' => 'el sitio',
            'carrier_id' => 'el transportista',
            'material_id' => 'el material',
            'unit' => 'la forma de cobro',
            'price' => 'el precio',
            'valid_from' => 'el inicio de vigencia',
            'valid_to' => 'el fin de vigencia',
            'notes' => 'las notas',
        ];
    }
}
