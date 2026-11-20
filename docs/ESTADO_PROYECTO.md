# Estado maestro del proyecto — GPS SOLUTIONS

**Fuente de verdad:** este documento.  
**Última auditoría técnica:** 2026-08-18.  
**Estado:** desarrollo local funcional; flujo operativo GPS completo para demostración, desde la preparación de la instalación hasta su comisión técnica y monitoreo.

---

## 1. Verificación objetiva de la auditoría

| Área | Estado verificado |
|---|---|
| Framework | Laravel 13.12.0, PHP 8.4.21, entorno `local`, `APP_DEBUG=true` |
| Frontend | React 19 + Inertia React 3.3 + Vite 8 + Tailwind 4 |
| Base de datos | MySQL/XAMPP; 24 migraciones aplicadas, incluidas las tablas de flota e instalaciones GPS |
| Autorización | Laravel Breeze + Spatie Permissions; aislamiento por `empresa_id` |
| Pruebas | `php artisan test`: **131 aprobadas**, 505 aserciones |
| Build frontend | `npm run build`: correcto; advertencia no bloqueante por bundle JS de ~699 kB |

No hay un bloqueante de PHP: el requisito histórico ya fue resuelto. El proyecto debe considerarse **local/de demostración**, no listo para producción, mientras `APP_DEBUG` siga activo y no existan despliegue, observabilidad y endurecimiento de configuración.

---

## 2. Progreso real por área

### 2.1 Plataforma y seguridad

Completado:

- Login con Breeze, usuarios asociados a una empresa y roles/permisos de Spatie.
- Cuatro roles sembrados: Administrador, Soporte Técnico, Cobranza y Operador; 60 permisos por módulos/acciones.
- Políticas de Empresa y aislamiento de los recursos GPS por `empresa_id`.
- Migraciones, seeders y pruebas de autorización existentes.

Pendiente:

- CRUD web de Empresa y de usuarios.
- Auditoría automática de cambios (`AuditLog` existe, pero observer y pantalla no están terminados).
- Preparación segura para producción: variables de entorno, `APP_DEBUG=false`, backup, logs, despliegue y CI.

### 2.2 Backend GPS

Completado:

- Modelos y migraciones: dispositivos, sesiones, puntos, lotes, análisis, alertas, geocercas y reportes.
- Servicios: ingesta, deduplicación por geohash, cálculo Haversine, análisis de velocidad/paradas/anomalías, alertas, geocercas, simulación y exportación.
- Jobs: procesamiento de puntos, análisis de rutas, retención/limpieza y generación de reportes; scheduler configurado.
- API protegida por sesión para ingesta, sesiones, posición actual, análisis puntual, alertas y reportes.
- Endpoint de monitoreo `GET /api/gps/devices`, que devuelve los dispositivos de la empresa, su sesión activa y la última ubicación sin N+1.
- Corrección verificada del caso en que una sesión terminada más reciente ocultaba una sesión activa del mismo dispositivo.
- Configuración GPS con alta/edición de activos, asignación, suspensión, retiro e historial de instalaciones.
- Asistente de instalación de tres pasos: unidad/equipo, conectividad/vigencia y revisión de consecuencias antes de confirmar un reemplazo.
- Comisión GPS posterior a la instalación: muestra la evidencia actual de telemetría y distingue entre `Reportando`, `Esperando primera comunicación` y `Sin comunicación reciente`.

Endpoints GPS disponibles:

```text
POST   /api/gps/track
GET    /api/gps/devices
POST   /api/gps/sessions
PATCH  /api/gps/sessions/{session}
DELETE /api/gps/sessions/{session}
GET    /api/gps/sessions/{session}/current
GET    /api/gps/batches/{batch}/analysis
GET    /api/gps/alerts
PATCH  /api/gps/alerts/{alert}/acknowledge
POST   /api/gps/reports
GET    /api/gps/reports
GET    /api/gps/reports/{report}/download
```

Pendiente para extender el flujo GPS:

- No hay endpoint para **listar lotes/análisis por sesión**. Impide seleccionar un análisis desde la UI, construir el gráfico velocidad/tiempo y solicitar reportes desde pantalla.
- La ingesta para hardware real aún usa autenticación de sesión (`web` + `auth`). Para equipos GPS, app móvil o MQTT se requiere diseñar autenticación de dispositivos (por ejemplo Sanctum/tokens o gateway), antes de conectarlos a producción.

### 2.3 Frontend

Completado:

- Layout responsivo, navbar, sidebar y modo oscuro persistente.
- Páginas de Clientes, Vehículos, Pagos, Renovaciones, Contratos, Certificados e Inventario.
- `GET /monitoreo`: página GPS real con mapa Leaflet, posiciones conocidas, refresco cada 15 segundos, selector de dispositivos, alertas reconocibles y reportes descargables.
- El expediente de vehículo abre la preparación GPS con la unidad preseleccionada; tras instalar, la pantalla de comisión permite validar que el equipo ya reporta antes de pasar a monitoreo.
- Leaflet y `react-leaflet` instalados; Chart.js está disponible para la siguiente visualización.

Limitaciones actuales:

- El Dashboard y los módulos de negocio indicados arriba se alimentan en gran parte de helpers/mock o catálogos de sesión de `routes/web.php`; son útiles para demo visual, no para afirmar que su backend de negocio esté terminado.
- `/monitoreo` no muestra aún histórico de ruta ni gráfico de velocidad; depende del endpoint de análisis faltante.
- La interfaz conserva la última posición si falla el refresco, pero no informa que la información podría estar desactualizada.
- El build concentra ~660 kB de JavaScript en un chunk; aplicar carga diferida cuando se agreguen más vistas pesadas.

---

## 3. Flujo funcional disponible hoy

1. Se registra un cliente y su vehículo.
2. Desde el expediente del vehículo, Soporte abre **Gestionar GPS · Preparar instalación**.
3. Se selecciona un GPS disponible y se registran SIM, operador, tecnología, fecha de instalación y vigencia.
4. El sistema conserva el historial y, si corresponde, retira transaccionalmente la instalación vigente antes de crear la nueva.
5. La pantalla de comisión verifica el último punto recibido; solo cuando está **Reportando** se considera lista para el seguimiento diario.
6. En `/monitoreo`, la aplicación consulta dispositivos de la empresa cada 15 segundos y muestra la última ubicación, alertas y reportes disponibles.

La guía para operación y prueba está en [`GUIA_OPERATIVA_GPS.md`](GUIA_OPERATIVA_GPS.md).

---

## 4. Prioridad recomendada (orden óptimo)

### Prioridad 1 — convertir el inicio del flujo en persistencia real

1. **Persistir Clientes y Vehículos con controladores y Form Requests:** hoy el ciclo GPS los necesita como entidades reales, pero varias pantallas siguen usando helpers/mock y formularios visuales. Migrar primero estos dos dominios elimina la contradicción entre demo y operación.
2. **Actualizar expediente e índices para consumir los modelos reales:** las acciones contextuales de GPS deben partir siempre de un vehículo persistido y scopeado por empresa.

### Prioridad 2 — profundizar la explotación de telemetría

3. **Listado de sesiones, lotes y análisis:** endpoint scopeado por empresa/sesión; desbloquea la selección de rutas reales.
4. **Historial y análisis visual:** ruta en mapa, gráfico velocidad-tiempo con Chart.js y creación de reportes desde un análisis elegido.
5. **Robustez de monitoreo:** indicador de datos desactualizados, manejo de errores de red y estados de carga consistentes.

Este orden evita construir analítica sobre entidades comerciales simuladas y permite que una instalación GPS nazca de datos operativos reales.

### Prioridad 2 — convertir la demo en operación interna

5. Reemplazar gradualmente los datos mock de Vehículos/Clientes por modelos, controladores y persistencia real; empezar por Vehículos porque es la relación natural de un GPS.
6. Dashboard con métricas GPS reales: dispositivos conectados, alertas pendientes, rutas analizadas y vencimientos.
7. CRUD de Empresa/usuarios y pantalla de auditoría.

### Prioridad 3 — preparación para producción

8. Autenticación de dispositivos/GPS fuera de la sesión web.
9. Worker de colas y scheduler supervisados, almacenamiento de reportes, retención y backups.
10. CI, despliegue, configuración de logs/errores y corrección planificada de dependencias vulnerables.

---

## 5. Riesgos y decisiones pendientes

| Riesgo o decisión | Impacto | Acción recomendada |
|---|---|---|
| Datos mock mezclados con rutas reales | Puede confundir demo con operación | Etiquetar visualmente los módulos demo y migrar Vehículos primero |
| Clientes/Vehículos con helpers mock | El origen del flujo GPS puede no persistir o no coincidir con la instalación real | Migrar ambos módulos a controladores, Form Requests y modelos reales antes de ampliar el frontend comercial |
| Hardware aún con sesión web | No viable para equipos externos | Diseñar tokens/API gateway antes de integrar dispositivos reales |
| Polling silencioso | Posiciones potencialmente desactualizadas | Mostrar última actualización y aviso de error |
| Dependencias npm con avisos de seguridad | Riesgo de mantenimiento | Actualizar de forma controlada, sin `npm audit fix --force` ciego |
| Bundle frontend grande | Rendimiento inicial | Lazy loading para mapa/gráficos en una iteración posterior |

---

## 6. Archivos técnicos de referencia

- Monitoreo: `resources/js/Pages/Gps/Monitor.jsx`
- Configuración e instalación: `app/Http/Controllers/GpsConfigurationController.php`, `resources/js/Pages/Gps/Configuration.jsx`, `resources/js/Components/Gps/InstallationWizard.jsx`
- Comisión técnica: `app/Http/Controllers/GpsCommissioningController.php`, `resources/js/Pages/Gps/Commissioning.jsx`
- Ingesta: `app/Http/Controllers/GpsTrackController.php`, `app/Services/GpsDataService.php`
- API: `routes/api.php`
- Monitoreo Inertia: `app/Http/Controllers/GpsMonitorController.php`, `routes/web.php`
- Pruebas GPS: `tests/Feature/GpsApiTest.php`, `tests/Feature/GpsMonitorPageTest.php`, `tests/Feature/GpsJobsTest.php`, `tests/Feature/GpsModelsTest.php`

---

## 7. Criterio de actualización

Toda afirmación de estado debe poder sostenerse con código, migraciones, rutas o pruebas actuales. Los documentos `DAILY_*` preservan historia; no deben modificar ni contradecir este estado maestro sin actualizarlo primero.
