<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Frente de trabajo dentro de un sitio (CAT-01), por ejemplo "Tajo norte".
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $site_id
 * @property string $name
 * @property bool $is_active
 * @property-read Site $site
 */
class Face extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'is_active'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
