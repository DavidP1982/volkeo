<?php

declare(strict_types=1);

use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\PanelController;
use App\Http\Controllers\Web\SecurityController;
use App\Http\Middleware\EnsureTwoFactorIsEnabled;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

// Invitaciones (ACC-05): las personas invitadas aún no tienen sesión.
Route::middleware('guest')->group(function (): void {
    Route::get('/invitacion/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitacion/{token}', [InvitationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('invitations.store');
});

Route::middleware('auth')->group(function (): void {
    // Seguridad de la cuenta: accesible aunque falte activar 2FA.
    Route::get('/cuenta/seguridad', [SecurityController::class, 'show'])->name('security.show');

    // Panel: exige 2FA a quien lo requiere (ACC-02).
    Route::middleware(EnsureTwoFactorIsEnabled::class)->group(function (): void {
        Route::get('/panel', PanelController::class)->name('panel');
        Route::get('/panel/bitacora', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
