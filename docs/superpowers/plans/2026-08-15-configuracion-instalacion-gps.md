# Configuración e instalación GPS Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** permitir registrar dispositivos GPS, instalarlos o retirarlos de vehículos y conservar el historial de instalaciones sin romper la telemetría ni el aislamiento por empresa.

**Architecture:** `GpsDevice` seguirá siendo el activo técnico. `GpsInstallation` formalizará la instalación comercial/técnica sobre `vehiculos`, guardará la relación con el dispositivo y su ciclo de vida, y un servicio transaccional cerrará asociaciones activas antes de crear una nueva. La interfaz Inertia consumirá controladores web; Monitoreo reutilizará las relaciones de instalación para mostrar la unidad vinculada.

**Tech Stack:** Laravel 13.12, PHP 8.4, MySQL 8/SQLite para pruebas, Eloquent, Form Requests, Inertia React 3, Tailwind 4, PHPUnit 12, Spatie Permission 8.

## Global Constraints

- Todo listado o cambio debe limitarse a `request()->user()->empresa_id`; `HasCompanyScope` solo excluye empresas soft-deleted y no reemplaza ese filtro.
- Reutilizar permisos existentes: `vehiculos.ver`, `vehiculos.crear`, `vehiculos.editar`; no crear un módulo de permisos `gps` adicional.
- No convertir `GpsSession.vehicle_id` en FK ni en relación maestra.
- `GpsDevice.status` conserva significado técnico (`active`, `inactive`, `offline`); `GpsInstallation.status` expresa ciclo comercial (`installed`, `suspended`, `removed`).
- Las migraciones deben conservar tablas ERP ya importadas desde `database/erp_gps_base_mysql8.sql` y no borrar información comercial/financiera.
- Todo código nuevo se implementa con TDD: cada comportamiento debe fallar antes de escribirse producción.

---

## Estructura de archivos

- `database/migrations/2026_08_15_010000_create_erp_fleet_tables.php`: crea `clientes`, `vehiculos` y `gps_instalaciones` solo cuando falten; define el esquema nuevo con historial.
- `database/migrations/2026_08_15_010100_align_gps_installations_with_devices.php`: agrega el vínculo nullable `gps_device_id`, `status` y `removed_at` a una tabla ERP existente y elimina índices únicos históricos cuando estén presentes.
- `app/Models/Cliente.php`, `app/Models/Vehiculo.php`, `app/Models/GpsInstallation.php`: límites del dominio comercial y relaciones.
- `app/Services/GpsInstallationService.php`: única autoridad para instalar, suspender y retirar de forma transaccional.
- `app/Http/Requests/Gps/*InstallationRequest.php`, `app/Http/Requests/Gps/*GpsDeviceRequest.php`: validación y autorización de entradas.
- `app/Http/Controllers/GpsConfigurationController.php`: páginas y acciones Inertia del módulo.
- `resources/js/Pages/Gps/Configuration.jsx`: configuración, alta, instalación y retiro.
- `resources/js/Pages/Gps/Monitor.jsx`, `app/Http/Resources/Gps/GpsDeviceResource.php`: presentación de unidad/instalación vigente en monitoreo.
- `tests/Feature/GpsConfigurationTest.php`, `tests/Feature/GpsMonitorPageTest.php`, `tests/Feature/GpsApiTest.php`: regresiones de dominio, autorización y presentación.

## Task 1: Formalizar el dominio ERP de flota

**Files:**
- Create: `database/migrations/2026_08_15_010000_create_erp_fleet_tables.php`
- Create: `database/migrations/2026_08_15_010100_align_gps_installations_with_devices.php`
- Create: `app/Models/Cliente.php`
- Create: `app/Models/Vehiculo.php`
- Create: `app/Models/GpsInstallation.php`
- Modify: `app/Models/Empresa.php`
- Modify: `app/Models/GpsDevice.php`
- Test: `tests/Feature/GpsConfigurationTest.php`

**Interfaces:**
- Consumes: `Empresa`, `GpsDevice`, `HasCompanyScope`.
- Produces: `Vehiculo::scopeByEmpresa(Builder $query, int $empresaId): Builder`; `GpsInstallation::scopeActive(Builder $query): Builder`; `GpsDevice::installations(): HasMany`; `GpsDevice::activeInstallation(): HasOne`.

- [ ] **Step 1: Write the failing model/relationship tests**

```php
public function test_device_resolves_its_current_installation_and_vehicle(): void
{
    $installation = GpsInstallation::create([
        'empresa_id' => $this->empresa->id,
        'vehiculo_id' => $this->vehicle->id,
        'gps_device_id' => $this->device->id,
        'imei' => $this->device->imei,
        'fecha_vencimiento' => now()->addYear()->toDateString(),
        'status' => 'installed',
        'es_activa' => true,
    ]);

    $this->assertTrue($this->device->activeInstallation->is($installation));
    $this->assertSame($this->vehicle->placa, $installation->vehiculo->placa);
}
```

- [ ] **Step 2: Run the test to verify it fails because the domain objects do not exist**

Run: `php artisan test --filter=device_resolves_its_current_installation_and_vehicle`

Expected: failure caused by missing `GpsInstallation` class/table/relation.

- [ ] **Step 3: Add compatible migrations and focused models**

```php
if (! Schema::hasTable('vehiculos')) {
    Schema::create('vehiculos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
        $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
        $table->string('placa', 15);
        $table->string('marca', 80)->default('Sin especificar');
        $table->string('modelo', 80)->default('Sin especificar');
        $table->string('estado_servicio', 30)->default('activo');
        $table->softDeletes();
        $table->timestamps();
        $table->unique(['empresa_id', 'placa']);
    });
}
```

Define `gps_instalaciones` con `empresa_id`, `vehiculo_id`, `gps_device_id` nullable, IMEI, SIM, operador, tecnología, fechas, `status`, `es_activa` y `removed_at`. En la migración de alineación, usa `Schema::hasColumn()` antes de agregar columnas y `Schema::hasTable()` antes de cualquier alteración. En los modelos, usa `$fillable`, casts de fechas/booleano, `byEmpresa()` y relaciones explícitas; no agregues controladores todavía.

- [ ] **Step 4: Run the focused test and the existing GPS model tests**

Run: `php artisan test --filter=device_resolves_its_current_installation_and_vehicle && php artisan test tests/Feature/GpsModelsTest.php`

Expected: PASS.

- [ ] **Step 5: Commit the domain foundation**

```bash
git add database/migrations app/Models tests/Feature/GpsConfigurationTest.php
git commit -m "feat: formalize GPS installation domain"
```

## Task 2: Proteger el ciclo de instalación con un servicio transaccional

**Files:**
- Create: `app/Services/GpsInstallationService.php`
- Modify: `app/Models/GpsInstallation.php`
- Test: `tests/Feature/GpsConfigurationTest.php`

**Interfaces:**
- Consumes: `GpsDevice`, `Vehiculo`, `GpsInstallation`, `DB::transaction()`.
- Produces: `GpsInstallationService::install(GpsDevice $device, Vehiculo $vehicle, array $attributes): GpsInstallation`; `suspend(GpsInstallation $installation): GpsInstallation`; `remove(GpsInstallation $installation): GpsInstallation`.

- [ ] **Step 1: Write failing tests for install, replacement, removal and tenant boundary**

```php
public function test_installation_replaces_active_relationships_and_preserves_history(): void
{
    $old = $this->installationService->install($this->device, $this->vehicle, $this->installationPayload());
    $replacement = $this->installationService->install($this->replacementDevice, $this->vehicle, $this->installationPayload());

    $this->assertSame('removed', $old->refresh()->status);
    $this->assertFalse($old->es_activa);
    $this->assertNotNull($old->removed_at);
    $this->assertSame('installed', $replacement->status);
    $this->assertDatabaseCount('gps_instalaciones', 2);
}
```

```php
public function test_installation_rejects_vehicle_from_another_empresa(): void
{
    $this->expectException(AuthorizationException::class);

    $this->installationService->install($this->device, $this->otherEmpresaVehicle, $this->installationPayload());
}
```

- [ ] **Step 2: Run the tests to verify the service is missing**

Run: `php artisan test --filter='installation_(replaces_active_relationships|rejects_vehicle_from_another_empresa)'`

Expected: failure caused by missing `GpsInstallationService`.

- [ ] **Step 3: Implement the minimal transactional service**

```php
return DB::transaction(function () use ($device, $vehicle, $attributes) {
    throw_unless($device->empresa_id === $vehicle->empresa_id, AuthorizationException::class);

    GpsInstallation::query()
        ->where('empresa_id', $device->empresa_id)
        ->where('es_activa', true)
        ->where(fn (Builder $query) => $query
            ->where('vehiculo_id', $vehicle->id)
            ->orWhere('gps_device_id', $device->id))
        ->lockForUpdate()
        ->get()
        ->each(fn (GpsInstallation $installation) => $this->removeWithinTransaction($installation));

    return GpsInstallation::create([...$attributes, 'empresa_id' => $device->empresa_id, 'vehiculo_id' => $vehicle->id, 'gps_device_id' => $device->id, 'imei' => $device->imei, 'status' => 'installed', 'es_activa' => true]);
});
```

`removeWithinTransaction()` debe fijar `status = 'removed'`, `es_activa = false` y `removed_at = now()`. `suspend()` cambia a `suspended`, conserva el historial y deja `es_activa = false`.

- [ ] **Step 4: Run the service tests and full focused suite**

Run: `php artisan test tests/Feature/GpsConfigurationTest.php`

Expected: PASS, incluyendo reemplazo, retiro, IMEI coincidente y aislamiento de empresa.

- [ ] **Step 5: Commit the lifecycle service**

```bash
git add app/Services/GpsInstallationService.php app/Models/GpsInstallation.php tests/Feature/GpsConfigurationTest.php
git commit -m "feat: manage GPS installation lifecycle"
```

## Task 3: Exponer configuración GPS segura mediante Inertia

**Files:**
- Create: `app/Http/Controllers/GpsConfigurationController.php`
- Create: `app/Http/Requests/Gps/StoreGpsDeviceRequest.php`
- Create: `app/Http/Requests/Gps/UpdateGpsDeviceRequest.php`
- Create: `app/Http/Requests/Gps/StoreGpsInstallationRequest.php`
- Create: `app/Http/Requests/Gps/UpdateGpsInstallationStatusRequest.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/GpsConfigurationTest.php`

**Interfaces:**
- Consumes: `GpsInstallationService`, `GpsDevice`, `Vehiculo`, authenticated user and Spatie permissions.
- Produces: `GET /configuracion-gps` (`gps.configuration.index`), `POST /configuracion-gps/dispositivos`, `PATCH /configuracion-gps/dispositivos/{device}`, `POST /configuracion-gps/instalaciones`, `PATCH /configuracion-gps/instalaciones/{installation}/suspend`, `PATCH /configuracion-gps/instalaciones/{installation}/remove`.

- [ ] **Step 1: Write failing feature tests for permissions, props and mutation redirects**

```php
public function test_soporte_can_open_configuration_with_only_its_company_devices_and_vehicles(): void
{
    $this->actingAs($this->makeUser('Soporte Tecnico'))
        ->get('/configuracion-gps')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Gps/Configuration')
            ->has('devices', 1)
            ->has('vehicles', 1));
}

public function test_operador_cannot_create_a_gps_device(): void
{
    $this->actingAs($this->makeUser('Operador'))
        ->post('/configuracion-gps/dispositivos', $this->devicePayload())
        ->assertForbidden();
}
```

- [ ] **Step 2: Run tests to verify routes/controllers are absent**

Run: `php artisan test --filter='(soporte_can_open_configuration|operador_cannot_create_a_gps_device)'`

Expected: failure with 404 or missing route/controller.

- [ ] **Step 3: Implement requests, controller and routes**

```php
Route::middleware(['auth', 'permission:vehiculos.ver'])->get('/configuracion-gps', [GpsConfigurationController::class, 'index'])->name('gps.configuration.index');
Route::middleware(['auth', 'permission:vehiculos.crear'])->group(function () {
    Route::post('/configuracion-gps/dispositivos', [GpsConfigurationController::class, 'storeDevice']);
    Route::post('/configuracion-gps/instalaciones', [GpsConfigurationController::class, 'storeInstallation']);
});
Route::middleware(['auth', 'permission:vehiculos.editar'])->group(function () {
    Route::patch('/configuracion-gps/dispositivos/{device}', [GpsConfigurationController::class, 'updateDevice']);
    Route::patch('/configuracion-gps/instalaciones/{installation}/suspend', [GpsConfigurationController::class, 'suspendInstallation']);
    Route::patch('/configuracion-gps/instalaciones/{installation}/remove', [GpsConfigurationController::class, 'removeInstallation']);
});
```

Every query must use `->byEmpresa($request->user()->empresa_id)`. Requests must constrain IMEI to 1–30 non-whitespace characters, `device_type` to `mobile|hardware_gps|mqtt|simulator`, device status to `active|inactive|offline`, installation status to the service action, and all foreign IDs to rows owned by the same empresa through controller/service checks.

- [ ] **Step 4: Run controller tests**

Run: `php artisan test tests/Feature/GpsConfigurationTest.php`

Expected: PASS for role authorization, cross-tenant rejection, creation, installation, suspension and removal.

- [ ] **Step 5: Commit the web interface contract**

```bash
git add app/Http/Controllers app/Http/Requests routes/web.php tests/Feature/GpsConfigurationTest.php
git commit -m "feat: add GPS configuration routes"
```

## Task 4: Construir la interfaz de configuración y navegación

**Files:**
- Create: `resources/js/Pages/Gps/Configuration.jsx`
- Modify: `resources/js/Components/Navigation/Sidebar.jsx`
- Test: `tests/Feature/GpsConfigurationTest.php`

**Interfaces:**
- Consumes: props Inertia `devices`, `vehicles`, `flash`; routes from Task 3.
- Produces: pantalla navegable `/configuracion-gps` que emite los formularios de Task 3.

- [ ] **Step 1: Add a failing Inertia response assertion for the form data**

```php
->assertInertia(fn (Assert $page) => $page
    ->component('Gps/Configuration')
    ->where('devices.0.imei', 'GPS-CONFIG-001')
    ->where('vehicles.0.placa', 'ABC-123')
    ->where('devices.0.active_installation', null));
```

- [ ] **Step 2: Run the page test and confirm it fails before the page exists**

Run: `php artisan test --filter=soporte_can_open_configuration_with_only_its_company_devices_and_vehicles`

Expected: failure reporting that `Gps/Configuration` does not exist or is not rendered.

- [ ] **Step 3: Implement the focused page and sidebar entry**

```jsx
const deviceForm = useForm({ imei: '', device_type: 'hardware_gps', status: 'inactive' });
const installationForm = useForm({ gps_device_id: '', vehiculo_id: '', sim: '', operador: '', tecnologia: '', fecha_instalacion: today, fecha_vencimiento: '' });

deviceForm.post('/configuracion-gps/dispositivos');
installationForm.post('/configuracion-gps/instalaciones');
```

Render a compact device table with IMEI, type, technical state, current plate and installation state; place the device form and installation form in separate sections. Use the established Tailwind dark-mode classes from `Monitor.jsx` and `Vehiculos/Form.jsx`. Show edit/suspend/remove actions only when `auth.user.permissions` contains the matching `vehiculos.*` permission. Add `{ href: '/configuracion-gps', label: 'Configuración GPS', icon: Settings, permission: 'vehiculos.ver' }` in the Support section of the sidebar.

- [ ] **Step 4: Build and test the page contract**

Run: `php artisan test tests/Feature/GpsConfigurationTest.php && npm run build`

Expected: all feature tests pass; Vite build passes (the existing chunk-size warning is acceptable).

- [ ] **Step 5: Commit the user interface**

```bash
git add resources/js/Pages/Gps/Configuration.jsx resources/js/Components/Navigation/Sidebar.jsx tests/Feature/GpsConfigurationTest.php
git commit -m "feat: add GPS configuration interface"
```

## Task 5: Enriquecer Monitoreo sin alterar la telemetría

**Files:**
- Modify: `app/Models/GpsDevice.php`
- Modify: `app/Http/Resources/Gps/GpsDeviceResource.php`
- Modify: `app/Http/Controllers/GpsDeviceController.php`
- Modify: `app/Http/Controllers/GpsMonitorController.php`
- Modify: `resources/js/Pages/Gps/Monitor.jsx`
- Test: `tests/Feature/GpsApiTest.php`
- Test: `tests/Feature/GpsMonitorPageTest.php`

**Interfaces:**
- Consumes: `GpsDevice::activeInstallation()` and `GpsInstallation::vehiculo()` from Task 1.
- Produces: `active_installation` in both initial Inertia props and `GET /api/gps/devices`, with `{ id, status, vehicle: { id, placa } | null } | null`.

- [ ] **Step 1: Write failing API and page assertions**

```php
$response->assertJsonPath('data.0.active_installation.vehicle.placa', 'ABC-123');

$this->actingAs($operador)
    ->get('/monitoreo')
    ->assertInertia(fn (Assert $page) => $page
        ->where('devices.0.active_installation.vehicle.placa', 'ABC-123'));
```

- [ ] **Step 2: Run those tests and verify they fail because the resource has no installation data**

Run: `php artisan test --filter='(get_gps_devices_lists_company_devices_with_active_session_and_last_point|user_with_permission_can_view_monitoreo_page_with_devices)'`

Expected: failure asserting that `active_installation` is absent.

- [ ] **Step 3: Eager-load and serialize only the current installation**

```php
public function scopeForMonitoring(Builder $query, int $empresaId): Builder
{
    return $query->byEmpresa($empresaId)
        ->with(['activeSession.latestPoint', 'activeInstallation.vehiculo'])
        ->orderBy('imei');
}
```

Add `active_installation` in `GpsDeviceResource` with `whenLoaded('activeInstallation')`. Update the monitor labels and popups to use the plate when present and the literal `Sin vehículo asignado` otherwise. Do not change polling cadence, map positions or GPS session semantics.

- [ ] **Step 4: Run targeted regressions and full verification**

Run: `php artisan test tests/Feature/GpsApiTest.php tests/Feature/GpsMonitorPageTest.php && ./vendor/bin/pint --test && npm run build`

Expected: PASS; no PHP formatting changes required; build succeeds.

- [ ] **Step 5: Commit monitoring enrichment**

```bash
git add app/Models/GpsDevice.php app/Http/Resources/Gps/GpsDeviceResource.php app/Http/Controllers/GpsDeviceController.php app/Http/Controllers/GpsMonitorController.php resources/js/Pages/Gps/Monitor.jsx tests/Feature/GpsApiTest.php tests/Feature/GpsMonitorPageTest.php
git commit -m "feat: show GPS installation in monitoring"
```

## Task 6: Auditoría, documentación y cierre

**Files:**
- Modify: `docs/ESTADO_PROYECTO.md` (al integrar el branch con la documentación vigente)
- Create: `docs/DAILY_2026-08-15.md`
- Test: suite completa

**Interfaces:**
- Consumes: commits de Tasks 1–5 y la especificación aprobada.
- Produces: estado maestro actualizado con el módulo completado, límites restantes y evidencia de pruebas.

- [ ] **Step 1: Request an independent code audit**

Review the diff from the first feature commit through HEAD. Verify tenant isolation, authorization, migration safety for imported ERP tables, concurrent installation replacement, mass assignment, Inertia props and user-visible stale data behavior.

- [ ] **Step 2: Correct every critical or high finding with a new failing regression test**

For each critical/high finding, add a PHPUnit test that fails against the audited implementation, implement the narrow correction, and rerun its focused test before continuing.

- [ ] **Step 3: Run final verification**

Run: `php artisan test && ./vendor/bin/pint --test && npm run build`

Expected: complete test suite passes, Pint passes, and the Vite build passes; record any non-blocking Vite chunk-size warning.

- [ ] **Step 4: Update documentation with actual evidence**

Record the new routes, migration behavior, roles, tested flows and remaining next dependency: endpoint to list batches/analyses per session for historical route/velocity/report generation.

- [ ] **Step 5: Commit the closure documentation**

```bash
git add docs
git commit -m "docs: record GPS configuration module"
```
