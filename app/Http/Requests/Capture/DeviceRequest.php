<?php

declare(strict_types=1);

namespace App\Http\Requests\Capture;

use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Capture\Models\Device;
use App\Http\Requests\Catalogs\CatalogRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Alta o edición de un dispositivo de captura (CAP-05).
 */
final class DeviceRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $device = $this->route('device');

        return $device instanceof Device ? $device : null;
    }

    protected function modelClass(): string
    {
        return Device::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', $this->uniqueInTenant('devices', 'name')],
            'type' => ['required', Rule::enum(DeviceType::class)],
            'site_id' => ['required', 'integer', $this->existsInTenant('sites')],
            'user_id' => ['nullable', 'integer', (new Exists('users', 'id'))->where('tenant_id', $this->tenantId())],
        ];
    }
}
