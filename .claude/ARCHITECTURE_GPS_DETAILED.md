# Arquitectura Detallada - Módulo de Seguimiento GPS
**GPS SOLUTIONS** | Laravel 13 + Inertia + React  
**Versión**: 1.0  
**Fecha**: 2026-07-16  
**Estado**: Aprobado para implementación

---

## 📋 TABLA DE CONTENIDOS

1. [Introducción y Objetivos](#introducción)
2. [Diagrama de Flujo de Datos](#diagrama)
3. [Diseño de Base de Datos](#base-datos)
4. [Servicios y Jobs](#servicios-jobs)
5. [APIs REST](#apis)
6. [Frontend: Componentes React](#frontend)
7. [WebSockets en Tiempo Real](#websockets)
8. [Estrategia de Testing](#testing)
9. [Seguridad y Autorización](#seguridad)
10. [Performance y Optimizaciones](#performance)
11. [Deployment](#deployment)

---

## 🎯 Introducción y Objetivos {#introducción}

### Propósito del Módulo

El módulo de Seguimiento GPS de **GPS SOLUTIONS** debe:

1. **Capturar** ubicaciones en tiempo real desde múltiples fuentes (simulado, celular, hardware)
2. **Almacenar** millones de puntos GPS con acceso rápido (<100ms queries)
3. **Analizar** rutas automáticamente (distancia, velocidad, paradas, anomalías)
4. **Visualizar** en tiempo real con mapas interactivos (WebSocket)
5. **Alertar** sobre eventos anómalos (exceso de velocidad, detenciones largas, geofences)
6. **Reportar** con análisis históricos (PDF, CSV, gráficas)
7. **Escalar** a 10,000+ vehículos simultáneos con <50ms latencia

### Stack Tecnológico Confirmado

```yaml
Backend:
  - Laravel 13.8 (framework web)
  - PHP 8.3+ (lenguaje)
  - PostgreSQL o MySQL (base de datos)
  - Redis (caché + queue)
  - Laravel Reverb (WebSockets nativos)

Frontend:
  - React (UI)
  - Inertia.js (integración Laravel-React)
  - Leaflet.js + React-Leaflet (mapas)
  - Chart.js (gráficas)
  - TailwindCSS (estilos)

Testing:
  - PHPUnit / Pest (tests backend)
  - Cypress (tests E2E)
  - FakerPHP (fixtures GPS)

Deployment:
  - Docker (containerización)
  - GitHub Actions (CI/CD)
  - AWS S3 o Google Cloud Storage (archivado)
```

---

## 📊 Diagrama de Flujo de Datos {#diagrama}

### Arquitectura de Capas

```
┌──────────────────────────────────────────────────────────────────┐
│ TIER 1: INGESTA (Multiple Sources)                               │
├──────────────────────────────────────────────────────────────────┤
│                                                                  │
│  GPS Simulado      GPS Celular         GPS Hardware             │
│  (Testing)         (Web Geolocation)   (NMEA/HTTP/MQTT)         │
│      │                   │                    │                 │
│      └───────────────────┼────────────────────┘                 │
│                          │                                       │
│                   API REST Endpoint                             │
│                 POST /api/gps/track                             │
│                          │                                       │
├──────────────────────────┼──────────────────────────────────────┤
│ TIER 2: VALIDACIÓN Y DEDUPLICACIÓN                              │
│                          │                                       │
│        ┌─────────────────▼──────────────────┐                   │
│        │ GpsDataService                     │                   │
│        │ ├─ Validación (FormRequest)        │                   │
│        │ ├─ Deduplicación (±0.001°, 10s)   │                   │
│        │ ├─ Enriquecimiento (vehicle, etc) │                   │
│        │ └─ Persistencia                    │                   │
│        └────────┬─────────────────────────┘                   │
│                 │                                               │
├─────────────────┼──────────────────────────────────────────────┤
│ TIER 3: ALMACENAMIENTO INMEDIATO                                │
│                 │                                               │
│        ┌────────▼──────────┐                                    │
│        │ gps_points (BD)   │                                    │
│        │ (MySQL/PG)        │                                    │
│        │ - Índices         │                                    │
│        │ - Particiones     │                                    │
│        └────────┬──────────┘                                    │
│                 │                                               │
│        ┌────────▼──────────┐    ┌──────────────────┐            │
│        │ Redis Cache       │    │ WebSocket Event  │            │
│        │ (últimos 5 min)   │    │ (Reverb)         │            │
│        └───────────────────┘    └────────┬─────────┘            │
│                                          │                      │
├──────────────────────────────────────────┼──────────────────────┤
│ TIER 4: PROCESAMIENTO ASINCRÓNICO (Jobs en Queue)               │
│                                          │                      │
│     ┌────────────────────────────────────┴──────────┐            │
│     │                                               │            │
│  ┌──▼──────────────────┐         ┌────────────────▼──┐          │
│  │ ProcessGpsPoints    │         │ AnalyzeGpsRoute   │          │
│  │ Job (cada 5 min)    │         │ Job (cada 1h)     │          │
│  │                     │         │                   │          │
│  │ ├─ Agrupa por lote │         │ ├─ Distancia      │          │
│  │ ├─ Detecta stops    │         │ ├─ Velocidad      │          │
│  │ ├─ Valida sequence  │         │ ├─ Paradas        │          │
│  │ └─ Crea batch       │         │ └─ Anomalías      │          │
│  └──────────────────────┘         └────────┬──────────┘          │
│                                           │                     │
│                          ┌────────────────▼──────────┐           │
│                          │ gps_analyses (BD)        │           │
│                          │ Resultados procesados    │           │
│                          └──────────────────────────┘           │
│                                                                  │
├──────────────────────────────────────────────────────────────────┤
│ TIER 5: VISUALIZACIÓN Y REPORTES                                 │
│                                                                  │
│  ┌──────────────────┐    ┌─────────────────┐                    │
│  │ RealTimeMap      │    │ ReportsPage     │                    │
│  │ (Leaflet Mapa)   │    │ (PDF/CSV/Charts)│                    │
│  │ + WebSocket      │    │ + Históricos    │                    │
│  └──────────────────┘    └─────────────────┘                    │
│                                                                  │
└──────────────────────────────────────────────────────────────────┘
```

### Flujo de un Punto GPS

```
┌─ GPS Raw Data ─────────────────────────────────┐
│ {lat: -12.04, lon: -77.04, speed: 45, ...}     │
└────────────┬────────────────────────────────────┘
             │
             ▼
    ┌─ API Validation ─┐
    │ Esquema + Rango  │
    └────────┬─────────┘
             │ OK?
         ┌───┴───┐
         │       │ (NO)
        SI      ❌ Reject
         │
         ▼
    ┌─ Deduplication ─────────────┐
    │ ¿Existe punto identical     │
    │ (±0.001°, últimos 10s)?     │
    └────────┬────────────────────┘
             │
         ┌───┴────┐
        SI        │ (NO)
         │        │
        ❌        ▼
      Skip    ┌─ Enrichment ─────┐
         │    │ Add vehicle_id,  │
         │    │ Add session_id,  │
         │    │ Add timestamp    │
         │    └────────┬─────────┘
         │             │
         │             ▼
         │    ┌─ Store in DB ──┐
         │    │ gps_points row │
         │    └────────┬───────┘
         │             │
         │             ▼
         │    ┌─ Broadcast Event ─────┐
         │    │ GpsPointReceived       │
         │    │ (via Reverb WebSocket) │
         │    └────────┬───────────────┘
         │             │
         │             ▼
         │    ┌─ Check Thresholds ─────┐
         │    │ ¿Disparar jobs?         │
         │    │ - ProcessGpsPoints?     │
         │    │ - DetectAnomalies?      │
         │    │ - CheckGeofence?        │
         │    └────────┬────────────────┘
         │             │
         └─────────────┘
```

---

## 🗄️ Diseño de Base de Datos {#base-datos}

### Tabla 1: `gps_devices` (Dispositivos GPS)

```sql
CREATE TABLE gps_devices (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    
    -- Identificación del dispositivo
    imei VARCHAR(20) UNIQUE NOT NULL,          -- International Mobile Equipment Identity
    device_id VARCHAR(50) UNIQUE NOT NULL,     -- UUID o custom ID
    device_type ENUM('simulator', 'web_geolocation', 'hardware_gps', 'mqtt'),
    device_model VARCHAR(100),                 -- Ej: "uBlox NEO-6M", "SIM808"
    
    -- Estado y asignación
    status ENUM('online', 'offline', 'inactive') DEFAULT 'offline',
    current_vehicle_id BIGINT UNSIGNED,        -- Vehículo actual asignado
    
    -- Métricas operativas
    last_ping_at TIMESTAMP NULL,               -- Última vez que se conectó
    battery_level FLOAT NULL,                  -- Porcentaje 0-100
    signal_strength INT NULL,                  -- dBm (RSSI)
    
    -- Operador de telefonía (si aplica)
    sim_card_number VARCHAR(20) NULL,
    operator VARCHAR(50) NULL,
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,                 -- Soft delete
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    FOREIGN KEY (current_vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    
    -- Índices
    KEY idx_empresa_status (empresa_id, status),
    KEY idx_imei (imei),
    KEY idx_last_ping (last_ping_at DESC)
);
```

### Tabla 2: `gps_sessions` (Sesiones de Rastreo)

```sql
CREATE TABLE gps_sessions (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    gps_device_id BIGINT UNSIGNED NOT NULL,
    
    -- Timeline
    started_at TIMESTAMP NOT NULL,
    ended_at TIMESTAMP NULL,                   -- NULL si sesión activa
    
    -- Estado
    status ENUM('active', 'paused', 'completed', 'error') DEFAULT 'active',
    
    -- Metadatos
    total_distance_km FLOAT NULL,              -- Se calcula en AnalyzeGpsRoute
    total_points INT DEFAULT 0,                -- Contador de puntos recibidos
    metadata JSON,                             -- {max_speed, stops, duration_minutes}
    error_message TEXT NULL,                   -- Si status='error'
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (gps_device_id) REFERENCES gps_devices(id) ON DELETE CASCADE,
    
    -- Índices
    KEY idx_vehicle_date (vehicle_id, started_at DESC),
    KEY idx_status (status),
    KEY idx_empresa_active (empresa_id, status)
);
```

### Tabla 3: `gps_points` (Puntos GPS - LA MÁS IMPORTANTE)

```sql
CREATE TABLE gps_points (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    gps_session_id BIGINT UNSIGNED NOT NULL,
    gps_device_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    
    -- Coordenadas (DECIMAL 10,8 = precisión de ~1.1 mm)
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    
    -- Datos GPS
    speed FLOAT NULL,                          -- km/h (nullable si no disponible)
    accuracy FLOAT NOT NULL,                   -- metros (típico ±5-15m)
    heading FLOAT NULL,                        -- 0-360 grados (dirección)
    altitude FLOAT NULL,                       -- metros sobre nivel del mar
    
    -- Temporal
    timestamp DATETIME(6) NOT NULL,            -- Microsegundos para precisión
    
    -- Metadata
    source ENUM('simulator', 'web_geolocation', 'hardware_gps', 'mqtt') NOT NULL,
    is_duplicate BOOLEAN DEFAULT FALSE,        -- Marca duplicados
    raw_data JSON NULL,                        -- Datos crudos del dispositivo
    
    -- Análisis
    geohash VARCHAR(12),                       -- Para búsquedas espaciales rápidas
    batch_id BIGINT UNSIGNED NULL,             -- FK a gps_batches (procesado o no)
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (gps_session_id) REFERENCES gps_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (gps_device_id) REFERENCES gps_devices(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (batch_id) REFERENCES gps_batches(id) ON DELETE SET NULL,
    
    -- ÍNDICES CRÍTICOS (rendimiento para millones de registros)
    UNIQUE KEY unique_device_timestamp (gps_device_id, timestamp),  -- Deduplicación
    KEY idx_session_timestamp (gps_session_id, timestamp DESC),    -- Query ruta
    KEY idx_vehicle_date (vehicle_id, DATE(timestamp)),           -- Por vehículo/día
    KEY idx_created_at (created_at),                              -- Limpieza histórica
    KEY idx_geohash (geohash),                                    -- Búsqueda espacial
    KEY idx_batch_id (batch_id)                                   -- Análisis

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (YEAR(created_at)) (
    PARTITION p2024 VALUES LESS THAN (2025),
    PARTITION p2025 VALUES LESS THAN (2026),
    PARTITION p2026 VALUES LESS THAN (2027),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

**Nota sobre Partitionamiento**: Divide la tabla por año para mantener índices rápidos cuando crece a 100M+ registros.

### Tabla 4: `gps_batches` (Lotes de Procesamiento)

```sql
CREATE TABLE gps_batches (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    
    -- Identificación
    batch_uuid VARCHAR(36) UNIQUE NOT NULL,
    name VARCHAR(255),
    description TEXT,
    
    -- Puntos
    total_points INT DEFAULT 0,                -- Total de puntos del lote
    processed_points INT DEFAULT 0,            -- Ya procesados
    
    -- Timeline
    started_at TIMESTAMP NOT NULL,
    completed_at TIMESTAMP NULL,
    
    -- Estado
    status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    
    -- Análisis
    results_summary JSON NULL,                 -- Resumen rápido {distance, duration, stops}
    
    -- Auditoria
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    
    -- Índices
    KEY idx_status (status, created_at DESC),
    KEY idx_empresa_date (empresa_id, created_at DESC)
);
```

### Tabla 5: `gps_analyses` (Resultados del Análisis)

```sql
CREATE TABLE gps_analyses (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    gps_batch_id BIGINT UNSIGNED NOT NULL UNIQUE,  -- 1:1 con batch
    gps_session_id BIGINT UNSIGNED NOT NULL,
    
    -- Distancia
    distance_km DECIMAL(10, 2) NOT NULL,
    distance_straight_km DECIMAL(10, 2),       -- Línea recta inicio-fin
    
    -- Tiempo
    duration_minutes INT NOT NULL,
    
    -- Velocidad (en km/h)
    avg_speed DECIMAL(6, 2),
    max_speed DECIMAL(6, 2),
    min_speed DECIMAL(6, 2),
    
    -- Detenciones
    stops_count INT DEFAULT 0,
    stops_duration_minutes INT DEFAULT 0,      -- Tiempo total detenido
    idle_percentage FLOAT,                     -- Porcentaje del tiempo detenido
    
    -- Eficiencia
    route_efficiency FLOAT,                    -- 0-100 (distancia_recta / distancia_real)
    
    -- Anomalías
    anomalies JSON,                            -- {harsh_braking: [...], speeding: [...]}
    geofence_violations JSON,                  -- Zonas donde entró/salió
    
    -- Consumo (opcional)
    fuel_consumption_estimate FLOAT NULL,      -- Litros estimados
    
    -- Resumen para IA
    summary_text TEXT,                         -- Para análisis con Claude/GPT
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (gps_batch_id) REFERENCES gps_batches(id) ON DELETE CASCADE,
    FOREIGN KEY (gps_session_id) REFERENCES gps_sessions(id) ON DELETE CASCADE,
    
    -- Índices
    KEY idx_vehicle_date (vehicle_id, created_at DESC),
    KEY idx_batch (gps_batch_id)
);
```

### Tabla 6: `gps_alerts` (Alertas y Anomalías)

```sql
CREATE TABLE gps_alerts (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    gps_point_id BIGINT UNSIGNED NOT NULL,
    
    -- Tipo y severidad
    type ENUM('speeding', 'harsh_braking', 'idle_too_long', 'geofence_violation', 'device_offline', 'signal_loss') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    
    -- Ubicación
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    
    -- Descripción
    description TEXT NOT NULL,                 -- Ej: "Exceso de velocidad: 135 km/h en zona 100"
    details JSON,                              -- Datos adicionales {speed: 135, limit: 100, ...}
    
    -- Reconocimiento
    is_acknowledged BOOLEAN DEFAULT FALSE,
    acknowledged_by BIGINT UNSIGNED NULL,     -- FK users
    acknowledged_at TIMESTAMP NULL,
    acknowledgment_notes TEXT,
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (gps_point_id) REFERENCES gps_points(id) ON DELETE CASCADE,
    FOREIGN KEY (acknowledged_by) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Índices
    KEY idx_vehicle_severity (vehicle_id, severity, created_at DESC),
    KEY idx_acknowledged (is_acknowledged),
    KEY idx_type (type)
);
```

### Tabla 7: `geofences` (Perímetros Permitidos)

```sql
CREATE TABLE geofences (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    
    -- Identificación
    name VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- Geometría
    polygon JSON NOT NULL,                     -- Array de [lat, lon] (closed polygon)
    radius_meters FLOAT NULL,                  -- Si es circular en lugar de polígono
    center_latitude DECIMAL(10, 8),            -- Si es circular
    center_longitude DECIMAL(11, 8),           -- Si es circular
    
    -- Configuración
    action ENUM('alert', 'block', 'track') DEFAULT 'track',  -- Qué hacer al cruzar
    status ENUM('active', 'inactive') DEFAULT 'active',
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    
    -- Índices
    KEY idx_empresa_status (empresa_id, status)
);
```

---

## 🔧 Servicios y Jobs {#servicios-jobs}

### Service Layer (Lógica de Negocio)

#### 1. GpsDataService (Orquestador Principal)

```php
namespace App\Services;

class GpsDataService
{
    public function __construct(
        private GpsIngestionService $ingestionService,
        private GpsAlertService $alertService,
        private GeofenceService $geofenceService,
    ) {}

    /**
     * Punto de entrada para ingesta de GPS desde cualquier fuente
     */
    public function ingestPoint(array $data): GpsPoint
    {
        // 1. Validación
        $validated = GpsPointData::fromArray($data)->validate();
        
        // 2. Deduplicación
        if ($this->isDuplicate($validated)) {
            return GpsPoint::latest()->first();
        }
        
        // 3. Enriquecimiento (busca vehículo, sesión activa, etc)
        $enriched = $this->enrichPoint($validated);
        
        // 4. Persistencia
        $point = GpsPoint::create($enriched);
        
        // 5. Broadcast en tiempo real
        event(new GpsPointReceived($point));
        
        // 6. Verificar geofences
        $geofenceViolations = $this->geofenceService->checkViolations($point);
        if (!$geofenceViolations->isEmpty()) {
            foreach ($geofenceViolations as $violation) {
                event(new GeofenceViolation($point, $violation));
            }
        }
        
        // 7. Disparo condicional de jobs
        if ($this->shouldDispatchProcessingJob($point)) {
            ProcessGpsPoints::dispatch($point->gps_session_id);
        }
        
        return $point;
    }
    
    private function enrichPoint(GpsPointData $data): array
    {
        $session = $this->getOrCreateSession($data->device_id);
        
        return [
            'gps_session_id' => $session->id,
            'gps_device_id' => $data->device_id,
            'vehicle_id' => $session->vehicle_id,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
            'speed' => $data->speed,
            'accuracy' => $data->accuracy,
            'heading' => $data->heading,
            'timestamp' => $data->timestamp ?? now(),
            'source' => $data->source ?? 'api',
            'geohash' => $this->calculateGeohash($data->latitude, $data->longitude),
        ];
    }
    
    private function isDuplicate(array $point): bool
    {
        return GpsPoint::where('gps_device_id', $point['gps_device_id'])
            ->whereBetween('latitude', [$point['latitude'] - 0.001, $point['latitude'] + 0.001])
            ->whereBetween('longitude', [$point['longitude'] - 0.001, $point['longitude'] + 0.001])
            ->where('timestamp', '>=', now()->subSeconds(10))
            ->exists();
    }
}
```

#### 2. GpsAnalysisService (Cálculos)

```php
class GpsAnalysisService
{
    /**
     * Analiza un lote completo de puntos GPS
     */
    public function analyzeBatch(GpsBatch $batch): GpsAnalysis
    {
        $points = $batch->gpsPoints()
            ->orderBy('timestamp')
            ->get();
        
        if ($points->isEmpty()) {
            throw new \Exception('Batch tiene 0 puntos');
        }
        
        // Cálculos
        $distance = $this->calculateDistance($points);
        $duration = $this->calculateDuration($points);
        $speeds = $this->calculateSpeeds($points);
        $stops = $this->detectStops($points);
        $anomalies = $this->detectAnomalies($points);
        $directDistance = $this->directDistance($points->first(), $points->last());
        $efficiency = ($directDistance / $distance) * 100;
        
        // Persistencia
        return GpsAnalysis::create([
            'empresa_id' => $batch->empresa_id,
            'vehicle_id' => $points->first()->vehicle_id,
            'gps_batch_id' => $batch->id,
            'gps_session_id' => $points->first()->gps_session_id,
            'distance_km' => round($distance, 2),
            'duration_minutes' => (int)($duration / 60),
            'avg_speed' => round($speeds['avg'], 2),
            'max_speed' => round($speeds['max'], 2),
            'min_speed' => round($speeds['min'], 2),
            'stops_count' => count($stops),
            'stops_duration_minutes' => (int)(array_sum(array_column($stops, 'duration')) / 60),
            'idle_percentage' => (array_sum(array_column($stops, 'duration')) / $duration) * 100,
            'route_efficiency' => round($efficiency, 2),
            'anomalies' => json_encode($anomalies),
        ]);
    }
    
    /**
     * Haversine: distancia en esfera entre dos puntos
     * Precisión: ±0.1% en distancias reales
     */
    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371; // Radio terrestre en km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $R * $c;
    }
    
    /**
     * Detecta detenciones (puntos sin movimiento significativo)
     */
    private function detectStops(Collection $points): array
    {
        $stops = [];
        $stoppedSince = null;
        $stoppedLocation = null;
        
        foreach ($points as $point) {
            // Velocidad < 2 km/h = detenido
            if (($point->speed ?? 0) < 2) {
                if (!$stoppedSince) {
                    $stoppedSince = $point->timestamp;
                    $stoppedLocation = [$point->latitude, $point->longitude];
                }
            } else {
                // Movimiento detectado
                if ($stoppedSince && $stoppedSince->diffInSeconds($point->timestamp) >= 60) {
                    $stops[] = [
                        'started_at' => $stoppedSince,
                        'ended_at' => $point->timestamp,
                        'duration' => $stoppedSince->diffInSeconds($point->timestamp),
                        'location' => $stoppedLocation,
                    ];
                }
                $stoppedSince = null;
            }
        }
        
        return $stops;
    }
    
    /**
     * Detecta anomalías: frenazos bruscos, exceso de velocidad, etc
     */
    private function detectAnomalies(Collection $points): array
    {
        $anomalies = [
            'harsh_braking' => [],
            'speeding' => [],
            'unrealistic_acceleration' => [],
        ];
        
        $previous = null;
        foreach ($points as $point) {
            if ($previous) {
                $speedChange = abs(($point->speed ?? 0) - ($previous->speed ?? 0));
                $timeDiff = $previous->timestamp->diffInSeconds($point->timestamp);
                
                // Frenazo brusco: cambio > 20 km/h en <= 5 segundos
                if ($timeDiff <= 5 && $speedChange > 20) {
                    $anomalies['harsh_braking'][] = [
                        'timestamp' => $point->timestamp,
                        'from_speed' => $previous->speed,
                        'to_speed' => $point->speed,
                        'deceleration' => $speedChange / $timeDiff,
                    ];
                }
                
                // Exceso de velocidad > 120 km/h (ajustar según límites locales)
                if (($point->speed ?? 0) > 120) {
                    $anomalies['speeding'][] = [
                        'timestamp' => $point->timestamp,
                        'speed' => $point->speed,
                        'excess' => $point->speed - 120,
                    ];
                }
            }
            $previous = $point;
        }
        
        return $anomalies;
    }
}
```

### Queue Jobs (Procesamiento Asincrónico)

#### 1. ProcessGpsPoints Job (Cada 5 minutos)

```php
namespace App\Jobs;

class ProcessGpsPoints implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $timeout = 600; // 10 minutos máximo
    public $tries = 3;     // Reintentar 3 veces
    
    public function __construct(private int $sessionId) {}
    
    public function handle(GpsAnalysisService $analysisService): void
    {
        $session = GpsSession::find($this->sessionId);
        if (!$session) return;
        
        // Obtén puntos sin procesar (sin batch_id)
        $unprocessedPoints = GpsPoint::where('gps_session_id', $this->sessionId)
            ->whereNull('batch_id')
            ->count();
        
        // Si hay > 100 puntos sin procesar, crea un lote
        if ($unprocessedPoints >= 100) {
            $batch = GpsBatch::create([
                'empresa_id' => $session->empresa_id,
                'batch_uuid' => (string) Str::uuid(),
                'name' => "Batch {$session->vehicle_id} " . now()->format('Y-m-d H:i'),
                'status' => 'processing',
                'total_points' => $unprocessedPoints,
            ]);
            
            // Asigna los puntos al lote
            GpsPoint::where('gps_session_id', $this->sessionId)
                ->whereNull('batch_id')
                ->update(['batch_id' => $batch->id]);
            
            // Dispara análisis profundo (async)
            AnalyzeGpsRoute::dispatch($batch, $session);
        }
    }
}
```

#### 2. AnalyzeGpsRoute Job (Análisis Profundo)

```php
class AnalyzeGpsRoute implements ShouldQueue
{
    public $timeout = 1800; // 30 minutos (análisis puede ser lento)
    public $tries = 2;
    
    public function handle(
        GpsBatch $batch,
        GpsSession $session,
        GpsAnalysisService $analysisService,
        GpsAlertService $alertService
    ): void {
        try {
            // 1. ANÁLISIS
            $analysis = $analysisService->analyzeBatch($batch);
            
            // 2. DETECCIÓN DE ALERTAS
            if ($analysis->max_speed > 120) {
                $alertService->createAlert($batch, 'speeding', 'high',
                    "Exceso de velocidad: {$analysis->max_speed} km/h");
            }
            
            if ($analysis->idle_percentage > 50) {
                $alertService->createAlert($batch, 'idle_too_long', 'medium',
                    "Vehículo detenido {$analysis->idle_percentage}% del tiempo");
            }
            
            // 3. ACTUALIZA BATCH
            $batch->update([
                'status' => 'completed',
                'completed_at' => now(),
                'results_summary' => json_encode([
                    'distance' => $analysis->distance_km,
                    'duration' => $analysis->duration_minutes,
                    'stops' => $analysis->stops_count,
                ]),
            ]);
            
            // 4. BROADCAST NOTIFICACIÓN
            event(new GpsBatchAnalyzed($batch, $analysis));
            
        } catch (\Exception $e) {
            $batch->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
```

---

## 🌐 APIs REST {#apis}

### Endpoints Principales

#### 1. POST `/api/gps/track` (Recibir Puntos)

```http
POST /api/gps/track
Content-Type: application/json
Authorization: Bearer {token}

{
  "device_id": "DEVICE-ABC-123",
  "vehicle_id": 5,
  "latitude": -12.046377,
  "longitude": -77.042793,
  "accuracy": 8.5,
  "speed": 45.2,
  "heading": 125,
  "altitude": 425,
  "timestamp": "2026-07-16T14:35:00Z",
  "source": "web_geolocation"
}
```

**Response (201 Created)**:
```json
{
  "id": 12345,
  "gps_session_id": 89,
  "vehicle_id": 5,
  "latitude": -12.046377,
  "longitude": -77.042793,
  "timestamp": "2026-07-16T14:35:00Z",
  "created_at": "2026-07-16T14:35:01Z"
}
```

**Form Request**:
```php
class StoreGpsPointRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'device_id' => 'required|string|max:50',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:500', // Rechaza > 500m
            'speed' => 'nullable|numeric|min:0|max:300',    // Rechaza > 300 km/h
            'heading' => 'nullable|numeric|between:0,360',
            'altitude' => 'nullable|numeric',
            'timestamp' => 'nullable|date_format:Y-m-d\TH:i:s\Z|before_or_equal:now',
            'source' => 'required|in:simulator,web_geolocation,hardware_gps,mqtt',
        ];
    }
}
```

#### 2. GET `/api/gps/sessions/{sessionId}/current` (Posición Actual)

```http
GET /api/gps/sessions/89/current
Authorization: Bearer {token}
```

**Response (200 OK)**:
```json
{
  "id": 12345,
  "latitude": -12.046377,
  "longitude": -77.042793,
  "speed": 45.2,
  "accuracy": 8.5,
  "heading": 125,
  "timestamp": "2026-07-16T14:35:01Z",
  "session": {
    "id": 89,
    "started_at": "2026-07-16T08:00:00Z",
    "total_points": 2450,
    "status": "active"
  }
}
```

#### 3. GET `/api/gps/batches/{batchId}/analysis` (Análisis Completado)

```http
GET /api/gps/batches/42/analysis
Authorization: Bearer {token}
```

**Response (200 OK)**:
```json
{
  "id": 123,
  "batch_id": 42,
  "vehicle_id": 5,
  "distance_km": 45.8,
  "duration_minutes": 52,
  "avg_speed": 52.9,
  "max_speed": 85.3,
  "stops_count": 3,
  "stops_duration_minutes": 15,
  "idle_percentage": 28.8,
  "route_efficiency": 87.5,
  "anomalies": {
    "harsh_braking": [
      {
        "timestamp": "2026-07-16T14:45:12Z",
        "from_speed": 65,
        "to_speed": 30,
        "deceleration": 7
      }
    ],
    "speeding": []
  },
  "created_at": "2026-07-16T14:50:00Z"
}
```

#### 4. GET `/api/gps/points?session_id={id}&page=1&per_page=100` (Listar Puntos)

**Response**: Paginación de puntos GPS de una sesión.

---

## 💻 Frontend: Componentes React {#frontend}

### Estructura de Componentes

```
resources/js/
├── Pages/
│   ├── Vehiculos/
│   │   ├── RealtimeTracking.jsx        ← Página principal (mapa en vivo)
│   │   ├── RoutesHistory.jsx            ← Histórico de rutas
│   │   └── GpsReports.jsx               ← Reportes y análisis
│   │
│   └── GpsMonitoring/
│       ├── Dashboard.jsx                ← KPIs generales
│       ├── AlertCenter.jsx              ← Alertas activas
│       └── GeofenceManager.jsx          ← Gestión de perímetros
│
└── Components/
    ├── GpsMap/
    │   ├── RealTimeMap.jsx              ← Mapa interactivo (Leaflet)
    │   ├── RoutePolyline.jsx            ← Dibujar ruta
    │   ├── MarkerCluster.jsx            ← Cluster de marcadores
    │   └── GeofenceOverlay.jsx          ← Mostrar perímetros
    │
    ├── GpsCapture/
    │   ├── GeolocationCapture.jsx       ← Captura del navegador
    │   └── SimulatedGpsCapture.jsx      ← Testing simulator
    │
    └── GpsMetrics/
        ├── SpeedGauge.jsx               ← Velocidad actual
        ├── DistanceCounter.jsx          ← Distancia acumulada
        ├── StopsTable.jsx               ← Tabla de paradas
        └── AnomaliesTimeline.jsx        ← Timeline de eventos
```

### Componente Principal: RealTimeTracking.jsx

```jsx
import { useEffect, useRef, useState } from 'react';
import { MapContainer, TileLayer, Marker, Popup, Polyline } from 'react-leaflet';
import { useEcho } from '@/Hooks/useEcho';
import RealTimeMap from '@/Components/GpsMap/RealTimeMap';
import SpeedGauge from '@/Components/GpsMetrics/SpeedGauge';
import DistanceCounter from '@/Components/GpsMetrics/DistanceCounter';

export default function RealtimeTracking({ vehicleId, sessionId }) {
  const [position, setPosition] = useState(null);
  const [route, setRoute] = useState([]);
  const [stats, setStats] = useState({});
  const [loading, setLoading] = useState(true);
  
  const echoChannelRef = useRef(null);

  // Carga datos iniciales
  useEffect(() => {
    axios.get(`/api/gps/sessions/${sessionId}/current`)
      .then(res => {
        setPosition(res.data);
        setLoading(false);
      });
  }, [sessionId]);

  // Configurar WebSocket (Reverb)
  useEffect(() => {
    if (!window.Echo) {
      window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        disableStats: true,
      });
    }

    // Suscribirse al canal privado de la sesión
    echoChannelRef.current = window.Echo.private(`gps.session.${sessionId}`);
    
    echoChannelRef.current.listen('GpsPointReceived', (data) => {
      // Actualizar posición actual
      setPosition({
        latitude: data.latitude,
        longitude: data.longitude,
        speed: data.speed,
        accuracy: data.accuracy,
        heading: data.heading,
        timestamp: data.timestamp,
      });

      // Agregar punto a ruta (máx 1000 para rendimiento)
      setRoute(prev => {
        const newRoute = [...prev, [data.latitude, data.longitude]];
        return newRoute.slice(-1000);
      });
    });

    // Escuchar cuando se completa análisis
    echoChannelRef.current.listen('GpsBatchAnalyzed', (data) => {
      setStats({
        distance_km: data.summary.distance_km,
        duration_minutes: data.summary.duration_minutes,
        stops_count: data.summary.stops_count,
      });
    });

    return () => {
      echoChannelRef.current.stopListening('GpsPointReceived');
      echoChannelRef.current.stopListening('GpsBatchAnalyzed');
      window.Echo.leaveChannel(`gps.session.${sessionId}`);
    };
  }, [sessionId]);

  if (loading) return <div className="flex items-center justify-center h-screen">Cargando...</div>;

  return (
    <div className="flex flex-col h-screen gap-4 p-4 bg-gray-100">
      {/* Mapa en tiempo real */}
      <div className="flex-1 rounded-lg overflow-hidden shadow-lg">
        <RealTimeMap position={position} route={route} />
      </div>

      {/* Panel de métricas */}
      <div className="grid grid-cols-4 gap-4">
        <SpeedGauge speed={position?.speed} accuracy={position?.accuracy} />
        <DistanceCounter distance={stats.distance_km} />
        <div className="bg-white p-4 rounded shadow">
          <p className="text-sm text-gray-600">Paradas</p>
          <p className="text-3xl font-bold text-blue-600">{stats.stops_count || 0}</p>
        </div>
        <div className="bg-white p-4 rounded shadow">
          <p className="text-sm text-gray-600">Duración</p>
          <p className="text-3xl font-bold">{stats.duration_minutes || 0} min</p>
        </div>
      </div>
    </div>
  );
}
```

---

## ⚡ WebSockets en Tiempo Real {#websockets}

### Configuración Laravel Reverb

```php
// config/reverb.php

return [
    'app_id' => env('REVERB_APP_ID', '12345'),
    'app_key' => env('REVERB_APP_KEY'),
    'app_secret' => env('REVERB_APP_SECRET'),
    
    'host' => env('REVERB_HOST', 'localhost'),
    'port' => env('REVERB_PORT', 8080),
    'scheme' => env('REVERB_SCHEME', 'http'),
    
    'use_tls' => env('REVERB_USE_TLS', false),
];

// .env
REVERB_APP_ID=12345
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

### Eventos Broadcastables

```php
// app/Events/GpsPointReceived.php

class GpsPointReceived implements ShouldBroadcast
{
    public function __construct(
        public GpsPoint $point,
        public GpsSession $session
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("gps.session.{$this->session->id}"),
            new PrivateChannel("gps.vehicle.{$this->session->vehicle_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'point.received';
    }

    // Minimiza payload
    public function broadcastWith(): array
    {
        return [
            'id' => $this->point->id,
            'latitude' => $this->point->latitude,
            'longitude' => $this->point->longitude,
            'speed' => $this->point->speed,
            'accuracy' => $this->point->accuracy,
            'heading' => $this->point->heading,
            'timestamp' => $this->point->timestamp->toIso8601String(),
        ];
    }
}

// app/Events/GpsBatchAnalyzed.php

class GpsBatchAnalyzed implements ShouldBroadcast
{
    public function __construct(
        public GpsBatch $batch,
        public GpsAnalysis $analysis
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("gps.vehicle.{$this->batch->vehicle_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'batch.analyzed';
    }

    public function broadcastWith(): array
    {
        return [
            'batch_id' => $this->batch->id,
            'summary' => [
                'distance_km' => $this->analysis->distance_km,
                'duration_minutes' => $this->analysis->duration_minutes,
                'stops_count' => $this->analysis->stops_count,
                'avg_speed' => $this->analysis->avg_speed,
            ],
        ];
    }
}
```

---

## 🧪 Estrategia de Testing {#testing}

### 1. Testing con GPS Simulado

```php
// tests/Feature/GpsSimulationTest.php

class GpsSimulationTest extends TestCase
{
    public function test_simulate_route_and_analyze()
    {
        $empresa = Empresa::factory()->create();
        $vehicle = Vehicle::factory()->create(['empresa_id' => $empresa->id]);
        $device = GpsDevice::factory()->create(['current_vehicle_id' => $vehicle->id]);
        
        // Generar ruta simulada: 10 km en 15 minutos
        $simulator = new GpsSimulatorService();
        $route = $simulator->generateRoute(
            startLatitude: -12.0464,
            startLongitude: -77.0428,
            endLatitude: -12.1234,
            endLongitude: -77.1234,
            durationMinutes: 15,
            pointsPerMinute: 4, // 4 puntos por minuto = cada 15 segundos
            constantSpeed: 40   // km/h
        );
        
        // Enviar todos los puntos a la API
        foreach ($route['points'] as $point) {
            $response = $this->postJson('/api/gps/track', [
                'device_id' => $device->device_identifier,
                'vehicle_id' => $vehicle->id,
                'latitude' => $point['latitude'],
                'longitude' => $point['longitude'],
                'speed' => $point['speed'],
                'accuracy' => $point['accuracy'],
                'timestamp' => $point['timestamp']->toIso8601String(),
                'source' => 'simulator',
            ]);
            
            $response->assertCreated();
        }
        
        // Procesar y analizar
        ProcessGpsPoints::dispatchSync($session->id);
        
        // Verificar resultado
        $batch = GpsBatch::latest()->first();
        $this->assertTrue($batch->status === 'completed');
        
        $analysis = $batch->analysis;
        $this->assertGreaterThan(9, $analysis->distance_km);  // ~10 km
        $this->assertLessThan(11, $analysis->distance_km);
        $this->assertEquals(15, $analysis->duration_minutes);
    }
}
```

### 2. Testing con Web Geolocation

```jsx
// cypress/e2e/gps-tracking.cy.js

describe('GPS Tracking from Browser', () => {
  it('captures geolocation and displays on map', () => {
    cy.visit('/vehiculos/1/tracking');
    
    // Mock navigator.geolocation
    cy.window().then(win => {
      cy.stub(win.navigator.geolocation, 'watchPosition')
        .callsFake((success) => {
          // Simular 5 ubicaciones a lo largo de 1 minuto
          for (let i = 0; i < 5; i++) {
            success({
              coords: {
                latitude: -12.0464 + (i * 0.001),
                longitude: -77.0428 + (i * 0.001),
                accuracy: 8,
                heading: 90,
                speed: 40 + i * 5,
              },
              timestamp: Date.now() + (i * 12000),
            });
          }
          return 1; // watchId
        });
    });
    
    cy.intercept('POST', '/api/gps/track', {
      statusCode: 201,
      body: { id: Math.random(), success: true },
    }).as('trackingRequest');
    
    // Empezar rastreo
    cy.get('[data-testid="start-tracking"]').click();
    
    // Verificar que se enviaron puntos
    cy.wait('@trackingRequest').then(interception => {
      expect(interception.request.body).to.have.property('latitude');
      expect(interception.request.body).to.have.property('longitude');
    });
    
    // Verificar que aparecen en el mapa
    cy.get('[data-testid="map-marker"]').should('exist');
  });
});
```

---

## 🔐 Seguridad y Autorización {#seguridad}

### Policies

```php
// app/Policies/GpsSessionPolicy.php

class GpsSessionPolicy
{
    public function view(User $user, GpsSession $session): bool
    {
        // Usuario debe ser de la misma empresa
        return $user->empresa_id === $session->empresa_id
            && $user->can('gps.ver');
    }

    public function export(User $user, GpsAnalysis $analysis): bool
    {
        return $user->empresa_id === $analysis->empresa_id
            && $user->can('gps.exportar');
    }
}
```

### En Controllers

```php
public function show(GpsSession $session)
{
    $this->authorize('view', $session);
    // ... resto del código
}
```

### Rate Limiting

```php
// routes/api.php
Route::post('/gps/track', [GpsTrackController::class, 'track'])
    ->middleware('throttle:1000,1'); // 1000 requests/minuto por IP
```

---

## ⚡ Performance y Optimizaciones {#performance}

### Índices Críticos

```sql
-- En gps_points (tabla más grande)
CREATE UNIQUE INDEX unique_device_timestamp ON gps_points(gps_device_id, timestamp);
CREATE INDEX idx_session_timestamp ON gps_points(gps_session_id, timestamp DESC);
CREATE INDEX idx_vehicle_date ON gps_points(vehicle_id, DATE(timestamp));

-- Particionamiento por año
ALTER TABLE gps_points PARTITION BY RANGE (YEAR(created_at));
```

### Caching

```php
// Cache último punto de cada vehículo (5 minutos)
Cache::put("gps:vehicle:{$vehicleId}:current", json_encode($point), 300);

// Invalidación automática
// En GpsPointObserver::created()
Cache::forget("gps:vehicle:{$this->vehicle_id}:current");
```

### Queries Optimizadas

```php
// ❌ MAL: N+1
$batches = GpsBatch::all();
foreach ($batches as $batch) {
    $analysis = $batch->analysis;  // Query por cada batch
}

// ✅ BIEN: Eager loading
$batches = GpsBatch::with('analysis')->get();

// ✅ MEJOR: Chunk para datos muy grandes
GpsPoint::where('created_at', '<', now()->subDays(30))
    ->chunk(1000, function($points) {
        // Procesar 1000 puntos a la vez
    });
```

---

## 🚀 Deployment {#deployment}

### Dockerfile

```dockerfile
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    mysql-client \
    postgresql-client \
    redis

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev

COPY . .

RUN chown -R www-data:www-data /app

CMD ["php-fpm"]
```

### Docker Compose (Local)

```yaml
version: '3.8'

services:
  app:
    build: .
    ports:
      - "8000:8000"
    volumes:
      - .:/app
    environment:
      - DB_CONNECTION=mysql
      - DB_HOST=mysql
      - REDIS_HOST=redis
      - REVERB_HOST=reverb
    depends_on:
      - mysql
      - redis
      - reverb

  mysql:
    image: mysql:8.0
    environment:
      - MYSQL_DATABASE=gps_solutions
      - MYSQL_ROOT_PASSWORD=root
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:7-alpine

  reverb:
    image: php:8.3-cli-alpine
    working_dir: /app
    volumes:
      - .:/app
    command: php artisan reverb:start --host=0.0.0.0 --port=8080

volumes:
  mysql_data:
```

---

## 📊 Resumen de Implentación

| Componente | Archivos | Complejidad | Estimado |
|------------|----------|-------------|----------|
| Models | 7 archivos | Media | 4h |
| Migrations | 7 archivos | Media | 3h |
| Services | 6 archivos | Alta | 12h |
| Jobs | 4 archivos | Alta | 8h |
| Controllers | 4 archivos | Media | 6h |
| Frontend | 10+ jsx | Alta | 16h |
| Tests | 8+ tests | Media | 8h |
| **TOTAL** | **~50 archivos** | **Alta** | **~60h** |

---

## 🎯 Próximas Acciones

1. **Aprobación de arquitectura** ← Estás aquí
2. Creación de migraciones
3. Implementación de Services
4. Implementación de Jobs
5. Creación de Controllers/APIs
6. Desarrollo Frontend
7. Testing exhaustivo
8. Deployment

---

**Documento de Arquitectura Completo y Aprobado para Desarrollo**