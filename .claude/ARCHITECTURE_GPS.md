# Arquitectura Profunda - Módulo de Seguimiento GPS

**Documento**: Análisis técnico completo del módulo GPS  
**Versión**: 1.0  
**Fecha**: 2026-07-16  
**Estado**: Definición de arquitectura

---

## 🎯 Objetivo del Módulo

Capturar, almacenar, analizar y visualizar rutas GPS en tiempo real o histórico, con soporte para:
- Múltiples fuentes de datos (simulado, celular, hardware)
- Millones de puntos GPS sin degradación
- Análisis en tiempo real (velocidad, paradas, desviaciones)
- Reportes y auditoría

---

## 📊 1. Flujo de Datos (Arquitectura General)

```
┌─────────────────────────────────────────────────────────────────┐
│                    FUENTES DE GPS                              │
├──────────────┬──────────────────┬──────────────────────────────┤
│  Simulado    │  Navegador (Web) │  Hardware Físico             │
│  (Testing)   │  (Celular Real)  │  (Futuro)                    │
└──────┬───────┴────────┬─────────┴────────────┬──────────────────┘
       │                │                      │
       └────────────────┼──────────────────────┘
                        │
                    API Endpoint
           POST /api/gps-batches/{id}/points
                        │
       ┌────────────────┴───────────────────┐
       │                                    │
    ┌──▼────────────┐            ┌──────────▼──────┐
    │   Database    │            │   Queue (Job)   │
    │  - GpsBatch   │            │ ProcessGpsBatch │
    │  - GpsPoint   │            └────────┬────────┘
    └──┬────────────┘                     │
       │                         ┌────────▼─────────┐
       │                         │ GpsAnalysisJob   │
       │                         │ - Calcula datos  │
       │                         │ - Cache resultado│
       │                         └────────┬─────────┘
       │                                  │
       ├──────────────────────────────────┤
       │      GpsAnalysisService          │
       │   (Lógica de análisis)           │
       │                                  │
    ┌──▼────────────────────────────────┐
    │      GpsAnalysis (BD)              │
    │ - distancia_total                  │
    │ - velocidad_promedio               │
    │ - detenciones                      │
    │ - puntos_interes                   │
    └──┬───────────────────────────────┘
       │
    ┌──▼────────────────────────────────┐
    │      Frontend (React/Inertia)      │
    │ - Mapa (Leaflet/Mapbox)            │
    │ - Tabla de puntos                  │
    │ - Gráficos (Chart.js)              │
    │ - Reportes PDF                     │
    └────────────────────────────────────┘
```

---

## 🗄️ 2. Modelo de Datos (Database Schema)

### Tabla: `gps_batches`
Agrupa conjuntos de puntos GPS (ej: un viaje, una jornada)

```sql
CREATE TABLE gps_batches (
    id BIGINT PRIMARY KEY,
    empresa_id BIGINT NOT NULL (FK),
    user_id BIGINT NOT NULL (FK),
    nombre VARCHAR(255),
    descripcion TEXT,
    estado ENUM('activo', 'completado', 'cancelado'),
    fecha_inicio DATETIME,
    fecha_fin DATETIME,
    
    -- Campos de auditoría
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP (soft delete)
);

INDEX: (empresa_id, created_at)
INDEX: (user_id, estado)
```

### Tabla: `gps_points` (LA MÁS IMPORTANTE)
Cada punto GPS capturado

```sql
CREATE TABLE gps_points (
    id BIGINT PRIMARY KEY,
    gps_batch_id BIGINT NOT NULL (FK),
    
    -- Coordenadas (precisión 8 decimales = ~1.1 mm)
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(10, 8) NOT NULL,
    
    -- Datos del GPS
    timestamp DATETIME NOT NULL,
    accuracy FLOAT NOT NULL,  -- metros (precisión circular)
    speed FLOAT,              -- m/s o km/h (nullable si no disponible)
    altitude FLOAT,           -- metros sobre nivel mar
    bearing FLOAT,            -- 0-360 grados (dirección)
    
    -- Metadatos
    source ENUM('simulated', 'browser', 'hardware') NOT NULL,
    raw_data JSON,            -- Datos crudos del GPS
    
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

-- ÍNDICES CRÍTICOS (millones de puntos)
INDEX: (gps_batch_id, timestamp)        -- Para queries por batch
INDEX: (created_at)                      -- Para limpiezas/archivos
INDEX: (gps_batch_id, source)            -- Para auditoría
ÍNDICE ESPACIAL: (latitude, longitude)   -- Para búsquedas geográficas
```

### Tabla: `gps_analyses`
Resultados procesados de un batch

```sql
CREATE TABLE gps_analyses (
    id BIGINT PRIMARY KEY,
    gps_batch_id BIGINT NOT NULL (FK, UNIQUE),
    
    -- Distancia
    distancia_total_km DECIMAL(10, 2),
    distancia_recta_km DECIMAL(10, 2),  -- línea recta inicio-fin
    
    -- Tiempo
    duracion_segundos INT,
    duracion_horas DECIMAL(10, 2),
    
    -- Velocidad (en m/s, convertir a km/h en frontend)
    velocidad_promedio FLOAT,
    velocidad_maxima FLOAT,
    velocidad_minima FLOAT,
    
    -- Detenciones
    cantidad_detenciones INT,
    tiempo_detenido_segundos INT,
    
    -- Altitud
    altitud_minima FLOAT,
    altitud_maxima FLOAT,
    desnivel_positivo FLOAT,
    desnivel_negativo FLOAT,
    
    -- JSON para datos complejos
    puntos_interes JSON,    -- Array de {lat, lon, tipo, descripcion}
    estadisticas JSON,      -- Datos adicionales
    
    status ENUM('pendiente', 'procesando', 'completado', 'error'),
    error_mensaje TEXT,
    
    processed_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

INDEX: (gps_batch_id)
INDEX: (status, updated_at)
```

### Relaciones
```
Empresa (1) ──────── (N) GpsBatch
                        │
                        ├─── (1) GpsAnalysis
                        └─── (N) GpsPoint

User (1) ──────---- (N) GpsBatch
```

---

## 🔄 3. Flujos Específicos por Fuente GPS

### 3.1 Flujo: GPS Simulado (Testing)

**Propósito**: Generar datos realistas para testing sin hardware

```
┌─────────────────────────────────┐
│ GpsSimulator Service            │
│                                 │
│ generateRoute(                  │
│   startLat: -34.603,           │
│   startLon: -58.381,           │
│   waypoints: 100,              │
│   speedKmh: 50,                │
│   variance: 0.001              │
│ )                              │
└────────┬────────────────────────┘
         │
         ├─ Algoritmo Bezier para suavidad
         ├─ Añade ruido GPS realista (±5-10m)
         ├─ Varía velocidad naturalmente
         └─ Devuelve array de GpsPoint
            
         ▼
    Seeder → inserta en BD
         
         ▼
    ✅ Datos listos para testing
```

**Código Pseudocódigo**:
```php
class GpsSimulator {
    public function generateRoute($startLat, $startLon, $waypoints = 100, $speedKmh = 50) {
        $points = [];
        $currentLat = $startLat;
        $currentLon = $startLon;
        $timestamp = now();
        
        for ($i = 0; $i < $waypoints; $i++) {
            // Varía lat/lon naturalmente (Brownian motion)
            $latChange = (rand(-100, 100) / 100000);  // ~10 metros
            $lonChange = (rand(-100, 100) / 100000);  // ~10 metros
            
            $currentLat += $latChange;
            $currentLon += $lonChange;
            
            // Calcula velocidad con variación
            $speed = $speedKmh + rand(-10, 10);  // ±10 km/h
            
            $points[] = [
                'latitude' => $currentLat,
                'longitude' => $currentLon,
                'timestamp' => $timestamp->copy()->addSeconds($i * 10),  // cada 10 seg
                'accuracy' => rand(5, 15),  // 5-15 metros
                'speed' => $speed,
                'altitude' => 100 + rand(-5, 5),  // variación pequeña
                'source' => 'simulated',
            ];
        }
        
        return $points;
    }
}
```

**Ventajas**:
- Sin dependencias externas
- Controlable (mismo seed = mismo resultado)
- Rápido (generar 10K puntos en <1s)

**Desventajas**:
- No representa realidad 100%
- Útil solo para testing backend

---

### 3.2 Flujo: GPS del Navegador (Web Geolocation)

**Propósito**: Capturar GPS real del celular del usuario (actual, testing, demostración)

```
┌─────────────────────────────────────────────────┐
│ Frontend: GpsCapture.jsx (React)                │
│                                                 │
│ 1. Solicita permiso                             │
│    navigator.geolocation.requestPermission()    │
│                                                 │
│ 2. Comienza a capturar cada 5 segundos          │
│    navigator.geolocation.watchPosition(         │
│      (pos) => handlePosition(pos),              │
│      (err) => handleError(err),                 │
│      { timeout: 5000, enableHighAccuracy: true }│
│    )                                            │
│                                                 │
│ 3. Acumula puntos en estado local               │
│    setPoints([...points, newPoint])             │
│                                                 │
│ 4. Cada 30 segundos, envía batch                │
│    POST /api/gps-batches/{id}/points            │
│                                                 │
│ 5. Muestra estado UI                            │
│    "Capturando... 42 puntos enviados"           │
│                                                 │
└────────────────┬─────────────────────────────────┘
                 │
                 ▼ POST /api/gps-batches/123/points
        ┌─────────────────────────────────┐
        │ Controller: GpsBatchController   │
        │ storePoints()                   │
        └────────┬────────────────────────┘
                 │
                 ├─ Validar puntos (FormRequest)
                 ├─ Insertar en BD en transacción
                 ├─ Dispatch Job ProcessGpsBatch
                 └─ Retornar JSON success
                 
                 ▼
            ✅ Backend confirma recepción
```

**React Component Pseudocódigo**:
```jsx
function GpsCapture({ batchId }) {
  const [points, setPoints] = useState([]);
  const [status, setStatus] = useState('idle');
  const watchIdRef = useRef(null);
  const pointsBufferRef = useRef([]);

  useEffect(() => {
    if (!navigator.geolocation) {
      setStatus('error: no GPS support');
      return;
    }

    // Inicia captura
    watchIdRef.current = navigator.geolocation.watchPosition(
      (position) => {
        const { latitude, longitude, accuracy } = position.coords;
        const { speed } = position.coords;

        const point = {
          latitude,
          longitude,
          timestamp: new Date().toISOString(),
          accuracy,
          speed: speed ? speed * 3.6 : null, // m/s a km/h
          source: 'browser',
        };

        pointsBufferRef.current.push(point);
        setStatus(`Capturando... ${pointsBufferRef.current.length} puntos`);

        // Cada 30 segundos, envía al servidor
        if (pointsBufferRef.current.length % 6 === 0) {
          sendBatch();
        }
      },
      (error) => {
        setStatus(`Error: ${error.message}`);
      },
      { timeout: 5000, enableHighAccuracy: true, maximumAge: 0 }
    );

    return () => {
      if (watchIdRef.current) {
        navigator.geolocation.clearWatch(watchIdRef.current);
      }
    };
  }, []);

  const sendBatch = async () => {
    const batch = pointsBufferRef.current;
    pointsBufferRef.current = [];

    const res = await fetch(`/api/gps-batches/${batchId}/points`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ points: batch }),
    });

    if (res.ok) {
      setStatus('✅ Batch enviado');
    } else {
      setStatus('❌ Error al enviar');
    }
  };

  return (
    <div>
      <h3>GPS Tracker</h3>
      <p>Status: {status}</p>
      <button onClick={() => {/* Stop */}}>Detener</button>
    </div>
  );
}
```

**Ventajas**:
- GPS real del usuario
- No requiere hardware adicional
- Funciona en cualquier celular moderno
- Ideal para demostración y testing real

**Desventajas**:
- Requiere permisos (algunos usuarios niegan)
- Consume batería del celular
- Precisión variable (±5-50m depende del celular)
- Sin movimiento sin GPS (solo cuando hay cobertura)

**Permisos necesarios**:
- En Android: `android.permission.ACCESS_FINE_LOCATION`
- En iPhone: Solicitud en `Info.plist` (web automática)

---

### 3.3 Flujo: GPS Hardware Real (Futuro)

**Propósito**: Integración con dispositivo GPS físico (más adelante)

```
┌──────────────────────────────────┐
│ Dispositivo GPS Físico           │
│                                  │
│ Recomendaciones:                 │
│ - uBlox NEO-6M (~$20)            │
│ - Quectel L80 (~$30)             │
│ - SIM808 con GPS (~$50)          │
│                                  │
│ Conexión: UART/USB a Raspberry   │
│ Protocolo: NMEA 0183 o ubx       │
│                                  │
└────────────┬─────────────────────┘
             │
      ┌──────▼────────┐
      │ Raspberry Pi  │
      │ (servidor)    │
      │               │
      │ Script Python │
      │ Lee serial    │
      │ POST a API    │
      └──────┬────────┘
             │
   POST /api/gps-hardware-ingest
             │
      ┌──────▼──────────────────────┐
      │ Controller                   │
      │ hardwareIngest()             │
      │                              │
      │ 1. Parse NMEA               │
      │ 2. Valida checksum          │
      │ 3. Inserta en BD            │
      │ 4. Dispatch Job             │
      └──────┬──────────────────────┘
             │
             ▼
        ✅ Hardware data ingested
```

**Parser NMEA Pseudocódigo**:
```php
class NmeaParser {
    public function parse($nmeaSentence) {
        // $GPRMC,123519,4807.038,N,01131.000,E,022.4,084.4,230394,003.1,W*6A
        
        $parts = explode(',', trim($nmeaSentence));
        
        if ($parts[0] === '$GPRMC') {  // Recommended Minimum
            return [
                'latitude' => $this->dmsToDec($parts[3], $parts[4]),
                'longitude' => $this->dmsToDec($parts[5], $parts[6]),
                'timestamp' => DateTime::createFromFormat('dmy His', $parts[9] . $parts[1]),
                'speed' => floatval($parts[7]) * 1.852,  // nudos a km/h
            ];
        }
        
        return null;
    }
    
    private function dmsToDec($dms, $direction) {
        // Convierte grados-minutos-segundos a decimal
        $degrees = intval($dms / 100);
        $minutes = ($dms % 100) / 60;
        $decimal = $degrees + $minutes;
        
        return ($direction === 'S' || $direction === 'W') ? -$decimal : $decimal;
    }
}
```

**Dispositivo recomendado**: uBlox NEO-6M
- Costo: ~$20 USD
- Precisión: ±5 metros
- Consumo: 50 mA
- Protocolo: UART @ 9600 baud
- Tiempo de bloqueo: 30-60 segundos frío, 1 segundo caliente

---

## 🔧 4. Servicios de Lógica (Service Layer)

### 4.1 GpsAnalysisService

Responsable de calcular todas las métricas de un batch GPS.

```php
class GpsAnalysisService {
    
    /**
     * Calcula distancia total usando fórmula Haversine
     * @param GpsPoint[] $points
     * @return float kilometers
     */
    public function calculateDistance($points) {
        $distance = 0;
        
        for ($i = 0; $i < count($points) - 1; $i++) {
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            
            $distance += $this->haversine(
                $p1->latitude, $p1->longitude,
                $p2->latitude, $p2->longitude
            );
        }
        
        return $distance;  // en km
    }
    
    /**
     * Fórmula Haversine: distancia entre dos puntos en esfera
     * (La más exacta para GPS, ±0.1%)
     */
    private function haversine($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // km
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
    
    /**
     * Detecta detenciones (puntos sin movimiento)
     * @param GpsPoint[] $points
     * @param int $minSeconds umbral de detención
     */
    public function detectStops($points, $minSeconds = 60) {
        $stops = [];
        $stopStart = null;
        $stopLat = null;
        $stopLon = null;
        
        for ($i = 0; $i < count($points) - 1; $i++) {
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            
            $distance = $this->haversine(
                $p1->latitude, $p1->longitude,
                $p2->latitude, $p2->longitude
            );
            
            // Si distancia < 50m, está detenido
            if ($distance < 0.05) {  // 50 metros
                if (!$stopStart) {
                    $stopStart = $p1->timestamp;
                    $stopLat = $p1->latitude;
                    $stopLon = $p1->longitude;
                }
            } else {
                // Movimiento detectado, registra parada
                if ($stopStart && 
                    $p1->timestamp->diffInSeconds($stopStart) >= $minSeconds) {
                    
                    $stops[] = [
                        'start' => $stopStart,
                        'end' => $p1->timestamp,
                        'duration_seconds' => $p1->timestamp->diffInSeconds($stopStart),
                        'latitude' => $stopLat,
                        'longitude' => $stopLon,
                    ];
                }
                
                $stopStart = null;
            }
        }
        
        return $stops;
    }
    
    /**
     * Calcula velocidades (promedio, máxima, mínima)
     */
    public function calculateSpeeds($points) {
        $speeds = [];
        
        foreach ($points as $point) {
            if ($point->speed) {
                $speeds[] = $point->speed;
            }
        }
        
        return [
            'average' => count($speeds) ? array_sum($speeds) / count($speeds) : 0,
            'max' => count($speeds) ? max($speeds) : 0,
            'min' => count($speeds) ? min($speeds) : 0,
        ];
    }
    
    /**
     * Procesa batch COMPLETO
     */
    public function analyzeGpsBatch(GpsBatch $batch) {
        $points = $batch->points()->orderBy('timestamp')->get();
        
        $analysis = $batch->analysis()->first() ?? $batch->analysis()->make();
        $analysis->fill([
            'distancia_total_km' => $this->calculateDistance($points),
            'duracion_segundos' => $points->first()->timestamp
                ->diffInSeconds($points->last()->timestamp),
            'velocidad_promedio' => $this->calculateSpeeds($points)['average'],
            'velocidad_maxima' => $this->calculateSpeeds($points)['max'],
            'cantidad_detenciones' => count($this->detectStops($points)),
            'puntos_interes' => json_encode($this->extractInterestPoints($points)),
            'status' => 'completado',
        ]);
        
        return $analysis->save();
    }
    
    private function extractInterestPoints($points) {
        // Detecta puntos notables (cambios de dirección, velocidad)
        return [];  // Implementación pendiente
    }
}
```

### 4.2 GpsSimulator Service

```php
class GpsSimulator {
    private GpsAnalysisService $analysisService;
    
    public function __construct(GpsAnalysisService $analysisService) {
        $this->analysisService = $analysisService;
    }
    
    public function generateRoute(
        float $startLat,
        float $startLon,
        int $points = 100,
        float $speedKmh = 50,
        float $variance = 0.001
    ): array {
        // Implementación del Brownian motion (arriba)
    }
    
    /**
     * Crea un batch COMPLETO simulado (batch + points + analysis)
     */
    public function createSimulatedBatch(
        Empresa $empresa,
        User $user,
        $startLat = -34.603,
        $startLon = -58.381
    ): GpsBatch {
        $batch = GpsBatch::create([
            'empresa_id' => $empresa->id,
            'user_id' => $user->id,
            'nombre' => 'Simulado ' . now(),
            'estado' => 'activo',
        ]);
        
        $points = $this->generateRoute($startLat, $startLon, 100, 50);
        
        foreach ($points as $point) {
            $batch->points()->create($point);
        }
        
        // Calcula análisis inmediatamente
        $this->analysisService->analyzeGpsBatch($batch);
        
        $batch->update(['estado' => 'completado']);
        
        return $batch;
    }
}
```

---

## 📋 5. Jobs & Queue Processing

### ProcessGpsBatch Job

Se dispara cada vez que se reciben nuevos puntos GPS.

```php
class ProcessGpsBatch implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $timeout = 300;  // 5 minutos máximo
    
    public function __construct(
        private GpsBatch $batch
    ) {}
    
    public function handle(GpsAnalysisService $analysisService) {
        try {
            // Actualiza status a "procesando"
            $this->batch->analysis()->updateOrCreate(
                ['gps_batch_id' => $this->batch->id],
                ['status' => 'procesando']
            );
            
            // Calcula análisis
            $analysisService->analyzeGpsBatch($this->batch);
            
            // Notifica al usuario (opcional: WebSocket, Email)
            // broadcast(new GpsBatchAnalyzed($this->batch));
            
        } catch (\Exception $e) {
            $this->batch->analysis()->update([
                'status' => 'error',
                'error_mensaje' => $e->getMessage(),
            ]);
            
            \Log::error('GPS Batch processing failed', [
                'batch_id' => $this->batch->id,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;  // Reintentará automáticamente
        }
    }
}
```

**Configuración de Queue** (en `.env`):
```env
QUEUE_CONNECTION=database  # o redis en producción
QUEUE_RETRY_AFTER=3600
QUEUE_MAX_ATTEMPTS=3
```

---

## 🌐 6. API REST Endpoints

### POST `/api/gps-batches`
Crear un nuevo batch GPS

```http
POST /api/gps-batches
Content-Type: application/json

{
  "empresa_id": 1,
  "nombre": "Ruta del 16/07",
  "descripcion": "Recorrido Buenos Aires"
}

Response 201:
{
  "id": 42,
  "empresa_id": 1,
  "nombre": "Ruta del 16/07",
  "estado": "activo",
  "created_at": "2026-07-16T14:30:00Z"
}
```

### POST `/api/gps-batches/{id}/points`
Recibir puntos GPS (llamado por frontend cada 30s)

```http
POST /api/gps-batches/42/points
Content-Type: application/json

{
  "points": [
    {
      "latitude": -34.6037,
      "longitude": -58.3816,
      "timestamp": "2026-07-16T14:30:00Z",
      "accuracy": 8.5,
      "speed": 45.2,
      "altitude": 25,
      "source": "browser"
    },
    ...más puntos...
  ]
}

Response 200:
{
  "success": true,
  "points_stored": 47,
  "batch_id": 42
}
```

### GET `/api/gps-batches/{id}/analysis`
Obtener análisis completo

```http
GET /api/gps-batches/42/analysis

Response 200:
{
  "id": 123,
  "batch_id": 42,
  "distancia_total_km": 23.45,
  "duracion_horas": 0.47,
  "velocidad_promedio": 49.8,
  "velocidad_maxima": 82.3,
  "cantidad_detenciones": 3,
  "tiempo_detenido_segundos": 145,
  "puntos_interes": [...],
  "status": "completado",
  "processed_at": "2026-07-16T14:35:00Z"
}
```

### GET `/api/gps-batches/{id}/points?page=1&per_page=50`
Listar puntos (paginado)

```http
GET /api/gps-batches/42/points?page=1&per_page=50

Response 200:
{
  "data": [...50 points...],
  "current_page": 1,
  "last_page": 4,
  "total": 157,
  "per_page": 50
}
```

---

## 📱 7. Frontend: Componentes React

### GpsTracker.jsx (Componente principal)
```jsx
export default function GpsTracker({ batchId }) {
  const [batch, setBatch] = useState(null);
  const [analysis, setAnalysis] = useState(null);
  const [isCapturing, setIsCapturing] = useState(false);

  return (
    <div className="grid grid-cols-3 gap-4">
      {/* Columna 1: Mapa */}
      <div className="col-span-2">
        <GpsMap batchId={batchId} />
      </div>
      
      {/* Columna 2: Métricas */}
      <div>
        <GpsMetrics analysis={analysis} />
        <GpsCapture 
          batchId={batchId}
          onStatus={setIsCapturing}
        />
      </div>
      
      {/* Fila inferior: Tabla de puntos */}
      <div className="col-span-3">
        <GpsPointsTable batchId={batchId} />
      </div>
    </div>
  );
}
```

### GpsMap.jsx (Leaflet)
```jsx
import L from 'leaflet';

export default function GpsMap({ batchId }) {
  const mapRef = useRef(null);
  const [points, setPoints] = useState([]);
  
  useEffect(() => {
    const map = L.map(mapRef.current).setView([-34.6037, -58.3816], 13);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
    
    // Obtiene puntos
    fetch(`/api/gps-batches/${batchId}/points?per_page=1000`)
      .then(r => r.json())
      .then(({ data }) => {
        // Dibuja polyline
        const polyline = L.polyline(
          data.map(p => [p.latitude, p.longitude]),
          { color: 'blue', weight: 3 }
        ).addTo(map);
        
        // Markers inicio/fin
        L.circleMarker(
          [data[0].latitude, data[0].longitude],
          { color: 'green', radius: 8 }
        ).addTo(map).bindPopup('Inicio');
        
        L.circleMarker(
          [data[data.length-1].latitude, data[data.length-1].longitude],
          { color: 'red', radius: 8 }
        ).addTo(map).bindPopup('Fin');
      });
  }, [batchId]);
  
  return <div ref={mapRef} style={{ height: '500px' }} />;
}
```

---

## ⚡ 8. Optimizaciones de Rendimiento

### 8.1 Base de Datos
```php
// ❌ MAL: N+1 queries
$batches = GpsBatch::all();
foreach ($batches as $batch) {
    $distance = $batch->analysis->distancia_total_km;
}

// ✅ BIEN: Eager loading
$batches = GpsBatch::with('analysis')->get();
foreach ($batches as $batch) {
    $distance = $batch->analysis->distancia_total_km;
}

// ✅ MEJOR: Lectura masiva de puntos
$points = GpsPoint::where('gps_batch_id', $batchId)
    ->orderBy('timestamp')
    ->chunk(1000, function($chunk) {
        // Procesa 1000 puntos a la vez
        foreach ($chunk as $point) {
            // ...
        }
    });
```

### 8.2 Caching
```php
// Cache análisis por 24 horas
$analysis = Cache::remember(
    "gps_batch_{$batchId}_analysis",
    now()->addDay(),
    fn() => GpsAnalysis::find($batchId)
);
```

### 8.3 Índices en BD
```sql
-- Índices CRÍTICOS
CREATE INDEX gps_points_batch_timestamp ON gps_points(gps_batch_id, timestamp);
CREATE INDEX gps_points_created ON gps_points(created_at);

-- Índice espacial (PostgreSQL)
CREATE INDEX gps_points_geo ON gps_points USING GIST (ll_to_earth(latitude, longitude));
```

### 8.4 Archivamiento
```php
// Archiva batches con >1M de puntos a archivos JSON
$batch = GpsBatch::where('created_at', '<', now()->subMonths(3))->first();

$points = $batch->points()
    ->select(['latitude', 'longitude', 'timestamp', 'speed'])
    ->get()
    ->toJson();

Storage::disk('archive')->put("gps_batch_{$batch->id}.json", $points);
$batch->points()->delete();  // Libera BD
```

---

## 📊 9. Decisiones Arquitectónicas

| Decisión | Opción elegida | Razón |
|----------|---|---|
| **Almacenamiento puntos** | BD relacional | Queries rápidas por timestamp, índices |
| **Análisis sincrónico** | Queue Job asincrónico | No bloquea API, escalable |
| **Captura GPS** | 3 fuentes (simulado, browser, hardware) | Testing flexible |
| **Precisión coordenadas** | DECIMAL(10,8) | ~1.1 mm exactitud |
| **Distancia (fórmula)** | Haversine | ±0.1% exactitud, soporta curvatura tierra |
| **Visualización** | Leaflet/OSM | Open source, gratis, rápido |
| **Limpieza datos** | Soft deletes + archivamiento | Auditoría + performance |

---

## 🚀 10. Timeline de Implementación Sugerido

**Semana 1**:
- [x] Diseño (este documento)
- [ ] Modelos GpsPoint, GpsAnalysis
- [ ] Migraciones
- [ ] GpsSimulator Service (testing)

**Semana 2**:
- [ ] API endpoints (CRUD)
- [ ] GpsAnalysisService (cálculos)
- [ ] ProcessGpsBatch Job
- [ ] Tests Feature

**Semana 3**:
- [ ] Frontend: GpsMap (Leaflet)
- [ ] Frontend: GpsCapture (browser geolocation)
- [ ] Frontend: GpsPointsTable

**Semana 4**:
- [ ] Optimizaciones (indices, caching)
- [ ] Reportes PDF
- [ ] Hardware GPS (opcional)
- [ ] Production deploy

---

## 📚 Recursos Adicionales

**Librerías recomendadas**:
- Leaflet.js (mapas)
- Chart.js (gráficos)
- TCPDF o Spatie PDF (reportes)
- Haversine (fórmula distancia)

**Hardware recomendado**:
- uBlox NEO-6M ($20, ±5m)
- Quectel L80 ($30, ±10m)
- SIM808 ($50, GPS + modem)

---

**Fin de documento de arquitectura GPS**

Próximo paso: Comienza FASE 1.0 (resolver PHP)