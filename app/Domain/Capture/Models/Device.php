<?php

declare(strict_types=1);

namespace App\Domain\Capture\Models;

use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Catalogs\Models\Site;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dispositivo de captura (CAP-05): celular del checador o arco autónomo.
 *
 * Se autentica en la API de dispositivos firmando cada petición con su
 * llave (HMAC-SHA256). La llave se entrega una sola vez al vincular y se
 * guarda cifrada. Revocar el dispositivo borra la llave: su siguiente
 * petición ya se rechaza.
 *
 * @property int $id
 * @property string $uuid Identificador público (X-Device-Id).
 * @property int $tenant_id
 * @property DeviceType $type
 * @property string $name
 * @property int $site_id
 * @property int|null $user_id Checador al que se asignó el celular.
 * @property DeviceStatus $status
 * @property string|null $pairing_code_hash
 * @property CarbonImmutable|null $pairing_expires_at
 * @property string|null $secret Llave HMAC (cifrada en la base de datos).
 * @property CarbonImmutable|null $paired_at
 * @property CarbonImmutable|null $last_seen_at
 * @property string|null $last_ip
 * @property string|null $app_version
 * @property CarbonImmutable|null $revoked_at
 * @property int|null $revoked_by_id
 * @property-read Site $site
 * @property-read User|null $user
 */
#[UseFactory(DeviceFactory::class)]
class Device extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = ['type', 'name', 'site_id', 'user_id'];

    protected $hidden = ['secret', 'pairing_code_hash'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    /**
     * La columna uuid es el identificador público; la llave primaria sigue siendo id.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Sitio donde trabaja el dispositivo; define la geocerca y la zona de captura.
     *
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Checador asignado (solo celulares).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Indica si el dispositivo puede usar la API (vinculado y con llave).
     */
    public function isActive(): bool
    {
        return $this->status === DeviceStatus::Active && $this->secret !== null;
    }

    /**
     * Indica si tiene un código de vinculación que aún no vence.
     */
    public function hasValidPairingCode(): bool
    {
        return $this->status === DeviceStatus::Pending
            && $this->pairing_code_hash !== null
            && $this->pairing_expires_at?->isFuture() === true;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'status' => DeviceStatus::class,
            'secret' => 'encrypted',
            'pairing_expires_at' => 'immutable_datetime',
            'paired_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }
}
