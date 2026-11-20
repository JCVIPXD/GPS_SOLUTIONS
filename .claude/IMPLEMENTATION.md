# Documento migrado

La planificación vigente se consolidó en [`docs/ESTADO_PROYECTO.md`](../docs/ESTADO_PROYECTO.md), dentro de la carpeta única de documentación del proyecto.

Este archivo se conserva como **referencia histórica** para sesiones o herramientas de Claude anteriores. No debe usarse para decidir el siguiente paso: contiene bloqueantes y checklists que ya no reflejan el código actual.

---

# Plan de Implementación - GPS SOLUTIONS (histórico)

**Proyecto**: GPS SOLUTIONS  
**Framework**: Laravel 13.8 + Inertia.js 3.1  
**Base de datos**: MySQL (XAMPP)  
**Testing**: PHPUnit 12.5.12  
**Auth**: Laravel Breeze + Spatie Permissions  

---

## Estado General: FASE 3.3 - Visualización GPS (mapa en vivo ✅ COMPLETADO, gráfico de velocidad pendiente)

**Actualización 2026-07-23**: FASE 2.3 (backend) sigue 100% completa. Se agregó FASE 3.3 parcial (mapa en vivo + dispositivos + alertas + reportes en `/monitoreo`) y un endpoint nuevo `GET /api/gps/devices` (no estaba en el plan original, fue un gap descubierto en auditoría). Ver `.claude/PROGRESS.md` y `docs/DAILY_2026-07-23.md` para detalle completo.

### ✅ FASE 0: Technical Replanning (COMPLETADO)
- Instalación inicial de Laravel 13 + Inertia
- Configuración de Spatie Permissions
- Setup de estructura base

---

## 📋 FASE 1: Authentication & Roles/Permissions

### 1.1 Auth Flow & User Model
- [x] User model con relación a Empresa
- [x] Migraciones base de usuarios
- [x] Integración de HasRoles (Spatie)
- [ ] **BLOQUEANTE**: Actualizar PHP a 8.4.1+ (requerido por composer)
- [ ] Crear seeders de roles/permisos iniciales
- [ ] Tests para login flow

### 1.2 Empresa Model & Structure
- [x] Modelo Empresa (creado, no migrado)
- [x] Migración create_empresas_table (ejecutada en FASE 1.0)
- [x] Policy para autorización de Empresa (FASE 1.1 - view, update, delete, create, viewAny, restore, forceDelete)
- [ ] Controller EmpresaController (CRUD) — pendiente para FASE 2.4

### 1.3 Permissions & Policies
- [x] Config de Spatie Permissions
- [ ] Definir roles: admin, manager, operator
- [ ] Definir permisos por rol
- [ ] Gates y Policies para acciones sensibles
- [ ] Tests de autorización

---

## 📋 FASE 2: GPS Tracking Core (PRIORIDAD ALTA)

**Documentación**: Ver ARCHITECTURE_GPS_DETAILED.md para especificación completa

### 2.1 Database Schema & Models ✅ COMPLETA
- [x] Crear migración: create_gps_devices_table
  - Fields: imei, device_type, status, battery_level, last_ping_at
  - Índices: (empresa_id, status), unique(empresa_id, imei)
- [x] Crear migración: create_gps_sessions_table  
  - Fields: vehicle_id, device_id, started_at, ended_at, status, metadata
  - Índices: (vehicle_id, started_at DESC), (empresa_id, status)
- [x] Crear migración: create_gps_points_table ⭐ CRÍTICA
  - Fields: session_id, device_id, latitude, longitude, speed, accuracy, heading, timestamp, geohash
  - Índices: (session_id, timestamp DESC), (device_id, timestamp), (empresa_id, created_at DESC), (geohash)
  - BIGINT PK para escala 100M+ registros
- [x] Crear migración: create_gps_batches_table
  - Fields: uuid, session_id, total_points, processed_points, status, results_summary
  - Índices: (status, empresa_id, created_at DESC), (session_id, created_at DESC)
- [x] Crear migración: create_gps_analyses_table
  - Fields: uuid, batch_id, session_id, distance_km, duration_seconds, avg_speed_kmh, max_speed_kmh, anomalies (JSON)
  - Índices: (vehicle_id, created_at DESC), (batch_id), (empresa_id, created_at DESC)
- [x] Crear migración: create_gps_alerts_table
  - Fields: uuid, vehicle_id, gps_point_id, alert_type, severity, is_acknowledged, acknowledged_at
  - Índices: (vehicle_id, severity, created_at DESC), (alert_type, created_at DESC), (empresa_id, is_acknowledged, created_at DESC)
- [x] Crear migración: create_geofences_table
  - Fields: uuid, empresa_id, name, polygon (JSON), geofence_type, radius_meters, status
  - Índices: (empresa_id, status)

- [x] Crear Models:
  - GpsDevice.php (relación con Empresa, hasMany Sessions/Points)
  - GpsSession.php (relación con Empresa, Device, hasMany Points/Batches)
  - GpsPoint.php (relación con Empresa, Session, Device; Haversine, isWithinGeofence; inmutable)
  - GpsBatch.php (relación con Empresa, Session, hasOne Analysis)
  - GpsAnalysis.php (relación con Empresa, Batch, Session, hasMany Alerts)
  - GpsAlert.php (relación con Empresa, GpsPoint, GpsAnalysis)
  - Geofence.php (relación con Empresa, isCircle, isPolygon, center)

- [x] Multi-tenancy & Integrity:
  - Trait HasCompanyScope (filtra datos de empresas soft-deleted)
  - FK restrictOnDelete en empresa_id (protege integridad, bloquea borrado de empresa con datos)
  - GpsPoint immutable (booted, validatePolygon)

### 2.2 Services (Lógica de Negocio) ✅ COMPLETA
- [x] GpsDataService.php
  - `ingestPoint(array)`: punto de entrada con transacción + validación + deduplicación + enriquecimiento
  - `isDuplicate()`: deduplicación ±0.001° con geohash, aislada por empresa_id + device_id
  - `enrichPoint()`: validación accuracy, geohash, timestamp clamp
  - `shouldDispatchJob()`: heurística para queue vs inmediato
  
- [x] GpsAnalysisService.php ⭐ CRÍTICA
  - `analyzeBatch(batch)`: orquestador principal con transacción
  - `calculateDistance(points)`: Haversine formula (±0.1% error)
  - `calculateSpeeds(points)`: avg, max, min con filtro > 300 km/h
  - `detectStops(points)`: clustering <50m, ≥60s
  - `detectAnomalies(points)`: speeding, harsh braking, hard turn
  - `directDistance()`: línea recta inicio-fin para validar rutas
  
- [x] GpsAlertService.php
  - `createAlert()`: con validación strict de severity/type (listas blancas)
  - `checkAnomalies()`: bulk-create de alertas desde GpsAnalysis
  
- [x] GeofenceService.php
  - `checkViolations(point)`: punto dentro/fuera de geofence (círculo + polígono)
  - `checkAllViolations()`: lista de geofences violados
  - `pointInPolygon()`: ray-casting algorithm con validación ≥3 vértices
  
- [x] GpsSimulatorService.php
  - `generateRoute()`: highway/urban/zigzag patterns, Box-Muller ruido GPS
  - `generatePoint()`: puntos individuales con noise realista
  
- [x] GpsExportService.php
  - `toCSV()`: fully working con fputcsv nativo
  - `toPDF()`: guarded con class_exists, requiere barryvdh/laravel-dompdf
  - `toExcel()`: guarded con class_exists, requiere phpoffice/phpspreadsheet
  
- [x] Auditoría & Fixes:
  - Hallazgo CRÍTICO (C1): Índice geohash restaurado con migración 011200
  - Hallazgo ALTO (A1): Filtro empresa_id en isDuplicate() para aislamiento multi-tenant
  - Hallazgo MEDIO (M3): Parámetro $speeds no usado eliminado
  - Hallazgo MEDIO (M4): Tests de aislamiento multi-tenant añadidos

### 2.3 Jobs (Procesamiento Asincrónico) ✅ COMPLETA
- [x] ProcessGpsPoints job
  - Ejecuta cada 5 min vía scheduler (routes/console.php)
  - Agrupa puntos sin procesar en GpsBatch (chunks de 1000)
  - Dispara AnalyzeGpsRoute job
  - Transaccional, handles race condition con withoutOverlapping()
  
- [x] AnalyzeGpsRoute job
  - Ejecuta cuando hay batch listo
  - Llama a GpsAnalysisService (usa analyzeBatchWithPoints)
  - Crea alertas si hay anomalías (via GpsAlertService)
  - Broadcast GpsBatchAnalyzed event
  - $tries=3, $timeout=300s
  
- [x] CleanupOldGpsData job
  - Ejecuta diariamente a las 02:00
  - Archiva puntos > gps.retention_days (default 30 días) con archived_at
  - Limpia batches fallidos > gps.failed_batch_retention_days
  - Chunked (1000) para evitar memory explosion
  
- [x] GenerateGpsReport job
  - A demanda: usuario solicita reporte
  - Genera PDF/CSV/Excel vía GpsExportService
  - Persiste en GpsReport model (con status, file_path, error_message)
  - $tries=3, $timeout=600s

- [x] Scheduler configurado (routes/console.php):
  - ProcessGpsPoints: everyFiveMinutes() con withoutOverlapping()
  - CleanupOldGpsData: daily() a las 02:00 AM

- [x] config/gps.php creado:
  - retention_days, batch_size_points, speeding_threshold_kmh, archive_to_s3, etc.

### 2.4 Controllers & API Endpoints ✅ COMPLETA
- [x] GpsTrackController.php
  - POST /api/gps/track → store() → ingestPoint()
  - Validación: StoreGpsPointRequest
  - Response: GpsPointResource (o null si duplicado)
  - Multi-tenancy: valida device.empresa_id = auth user empresa_id
  
- [x] GpsSessionController.php
  - POST /api/gps/sessions → store() → createSession()
  - PATCH /api/gps/sessions/{id} → update() → updateStatus()
  - DELETE /api/gps/sessions/{id} → destroy() → endSession()
  - Form Requests: CreateGpsSessionRequest, UpdateGpsSessionRequest
  
- [x] GpsAnalysisController.php
  - GET /api/gps/batches/{id}/analysis → getAnalysis() → retorna GpsAnalysisResource + alertas
  - GET /api/gps/sessions/{id}/current → getCurrentPosition() → último GpsPoint
  - Autorización: AuthorizesGpsCompanyScope trait
  
- [x] GpsAlertController.php
  - GET /api/gps/alerts → index() → listAlerts con filtros (vehicle_id, severity, is_acknowledged)
  - PATCH /api/gps/alerts/{id}/acknowledge → acknowledge() → marcar como acknowledged
  - Paginación: 15 por página
  - Resources: GpsAlertResource, GpsAlertCollection
  
- [x] GpsReportController.php
  - POST /api/gps/reports → store() → GenerateGpsReport::dispatch() (async)
  - GET /api/gps/reports → index() → listReports con paginación
  - GET /api/gps/reports/{id}/download → download() → descarga PDF/CSV/Excel
  - Model: GpsReport con status, file_path, error_message
  - Form Request: GenerateGpsReportRequest

- [x] routes/api.php creado:
  - Prefix /api/gps
  - Middleware: ['web', 'auth'] (session-based, compatible con Inertia SPA)
  - 4+ endpoints principales
  - Notas: Sin sanctum aún (no en composer.json), migración documentada para futuro

- [x] Shared Infrastructure:
  - Trait AuthorizesGpsCompanyScope (multi-tenancy en todos controllers)
  - Form Requests: 5 (StoreGpsPoint, CreateSession, UpdateSession, AcknowledgeAlert, GenerateReport)
  - Resources: 7 (GpsPoint, GpsSession, GpsAnalysis, GpsAlert + Collections, GpsReport + Collections)

- [x] Tests (GpsApiTest.php):
  - 17 tests nuevos (happy path + validación + tenant isolation)
  - Cobertura completa de endpoints

### 2.5 Form Requests (Validación)
- [ ] StoreGpsPointRequest
  - device_id: required|string
  - latitude: required|numeric|-90 to 90
  - longitude: required|numeric|-180 to 180
  - accuracy: required|numeric|< 500m
  - speed: nullable|numeric|< 300 km/h (rechaza aceleración imposible)
  - heading: nullable|numeric|0-360
  - timestamp: nullable|date|<= now
  - source: required|in:simulator,web_geolocation,hardware_gps,mqtt

---

## 📋 FASE 3: Análisis GPS (GpsAnalysis)

### 3.1 GpsAnalysis Model & Calculation
- [x] Modelo GpsAnalysis (creado)
- [ ] Migración
- [ ] Campos: distancia_total, duracion, velocidad_promedio, velocidad_maxima, detenciones, altitud_min/max
- [ ] Relaciones a GpsBatch, Empresa

### 3.2 Service Layer: GpsAnalysisService
- [ ] Calcular distancia total (Haversine formula)
- [ ] Calcular velocidad promedio/máxima
- [ ] Detectar detenciones (lat/lon sin cambio por N segundos)
- [ ] Extraer puntos de interés (salidas/entradas de área)
- [ ] Cache de resultados

### 3.3 Visualización & Reportes
- [x] Dashboard con mapa (Leaflet) — `/monitoreo`, `resources/js/Pages/Gps/Monitor.jsx` (2026-07-23), auto-refresco 15s, marcador por dispositivo con posición conocida
- [x] Panel de dispositivos con estado/batería/última posición (reemplaza la "tabla de puntos GPS paginada" original por un listado de dispositivos, más útil para monitoreo en vivo)
- [ ] Gráfico de velocidad vs tiempo — **bloqueado**: no existe endpoint que liste `GpsBatch`/`GpsAnalysis` por sesión (chart.js ya instalado, falta el dato)
- [~] Reporte exportable — listado + descarga funcionando (`GET /api/gps/reports`, descarga por id); **generación de reporte nuevo desde la UI sigue pendiente** (requiere poder elegir un `analysis_id`, mismo bloqueo que el punto anterior)

---

## 📋 FASE 4: Frontend & UI

### 4.1 Navigation & Layouts
- [x] Navbar.jsx actualizado
- [x] Sidebar.jsx con estructura
- [x] Layout responsivo — `resources/js/Layouts/AppLayout.jsx` ya lo resolvía antes de esta sesión, confirmado 2026-07-23 (sidebar colapsable en mobile, `lg:` breakpoints)
- [x] Dark mode — ya implementado en `AppLayout.jsx` (toggle + persistencia en `localStorage` + `prefers-color-scheme`), confirmado 2026-07-23, no fue necesario tocarlo

### 4.2 Páginas principales
- [ ] Dashboard (analytics GPS) — el Dashboard actual (`Pages/Dashboard/Index.jsx`) sigue sobre datos mock genéricos del negocio, no GPS
- [ ] Gestión de empresas
- [ ] Gestión de usuarios
- [ ] Upload de archivos GPS
- [x] Visualización de análisis (parcial) — mapa en vivo + alertas + reportes en `/monitoreo` (2026-07-23); gráfico de velocidad/tiempo sigue pendiente (ver FASE 3.3)

### 4.3 Components reutilizables
- [ ] Form inputs
- [ ] Modals de confirmación
- [ ] Data tables
- [ ] Alerts/toasts

---

## 📋 FASE 5: Auditoría & Logging

### 5.1 Audit Logs
- [x] Modelo AuditLog (creado)
- [ ] Migración
- [ ] Observer para auditar cambios
- [ ] Listado de auditoría en UI

### 5.2 Logging
- [ ] Configurar logging de errores
- [ ] Almacenamiento de logs
- [ ] Vistas de logs para admins

---

## 📋 FASE 6: Testing & Deployment

### 6.1 Tests
- [ ] Feature tests para Auth
- [ ] Feature tests para GpsBatch CRUD
- [ ] Unit tests de Services
- [ ] Coverage mínimo 80%

### 6.2 Deployment
- [ ] Configurar .env para prod
- [ ] Setup base de datos prod
- [ ] Deploy script

---

## 🔴 Bloqueantes Críticos

| Bloqueante | Impacto | Solución |
|-----------|--------|---------|
| PHP 8.2.12 vs 8.4.1 requerido | Artisan no funciona | Actualizar PHP en XAMPP |
| Migraciones sin ejecutar | BD desincronizada | Ejecutar `php artisan migrate` |

---

## 📊 Próximos Pasos Inmediatos

1. **Resuelto**: Resolver versión de PHP
2. Ejecutar migraciones pendientes
3. Crear seeders de roles/permisos
4. Implementar Auth tests
5. Crear GpsBatchController completo
