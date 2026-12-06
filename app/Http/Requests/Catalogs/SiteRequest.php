<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Alta o edición de un sitio (CAT-01).
 */
final class SiteRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $site = $this->route('site');

        return $site instanceof Site ? $site : null;
    }

    protected function modelClass(): string
    {
        return Site::class;
    }

    /**
     * La geocerca llega del mapa como texto JSON; aquí se convierte en lista
     * de puntos para validarla. Un JSON roto queda como texto y falla "array".
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $raw = $this->input('geofence');

        if (! is_string($raw)) {
            return;
        }

        $decoded = $raw === '' ? null : json_decode($raw, true);
        $this->merge(['geofence' => $raw === '' ? null : ($decoded ?? $raw)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SiteType::class)],
            'name' => ['required', 'string', 'max:160', $this->uniqueInTenant('sites', 'name')],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'geofence' => ['nullable', 'array', 'list', 'min:3', 'max:200'],
            'geofence.*' => ['array', 'list', 'size:2'],
            'geofence.*.0' => ['numeric', 'between:-90,90'],
            'geofence.*.1' => ['numeric', 'between:-180,180'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'geofence.*' => 'La geocerca no es válida. Vuelve a dibujarla.',
            'geofence.min' => 'La geocerca necesita al menos 3 puntos.',
            'geofence.max' => 'La geocerca puede tener hasta 200 puntos.',
            'geofence.array' => 'La geocerca no es válida. Vuelve a dibujarla.',
        ];
    }

    /**
     * Datos validados, con la geocerca como pares [lat, lng] numéricos
     * redondeados a 6 decimales (unos 10 cm).
     *
     * @return array<string, mixed>
     */
    public function siteData(): array
    {
        $data = $this->validated();

        if (isset($data['geofence']) && is_array($data['geofence'])) {
            $data['geofence'] = array_map(
                fn (array $point): array => [round((float) $point[0], 6), round((float) $point[1], 6)],
                array_values($data['geofence']),
            );
        }

        return $data;
    }
}
