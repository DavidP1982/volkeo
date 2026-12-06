<?php

declare(strict_types=1);

namespace App\Http\Requests\Hauls;

use App\Domain\Hauls\Models\Haul;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validar varios acarreos a la vez desde el listado (ACA-03).
 * El permiso sobre cada acarreo se revisa en el controlador.
 */
final class BulkValidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reviewAny', Haul::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hauls' => ['required', 'array', 'min:1', 'max:200'],
            'hauls.*' => ['integer'],
        ];
    }
}
