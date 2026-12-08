<?php

declare(strict_types=1);

use App\Http\Controllers\Device\V1\ArchController;
use App\Http\Controllers\Device\V1\ConfigController;
use App\Http\Controllers\Device\V1\HaulController;
use App\Http\Controllers\Device\V1\HeartbeatController;
use App\Http\Controllers\Device\V1\PairController;
use App\Http\Middleware\EnsureTrialAllowsCapture;
use Illuminate\Support\Facades\Route;

/*
| API de dispositivos (CAP-05): celulares del checador y arcos. Sin sesión:
| cada petición va firmada con la llave del dispositivo (ver docs/dispositivos.md).
*/
Route::prefix('device/v1')->name('device.v1.')->group(function (): void {
    Route::post('pair', PairController::class)
        ->middleware('throttle:10,1')
        ->name('pair');

    // Arco o poste (CAP-04): multipart con campo d y foto; firma ts\nd\nsha256(foto).
    Route::post('arco', ArchController::class)
        ->middleware(['device:arch', 'throttle:600,1', EnsureTrialAllowsCapture::class])
        ->name('arch');

    Route::middleware(['device', 'throttle:600,1'])->group(function (): void {
        Route::get('config', ConfigController::class)->name('config');
        Route::post('heartbeat', HeartbeatController::class)->name('heartbeat');

        // Acarreos (CAP-01, 02, 03): idempotentes por client_uuid.
        // La prueba gratuita vencida detiene la captura (COM-02); las fotos de acarreos ya registrados sí pasan.
        Route::post('hauls', [HaulController::class, 'store'])->middleware(EnsureTrialAllowsCapture::class)->name('hauls.store');
        Route::post('hauls/{clientUuid}/photo', [HaulController::class, 'photo'])
            ->whereUuid('clientUuid')
            ->name('hauls.photo');
    });
});
