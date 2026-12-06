<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Models\HaulRoute;
use Illuminate\Database\Eloquent\Model;

/**
 * Alta o edición de una ruta (CAT-07). Origen y destino deben ser
 * sitios distintos del mismo cliente, y no puede repetirse el par.
 */
final class HaulRouteRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $route = $this->route('haulRoute');

        return $route instanceof HaulRoute ? $route : null;
    }

    protected function modelClass(): string
    {
        return HaulRoute::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'origin_site_id' => ['required', 'integer', $this->existsInTenant('sites')],
            'destination_site_id' => [
                'required', 'integer', 'different:origin_site_id', $this->existsInTenant('sites'),
                $this->uniqueInTenant('routes', 'destination_site_id')->where('origin_site_id', $this->integer('origin_site_id')),
            ],
            'distance_km' => ['nullable', 'decimal:0,2', 'gt:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'destination_site_id.different' => 'El destino debe ser distinto del origen.',
            'destination_site_id.unique' => 'Ya existe una ruta con ese origen y destino.',
        ];
    }
}
