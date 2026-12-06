<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Lote de acarreos que manda un dispositivo (CAP-01, CAP-02).
 *
 * Aquí solo se valida el sobre. Cada acarreo se valida por separado en
 * CaptureHaul: uno con error se reporta sin detener a los demás de la cola.
 */
final class CaptureHaulsRequest extends FormRequest
{
    public const int MAX_BATCH = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hauls' => ['required', 'array', 'min:1', 'max:'.self::MAX_BATCH],
            'hauls.*' => ['required', 'array'],
        ];
    }

    /**
     * Acarreos del lote, uno por elemento.
     *
     * @return list<array<mixed>>
     */
    public function hauls(): array
    {
        /** @var array<array<mixed>> $hauls */
        $hauls = $this->validated('hauls');

        return array_values($hauls);
    }
}
