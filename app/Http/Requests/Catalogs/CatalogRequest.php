<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Base de las validaciones de catálogos.
 *
 * Toda regla "exists" o "unique" se limita al cliente activo: un id de otro
 * cliente se rechaza como si no existiera y un nombre repetido en otro
 * cliente no estorba.
 */
abstract class CatalogRequest extends FormRequest
{
    /**
     * Modelo de la ruta que se edita, o nulo al crear.
     */
    abstract protected function editing(): ?Model;

    /**
     * Clase del modelo del catálogo, para la Policy.
     *
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    /**
     * Crear exige permiso de alta; editar, permiso sobre ese registro.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $model = $this->editing();

        return $user !== null && ($model === null
            ? $user->can('create', $this->modelClass())
            : $user->can('update', $model));
    }

    /**
     * Prepara el campo is_active: una casilla sin marcar no se envía.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    protected function tenantId(): int
    {
        return (int) app(TenantContext::class)->id();
    }

    protected function existsInTenant(string $table): Exists
    {
        return (new Exists($table, 'id'))->where('tenant_id', $this->tenantId());
    }

    protected function uniqueInTenant(string $table, string $column): Unique
    {
        $rule = (new Unique($table, $column))->where('tenant_id', $this->tenantId());
        $model = $this->editing();

        return $model === null ? $rule : $rule->ignore($model->getKey());
    }
}
