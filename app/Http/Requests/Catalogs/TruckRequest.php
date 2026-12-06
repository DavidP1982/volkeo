<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Models\Truck;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/**
 * Alta o edición de un camión (CAT-03).
 *
 * Placa, número económico y tag se normalizan a mayúsculas sin espacios ni
 * guiones, para que "JAL-12-34" y "jal1234" sean la misma placa. La foto se
 * valida por su contenido (no por la extensión) y pesa máximo 5 MB.
 */
final class TruckRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $truck = $this->route('truck');

        return $truck instanceof Truck ? $truck : null;
    }

    protected function modelClass(): string
    {
        return Truck::class;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $normalize = fn (string $key): ?string => $this->filled($key)
            ? strtoupper((string) preg_replace('/[\s\-]+/', '', $this->string($key)->toString()))
            : null;

        $this->merge([
            'economic_number' => $this->filled('economic_number') ? strtoupper(trim($this->string('economic_number')->toString())) : null,
            'plate' => $normalize('plate'),
            'tag' => $normalize('tag'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'economic_number' => ['required', 'string', 'max:30', $this->uniqueInTenant('trucks', 'economic_number')],
            'plate' => ['required', 'string', 'regex:/^[A-Z0-9]{5,10}$/', $this->uniqueInTenant('trucks', 'plate')],
            'capacity' => ['required', 'decimal:0,2', 'gt:0', 'max:200'],
            'capacity_adjustment' => ['nullable', 'decimal:0,2', 'min:-50', 'max:50'],
            'tag' => ['nullable', 'string', 'regex:/^[A-Z0-9]{4,40}$/', $this->uniqueInTenant('trucks', 'tag')],
            'carrier_id' => ['nullable', 'integer', $this->existsInTenant('carriers')],
            'driver_id' => ['nullable', 'integer', $this->existsInTenant('drivers')],
            'material_id' => ['nullable', 'integer', $this->existsInTenant('materials')],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'economic_number' => 'el número económico',
            'plate' => 'la placa',
            'capacity' => 'la capacidad',
            'capacity_adjustment' => 'el ajuste',
            'tag' => 'el tag',
            'driver_id' => 'el chofer',
            'material_id' => 'el material',
            'photo' => 'la foto',
        ];
    }

    /**
     * Datos del camión sin la foto (la foto se guarda aparte).
     *
     * @return array<string, mixed>
     */
    public function truckData(): array
    {
        return collect($this->validated())->except('photo')->all();
    }

    public function photo(): ?UploadedFile
    {
        $photo = $this->file('photo');

        return $photo instanceof UploadedFile ? $photo : null;
    }
}
