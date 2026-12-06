<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Support;

use App\Domain\Hauls\Models\Haul;

/**
 * Resultado de registrar un acarreo: creado, ya existía (reenvío) o rechazado.
 */
final readonly class CaptureOutcome
{
    public const string CREATED = 'created';

    public const string DUPLICATE = 'duplicate';

    public const string INVALID = 'invalid';

    /**
     * @param  array<string, list<string>>  $errors  Mensajes por campo cuando es INVALID.
     */
    private function __construct(
        public string $status,
        public ?string $clientUuid,
        public ?Haul $haul = null,
        public array $errors = [],
    ) {}

    public static function created(Haul $haul): self
    {
        return new self(self::CREATED, $haul->client_uuid, $haul);
    }

    public static function duplicate(Haul $haul): self
    {
        return new self(self::DUPLICATE, $haul->client_uuid, $haul);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function invalid(?string $clientUuid, array $errors): self
    {
        return new self(self::INVALID, $clientUuid, null, $errors);
    }

    /**
     * Forma en que la API lo devuelve al dispositivo.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'client_uuid' => $this->clientUuid,
            'status' => $this->status,
            'id' => $this->haul?->id,
            'volume' => $this->haul?->volume,
            'flags' => $this->haul?->flags,
            'errors' => $this->errors === [] ? null : $this->errors,
        ], fn (mixed $value): bool => $value !== null);
    }
}
