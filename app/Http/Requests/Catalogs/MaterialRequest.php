<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Alta o edición de un material (CAT-05).
 */
final class MaterialRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $material = $this->route('material');

        return $material instanceof Material ? $material : null;
    }

    protected function modelClass(): string
    {
        return Material::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160', $this->uniqueInTenant('materials', 'name')],
            'unit' => ['required', Rule::enum(MaterialUnit::class)],
            'density' => ['nullable', 'decimal:0,3', 'gt:0', 'max:10'],
            'is_active' => ['boolean'],
        ];
    }
}
