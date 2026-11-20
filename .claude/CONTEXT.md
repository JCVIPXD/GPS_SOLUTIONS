# Documento migrado

El contexto operativo y técnico actual se encuentra en [`docs/ESTADO_PROYECTO.md`](../docs/ESTADO_PROYECTO.md).

Este archivo queda como referencia histórica para compatibilidad. En particular, sus referencias a PHP 8.2.12 y a migraciones/seeders pendientes están obsoletas.

---

# Contexto Crítico - GPS SOLUTIONS (histórico)

**Fecha**: 2026-07-16  
**Usuario**: JUAN CARLOS (JCTS0714)  
**Email**: pruebacuentas0714@gmail.com

---

## 🏗️ Stack Técnico

```
Backend:  Laravel 13.8 + Inertia.js 3.1
Frontend: React (Inertia components)
Database: MySQL (XAMPP)
Auth:     Laravel Breeze + Spatie Permissions ^8.0
Testing:  PHPUnit 12.5.12 (Pest opcional)
```

**Requisitos**:
- PHP: ^8.3 (actualmente 8.2.12 ⚠️)
- Node: ^18 (para Inertia/React)

---

## ⚠️ Decisiones Críticas Tomadas

### 1. Autorización: Spatie Permissions
**Por qué**: Manejo flexible de roles y permisos sin duplicar lógica  
**Impacto**: Todos los controllers deben usar `authorize()` con Policies

### 2. Authentication: Laravel Breeze
**Por qué**: Setup rápido, integración nativa con Inertia  
**Impacto**: Rutas en `routes/auth.php` y middleware en `HandleInertiaRequests`

### 3. Frontend: Inertia.js
**Por qué**: SPA con estructura Laravel, sin API REST separada  
**Impacto**: Controllers retornan `inertia()` en vez de JSON
**Ruta**: `resources/js/Pages/`, `resources/js/Components/`

### 4. Database Seeding
**Por qué**: Roles/permisos iniciales en seeders, no hardcodeados  
**Impacto**: Seeders deben ejecutarse DESPUÉS de migraciones

### 5. Auditoría: Observer Pattern
**Por qué**: Auditar cambios automáticamente sin lógica en controllers  
**Impacto**: `app/Observers/` monitorea eventos de modelos

---

## 🔴 BLOQUEANTE CRÍTICO

### PHP Version Mismatch
```
Requerido: PHP ^8.3
Actual:   PHP 8.2.12
Symptom:  composer platform_check: "Your Composer dependencies require 
          a PHP version >= 8.4.1"
Status:   BLOQUEA EJECUCIÓN DE ARTISAN
```

**Solución**: 
1. Actualizar PHP en XAMPP a 8.4.1+
2. Verificar con `php --version`
3. Reintentar `php artisan` comandos

---

## 📁 Archivos Críticos (Path de referencia)

### Models (app/Models/)
- `User.php` — Auth user + empresa_id + HasRoles
- `Empresa.php` — Entidad principal, múltiples usuarios
- `GpsBatch.php` — Lotes de archivos GPS a procesar
- `GpsAnalysis.php` — Resultados del análisis
- `AuditLog.php` — Registro de cambios

### Controllers (app/Http/Controllers/)
- `GpsBatchController.php` — CRUD para batches (INCOMPLETO)
- `Auth/` — Login/Register/Logout (heredado de Breeze)

### Routes
- `routes/web.php` — Rutas web (1007 líneas, requiere revisar)
- `routes/auth.php` — Rutas de auth (NUEVO)

### Middleware & Configuration
- `app/Http/Middleware/HandleInertiaRequests.php` — Props compartidas Inertia
- `config/permission.php` — Configuración de Spatie
- `bootstrap/app.php` — Bootstrap personalizado

### Frontend (resources/js/)
- `Components/Navigation/Navbar.jsx` — Header principal
- `Components/Navigation/Sidebar.jsx` — Menú lateral
- `Pages/Auth/Login.jsx` — Página de login
- `Pages/` — (Resto por crear)

### Tests
- `tests/Feature/AuthFlowTest.php` — NUEVO
- `tests/Feature/ExampleTest.php` — (REQUIERE ACTUALIZAR)

### Seeders (database/seeders/)
- `DatabaseSeeder.php` — Entry point
- `RolePermissionSeeder.php` — NUEVO (roles/permisos)
- `EmpresaAdminSeeder.php` — NUEVO (empresa + user admin)

### Migrations (database/migrations/)
- `2026_06_16_040052_create_gps_batches_tables.php`
- `2026_06_16_045357_create_permission_tables.php`
- `2026_06_16_045407_create_empresas_table.php`
- `2026_06_16_045408_add_auth_and_empresa_fields_to_users_table.php`
- `2026_06_16_045408_create_audit_logs_table.php`

---

## 👥 Roles & Permisos (Diseño)

```
ROLES:
├── admin        (superuser, todo)
├── gerente      (manager, gestión de empresa)
└── operador     (operator, solo lectura + upload GPS)

PERMISOS (por definir en seeder):
├── view-dashboard
├── manage-empresas
├── manage-usuarios
├── upload-gps
├── view-analysis
└── manage-audit-logs
```

---

## 🎯 Variables de Configuración Importante

| Variable | Valor | Notas |
|----------|-------|-------|
| `APP_DEBUG` | true (dev) | Cambiar a false en prod |
| `DB_CONNECTION` | mysql | XAMPP default |
| `DB_HOST` | 127.0.0.1 | Local XAMPP |
| `DB_DATABASE` | gps_solutions | Crear en phpMyAdmin |
| `PERMISSION_CACHE` | true | Spatie optimization |

---

## 🔄 Flujo de Trabajo Configurado

**Agentes utilizados**:
1. `laravel-writer` (Sonnet) — implementación
2. `code-auditor` (Opus) — revisión

**Ciclo automático**:
- Leer IMPLEMENTATION.md
- Ejecutar siguiente step
- Auditar cambios
- Actualizar PROGRESS.md
- Iterar

**Cache activado**: Sí (primeras 1024+ tokens de contexto)

---

## 📋 Checklist de Inicialización

- [ ] Actualizar PHP a 8.4.1
- [ ] Crear BD `gps_solutions` en MySQL
- [ ] Ejecutar `php artisan migrate`
- [ ] Ejecutar `php artisan db:seed --class=RolePermissionSeeder`
- [ ] Ejecutar `php artisan db:seed --class=EmpresaAdminSeeder`
- [ ] Ejecutar `npm install && npm run dev`
- [ ] Probar login en `http://localhost/GPS_SOLUTIONS/login`
- [ ] Verificar sidebar y navbar cargan correctamente

---

## 🚨 Conocimientos a Recordar

- **Mass Assignment**: User y Empresa tienen `#[Fillable(...)]` → revisar en cada create/update
- **Soft Deletes**: User usa SoftDeletes → cambiar scopes si necesario
- **Relations**: User → Empresa (BelongsTo), Empresa → Users (HasMany)
- **Inertia Props**: HandleInertiaRequests establece auth, empresa, permisos globales
- **Policy Authorization**: Todos los métodos sensibles deben llamar `authorize()`

---

## 📋 Ciclo de Documentación Diaria

**Obligatorio al finalizar cada jornada**:
1. Actualizar PROGRESS.md con cambios reales
2. Crear resumen técnico del día en `docs/DAILY_<YYYY-MM-DD>.md`:
   - Qué se completó (modelos, controllers, features)
   - Qué se encontró/aprendió (patterns, gotchas)
   - Bloqueantes actuales
   - Siguiente step
3. Actualizar IMPLEMENTATION.md si el plan cambió

**Formato mínimo**:
```markdown
# Daily Summary - 2026-07-16

## Completado
- Feature X
- Bug fix Y

## Aprendizajes
- Descubrimiento Z

## Bloqueantes
- Issue A

## Próximo
- Step B
```

---

## 📞 Contacto & Documentación

- **Documentación del proyecto**: CLAUDE.md
- **Plan detallado**: IMPLEMENTATION.md
- **Historial**: PROGRESS.md
- **Este archivo**: CONTEXT.md
- **Resumen diario**: `docs/DAILY_*.md`
