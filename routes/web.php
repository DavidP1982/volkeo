<?php

declare(strict_types=1);

use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\Billing\BillingController;
use App\Http\Controllers\Web\Capture\DeviceController;
use App\Http\Controllers\Web\Catalogs\CarrierController;
use App\Http\Controllers\Web\Catalogs\CatalogImportController;
use App\Http\Controllers\Web\Catalogs\DriverController;
use App\Http\Controllers\Web\Catalogs\FaceController;
use App\Http\Controllers\Web\Catalogs\HaulRouteController;
use App\Http\Controllers\Web\Catalogs\MaterialController;
use App\Http\Controllers\Web\Catalogs\SiteController;
use App\Http\Controllers\Web\Catalogs\TruckController;
use App\Http\Controllers\Web\CheckerAppController;
use App\Http\Controllers\Web\Hauls\HaulController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\PanelController;
use App\Http\Controllers\Web\Platform\CatalogController;
use App\Http\Controllers\Web\Platform\TenantController;
use App\Http\Controllers\Web\SecurityController;
use App\Http\Controllers\Web\Settlements\RateController;
use App\Http\Controllers\Web\Settlements\SettlementController;
use App\Http\Controllers\Web\Tenants\RegistrationController;
use App\Http\Controllers\Web\UserController;
use App\Http\Middleware\EnsurePlatformUser;
use App\Http\Middleware\EnsureTwoFactorIsEnabled;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

// App del checador (CAP-01, CAP-02): pública; se autentica como dispositivo vinculado.
Route::get('/checador', [CheckerAppController::class, 'show'])->name('checker');
Route::get('/checador/sw.js', [CheckerAppController::class, 'serviceWorker'])->name('checker.sw');

// Invitaciones (ACC-05): las personas invitadas aún no tienen sesión.
Route::middleware('guest')->group(function (): void {
    // Registro en línea de un cliente nuevo (COM-01).
    Route::get('/registro', [RegistrationController::class, 'create'])->name('register');
    Route::post('/registro', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.store');

    Route::get('/invitacion/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitacion/{token}', [InvitationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('invitations.store');
});

Route::middleware('auth')->group(function (): void {
    // Seguridad de la cuenta: accesible aunque falte activar 2FA.
    Route::get('/cuenta/seguridad', [SecurityController::class, 'show'])->name('security.show');

    // Panel: exige correo confirmado (COM-01) y 2FA a quien lo requiere (ACC-02).
    Route::middleware(['verified', EnsureTwoFactorIsEnabled::class])->group(function (): void {
        Route::get('/panel', PanelController::class)->name('panel');

        // Panel de plataforma (MAS-01, MAS-02): solo MASTER y soporte.
        Route::prefix('plataforma')->name('platform.')->middleware(EnsurePlatformUser::class)->group(function (): void {
            Route::get('clientes', [TenantController::class, 'index'])->name('tenants.index');
            Route::get('clientes/{tenant}', [TenantController::class, 'show'])->whereNumber('tenant')->name('tenants.show');
            Route::post('clientes/{tenant}/suspender', [TenantController::class, 'suspend'])->whereNumber('tenant')->name('tenants.suspend');
            Route::post('clientes/{tenant}/reactivar', [TenantController::class, 'reactivate'])->whereNumber('tenant')->name('tenants.reactivate');
            Route::post('clientes/{tenant}/creditos', [TenantController::class, 'adjustCredits'])->whereNumber('tenant')->name('tenants.credits');

            Route::get('catalogo', [CatalogController::class, 'index'])->name('catalog.index');
            Route::get('catalogo/planes/nuevo', [CatalogController::class, 'createPlan'])->name('catalog.plans.create');
            Route::post('catalogo/planes', [CatalogController::class, 'storePlan'])->name('catalog.plans.store');
            Route::get('catalogo/planes/{plan}', [CatalogController::class, 'editPlan'])->whereNumber('plan')->name('catalog.plans.edit');
            Route::put('catalogo/planes/{plan}', [CatalogController::class, 'updatePlan'])->whereNumber('plan')->name('catalog.plans.update');
            Route::get('catalogo/paquetes/nuevo', [CatalogController::class, 'createPack'])->name('catalog.packs.create');
            Route::post('catalogo/paquetes', [CatalogController::class, 'storePack'])->name('catalog.packs.store');
            Route::get('catalogo/paquetes/{pack}', [CatalogController::class, 'editPack'])->whereNumber('pack')->name('catalog.packs.edit');
            Route::put('catalogo/paquetes/{pack}', [CatalogController::class, 'updatePack'])->whereNumber('pack')->name('catalog.packs.update');
        });
        Route::get('/panel/bitacora', [AuditLogController::class, 'index'])->name('audit.index');

        // Usuarios (ACC-05, ROL-03): invitaciones, roles y sitios asignados.
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('/usuarios/invitar', [UserController::class, 'create'])->name('users.create');
        Route::post('/usuarios/invitar', [UserController::class, 'store'])->middleware('throttle:20,1')->name('users.store');
        Route::get('/usuarios/{member}/editar', [UserController::class, 'edit'])->whereNumber('member')->name('users.edit');
        Route::put('/usuarios/{member}', [UserController::class, 'update'])->whereNumber('member')->name('users.update');
        Route::put('/usuarios/{member}/portal', [UserController::class, 'updatePortal'])->whereNumber('member')->name('users.portal');
        Route::post('/usuarios/invitaciones/{invitation}/reenviar', [UserController::class, 'resendInvitation'])
            ->whereNumber('invitation')->middleware('throttle:20,1')->name('users.invitations.resend');
        Route::post('/usuarios/invitaciones/{invitation}/cancelar', [UserController::class, 'cancelInvitation'])
            ->whereNumber('invitation')->name('users.invitations.cancel');

        // Acarreos (ACA-01, 02, 03, 04): nunca se borran; se validan, rechazan o corrigen con motivo.
        Route::get('/acarreos', [HaulController::class, 'index'])->name('hauls.index');
        Route::post('/acarreos/validar', [HaulController::class, 'bulkValidate'])->name('hauls.bulk-validate');
        Route::get('/acarreos/exportar/excel', [HaulController::class, 'exportExcel'])->middleware('throttle:20,1')->name('hauls.export.excel');
        Route::get('/acarreos/exportar/pdf', [HaulController::class, 'exportPdf'])->middleware('throttle:10,1')->name('hauls.export.pdf');
        Route::get('/acarreos/{haul}', [HaulController::class, 'show'])->name('hauls.show');
        Route::post('/acarreos/{haul}/validar', [HaulController::class, 'validateHaul'])->name('hauls.validate');
        Route::post('/acarreos/{haul}/rechazar', [HaulController::class, 'reject'])->name('hauls.reject');
        Route::post('/acarreos/{haul}/corregir', [HaulController::class, 'correct'])->name('hauls.correct');

        // Tarifas (COR-01): no se borran; se desactivan o se cierra su vigencia.
        Route::resource('tarifas', RateController::class)
            ->except(['show', 'destroy'])
            ->parameters(['tarifas' => 'rate'])
            ->names('rates');

        // Cortes (COR-02, COR-03): no se borran; se cancelan y liberan sus acarreos.
        // Plan y créditos (COM-03): el pago se hace en la página de Stripe.
        Route::get('/facturacion', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/facturacion/planes/{plan}', [BillingController::class, 'subscribe'])
            ->whereNumber('plan')->middleware('throttle:10,1')->name('billing.subscribe');
        Route::post('/facturacion/creditos/{pack}', [BillingController::class, 'buyCredits'])
            ->whereNumber('pack')->middleware('throttle:10,1')->name('billing.credits');
        // Portal de Stripe (COM-04): tarjeta, pagos y facturas.
        Route::post('/facturacion/portal', [BillingController::class, 'portal'])->middleware('throttle:10,1')->name('billing.portal');
        // CFDI de cada pago (COM-05).
        Route::put('/facturacion/datos-fiscales', [BillingController::class, 'updateFiscalData'])->name('billing.fiscal');
        Route::post('/facturacion/cfdi/{cfdi}/reintentar', [BillingController::class, 'retryCfdi'])
            ->whereNumber('cfdi')->middleware('throttle:10,1')->name('billing.cfdi.retry');
        Route::get('/facturacion/cfdi/{cfdi}/{format}', [BillingController::class, 'downloadCfdi'])
            ->whereNumber('cfdi')->whereIn('format', ['pdf', 'xml'])->middleware('throttle:30,1')->name('billing.cfdi.download');

        Route::get('/cortes', [SettlementController::class, 'index'])->name('settlements.index');
        Route::get('/cortes/generar', [SettlementController::class, 'create'])->name('settlements.create');
        Route::post('/cortes', [SettlementController::class, 'store'])->middleware('throttle:20,1')->name('settlements.store');
        Route::get('/cortes/{settlement}', [SettlementController::class, 'show'])->whereNumber('settlement')->name('settlements.show');
        Route::post('/cortes/{settlement}/revisar', [SettlementController::class, 'review'])->whereNumber('settlement')->name('settlements.review');
        Route::post('/cortes/{settlement}/reabrir', [SettlementController::class, 'reopen'])->whereNumber('settlement')->name('settlements.reopen');
        Route::post('/cortes/{settlement}/autorizar', [SettlementController::class, 'approve'])
            ->whereNumber('settlement')->middleware('throttle:10,1')->name('settlements.approve');
        Route::post('/cortes/{settlement}/pagar', [SettlementController::class, 'markPaid'])->whereNumber('settlement')->name('settlements.pay');
        Route::get('/cortes/{settlement}/excel', [SettlementController::class, 'exportExcel'])
            ->whereNumber('settlement')->middleware('throttle:30,1')->name('settlements.export.excel');
        Route::get('/cortes/{settlement}/pdf', [SettlementController::class, 'exportPdf'])
            ->whereNumber('settlement')->middleware('throttle:20,1')->name('settlements.export.pdf');
        Route::post('/cortes/{settlement}/cancelar', [SettlementController::class, 'cancel'])->whereNumber('settlement')->name('settlements.cancel');
        Route::post('/cortes/{settlement}/descuentos', [SettlementController::class, 'storeDeduction'])->whereNumber('settlement')->name('settlements.deductions.store');
        Route::delete('/cortes/{settlement}/descuentos/{deduction}', [SettlementController::class, 'destroyDeduction'])
            ->whereNumber(['settlement', 'deduction'])->scopeBindings()->name('settlements.deductions.destroy');

        // Catálogos (CAT-01, 03, 04, 05, 06, 07, 08) y dispositivos (CAP-05). Los registros no se borran: se desactivan.
        Route::prefix('catalogos')->name('catalogs.')->group(function (): void {
            // Importación desde Excel (CAT-08): todo o nada, con errores por fila.
            Route::get('importar', [CatalogImportController::class, 'create'])->name('import.create');
            Route::post('importar', [CatalogImportController::class, 'store'])->middleware('throttle:10,1')->name('import.store');
            Route::get('importar/{type}/plantilla', [CatalogImportController::class, 'template'])->name('import.template');

            Route::resource('sitios', SiteController::class)
                ->except(['show', 'destroy'])
                ->parameters(['sitios' => 'site'])
                ->names('sites');
            Route::post('sitios/{site}/frentes', [FaceController::class, 'store'])->name('faces.store');
            Route::put('frentes/{face}', [FaceController::class, 'update'])->name('faces.update');

            Route::resource('camiones', TruckController::class)
                ->except(['show', 'destroy'])
                ->parameters(['camiones' => 'truck'])
                ->names('trucks');
            Route::get('camiones/{truck}/qr', [TruckController::class, 'qr'])->name('trucks.qr');
            Route::post('camiones/{truck}/qr', [TruckController::class, 'regenerateQr'])->name('trucks.qr.regenerate');

            Route::resource('materiales', MaterialController::class)
                ->except(['show', 'destroy'])
                ->parameters(['materiales' => 'material'])
                ->names('materials');

            Route::resource('transportistas', CarrierController::class)
                ->except(['show', 'destroy'])
                ->parameters(['transportistas' => 'carrier'])
                ->names('carriers');

            Route::resource('choferes', DriverController::class)
                ->except(['show', 'destroy'])
                ->parameters(['choferes' => 'driver'])
                ->names('drivers');

            Route::resource('rutas', HaulRouteController::class)
                ->except(['show', 'destroy'])
                ->parameters(['rutas' => 'haulRoute'])
                ->names('routes');

            // Dispositivos de captura (CAP-05): no se borran, se revocan.
            Route::resource('dispositivos', DeviceController::class)
                ->except(['show', 'destroy'])
                ->parameters(['dispositivos' => 'device'])
                ->names('devices');
            Route::post('dispositivos/{device}/codigo', [DeviceController::class, 'pairingCode'])->name('devices.pairing-code');
            Route::post('dispositivos/{device}/revocar', [DeviceController::class, 'revoke'])->name('devices.revoke');
        });
    });
});
