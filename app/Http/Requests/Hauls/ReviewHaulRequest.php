<?php

declare(strict_types=1);

namespace App\Http\Requests\Hauls;

use App\Domain\Hauls\Models\Haul;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validar o rechazar un acarreo (ACA-03). Rechazar exige motivo.
 */
final class ReviewHaulRequest extends FormRequest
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
        return [
            'reason' => [$this->routeIs('hauls.reject') ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
        ];
    }
}
