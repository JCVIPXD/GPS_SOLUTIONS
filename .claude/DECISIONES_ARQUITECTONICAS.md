# Decisiones Arquitectónicas - Módulo GPS

**Versión**: 1.0  
**Fecha**: 2026-07-16  
**Estado**: Aprobado

Este documento registra las decisiones arquitectónicas clave y sus justificaciones.

---

## 1. Base de Datos: PostgreSQL vs MySQL

**Decisión**: PostgreSQL es preferible, pero MySQL es aceptable.

### PostgreSQL (Preferido)
✅ **Ventajas**:
- PostGIS: soporte nativo de consultas geoespaciales
- Particionamiento automático de tablas
- JSON mejor optimizado
- Mejor manejo de índices en tablas grandes

❌ **Desventajas**:
- Setup más complejo
- Menos hosting barato

### MySQL (Alternativa)
✅ **Ventajas**:
- XAMPP lo incluye por defecto
- Setup simple
- Hosting más barato

❌ **Desventajas**:
- Sin soporte geoespacial nativo (usar haversine en código)
- Particionamiento menos flexible

**Recomendación Final**: Usa MySQL ahora (porque está en XAMPP). Migra a PostgreSQL cuando creces.

---

## 2. Almacenamiento: Base de Datos vs Archivos

**Decisión**: Almacenamiento Híbrido (Polyglot)

```
HOT (0-30 días)       → MySQL/PostgreSQL
WARM (30-365 días)    → MySQL/PostgreSQL particionado
COLD (>365 días)      → S3/Google Cloud (Parquet comprimido)
```

**Justificación**:
- BD para acceso rápido (<100ms queries)
- Archivos para cost efficiency (1/10 del precio de BD)
- Archivamiento automático con Job diario

---

## 3. Análisis: Sincrónico vs Asincrónico

**Decisión**: Asincrónico (Jobs en Queue)

**Flujo**:
```
1. API recibe punto GPS (sincrónico)
2. Almacena en DB (sincrónico)
3. Dispara AnalyzeGpsRoute job (asincrónico)
4. Job procesa en background
5. Notifica resultado vía WebSocket cuando está listo
```

**Justificación**:
- API responde en <100ms (sin esperar análisis)
- Análisis pueden tomar segundos (no bloquea)
- Escalable: múltiples workers procesan en paralelo

---

## 4. Tiempo Real: WebSockets vs Polling

**Decisión**: WebSockets (Reverb) con Polling como Fallback

```
┌─ Navegadores modernos → WebSocket (Reverb)
└─ Navegadores antiguos → HTTP Polling (5s)
```

**Justificación**:
- WebSockets: <50ms latencia (tiempo real)
- Polling: >1s latencia (aceptable para fallback)
- Reverb: nativo en Laravel, sin infraestructura extra

---

## 5. Caché: Redis vs Memcached

**Decisión**: Redis

**Casos de uso**:
- `gps:vehicle:{id}:current` → último punto (TTL 5 min)
- `gps:route:{batch_id}` → puntos de ruta actual (TTL 24h)
- Queue jobs (ProcessGpsPoints, AnalyzeGpsRoute)

**Ventajas de Redis**:
- Mejor performance que Memcached
- Soporte para Streams (futuro: live data)
- Persistencia opcional

---

## 6. Testing: Simulación vs Hardware Real

**Decisión**: Tres niveles

| Nivel | Herramienta | Cuándo |
|-------|-------------|--------|
| 1 | GpsSimulatorService (Faker) | Tests automáticos (CI/CD) |
| 2 | Web Geolocation API | QA manual, demos |
| 3 | Hardware GPS real | Producción después |

**Justificación**:
- Testing rápido sin hardware costoso
- Testing realista sin cambiar código
- Escalación gradual

---

## 7. Precisión de Coordenadas

**Decisión**: DECIMAL(10, 8) para latitud, DECIMAL(11, 8) para longitud

```
Precisión por decimales:
1 decimal = ~11 km
2 decimales = ~1.1 km
3 decimales = ~111 m
4 decimales = ~11 m
5 decimales = ~1.1 m
6 decimales = ~0.11 m
7 decimales = ~1.1 cm
8 decimales = ~1.1 mm (ELEGIDO)
```

**Justificación**:
- 1.1 mm = más que suficiente para GPS vehicular
- Almacenamiento: 8 bytes (mismo que Float)
- Previene pérdida de precisión en conversiones

---

## 8. Fórmula de Distancia: Haversine

**Decisión**: Haversine (no línea recta, no Vincenty)

```
Fórmulas comparadas:
- Euclidiana: ±100m error (ignora curvatura)
- Haversine: ±0.1% error (óptima)
- Vincenty: ±0.01% error (overkill, lento)
```

**Justificación**:
- Exactitud suficiente para rutas de vehículos
- Rápida (sin cálculos trigonométricos complejos)
- Estándar industria

---

## 9. Detección de Paradas

**Decisión**: Basado en velocidad < 2 km/h durante > 60 segundos

**Lógica**:
```
Si speed < 2 km/h durante >= 60 segundos → PARADA
```

**Alternativas consideradas**:
- Basado en distancia (±10m en 60s) → más preciso pero lento
- Basado en aceleración → requiere más datos
- **Basado en velocidad** ← elegido (simplicity + performance)

---

## 10. Detección de Anomalías

**Decisión**: Tres tipos iniciales

| Anomalía | Umbral | Severidad |
|----------|--------|-----------|
| Frenazo brusco | Δspeed > 20 km/h en <= 5s | MEDIUM |
| Exceso de velocidad | > 120 km/h | HIGH |
| Aceleración imposible | Δspeed > 50 km/h en 1s | CRITICAL |

**Justificación**:
- Detectables sin datos externos
- Mejorables después (agregar límites locales, etc)
- Trade-off: simplicidad vs precisión

---

## 11. Autorización: Basada en Empresa

**Decisión**: Todo usuario ve solo GPS de su empresa

```php
$user->empresa_id === $gpsSession->empresa_id
```

**Justificación**:
- Datos de GPS son sensibles (ubicación)
- Modelo multi-tenancy de GPS SOLUTIONS
- Simple + seguro

---

## 12. Deduplicación de Puntos

**Decisión**: ±0.001° (~111m) en últimos 10 segundos

```sql
WHERE latitude BETWEEN lat - 0.001 AND lat + 0.001
AND longitude BETWEEN lon - 0.001 AND lon + 0.001
AND timestamp >= now() - 10 seconds
```

**Justificación**:
- Evita puntos duplicados sin perder datos legítimos
- 111m = distancia realista sin movimiento (error de precisión)
- 10s = intervalo típico de captura

---

## 13. Rate Limiting

**Decisión**: 1000 requests/minuto por IP

```php
->middleware('throttle:1000,1')
```

**Justificación**:
- 1000/60 = ~17 requests/segundo
- Suficiente para 100+ dispositivos simultáneos
- Previene abuso/DoS

---

## 14. Retención de Datos

**Decisión**: Política de 7 años

```
HOT (0-30 días)       → BD (acceso rápido)
WARM (30-365 días)    → BD particionada
COLD (1-7 años)       → S3 (Parquet.gz)
ARCHIVADO (>7 años)   → S3 Glacier
BORRADO (>7 años)     → Policy automática
```

**Justificación**:
- 7 años: cumplimiento legal típico (auditoría)
- Archivamiento: cost efficiency
- Automático: sin intervención manual

---

## 15. Monitoreo y Alertas

**Decisión**: Alertas in-app, sin email/SMS por defecto

```
- Speeding → ALERTA HIGH (rojo)
- Harsh braking → ALERTA MEDIUM (naranja)
- Idle too long → ALERTA LOW (amarillo)
- Device offline → ALERTA CRITICAL (rojo)
```

**Justificación**:
- In-app: más rápido (no latencia de email)
- Integrable después con Slack/SMS si necesario
- Escalable sin infrastructure email

---

## 16. Versionado de API

**Decisión**: v1 implícita, versionado futuro explícito

```
/api/gps/track          ← v1 (actual)
/api/v2/gps/track       ← v2 (futuro)
```

**Justificación**:
- v1 es beta, cambios aceptables
- v2+ con backward compatibility

---

## Resumen de Decisiones Clave

| Aspecto | Decisión | Alternativa Rechazada |
|--------|----------|----------------------|
| DB | PostgreSQL (MySQL aceptable) | MongoDB (overkill) |
| Storage | Híbrido (hot+cold) | Solo DB (caro) |
| Análisis | Asincrónico | Sincrónico (lento) |
| Tiempo real | WebSocket (Reverb) | Polling (lento) |
| Cache | Redis | Memcached (limitado) |
| Testing | 3 niveles | Solo hardware real |
| Distancia | Haversine | Vincenty (lento) |
| Paradas | speed-based | distance-based (lento) |
| Autorización | por empresa | global (inseguro) |
| Retención | 7 años | indefinido (caro) |

---

**Todas las decisiones pueden ser revisadas después de feedback en producción.**
