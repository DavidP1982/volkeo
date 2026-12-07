<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Exists;

/**
 * Transportista o chofer ligado a un usuario (COR-04). La autorización la
 * hace el controlador con la Policy del usuario, como en la edición de roles.
 */
final class LinkPortalUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'carrier_id' => ['nullable', 'integer', $this->existsInTenant('carriers')],
            'driver_id' => ['nullable', 'integer', $this->existsInTenant('drivers')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['carrier_id' => 'el transportista', 'driver_id' => 'el chofer'];
    }

    public function carrierId(): ?int
    {
        return $this->filled('carrier_id') ? (int) $this->validated('carrier_id') : null;
    }

    public function driverId(): ?int
    {
        return $this->filled('driver_id') ? (int) $this->validated('driver_id') : null;
    }

    private function existsInTenant(string $table): Exists
    {
        return (new Exists($table, 'id'))->where('tenant_id', (int) app(TenantContext::class)->id());
    }
}
