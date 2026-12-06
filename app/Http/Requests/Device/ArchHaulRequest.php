<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Paso de un camión por el arco (CAP-04): campo d y foto opcional.
 * El contenido de d se valida en CaptureArchHaul.
 */
final class ArchHaulRequest extends FormRequest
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
            'd' => ['required', 'string', 'max:200'],
            'foto' => ['nullable', 'file', 'max:5120'],
        ];
    }
}
