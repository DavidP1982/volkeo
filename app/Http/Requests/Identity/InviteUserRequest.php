<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Invitación de una persona al cliente (ACC-05) con su rol y sitios (ROL-03).
 */
final class InviteUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? mb_strtolower(trim($this->string('email')->toString())) : null,
            'site_ids' => array_values(array_filter((array) $this->input('site_ids', []), fn (mixed $id): bool => $id !== null && $id !== '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(DefaultRole::class)],
            'site_ids' => ['array', 'max:200'],
            'site_ids.*' => ['integer', (new Exists('sites', 'id'))->where('tenant_id', (int) app(TenantContext::class)->id())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'el nombre', 'email' => 'el correo', 'role' => 'el rol', 'site_ids' => 'los sitios', 'site_ids.*' => 'el sitio'];
    }

    public function role(): DefaultRole
    {
        return DefaultRole::from($this->string('role')->toString());
    }

    /**
     * @return list<int>
     */
    public function siteIds(): array
    {
        return array_values(array_map(fn (mixed $id): int => (int) $id, (array) $this->validated('site_ids', [])));
    }
}
