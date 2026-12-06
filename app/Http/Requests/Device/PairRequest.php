<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Canje de un código de vinculación (CAP-05). No hay usuario: el código es la credencial.
 */
final class PairRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:20'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ];
    }
}
