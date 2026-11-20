# Documentación de GPS SOLUTIONS

Esta carpeta es la **única fuente de documentación vigente** del proyecto.

## Punto de entrada

- [Estado del proyecto](ESTADO_PROYECTO.md): estado real verificado, arquitectura, alcance funcional, riesgos y plan priorizado.
- [Inicialización en una PC nueva](GUIA_INICIALIZACION_NUEVA_PC.md): requisitos y comandos de puesta en marcha.

## Historial

Los documentos `DAILY_*` son bitácoras de sesiones previas. Sirven como contexto histórico, pero no sustituyen al estado maestro.

- `DAILY_2026-07-16.md`
- `DAILY_2026-07-16_SESSION3_FINAL.md`
- `DAILY_2026-07-23.md`

Los archivos bajo `.claude/` permanecen únicamente por compatibilidad con herramientas antiguas. Sus archivos de seguimiento ahora redirigen a esta carpeta.

## Mantenimiento

Al cerrar cada sesión de desarrollo:

1. Actualizar `ESTADO_PROYECTO.md` con cambios reales y verificables.
2. Crear, si aporta valor, una bitácora `DAILY_YYYY-MM-DD.md` con el detalle histórico.
3. Ejecutar como mínimo `php artisan test` y, si hubo cambios frontend, `npm run build`; registrar el resultado en el estado maestro.
