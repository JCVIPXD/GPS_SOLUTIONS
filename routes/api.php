<?php

use App\Http\Controllers\GpsAlertController;
use App\Http\Controllers\GpsAnalysisController;
use App\Http\Controllers\GpsDeviceController;
use App\Http\Controllers\GpsReportController;
use App\Http\Controllers\GpsSessionController;
use App\Http\Controllers\GpsTrackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Modulo GPS (FASE 2.3)
|--------------------------------------------------------------------------
|
| Nota de autenticacion: el proyecto todavia no tiene instalado
| `laravel/sanctum` (ver composer.json), asi que estas rutas usan el guard
| de sesion `web` compartido con la SPA de Inertia en vez de
| `auth:sanctum`. Igual que en routes/web.php, un guest recibe 401 en JSON
| (no una redireccion) porque estas rutas siempre esperan
| `Accept: application/json`.
|
| Cuando se necesite consumir esta API desde clientes que no comparten la
| sesion del navegador (apps moviles, dispositivos GPS hardware, brokers
| MQTT), instalar Sanctum y migrar estas rutas a `auth:sanctum` con tokens
| de API (ver .claude/ARCHITECTURE_GPS_DETAILED.md).
|
*/
Route::middleware(['web', 'auth'])->prefix('gps')->group(function () {
    // Ingesta de puntos GPS.
    Route::post('/track', [GpsTrackController::class, 'store'])->name('gps.track.store');

    // Dispositivos (listado para monitoreo en tiempo real).
    Route::get('/devices', [GpsDeviceController::class, 'index'])->name('gps.devices.index');

    // Sesiones de rastreo.
    Route::post('/sessions', [GpsSessionController::class, 'store'])->name('gps.sessions.store');
    Route::patch('/sessions/{session}', [GpsSessionController::class, 'update'])->name('gps.sessions.update');
    Route::delete('/sessions/{session}', [GpsSessionController::class, 'destroy'])->name('gps.sessions.destroy');

    // Analisis y posicion actual.
    Route::get('/sessions/{session}/current', [GpsAnalysisController::class, 'getCurrentPosition'])->name('gps.sessions.current');
    Route::get('/batches/{batch}/analysis', [GpsAnalysisController::class, 'getAnalysis'])->name('gps.batches.analysis');

    // Alertas.
    Route::get('/alerts', [GpsAlertController::class, 'index'])->name('gps.alerts.index');
    Route::patch('/alerts/{alert}/acknowledge', [GpsAlertController::class, 'acknowledge'])->name('gps.alerts.acknowledge');

    // Reportes (asincronos).
    Route::post('/reports', [GpsReportController::class, 'store'])->name('gps.reports.store');
    Route::get('/reports', [GpsReportController::class, 'index'])->name('gps.reports.index');
    Route::get('/reports/{report}/download', [GpsReportController::class, 'download'])->name('gps.reports.download');
});
