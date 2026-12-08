<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenants;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Datos del registro en línea (COM-01). La contraseña sigue SEG-01.
 */
final class RegisterTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim($this->string('email')->toString()))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company' => ['required', 'string', 'max:160'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company' => 'el nombre de la empresa',
            'name' => 'tu nombre',
            'email' => 'el correo',
            'password' => 'la contraseña',
            'terms' => 'los términos',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Ya hay una cuenta con ese correo. Inicia sesión o recupera tu contraseña.',
            'terms.accepted' => 'Debes aceptar los términos y el aviso de privacidad.',
        ];
    }
}
