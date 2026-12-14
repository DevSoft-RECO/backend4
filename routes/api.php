<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Asegúrate de que el middleware 'sso' esté registrado en bootstrap/app.php
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\SolicitudCategoriaController;
use App\Http\Controllers\Sincronizacion\AgenciaController;
use App\Http\Controllers\Sincronizacion\AgencySyncController;
use App\Http\Controllers\Sincronizacion\PuestoController;
use App\Http\Controllers\Sincronizacion\PuestoSyncController;
use App\Http\Controllers\MisSolicitudesController;
use App\Http\Controllers\BandejaAdminController;
use App\Http\Controllers\Auth\SSOController;

// Rutas SSO con Cookies HttpOnly (canje PKCE S2S y cierre de sesión)
Route::post('/sso/exchange', [SSOController::class, 'exchange']);
Route::post('/sso/logout', [SSOController::class, 'logout']);

Route::middleware('sso')->prefix('solicitudes')->group(function () {
    // Categorias Generales
    Route::get('/categorias-generales', [App\Http\Controllers\SolicitudCategoriaGeneralController::class, 'index']);
    Route::post('/categorias-generales', [App\Http\Controllers\SolicitudCategoriaGeneralController::class, 'store']);
    Route::put('/categorias-generales/{id}', [App\Http\Controllers\SolicitudCategoriaGeneralController::class, 'update']);
    Route::delete('/categorias-generales/{id}', [App\Http\Controllers\SolicitudCategoriaGeneralController::class, 'destroy']);

    // Subcategorias (Antes Categorias)
    Route::get('/subcategorias', [App\Http\Controllers\SolicitudSubcategoriaController::class, 'index']);
    Route::post('/subcategorias', [App\Http\Controllers\SolicitudSubcategoriaController::class, 'store']);
    Route::put('/subcategorias/{id}', [App\Http\Controllers\SolicitudSubcategoriaController::class, 'update']);
    Route::delete('/subcategorias/{id}', [App\Http\Controllers\SolicitudSubcategoriaController::class, 'destroy']);

    // Alias legacy or remove? Removing as per plan.
    Route::get('/mis-solicitudes', [MisSolicitudesController::class, 'index']);
    Route::get('/bandeja-admin', [BandejaAdminController::class, 'index']);
    Route::get('/bandeja-admin/mis-asignaciones', [BandejaAdminController::class, 'misAsignaciones']);

    Route::get('/export', [SolicitudController::class, 'exportCsv']);
    Route::get('/export-general', [SolicitudController::class, 'exportGeneralCsv']);
    Route::get('/', [SolicitudController::class, 'index']);
    Route::post('/', [SolicitudController::class, 'store']);
    Route::delete('/{id}', [SolicitudController::class, 'destroy'])->where('id', '[0-9]+');
    Route::get('/{id}', [SolicitudController::class, 'show'])->where('id', '[0-9]+');
    Route::put('/{id}/asignar', [SolicitudController::class, 'assign'])->where('id', '[0-9]+');
    Route::put('/{id}/tomar', [SolicitudController::class, 'take'])->where('id', '[0-9]+');
    Route::post('/{id}/seguimiento', [SolicitudController::class, 'addSeguimiento'])->where('id', '[0-9]+');
    Route::post('/{id}/validar', [SolicitudController::class, 'validateValidation'])->where('id', '[0-9]+');
    Route::get('/{id}/file-url', [SolicitudController::class, 'getFileUrl'])->where('id', '[0-9]+');
    Route::put('/{id}/agencia', [SolicitudController::class, 'updateAgencia'])->where('id', '[0-9]+');

    // Gestión de Evidencias (Subir/Eliminar sueltas)
    Route::post('/{id}/evidence', [SolicitudController::class, 'addEvidence'])->where('id', '[0-9]+');
    Route::delete('/{id}/evidence', [SolicitudController::class, 'deleteEvidence'])->where('id', '[0-9]+');

});

// Dashboard de Auditoría
Route::middleware('sso')->prefix('audit')->group(function () {
    Route::get('/solicitudes', [\App\Http\Controllers\AuditController::class, 'index']);
    Route::get('/solicitudes/{id}', [\App\Http\Controllers\AuditController::class, 'show']);
});

// Usuarios (Proxy a App Madre) - Fuera del prefijo 'solicitudes' pero protegido por SSO
Route::middleware('sso')->get('/usuarios', [\App\Http\Controllers\UsuarioController::class, 'index']);
Route::middleware('sso')->get('/puestos', [PuestoController::class, 'index']);
Route::middleware('sso')->get('/me', [SSOController::class, 'me']);

// Proxies S2S hacia App Madre (Sockets Reverb y Heartbeat de Inactividad)
Route::middleware('sso')->post('/broadcasting/auth', [SSOController::class, 'broadcastingAuth']);
Route::middleware('sso')->post('/sso/heartbeat', [SSOController::class, 'heartbeat']);

// Asegúrate de que el middleware 'sso' esté registrado en bootstrap/app.php
Route::middleware('sso')->group(function () {
    // Agencias
    Route::post('/sincronizar-agencias', [AgencySyncController::class, 'sync']);
    Route::get('/agencias', [AgenciaController::class, 'index']);

    // Puestos
    Route::post('/sincronizar-puestos', [PuestoSyncController::class, 'sync']);
    // Route::get('/puestos', ... ) ya está definido arriba globalmente

    // Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index']);
    Route::get('/dashboard/resolution-details', [\App\Http\Controllers\DashboardController::class, 'getResolutionDetails']);
});

// === BACKUP SYSTEM ===
// Rutas internas de respaldo llamadas por la APP_MADRE (Firmadas con HMAC)
Route::post('/internal/backup', [\App\Http\Controllers\InternalBackupController::class, 'generate']);
Route::delete('/internal/backup', [\App\Http\Controllers\InternalBackupController::class, 'deleteFile']);
Route::get('/internal/download-backup', [\App\Http\Controllers\InternalBackupController::class, 'download']);
