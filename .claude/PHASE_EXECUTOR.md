# Executor de Fases - GPS SOLUTIONS

**Uso**: Ejecuta UNA fase a la vez. Sin loops, sin sorpresas.

---

## 🎯 Comando Base (Úsalo para cada fase)

```
Contexto: Eres el arquitecto de GPS SOLUTIONS.
Primero: Lee .claude/IMPLEMENTATION.md, PROGRESS.md, CONTEXT.md
Tarea: Ejecuta SOLO la FASE {N}.{M} listada abajo
Después: Audita con code-auditor
Finalmente: Actualiza PROGRESS.md y reporta qué hiciste

Regla: No adelantes fases. Una tarea a la vez. No refactorices sin pedir.
```

---

## 📋 Fases Ejecutables (Copy-Paste)

### FASE 1.0: Resolver PHP (CRÍTICO PRIMERO)
```
Contexto: PHP 8.2.12 vs 8.4.1 requerido, bloquea artisan
Tarea: 
1. Lee CONTEXT.md (sección BLOQUEANTE CRÍTICO)
2. Documenta el paso exacto para actualizar PHP en XAMPP a 8.4.1
3. Proporciona 3 opciones (descarga, instalador, WSL)
4. Verifica con 'php --version'
Reporta: cuál opción elegiste y resultado
```

### FASE 1.1: Auth & Permissions Setup
```
Contexto: Auth configurado, permisos sin definir
Tarea:
1. Ejecuta php artisan migrate (por primera vez)
2. Crea RolePermissionSeeder con roles (admin, manager, operator)
3. Define permisos según CONTEXT.md 
4. Ejecuta seeder
5. Test: verifica en BD que roles/permisos existen
Reporta: roles creados, permisos asignados
```

### FASE 1.2: EmpresaAdminSeeder
```
Contexto: Necesitas empresa y admin inicial para testing
Tarea:
1. Crea EmpresaAdminSeeder que genere:
   - 1 Empresa (nombre: "Empresa Demo")
   - 1 User admin (email: test@gps.local, pass: password)
   - Asigna role admin
2. Ejecuta seeder
3. Test: login en /login con credenciales
Reporta: empresa y usuario creados, login funciona
```

### FASE 2.0: GpsPoint Model (PRIORIDAD GPS)
```
Contexto: Necesitas modelo para capturar puntos GPS
Tarea:
1. Crea modelo GpsPoint con fields:
   - gps_batch_id (FK)
   - latitude, longitude (decimal 10,8)
   - timestamp (datetime)
   - accuracy (float, metros)
   - speed (float nullable, km/h)
   - altitude (float nullable, metros)
   - source (enum: 'simulated', 'browser', 'hardware')
2. Crea migración
3. Crea relación GpsBatch hasMany GpsPoint
4. Ejecuta migración
5. Test: verifica tabla existe en BD
Reporta: tabla creada, índices aplicados
```

### FASE 2.1: GpsSimulator Service (Testing)
```
Contexto: Necesitas generar datos GPS realistas para testing
Tarea:
1. Crea Service app/Services/GpsSimulator.php
2. Método generateRoute($startLat, $startLon, $points = 100, $speedKmh = 50)
   - Genera ruta realista con variaciones GPS
   - Retorna array de GpsPoint arrays
3. Crea Seeder que use GpsSimulator para llenar GpsBatch
4. Test: ejecuta seeder y verifica puntos en BD
5. Prueba en tinker que los puntos forman una ruta coherente
Reporta: seeder funciona, X puntos generados, patrón realista
```

### FASE 2.2: GPS Browser Geolocation (Testing Real)
```
Contexto: Capturar GPS real del navegador para testing
Tarea:
1. Crea React Component GpsCapture.jsx que:
   - Solicita permisos al usuario
   - Captura navigator.geolocation.watchPosition() cada 5 segundos
   - Envía batch POST /api/gps-points cada 30 segundos
   - Muestra estado (capturando, error, enviado)
2. Crea endpoint POST /api/gps-points que reciba array de puntos
3. Test: prueba en navegador, verifica puntos en BD
Reporta: permisos funcionan, puntos llegan a BD, lag observado
```

### FASE 2.3: GpsBatchController Full Implementation
```
Contexto: Controller solo tiene esqueleto
Tarea:
1. Implementa métodos completos:
   - GET /api/gps-batches (listar)
   - POST /api/gps-batches (crear)
   - GET /api/gps-batches/{id} (detail)
   - POST /api/gps-batches/{id}/points (recibir puntos)
   - DELETE /api/gps-batches/{id} (eliminar)
2. Form Requests para validación
3. Resources para respuestas
4. Tests Feature
Reporta: endpoints trabajando, validaciones activas, tests verdes
```

### FASE 3.0: GpsAnalysisService
```
Contexto: Necesitas calcular métricas de cada batch
Tarea:
1. Crea Service app/Services/GpsAnalysisService.php
2. Métodos:
   - calculateDistance(points): Haversine formula, total km
   - calculateDuration(points): time en horas
   - calculateSpeed(points): promedio y máximo
   - detectStops(points, minSeconds=60): array de paradas
3. Job ProcessGpsBatch que llama al service
4. Tests unitarios
Reporta: métricas calculadas, job ejecuta, tests 100%
```

### FASE 3.1: GpsAnalysis Visualization
```
Contexto: Necesitas mostrar datos en UI
Tarea:
1. Crea componente Map.jsx con Leaflet
2. Muestra ruta GPS en mapa
3. Tabla con puntos GPS (paginated)
4. Gráfico de velocidad vs tiempo (Chart.js)
5. Card con métricas (distancia, velocidad promedio, etc)
Reporta: mapa carga, datos visuales, performance OK
```

### FASE 4: Documentación & Testing
```
Contexto: Final de desarrollo, necesitas cobertura de tests
Tarea:
1. Ejecuta ./vendor/bin/pest
2. Cubre tests faltantes (auth, gps-crud, analysis)
3. Genera reporte de cobertura
4. Documenta API en docs/API.md
5. Crea docs/DAILY_YYYY-MM-DD.md del proyecto
Reporta: cobertura X%, tests verdes, documentación lista
```

---

## 🚀 Cómo Usarlas

**Opción 1: Copia el comando entero**
```
[pega el comando de FASE X]
```
Presiona Enter y espera el resultado.

**Opción 2: Usa un alias (opcional)**
Si quieres, agrega a tu shell:
```bash
alias fase='echo "Ejecutando fase..."'
```

---

## ✅ Checklist de Control

Para cada fase completada:
- [ ] Ejecuté la fase
- [ ] Code-auditor revisó (sin critical/high findings)
- [ ] Actualicé PROGRESS.md
- [ ] Probé manualmente (si aplica)
- [ ] Siguiente fase lista

---

## 📊 Orden Recomendado

1. **FASE 1.0** — PHP (bloqueante)
2. **FASE 1.1 → 1.2** — Auth & Initial data
3. **FASE 2.0 → 2.1 → 2.2** — GPS core
4. **FASE 2.3 → 3.0 → 3.1** — API & Visualization
5. **FASE 4** — Testing & Docs

Ejecuta en este orden. No saltes fases.