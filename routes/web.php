<?php

use App\Http\Controllers\GpsCommissioningController;
use App\Http\Controllers\GpsConfigurationController;
use App\Http\Controllers\GpsMonitorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Rutas protegidas (Fase 1)
|--------------------------------------------------------------------------
|
| Toda la aplicacion exige autenticacion real (guard nativo de Laravel). Cada
| modulo se protege ademas con un permiso Spatie (`<modulo>.ver`). La seguridad
| real vive en backend; el frontend solo oculta acciones no autorizadas
| (doc §9.1). Los datos se siguen sirviendo desde los helpers mock/DB hasta
| que cada modulo se implemente con controladores reales (Fase 2+).
|
*/
Route::middleware('auth')->group(function () {
    // Dashboard: disponible para cualquier usuario autenticado.
    Route::get('/dashboard', function () {
        $clientes = gpsMockClientes();
        $vehiculos = gpsMockVehiculos();
        $pagos = gpsMockPagos();
        $renovaciones = gpsPipelineRenovaciones();

        return Inertia::render('Dashboard/Index', [
            'summary' => [
                'clientes' => count($clientes),
                'vehiculos' => count($vehiculos),
                'pagos' => count($pagos),
                'renovaciones' => count($renovaciones),
            ],
            'sources' => [
                'clientes' => Schema::hasTable('clientes'),
                'vehiculos' => Schema::hasTable('vehiculos') && Schema::hasTable('gps_instalaciones'),
                'pagos' => Schema::hasTable('pagos'),
                'renovaciones' => Schema::hasTable('vehiculos') && Schema::hasTable('gps_instalaciones'),
            ],
        ]);
    })->name('dashboard');

    // Clientes
    Route::middleware('permission:clientes.ver')->group(function () {
        Route::get('/clientes', function () {
            return Inertia::render('Clientes/Index', [
                'clientes' => gpsMockClientes(),
            ]);
        })->name('clientes.index');

        Route::get('/clientes/nuevo', function () {
            return Inertia::render('Clientes/Form', [
                'mode' => 'create',
                'cliente' => null,
            ]);
        })->name('clientes.create');

        Route::get('/clientes/{id}/editar', function (int $id) {
            $cliente = collect(gpsMockClientes())->firstWhere('id', $id);

            abort_if(! $cliente, 404);

            return Inertia::render('Clientes/Form', [
                'mode' => 'edit',
                'cliente' => $cliente,
            ]);
        })->name('clientes.edit');

        Route::get('/clientes/{id}', function (int $id) {
            $cliente = collect(gpsMockClientes())->firstWhere('id', $id);

            abort_if(! $cliente, 404);

            $vehiculos = array_values(array_filter(
                gpsMockVehiculos(),
                fn (array $vehiculo) => $vehiculo['clienteId'] === $id,
            ));

            return Inertia::render('Clientes/Show', [
                'cliente' => $cliente,
                'vehiculos' => $vehiculos,
            ]);
        })->name('clientes.show');
    });

    // Vehiculos
    Route::middleware('permission:vehiculos.ver')->group(function () {
        Route::get('/vehiculos', function () {
            return Inertia::render('Vehiculos/Index', [
                'vehiculos' => gpsMockVehiculos(),
            ]);
        })->name('vehiculos.index');

        Route::get('/vehiculos/nuevo', function () {
            return Inertia::render('Vehiculos/Form', [
                'mode' => 'create',
                'vehiculo' => null,
                'clientes' => gpsMockClientes(),
            ]);
        })->name('vehiculos.create');

        Route::get('/vehiculos/{id}/editar', function (int $id) {
            $vehiculo = collect(gpsMockVehiculos())->firstWhere('id', $id);

            abort_if(! $vehiculo, 404);

            return Inertia::render('Vehiculos/Form', [
                'mode' => 'edit',
                'vehiculo' => $vehiculo,
                'clientes' => gpsMockClientes(),
            ]);
        })->name('vehiculos.edit');

        Route::get('/vehiculos/expediente/{id}', function (int $id) {
            $vehiculo = collect(gpsMockVehiculos())->firstWhere('id', $id);

            abort_if(! $vehiculo, 404);

            return Inertia::render('Vehiculos/Expediente', [
                'vehiculo' => $vehiculo,
            ]);
        })->name('vehiculos.expediente');
    });

    // Pagos
    Route::middleware('permission:pagos.ver')->group(function () {
        Route::get('/pagos', function () {
            return Inertia::render('Pagos/Index', [
                'pagos' => gpsMockPagos(),
            ]);
        })->name('pagos.index');

        Route::get('/pagos/nuevo/{vehiculoId?}', function (?int $vehiculoId = null) {
            return Inertia::render('Pagos/Form', [
                'vehiculos' => gpsMockVehiculos(),
                'selectedVehiculoId' => $vehiculoId,
            ]);
        })->name('pagos.create');

        Route::post('/pagos', function (Request $request) {
            $payload = $request->validate([
                'vehiculoId' => ['required', 'integer'],
                'tipo' => ['required', 'string', 'in:renovacion,instalacion'],
                'fechaPago' => ['required', 'date'],
                'monto' => ['required', 'numeric', 'min:1'],
                'mesCobertura' => ['nullable', 'date_format:Y-m'],
                'banco' => ['required', 'string', 'max:80'],
                'metodo' => ['required', 'string', 'max:80'],
                'numeroOperacion' => ['nullable', 'string', 'max:120'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            $vehiculo = DB::table('vehiculos')
                ->select('id', 'cliente_id')
                ->where('id', (int) $payload['vehiculoId'])
                ->first();

            abort_if(! $vehiculo, 404);

            $instalacion = DB::table('gps_instalaciones')
                ->select('id', 'vehiculo_id', 'fecha_vencimiento', 'precio_renovacion')
                ->where('vehiculo_id', (int) $payload['vehiculoId'])
                ->where('status', 'installed')
                ->where('es_activa', true)
                ->first();

            abort_if(! $instalacion, 404, 'La unidad no tiene instalacion GPS registrada.');

            $mesCobertura = $payload['mesCobertura'] ?: substr($payload['fechaPago'], 0, 7);
            $mesCoberturaDate = preg_match('/^\d{4}-\d{2}$/', $mesCobertura) ? $mesCobertura.'-01' : null;
            $timestamp = now();
            $userId = auth()->id();

            DB::transaction(function () use ($payload, $vehiculo, $instalacion, $mesCobertura, $mesCoberturaDate, $timestamp, $userId) {
                $pagoId = DB::table('pagos')->insertGetId([
                    'empresa_id' => 1,
                    'vehiculo_id' => (int) $vehiculo->id,
                    'cliente_id' => (int) $vehiculo->cliente_id,
                    'tipo_pago' => $payload['tipo'],
                    'monto' => round((float) $payload['monto'], 2),
                    'banco' => $payload['banco'],
                    'metodo_pago' => $payload['metodo'],
                    'numero_operacion' => $payload['numeroOperacion'] ?: null,
                    'mes_cobertura' => $mesCoberturaDate,
                    'observacion' => $payload['observacion'] ?: null,
                    'fecha_pago' => $payload['fechaPago'],
                    'estado_registro' => 'registrado',
                    'user_id' => $userId,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                if ($payload['tipo'] !== 'renovacion') {
                    return;
                }

                $montoVideo = (float) (DB::table('videovigilancias')
                    ->where('vehiculo_id', (int) $vehiculo->id)
                    ->value('costo_adicional_mensual') ?? 0);

                $fechaCalculada = gpsResolveCoverageEndDate([
                    'fechaPago' => $payload['fechaPago'],
                    'mesCobertura' => $mesCobertura,
                ]);

                $fechaAnterior = (string) $instalacion->fecha_vencimiento;
                $fechaNueva = $fechaCalculada && $fechaCalculada > $fechaAnterior
                    ? $fechaCalculada
                    : $fechaAnterior;

                DB::table('gps_instalaciones')
                    ->where('id', (int) $instalacion->id)
                    ->update([
                        'fecha_vencimiento' => $fechaNueva,
                        'updated_at' => $timestamp,
                    ]);

                DB::table('vehiculos')
                    ->where('id', (int) $vehiculo->id)
                    ->update([
                        'estado_servicio' => gpsResolveEstadoByFecha($fechaNueva),
                        'updated_at' => $timestamp,
                    ]);

                DB::table('renovaciones')->insert([
                    'empresa_id' => 1,
                    'vehiculo_id' => (int) $vehiculo->id,
                    'pago_id' => $pagoId,
                    'fecha_anterior' => $fechaAnterior,
                    'fecha_nueva' => $fechaNueva,
                    'periodo_meses' => 1,
                    'monto_base' => round((float) $instalacion->precio_renovacion, 2),
                    'monto_videovigilancia' => $montoVideo,
                    'descuento' => 0,
                    'cortesia' => 0,
                    'monto_final' => round((float) $payload['monto'], 2),
                    'observacion' => $payload['observacion'] ?: null,
                    'user_id' => $userId,
                    'ip_registro' => request()->ip(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            });

            return redirect()
                ->route('vehiculos.expediente', ['id' => (int) $payload['vehiculoId']])
                ->with('success', 'Pago registrado en la base real y vigencia recalculada para esta unidad.');
        })->name('pagos.store');
    });

    // Renovaciones
    Route::middleware('permission:renovaciones.ver')->group(function () {
        Route::get('/renovaciones', function () {
            return Inertia::render('Renovaciones/Index', [
                'renovaciones' => gpsPipelineRenovaciones(),
            ]);
        })->name('renovaciones.index');
    });

    // Contratos
    Route::middleware('permission:contratos.ver')->group(function () {
        Route::get('/contratos', function () {
            return Inertia::render('Contratos/Index', [
                'contratos' => gpsSessionCatalog('contratos'),
            ]);
        })->name('contratos.index');

        Route::get('/contratos/nuevo', function () {
            return Inertia::render('Contratos/Form', [
                'mode' => 'create',
                'contrato' => null,
            ]);
        })->name('contratos.create');

        Route::post('/contratos', function (Request $request) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'cliente' => ['required', 'string', 'max:160'],
                'servicio' => ['required', 'string', 'max:160'],
                'fechaInicio' => ['required', 'date'],
                'fechaFin' => ['required', 'date', 'after_or_equal:fechaInicio'],
                'estado' => ['required', 'string', 'in:borrador,vigente,por_firma,vencido,anulado'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('contratos', [
                'codigo' => $payload['codigo'],
                'cliente' => $payload['cliente'],
                'servicio' => $payload['servicio'],
                'fechaInicio' => $payload['fechaInicio'],
                'fechaFin' => $payload['fechaFin'],
                'estado' => $payload['estado'],
                'observacion' => $payload['observacion'] ?? null,
            ]);

            return redirect()->route('contratos.index')->with('success', 'Contrato registrado correctamente.');
        })->name('contratos.store');

        Route::get('/contratos/{id}/editar', function (int $id) {
            $contrato = collect(gpsSessionCatalog('contratos'))->firstWhere('id', $id);

            abort_if(! $contrato, 404);

            return Inertia::render('Contratos/Form', [
                'mode' => 'edit',
                'contrato' => $contrato,
            ]);
        })->name('contratos.edit');

        Route::match(['put', 'patch'], '/contratos/{id}', function (Request $request, int $id) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'cliente' => ['required', 'string', 'max:160'],
                'servicio' => ['required', 'string', 'max:160'],
                'fechaInicio' => ['required', 'date'],
                'fechaFin' => ['required', 'date', 'after_or_equal:fechaInicio'],
                'estado' => ['required', 'string', 'in:borrador,vigente,por_firma,vencido,anulado'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('contratos', [
                'codigo' => $payload['codigo'],
                'cliente' => $payload['cliente'],
                'servicio' => $payload['servicio'],
                'fechaInicio' => $payload['fechaInicio'],
                'fechaFin' => $payload['fechaFin'],
                'estado' => $payload['estado'],
                'observacion' => $payload['observacion'] ?? null,
            ], $id);

            return redirect()->route('contratos.index')->with('success', 'Contrato actualizado correctamente.');
        })->name('contratos.update');
    });

    // Certificados
    Route::middleware('permission:certificados.ver')->group(function () {
        Route::get('/certificados', function () {
            return Inertia::render('Certificados/Index', [
                'certificados' => gpsSessionCatalog('certificados'),
            ]);
        })->name('certificados.index');

        Route::get('/certificados/nuevo', function () {
            return Inertia::render('Certificados/Form', [
                'mode' => 'create',
                'certificado' => null,
            ]);
        })->name('certificados.create');

        Route::post('/certificados', function (Request $request) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'referencia' => ['required', 'string', 'max:160'],
                'tipo' => ['required', 'string', 'max:120'],
                'fechaEmision' => ['required', 'date'],
                'estado' => ['required', 'string', 'in:pendiente,emitido,entregado,anulado'],
                'entregadoA' => ['nullable', 'string', 'max:160'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('certificados', [
                'codigo' => $payload['codigo'],
                'referencia' => $payload['referencia'],
                'tipo' => $payload['tipo'],
                'fechaEmision' => $payload['fechaEmision'],
                'estado' => $payload['estado'],
                'entregadoA' => $payload['entregadoA'] ?? null,
                'observacion' => $payload['observacion'] ?? null,
            ]);

            return redirect()->route('certificados.index')->with('success', 'Certificado registrado correctamente.');
        })->name('certificados.store');

        Route::get('/certificados/{id}/editar', function (int $id) {
            $certificado = collect(gpsSessionCatalog('certificados'))->firstWhere('id', $id);

            abort_if(! $certificado, 404);

            return Inertia::render('Certificados/Form', [
                'mode' => 'edit',
                'certificado' => $certificado,
            ]);
        })->name('certificados.edit');

        Route::match(['put', 'patch'], '/certificados/{id}', function (Request $request, int $id) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'referencia' => ['required', 'string', 'max:160'],
                'tipo' => ['required', 'string', 'max:120'],
                'fechaEmision' => ['required', 'date'],
                'estado' => ['required', 'string', 'in:pendiente,emitido,entregado,anulado'],
                'entregadoA' => ['nullable', 'string', 'max:160'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('certificados', [
                'codigo' => $payload['codigo'],
                'referencia' => $payload['referencia'],
                'tipo' => $payload['tipo'],
                'fechaEmision' => $payload['fechaEmision'],
                'estado' => $payload['estado'],
                'entregadoA' => $payload['entregadoA'] ?? null,
                'observacion' => $payload['observacion'] ?? null,
            ], $id);

            return redirect()->route('certificados.index')->with('success', 'Certificado actualizado correctamente.');
        })->name('certificados.update');
    });

    // Inventario
    Route::middleware('permission:inventario.ver')->group(function () {
        Route::get('/inventario', function () {
            return Inertia::render('Inventario/Index', [
                'items' => gpsSessionCatalog('inventario'),
            ]);
        })->name('inventario.index');

        Route::get('/inventario/nuevo', function () {
            return Inertia::render('Inventario/Form', [
                'mode' => 'create',
                'item' => null,
            ]);
        })->name('inventario.create');

        Route::post('/inventario', function (Request $request) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'categoria' => ['required', 'string', 'max:120'],
                'descripcion' => ['required', 'string', 'max:160'],
                'numeroSerie' => ['nullable', 'string', 'max:120'],
                'ubicacion' => ['required', 'string', 'max:120'],
                'estado' => ['required', 'string', 'in:disponible,asignado,reservado,reparacion,baja'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('inventario', [
                'codigo' => $payload['codigo'],
                'categoria' => $payload['categoria'],
                'descripcion' => $payload['descripcion'],
                'numeroSerie' => $payload['numeroSerie'] ?? null,
                'ubicacion' => $payload['ubicacion'],
                'estado' => $payload['estado'],
                'observacion' => $payload['observacion'] ?? null,
            ]);

            return redirect()->route('inventario.index')->with('success', 'Item de inventario registrado correctamente.');
        })->name('inventario.store');

        Route::get('/inventario/{id}/editar', function (int $id) {
            $item = collect(gpsSessionCatalog('inventario'))->firstWhere('id', $id);

            abort_if(! $item, 404);

            return Inertia::render('Inventario/Form', [
                'mode' => 'edit',
                'item' => $item,
            ]);
        })->name('inventario.edit');

        Route::match(['put', 'patch'], '/inventario/{id}', function (Request $request, int $id) {
            $payload = $request->validate([
                'codigo' => ['required', 'string', 'max:80'],
                'categoria' => ['required', 'string', 'max:120'],
                'descripcion' => ['required', 'string', 'max:160'],
                'numeroSerie' => ['nullable', 'string', 'max:120'],
                'ubicacion' => ['required', 'string', 'max:120'],
                'estado' => ['required', 'string', 'in:disponible,asignado,reservado,reparacion,baja'],
                'observacion' => ['nullable', 'string', 'max:500'],
            ]);

            gpsStoreSessionCatalogRecord('inventario', [
                'codigo' => $payload['codigo'],
                'categoria' => $payload['categoria'],
                'descripcion' => $payload['descripcion'],
                'numeroSerie' => $payload['numeroSerie'] ?? null,
                'ubicacion' => $payload['ubicacion'],
                'estado' => $payload['estado'],
                'observacion' => $payload['observacion'] ?? null,
            ], $id);

            return redirect()->route('inventario.index')->with('success', 'Item de inventario actualizado correctamente.');
        })->name('inventario.update');
    });

    // Monitoreo GPS: pagina real (FASE 2.4), ya no forma parte del stub visual.
    Route::get('/monitoreo', [GpsMonitorController::class, 'index'])
        ->middleware('permission:monitoreo.ver')
        ->name('modules.monitoreo');

    // Configuración e instalación GPS: el módulo reutiliza los permisos de vehículos.
    Route::middleware('permission:vehiculos.ver')->get('/configuracion-gps', [GpsConfigurationController::class, 'index'])
        ->name('gps.configuration.index');
    Route::middleware('permission:vehiculos.ver')->get('/configuracion-gps/instalaciones/{installation}/comision', [GpsCommissioningController::class, 'show'])
        ->name('gps.configuration.installations.commission');

    Route::middleware('permission:vehiculos.crear')->group(function (): void {
        Route::post('/configuracion-gps/dispositivos', [GpsConfigurationController::class, 'storeDevice'])
            ->name('gps.configuration.devices.store');
        Route::post('/configuracion-gps/instalaciones', [GpsConfigurationController::class, 'storeInstallation'])
            ->name('gps.configuration.installations.store');
    });

    Route::middleware('permission:vehiculos.editar')->group(function (): void {
        Route::patch('/configuracion-gps/dispositivos/{device}', [GpsConfigurationController::class, 'updateDevice'])
            ->name('gps.configuration.devices.update');
        Route::patch('/configuracion-gps/instalaciones/{installation}/suspend', [GpsConfigurationController::class, 'suspendInstallation'])
            ->name('gps.configuration.installations.suspend');
        Route::patch('/configuracion-gps/instalaciones/{installation}/remove', [GpsConfigurationController::class, 'removeInstallation'])
            ->name('gps.configuration.installations.remove');
    });

    // Modulos visuales (placeholder). Cada uno exige su propio permiso `<modulo>.ver`.
    foreach ([
        'historial-tecnico',
        'cobranza',
        'camaras',
        'incidencias',
        'mantenimientos',
        'auditoria',
        'reportes',
    ] as $visualModulePath) {
        Route::get('/'.$visualModulePath, function () {
            return Inertia::render('Modules/VisualIndex');
        })->middleware('permission:'.$visualModulePath.'.ver')
            ->name('modules.'.$visualModulePath);
    }
});

// Helpers de datos mock/DB (transitorios hasta los controladores de Fase 2+).
// Se declaran condicionalmente porque routes/web.php puede evaluarse mas de una
// vez en un mismo proceso (por ejemplo durante los tests), lo que provocaria un
// error de redeclaracion de funciones.
if (! function_exists('gpsMockClientes')) {

    function gpsMockClientes(): array
    {
        if (Schema::hasTable('clientes')) {
            return DB::table('clientes')
                ->select([
                    'id',
                    'tipo_documento',
                    'numero_documento',
                    'razon_social',
                    'nombre_comercial',
                    'direccion',
                    'telefono',
                    'correo',
                    'contacto_pagos',
                    'estado',
                    'created_at',
                ])
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get()
                ->map(function ($cliente) {
                    return [
                        'id' => (int) $cliente->id,
                        'razonSocial' => $cliente->razon_social,
                        'ruc' => $cliente->tipo_documento === 'RUC' ? $cliente->numero_documento : null,
                        'dni' => $cliente->tipo_documento === 'DNI' ? $cliente->numero_documento : null,
                        'direccion' => $cliente->direccion,
                        'telefono' => $cliente->telefono,
                        'correo' => $cliente->correo,
                        'contactoPagos' => $cliente->contacto_pagos,
                        'estado' => $cliente->estado,
                        'createdAt' => optional($cliente->created_at)->format('Y-m-d') ?? substr((string) $cliente->created_at, 0, 10),
                    ];
                })
                ->all();
        }

        return [];
    }

    function gpsMockVehiculos(): array
    {
        if (Schema::hasTable('vehiculos') && Schema::hasTable('gps_instalaciones')) {
            $clientes = collect(gpsMockClientes())->keyBy('id');

            $pagosByVehiculo = Schema::hasTable('pagos')
                ? DB::table('pagos')
                    ->select([
                        'id',
                        'vehiculo_id',
                        'fecha_pago',
                        'tipo_pago',
                        'monto',
                        'metodo_pago',
                        'banco',
                        'mes_cobertura',
                        'numero_operacion',
                        'observacion',
                    ])
                    ->orderByDesc('fecha_pago')
                    ->get()
                    ->groupBy('vehiculo_id')
                    ->map(function ($pagos) {
                        return $pagos->map(function ($pago) {
                            return [
                                'id' => (int) $pago->id,
                                'fechaPago' => (string) $pago->fecha_pago,
                                'tipo' => $pago->tipo_pago,
                                'monto' => (float) $pago->monto,
                                'metodo' => $pago->metodo_pago,
                                'banco' => $pago->banco,
                                'mesCobertura' => $pago->mes_cobertura ? substr((string) $pago->mes_cobertura, 0, 7) : substr((string) $pago->fecha_pago, 0, 7),
                                'numeroOperacion' => $pago->numero_operacion,
                                'observacion' => $pago->observacion,
                            ];
                        })->values();
                    })
                : collect();

            $incidenciasByVehiculo = Schema::hasTable('incidencias')
                ? DB::table('incidencias')
                    ->select([
                        'id',
                        'vehiculo_id',
                        'descripcion',
                        'tecnico_responsable',
                        'fecha_reporte',
                        'estado',
                    ])
                    ->orderByDesc('fecha_reporte')
                    ->get()
                    ->groupBy('vehiculo_id')
                    ->map(function ($incidencias) {
                        return $incidencias->map(function ($incidencia) {
                            return [
                                'id' => (int) $incidencia->id,
                                'descripcion' => $incidencia->descripcion,
                                'tecnico' => $incidencia->tecnico_responsable,
                                'fechaReporte' => (string) $incidencia->fecha_reporte,
                                'estado' => $incidencia->estado,
                            ];
                        })->values();
                    })
                : collect();

            $hasVideovigilancia = Schema::hasTable('videovigilancias');
            $videoColumns = $hasVideovigilancia
                ? [
                    'video.modelo_mdvr',
                    'video.cantidad_camaras',
                    'video.tipo_almacenamiento',
                    'video.capacidad_almacenamiento',
                    'video.sim_video',
                    'video.operador_video',
                    'video.costo_adicional_mensual',
                ]
                : [
                    DB::raw('NULL as modelo_mdvr'),
                    DB::raw('NULL as cantidad_camaras'),
                    DB::raw('NULL as tipo_almacenamiento'),
                    DB::raw('NULL as capacidad_almacenamiento'),
                    DB::raw('NULL as sim_video'),
                    DB::raw('NULL as operador_video'),
                    DB::raw('NULL as costo_adicional_mensual'),
                ];

            return DB::table('vehiculos as vehiculo')
                ->join('gps_instalaciones as gps', 'gps.vehiculo_id', '=', 'vehiculo.id')
                ->when($hasVideovigilancia, fn ($query) => $query->leftJoin('videovigilancias as video', 'video.vehiculo_id', '=', 'vehiculo.id'))
                ->select([
                    'vehiculo.id',
                    'vehiculo.cliente_id',
                    'vehiculo.placa',
                    'vehiculo.marca',
                    'vehiculo.modelo',
                    'vehiculo.anio',
                    'vehiculo.color',
                    'vehiculo.vin',
                    'vehiculo.motor',
                    'vehiculo.estado_servicio',
                    'vehiculo.tiene_videovigilancia',
                    'gps.imei',
                    'gps.sim',
                    'gps.operador',
                    'gps.tecnologia',
                    'gps.fecha_instalacion',
                    'gps.fecha_vencimiento',
                    'gps.precio_renovacion',
                    ...$videoColumns,
                ])
                ->whereNull('vehiculo.deleted_at')
                ->orderBy('vehiculo.id')
                ->get()
                ->map(function ($vehiculo) use ($clientes, $pagosByVehiculo, $incidenciasByVehiculo) {
                    $pagos = collect($pagosByVehiculo->get($vehiculo->id, collect()))->values()->all();
                    $incidencias = collect($incidenciasByVehiculo->get($vehiculo->id, collect()))->values()->all();

                    return [
                        'id' => (int) $vehiculo->id,
                        'clienteId' => (int) $vehiculo->cliente_id,
                        'cliente' => $clientes[(int) $vehiculo->cliente_id] ?? null,
                        'placa' => $vehiculo->placa,
                        'marca' => $vehiculo->marca,
                        'modelo' => $vehiculo->modelo,
                        'ano' => $vehiculo->anio ? (int) $vehiculo->anio : null,
                        'color' => $vehiculo->color,
                        'vin' => $vehiculo->vin,
                        'motor' => $vehiculo->motor,
                        'imei' => $vehiculo->imei,
                        'simCard' => $vehiculo->sim,
                        'operador' => $vehiculo->operador,
                        'tecnologia' => $vehiculo->tecnologia,
                        'fechaInstalacion' => (string) $vehiculo->fecha_instalacion,
                        'fechaVencimiento' => (string) $vehiculo->fecha_vencimiento,
                        'precioRenovacion' => (float) $vehiculo->precio_renovacion,
                        'tieneVideovigilancia' => (bool) $vehiculo->tiene_videovigilancia,
                        'modeloMdvr' => $vehiculo->modelo_mdvr,
                        'cantidadCamaras' => $vehiculo->cantidad_camaras ? (int) $vehiculo->cantidad_camaras : null,
                        'tipoAlmacenamiento' => $vehiculo->tipo_almacenamiento,
                        'capacidadDisco' => $vehiculo->capacidad_almacenamiento ? (int) $vehiculo->capacidad_almacenamiento : null,
                        'simCardVideo' => $vehiculo->sim_video,
                        'costoVideoMensual' => (float) ($vehiculo->costo_adicional_mensual ?? 0),
                        'pagos' => $pagos,
                        'incidencias' => $incidencias,
                        'estado' => $vehiculo->estado_servicio,
                    ];
                })
                ->all();
        }

        return [];
    }

    function gpsMockPagos(): array
    {
        return collect(gpsMockVehiculos())
            ->flatMap(function (array $vehiculo) {
                return collect($vehiculo['pagos'] ?? [])->map(function (array $pago) use ($vehiculo) {
                    return [
                        ...$pago,
                        'vehiculoId' => $vehiculo['id'],
                        'vehiculoPlaca' => $vehiculo['placa'],
                        'cliente' => $vehiculo['cliente']['razonSocial'] ?? null,
                        'mesCobertura' => $pago['mesCobertura'] ?? substr($pago['fechaPago'], 0, 7),
                    ];
                });
            })
            ->sortByDesc('fechaPago')
            ->values()
            ->all();
    }

    function gpsPipelineRenovaciones(): array
    {
        return collect(gpsMockVehiculos())
            ->map(function (array $vehiculo) {
                $fechaVencimiento = new DateTimeImmutable($vehiculo['fechaVencimiento']);
                $hoy = new DateTimeImmutable('today');
                $dias = (int) $hoy->diff($fechaVencimiento)->format('%r%a');
                $monto = ($vehiculo['precioRenovacion'] ?? 0) + ($vehiculo['costoVideoMensual'] ?? 0);

                return [
                    'id' => $vehiculo['id'],
                    'cliente' => $vehiculo['cliente']['razonSocial'] ?? 'Sin cliente',
                    'placa' => $vehiculo['placa'],
                    'plan' => $vehiculo['tecnologia'] ?? 'GPS',
                    'fechaVencimiento' => $vehiculo['fechaVencimiento'],
                    'dias' => $dias,
                    'monto' => $monto,
                    'videovigilancia' => (bool) ($vehiculo['tieneVideovigilancia'] ?? false),
                    'semaforo' => match (true) {
                        $dias <= 0 => ['label' => 'Vencido', 'tone' => 'rose'],
                        $dias <= 7 => ['label' => '7 dias', 'tone' => 'orange'],
                        $dias <= 15 => ['label' => '15 dias', 'tone' => 'amber'],
                        default => ['label' => '30 dias', 'tone' => 'emerald'],
                    },
                ];
            })
            ->sortBy('dias')
            ->values()
            ->all();
    }

    function gpsResolveCoverageEndDate(array $pago): ?string
    {
        $coverageMonth = $pago['mesCobertura'] ?? substr((string) ($pago['fechaPago'] ?? ''), 0, 7);

        if (! preg_match('/^\d{4}-\d{2}$/', $coverageMonth)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $coverageMonth.'-01');

        if (! $date) {
            return null;
        }

        return $date->modify('last day of this month')->format('Y-m-d');
    }

    function gpsResolveEstadoByFecha(string $fechaVencimiento): string
    {
        $today = new DateTimeImmutable('today');
        $expiry = new DateTimeImmutable($fechaVencimiento);
        $dias = (int) $today->diff($expiry)->format('%r%a');

        return match (true) {
            $dias < 0 => 'vencido',
            $dias <= 15 => 'por_vencer',
            default => 'activo',
        };
    }

    function gpsSessionCatalog(string $catalog): array
    {
        return array_values(session()->get('catalogs.'.$catalog, []));
    }

    function gpsStoreSessionCatalogRecord(string $catalog, array $payload, ?int $id = null): array
    {
        $records = collect(session()->get('catalogs.'.$catalog, []))->values();
        $timestamp = now()->toDateTimeString();

        if ($id !== null) {
            $recordIndex = $records->search(fn (array $record) => (int) $record['id'] === $id);
            abort_if($recordIndex === false, 404);

            $existingRecord = $records->get($recordIndex);
            $record = [
                ...$existingRecord,
                ...$payload,
                'id' => $id,
                'updatedAt' => $timestamp,
            ];

            $records->put($recordIndex, $record);
            session()->put('catalogs.'.$catalog, $records->all());

            return $record;
        }

        $nextId = (int) $records->max('id') + 1;
        $record = [
            'id' => $nextId,
            ...$payload,
            'createdAt' => $timestamp,
            'updatedAt' => $timestamp,
        ];

        $records->push($record);
        session()->put('catalogs.'.$catalog, $records->all());

        return $record;
    }

}
