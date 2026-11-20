# Proyecto Laravel

<!-- Completa esta sección con datos reales de tu proyecto -->
- Versión de Laravel:
- Versión de PHP:
- Base de datos:
- Testing: Pest / PHPUnit
- Frontend: (Blade / Inertia / Livewire / API only)

## Estructura relevante
- `app/Http/Controllers` — controllers
- `app/Models` — modelos Eloquent
- `app/Services` (si aplica) — lógica de negocio fuera de los controllers
- `routes/web.php` y `routes/api.php`
- `tests/Feature` y `tests/Unit`

## Comandos habituales
- Tests: `./vendor/bin/pest` (o `php artisan test`)
- Formateo: `./vendor/bin/pint`
- Migraciones: `php artisan migrate`

## Flujo de trabajo preferido

1. Para **implementar** código nuevo (features, fixes, refactors),
   delega en el subagente `laravel-writer` (corre en Sonnet 5).
2. Una vez terminada la implementación, antes de considerar la tarea
   cerrada, invoca al subagente `code-auditor` (corre en Opus 4.8) para
   que revise el código en modo solo lectura y reporte problemas de
   seguridad, rendimiento o calidad.
3. Si el `code-auditor` reporta hallazgos críticos o altos, vuelve a
   `laravel-writer` para corregirlos antes de dar la tarea por
   terminada.

No es necesario pedir esto explícitamente en cada mensaje — sigue este
flujo por defecto para cualquier cambio de código no trivial.

## Convenciones del equipo
<!-- Agrega aquí tus propias reglas: estilo de commits, naming, patrones
     preferidos (Actions, DTOs, Repository pattern, etc.) -->
