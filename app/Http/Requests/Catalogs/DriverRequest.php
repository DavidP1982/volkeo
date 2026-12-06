<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Models\Driver;
use Illuminate\Database\Eloquent\Model;

/**
 * Alta o edición de un chofer (CAT-06).
 */
final class DriverRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $driver = $this->route('driver');

        return $driver instanceof Driver ? $driver : null;
    }

    protected function modelClass(): string
    {
        return Driver::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'carrier_id' => ['nullable', 'integer', $this->existsInTenant('carriers')],
            'license_number' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'regex:/^\+?\d{10,13}$/'],
            'is_active' => ['boolean'],
        ];
    }
}
