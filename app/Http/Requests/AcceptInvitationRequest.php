<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\Fortify\PasswordValidationRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida la contraseña que elige una persona al aceptar su invitación (ACC-05, SEG-01).
 */
final class AcceptInvitationRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * La invitación se valida en el controlador: quien tiene el enlace puede enviar el formulario.
     */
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
            'password' => $this->passwordRules(),
        ];
    }
}
