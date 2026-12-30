<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentSparePartController;
use App\Http\Controllers\KitController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\RefaccionController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SanctionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIGA-UPTEX
|--------------------------------------------------------------------------
| Rutas del Portal Público Institucional y de la Consola Operativa
| Basado en las especificaciones de docs/stitch_asset_loan_maintenance_system
| y la memoria de trabajo técnica.
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. PORTAL PÚBLICO: CATÁLOGO DE ACTIVOS Y PRÉSTAMOS ESTUDIANTILES
// =========================================================================
Route::get('/', [PublicCatalogController::class, 'index'])->name('public.home');
Route::get('/catalogo', [PublicCatalogController::class, 'index'])->name('public.catalog');
Route::get('/catalogo/activo/{equipment}', [PublicCatalogController::class, 'show'])->name('public.catalog.show');
Route::get('/catalogo/sugerencias', [PublicCatalogController::class, 'suggestions'])->name('public.catalog.suggestions');
Route::get('/registro', [RegistrationController::class, 'create'])->name('register');
Route::post('/registro', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.store');

// =========================================================================
// 2. AUTENTICACIÓN Y RECUPERACIÓN CON TOKEN
// =========================================================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get'); // Accesibilidad directa
Route::post('/recuperar-password', [AuthController::class, 'sendRecoveryToken'])
    ->middleware('throttle:email-notifications') // Máximo 3 notificaciones al día por dirección de correo
    ->name('password.token');
Route::get('/restablecer-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/restablecer-password', [AuthController::class, 'resetPassword'])->name('password.update');

// =========================================================================
// 3. CONSOLA OPERATIVA PRIVADA (DASHBOARD & MÓDULOS DE GESTIÓN)
// =========================================================================
Route::middleware('auth')->group(function () {
    Route::post('/notificaciones/leer-todas', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::post('/notificaciones/{notification}/leer', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::post('/alertas/prestamos-rechazados/descartar', [NotificationController::class, 'dismissRejectedLoanAlerts'])
        ->name('alerts.rejected-loans.dismiss');
    Route::get('/mi/bitacora', [UserPortalController::class, 'activity'])
        ->name('portal.activity');

    Route::post('/catalogo/solicitar', [PublicCatalogController::class, 'requestLoan'])
        ->middleware('role:usuario')->name('public.catalog.request');

    Route::get('/inventario/consulta', [EquipmentController::class, 'availability'])
        ->middleware('role:admin,supervisor,encargado_prestamos')->name('equipment.availability');

    Route::prefix('solicitudes-cuenta')->name('users.registrations.')
        ->middleware('role:admin,supervisor,encargado_prestamos')->group(function () {
            Route::get('/', [UserController::class, 'registrations'])->name('index');
            Route::post('/aprobar-todos', [UserController::class, 'approveAllRegistrations'])->name('approve-all');
            Route::post('/rechazar-seleccionados', [UserController::class, 'rejectSelectedRegistrations'])->name('reject-selected');
            Route::post('/rechazar-todos', [UserController::class, 'rejectAllRegistrations'])->name('reject-all');
            Route::post('/{user}/reenviar-enlace', [UserController::class, 'resendRegistrationLink'])->name('resend-link');
            Route::post('/{user}/aprobar', [UserController::class, 'approveRegistration'])->name('approve');
            Route::post('/{user}/rechazar', [UserController::class, 'rejectRegistration'])->name('reject');
        });

    Route::middleware('role:admin,supervisor,encargado_activos,encargado_prestamos,usuario')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    Route::prefix('mi')->name('portal.')->middleware('role:usuario')->group(function () {
        Route::get('/catalogo', [PublicCatalogController::class, 'index'])->name('catalog');
        Route::post('/catalogo/solicitar', [PublicCatalogController::class, 'requestLoan'])->name('catalog.request');
        Route::get('/reportes/crear', [UserPortalController::class, 'createReport'])->name('reports.create');
        Route::post('/reportes', [UserPortalController::class, 'storeReport'])->name('reports.store');
    });

    Route::prefix('activos/kits')->name('kits.')->middleware('role:admin,supervisor,encargado_activos')->group(function () {
        Route::get('/', [KitController::class, 'index'])->name('index');
        Route::post('/', [KitController::class, 'store'])->name('store');
        Route::put('/{kit}', [KitController::class, 'update'])->name('update');
        Route::patch('/{kit}/estado', [KitController::class, 'toggle'])->name('toggle');
    });

    Route::prefix('activos/refacciones')->name('refacciones.')->middleware('role:admin,supervisor,encargado_activos')->group(function () {
        Route::get('/', [RefaccionController::class, 'index'])->name('index');
        Route::post('/', [RefaccionController::class, 'store'])->name('store');
        Route::put('/{refaccion}', [RefaccionController::class, 'update'])->name('update');
        Route::post('/{refaccion}/stock', [RefaccionController::class, 'addStock'])->name('stock');
    });

    Route::prefix('activos')->name('equipment.')->middleware('role:admin,supervisor,encargado_activos')->group(function () {
        Route::get('/', [EquipmentController::class, 'index'])->name('index');
        Route::get('/sugerencias', [EquipmentController::class, 'suggestions'])->name('suggestions');
        Route::get('/exportar/csv', [EquipmentController::class, 'export'])->name('export');
        Route::post('/', [EquipmentController::class, 'store'])->name('store');
        Route::get('/{equipment}', [EquipmentController::class, 'show'])->name('show');
        Route::put('/{equipment}', [EquipmentController::class, 'update'])->name('update');
        Route::patch('/{equipment}/desactivar', [EquipmentController::class, 'deactivate'])->name('deactivate');
        Route::patch('/{equipment}/reactivar', [EquipmentController::class, 'reactivate'])->name('reactivate');
    });

    Route::prefix('prestamos')->name('loans.')->middleware('role:admin,supervisor,encargado_prestamos')->group(function () {
        Route::get('/', [LoanController::class, 'index'])->name('index');
        Route::post('/', [LoanController::class, 'store'])->name('store');
        Route::get('/solicitantes/crear', [UserController::class, 'createBorrower'])
            ->middleware('role:encargado_prestamos')->name('borrowers.create');
        Route::post('/solicitantes', [UserController::class, 'storeBorrower'])
            ->middleware('role:encargado_prestamos')->name('borrowers.store');
        Route::get('/{loan}', [LoanController::class, 'show'])->name('show');
        Route::post('/{loan}/aprobar', [LoanController::class, 'approve'])->name('approve');
        Route::post('/{loan}/rechazar', [LoanController::class, 'reject'])->name('reject');
        Route::post('/{loan}/despachar', [LoanController::class, 'dispatch'])->name('dispatch');
        Route::post('/{loan}/devolucion', [LoanController::class, 'receiveReturn'])->name('return');
    });

    Route::prefix('reportes-danos')->name('damage-reports.')
        ->middleware('role:admin,supervisor')->group(function () {
            Route::get('/', [DamageReportController::class, 'index'])->name('index');
            Route::post('/{damageReport}/asignar', [DamageReportController::class, 'assign'])->name('assign');
        });

    Route::prefix('tickets')->name('incidents.')->middleware('role:admin,supervisor,encargado_activos,tecnico')->group(function () {
        Route::get('/', [IncidentController::class, 'index'])->name('index');
        Route::post('/', [IncidentController::class, 'store'])
            ->middleware('role:admin,supervisor,encargado_activos')->name('store');
        Route::post('/reportes-dano/{damageReport}/crear-ticket', [IncidentController::class, 'createTicketFromDamageReport'])
            ->middleware('role:admin,supervisor')->name('damage-reports.create-ticket');
        Route::post('/reportes-dano/{damageReport}/descartar', [IncidentController::class, 'dismissDamageReport'])
            ->middleware('role:admin,supervisor')->name('damage-reports.dismiss');
        Route::get('/{incident}', [IncidentController::class, 'show'])->name('show');
        Route::post('/{incident}/asignar', [IncidentController::class, 'assignTechnician'])
            ->middleware('role:admin,supervisor,encargado_activos')->name('assign');
        Route::post('/{incident}/avance', [IncidentController::class, 'addProgressLog'])->name('log');
        Route::post('/{incident}/refacciones', [IncidentSparePartController::class, 'storeRequest'])
            ->middleware('role:tecnico')->name('refacciones.store');
        Route::post('/{incident}/refacciones/{solicitudRefaccion}/atender', [IncidentSparePartController::class, 'review'])
            ->middleware('role:admin,supervisor,encargado_activos')->name('refacciones.review');
        Route::post('/{incident}/resolver', [IncidentController::class, 'resolve'])->name('resolve');
    });

    Route::prefix('usuarios')->name('users.')->middleware('role:admin')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}', [UserController::class, 'show'])->name('show');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::post('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{user}/reset-credentials', [UserController::class, 'resetCredentials'])->name('reset-credentials');
    });

    Route::prefix('bitacora')->name('audit.')->middleware('role:admin,supervisor')->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/exportar', [AuditController::class, 'export'])->name('export');
        Route::get('/{id}', [AuditController::class, 'show'])->name('show');
    });

    Route::prefix('sanciones')->name('sanctions.')->middleware('role:admin,supervisor,encargado_activos,encargado_prestamos')->group(function () {
        Route::get('/', [SanctionController::class, 'index'])->name('index');
        Route::post('/', [SanctionController::class, 'store'])->name('store');
        Route::post('/{sanction}/resolver', [SanctionController::class, 'resolve'])->name('resolve');
        Route::post('/usuarios/{user}/desbloquear', [SanctionController::class, 'unlockUser'])
            ->middleware('role:admin,supervisor')
            ->name('unlock-user');
    });
});
