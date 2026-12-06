<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Foto de un acarreo. El archivo vive fuera de public/, con nombre UUID,
 * y se sirve con URL temporal (regla 9 de CLAUDE.md).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $haul_id
 * @property string $path
 * @property string $sha256
 * @property int $size
 * @property string $mime
 * @property-read Haul $haul
 */
class HaulPhoto extends Model
{
    use BelongsToTenant;

    public const string DISK = 'local';

    protected $guarded = ['*'];

    /**
     * @return BelongsTo<Haul, $this>
     */
    public function haul(): BelongsTo
    {
        return $this->belongsTo(Haul::class);
    }

    /**
     * URL que vence en 5 minutos.
     */
    public function temporaryUrl(): string
    {
        return Storage::disk(self::DISK)->temporaryUrl($this->path, now()->addMinutes(5));
    }
}
