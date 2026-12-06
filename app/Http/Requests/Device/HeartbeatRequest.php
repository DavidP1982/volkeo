<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reporte periódico de un dispositivo. Ya viene autenticado por su firma.
 */
final class HeartbeatRequest extends FormRequest
{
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
            'app_version' => ['nullable', 'string', 'max:40'],
            'pending' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
