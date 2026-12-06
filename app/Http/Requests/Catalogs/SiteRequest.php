<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Alta o edición de un sitio (CAT-01).
 */
final class SiteRequest extends CatalogRequest
{
    protected function editing(): ?Model
    {
        $site = $this->route('site');

        return $site instanceof Site ? $site : null;
    }

    protected function modelClass(): string
    {
        return Site::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SiteType::class)],
            'name' => ['required', 'string', 'max:160', $this->uniqueInTenant('sites', 'name')],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ];
    }
}
