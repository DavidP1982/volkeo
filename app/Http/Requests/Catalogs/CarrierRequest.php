<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Identity\Authorization\Permission;
use Illuminate\Database\Eloquent\Model;

/**
 * Alta o edición de un transportista (CAT-06).
 *
 * La cuenta bancaria es una CLABE de 18 dígitos. Al editar, si el campo
 * llega vacío se conserva la cuenta guardada (nunca se muestra completa).
 */
final class CarrierRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $carrier = $this->route('carrier');

        return $carrier instanceof Carrier ? $carrier : null;
    }

    protected function modelClass(): string
    {
        return Carrier::class;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'rfc' => $this->filled('rfc') ? strtoupper(trim($this->string('rfc')->toString())) : null,
            'bank_account' => $this->filled('bank_account') ? preg_replace('/\s+/', '', $this->string('bank_account')->toString()) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160', $this->uniqueInTenant('carriers', 'name')],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/'],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'regex:/^\+?\d{10,13}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'bank_account' => ['nullable', 'string', 'regex:/^\d{18}$/'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Datos validados, sin borrar la cuenta guardada cuando el campo llega vacío.
     *
     * @return array<string, mixed>
     */
    public function catalogData(): array
    {
        $data = $this->validated();

        // La cuenta bancaria solo la captura quien ve los cortes y pagos; si el
        // campo llega vacío al editar se conserva la guardada.
        $canSeePayments = $this->user()?->can(Permission::SettlementsView->value) ?? false;

        if (! $canSeePayments || ($this->editing() !== null && ($data['bank_account'] ?? null) === null)) {
            unset($data['bank_account']);
        }

        return $data;
    }
}
