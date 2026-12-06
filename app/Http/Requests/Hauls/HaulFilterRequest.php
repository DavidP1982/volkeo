<?php

declare(strict_types=1);

namespace App\Http\Requests\Hauls;

use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de acarreos (ACA-01).
 *
 * Las fechas son días en la zona horaria del cliente; se convierten a UTC
 * para consultar (regla 8). Sin fechas, muestra los últimos 7 días.
 */
final class HaulFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Haul::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = (int) app(TenantContext::class)->id();
        $exists = fn (string $table) => Rule::exists($table, 'id')->where('tenant_id', $tenantId);

        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'site_id' => ['nullable', 'integer', $exists('sites')],
            'truck_id' => ['nullable', 'integer', $exists('trucks')],
            'carrier_id' => ['nullable', 'integer', $exists('carriers')],
            'material_id' => ['nullable', 'integer', $exists('materials')],
            'status' => ['nullable', Rule::enum(HaulStatus::class)],
            'flag' => ['nullable', Rule::enum(HaulFlag::class)],
        ];
    }

    /**
     * Filtros validados con las fechas por omisión ya puestas.
     *
     * @return array<string, mixed>
     */
    public function filters(string $timezone): array
    {
        $filters = $this->validated();
        $filters['from'] ??= now($timezone)->subDays(6)->format('Y-m-d');
        $filters['to'] ??= now($timezone)->format('Y-m-d');

        return $filters;
    }
}
