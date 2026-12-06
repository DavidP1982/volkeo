<?php

declare(strict_types=1);

use App\Http\Controllers\Device\V1\ConfigController;
use App\Http\Controllers\Device\V1\HaulController;
use App\Http\Controllers\Device\V1\HeartbeatController;
use App\Http\Controllers\Device\V1\PairController;
use Illuminate\Support\Facades\Route;

/*
| API de dispositivos (CAP-05): celulares del checador y arcos. Sin sesión:
| cada petición va firmada con la llave del dispositivo (ver docs/dispositivos.md).
*/
Route::prefix('device/v1')->name('device.v1.')->group(function (): void {
    Route::post('pair', PairController::class)
        ->middleware('throttle:10,1')
        ->name('pair');

    Route::middleware(['device', 'throttle:600,1'])->group(function (): void {
        Route::get('config', ConfigController::class)->name('config');
        Route::post('heartbeat', HeartbeatController::class)->name('heartbeat');

        // Acarreos (CAP-01, 02, 03): idempotentes por client_uuid.
        Route::post('hauls', [HaulController::class, 'store'])->name('hauls.store');
        Route::post('hauls/{clientUuid}/photo', [HaulController::class, 'photo'])
            ->whereUuid('clientUuid')
            ->name('hauls.photo');
    });
});
