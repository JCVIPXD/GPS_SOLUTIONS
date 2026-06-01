<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    return session()->has('auth.user')
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/login', function () {
    if (session()->has('auth.user')) {
        return redirect()->route('dashboard');
    }

    return Inertia::render('Auth/Login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string', 'min:6'],
        'remember' => ['nullable', 'boolean'],
    ]);

    $request->session()->put('auth.user', [
        'name' => 'Administrador',
        'email' => $credentials['email'],
        'role' => 'Administrador',
    ]);

    if (! empty($credentials['remember'])) {
        $request->session()->put('auth.remember', true);
    }

    return redirect()->route('dashboard');
})->name('login.store');

Route::get('/dashboard', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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

Route::get('/clientes', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Clientes/Index', [
        'clientes' => gpsMockClientes(),
    ]);
})->name('clientes.index');

Route::get('/clientes/nuevo', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Clientes/Form', [
        'mode' => 'create',
        'cliente' => null,
    ]);
})->name('clientes.create');

Route::get('/clientes/{id}/editar', function (int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $cliente = collect(gpsMockClientes())->firstWhere('id', $id);

    abort_if(! $cliente, 404);

    return Inertia::render('Clientes/Form', [
        'mode' => 'edit',
        'cliente' => $cliente,
    ]);
})->name('clientes.edit');

Route::get('/clientes/{id}', function (int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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

Route::get('/vehiculos', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Vehiculos/Index', [
        'vehiculos' => gpsMockVehiculos(),
    ]);
})->name('vehiculos.index');

Route::get('/vehiculos/nuevo', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Vehiculos/Form', [
        'mode' => 'create',
        'vehiculo' => null,
        'clientes' => gpsMockClientes(),
    ]);
})->name('vehiculos.create');

Route::get('/vehiculos/{id}/editar', function (int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $vehiculo = collect(gpsMockVehiculos())->firstWhere('id', $id);

    abort_if(! $vehiculo, 404);

    return Inertia::render('Vehiculos/Form', [
        'mode' => 'edit',
        'vehiculo' => $vehiculo,
        'clientes' => gpsMockClientes(),
    ]);
})->name('vehiculos.edit');

Route::get('/vehiculos/expediente/{id}', function (int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $vehiculo = collect(gpsMockVehiculos())->firstWhere('id', $id);

    abort_if(! $vehiculo, 404);

    return Inertia::render('Vehiculos/Expediente', [
        'vehiculo' => $vehiculo,
    ]);
})->name('vehiculos.expediente');

Route::get('/pagos', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Pagos/Index', [
        'pagos' => gpsMockPagos(),
    ]);
})->name('pagos.index');

Route::get('/pagos/nuevo/{vehiculoId?}', function (?int $vehiculoId = null) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Pagos/Form', [
        'vehiculos' => gpsMockVehiculos(),
        'selectedVehiculoId' => $vehiculoId,
    ]);
})->name('pagos.create');

Route::post('/pagos', function (Request $request) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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
        ->select('vehiculo_id', 'fecha_vencimiento', 'precio_renovacion')
        ->where('vehiculo_id', (int) $payload['vehiculoId'])
        ->first();

    abort_if(! $instalacion, 404, 'La unidad no tiene instalacion GPS registrada.');

    $mesCobertura = $payload['mesCobertura'] ?: substr($payload['fechaPago'], 0, 7);
    $mesCoberturaDate = preg_match('/^\d{4}-\d{2}$/', $mesCobertura) ? $mesCobertura.'-01' : null;
    $timestamp = now();

    DB::transaction(function () use ($payload, $vehiculo, $instalacion, $mesCobertura, $mesCoberturaDate, $timestamp) {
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
            'user_id' => null,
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
            ->where('vehiculo_id', (int) $vehiculo->id)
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
            'user_id' => null,
            'ip_registro' => request()->ip(),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    });

    return redirect()
        ->route('vehiculos.expediente', ['id' => (int) $payload['vehiculoId']])
        ->with('success', 'Pago registrado en la base real y vigencia recalculada para esta unidad.');
})->name('pagos.store');

Route::get('/renovaciones', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Renovaciones/Index', [
        'renovaciones' => gpsPipelineRenovaciones(),
    ]);
})->name('renovaciones.index');

Route::get('/contratos', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Contratos/Index', [
        'contratos' => gpsSessionCatalog('contratos'),
    ]);
})->name('contratos.index');

Route::get('/contratos/nuevo', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Contratos/Form', [
        'mode' => 'create',
        'contrato' => null,
    ]);
})->name('contratos.create');

Route::post('/contratos', function (Request $request) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $contrato = collect(gpsSessionCatalog('contratos'))->firstWhere('id', $id);

    abort_if(! $contrato, 404);

    return Inertia::render('Contratos/Form', [
        'mode' => 'edit',
        'contrato' => $contrato,
    ]);
})->name('contratos.edit');

Route::match(['put', 'patch'], '/contratos/{id}', function (Request $request, int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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

Route::get('/certificados', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Certificados/Index', [
        'certificados' => gpsSessionCatalog('certificados'),
    ]);
})->name('certificados.index');

Route::get('/certificados/nuevo', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Certificados/Form', [
        'mode' => 'create',
        'certificado' => null,
    ]);
})->name('certificados.create');

Route::post('/certificados', function (Request $request) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $certificado = collect(gpsSessionCatalog('certificados'))->firstWhere('id', $id);

    abort_if(! $certificado, 404);

    return Inertia::render('Certificados/Form', [
        'mode' => 'edit',
        'certificado' => $certificado,
    ]);
})->name('certificados.edit');

Route::match(['put', 'patch'], '/certificados/{id}', function (Request $request, int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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

Route::get('/inventario', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Inventario/Index', [
        'items' => gpsSessionCatalog('inventario'),
    ]);
})->name('inventario.index');

Route::get('/inventario/nuevo', function () {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    return Inertia::render('Inventario/Form', [
        'mode' => 'create',
        'item' => null,
    ]);
})->name('inventario.create');

Route::post('/inventario', function (Request $request) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

    $item = collect(gpsSessionCatalog('inventario'))->firstWhere('id', $id);

    abort_if(! $item, 404);

    return Inertia::render('Inventario/Form', [
        'mode' => 'edit',
        'item' => $item,
    ]);
})->name('inventario.edit');

Route::match(['put', 'patch'], '/inventario/{id}', function (Request $request, int $id) {
    if (! session()->has('auth.user')) {
        return redirect()->route('login');
    }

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

foreach ([
    'monitoreo',
    'historial-tecnico',
    'cobranza',
    'camaras',
    'incidencias',
    'mantenimientos',
    'auditoria',
    'reportes',
] as $visualModulePath) {
    Route::get('/'.$visualModulePath, function () {
        if (! session()->has('auth.user')) {
            return redirect()->route('login');
        }

        return Inertia::render('Modules/VisualIndex');
    })->name('modules.'.$visualModulePath);
}

Route::post('/logout', function (Request $request) {
    $request->session()->forget(['auth.user', 'auth.remember']);
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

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

        return DB::table('vehiculos as vehiculo')
            ->join('gps_instalaciones as gps', 'gps.vehiculo_id', '=', 'vehiculo.id')
            ->leftJoin('videovigilancias as video', 'video.vehiculo_id', '=', 'vehiculo.id')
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
                'video.modelo_mdvr',
                'video.cantidad_camaras',
                'video.tipo_almacenamiento',
                'video.capacidad_almacenamiento',
                'video.sim_video',
                'video.operador_video',
                'video.costo_adicional_mensual',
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

