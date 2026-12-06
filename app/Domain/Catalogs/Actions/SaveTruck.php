<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Truck;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Crea o actualiza un camión (CAT-03), con su foto opcional.
 *
 * La foto se guarda en el disco privado, en una carpeta por cliente y con
 * nombre UUID (regla 9). Al reemplazarla se borra la anterior.
 */
final readonly class SaveTruck
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados, sin la foto.
     * @param  UploadedFile|null  $photo  Foto nueva, ya validada como imagen.
     * @param  Truck|null  $truck  Camión a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?UploadedFile $photo = null, ?Truck $truck = null): Truck
    {
        $creating = $truck === null;
        $truck ??= new Truck;
        $oldPhoto = $truck->photo_path;

        DB::transaction(function () use ($truck, $data): void {
            $truck->fill($data)->save();
        });

        $changed = array_keys($creating ? $data : $truck->getChanges());

        if ($photo !== null) {
            $truck->photo_path = $photo->storeAs(
                'trucks/'.$truck->tenant_id,
                Str::uuid()->toString().'.'.($photo->guessExtension() ?? 'jpg'),
                Truck::PHOTO_DISK,
            ) ?: null;
            $truck->save();
            $changed[] = 'photo';

            if ($oldPhoto !== null) {
                Storage::disk(Truck::PHOTO_DISK)->delete($oldPhoto);
            }
        }

        $this->audit->record(
            event: $creating ? 'truck_created' : 'truck_updated',
            description: ($creating ? 'Creó ' : 'Actualizó ').'el camión '.$truck->economic_number.' ('.$truck->plate.')',
            causer: $actor,
            subject: $truck,
            properties: ['fields' => array_values(array_diff($changed, ['updated_at']))],
            log: AuditLogger::CATALOGS,
        );

        return $truck;
    }
}
