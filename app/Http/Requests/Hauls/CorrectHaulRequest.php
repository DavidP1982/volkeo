<?php

declare(strict_types=1);

namespace App\Http\Requests\Hauls;

use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Models\Haul;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Corrección de un acarreo con motivo (ACA-03).
 */
final class CorrectHaulRequest extends FormRequest
{
    public function authorize(): bool
    {
        $haul = $this->route('haul');

        return $haul instanceof Haul && ($this->user()?->can('review', $haul) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = (int) app(TenantContext::class)->id();
        $exists = fn (string $table) => Rule::exists($table, 'id')->where('tenant_id', $tenantId);

        return [
            'truck_id' => ['required', 'integer', $exists('trucks')],
            'material_id' => ['required', 'integer', $exists('materials')],
            'route_id' => ['nullable', 'integer', $exists('routes')],
            'direction' => ['nullable', Rule::enum(HaulDirection::class)],
            'fill_percentage' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100'],
            'correction_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * Cambios propuestos, sin el motivo.
     *
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        $data = $this->safe()->except('correction_reason');
        $data['route_id'] = $data['route_id'] ?? null;
        $data['direction'] = $data['direction'] ?? null;

        return $data;
    }
}
