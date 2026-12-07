<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Cambio de roles y sitios de un usuario (ROL-03).
 *
 * La autorización sobre el usuario se revisa en el controlador, que lo busca
 * solo dentro del cliente activo (un id de otro cliente da 404).
 */
final class UpdateUserAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'site_ids' => array_values(array_filter((array) $this->input('site_ids', []), fn (mixed $id): bool => $id !== null && $id !== '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::enum(DefaultRole::class)],
            'site_ids' => ['array', 'max:200'],
            'site_ids.*' => ['integer', (new Exists('sites', 'id'))->where('tenant_id', (int) app(TenantContext::class)->id())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['roles' => 'los roles', 'roles.*' => 'el rol', 'site_ids' => 'los sitios', 'site_ids.*' => 'el sitio'];
    }

    /**
     * @return list<DefaultRole>
     */
    public function roles(): array
    {
        return array_values(array_map(fn (mixed $role): DefaultRole => DefaultRole::from((string) $role), (array) $this->validated('roles', [])));
    }

    /**
     * @return list<int>
     */
    public function siteIds(): array
    {
        return array_values(array_map(fn (mixed $id): int => (int) $id, (array) $this->validated('site_ids', [])));
    }
}
