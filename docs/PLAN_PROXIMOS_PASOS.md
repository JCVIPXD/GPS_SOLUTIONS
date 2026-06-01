# Plan de proximos pasos

## Objetivo de este documento

Dejar claro donde continua el equipo a partir del estado actual del proyecto, sin volver a introducir datos ficticios ni rehacer modulos ya estabilizados.

## Punto actual

### Ya resuelto

- Shell principal en Laravel + Inertia funcionando.
- Tema claro/oscuro centralizado en `AppLayout`.
- Sidebar alineado con los modulos activos.
- Dashboard limpiado para no mostrar metricas demo.
- Clientes, Vehiculos, Pagos y Renovaciones en una base visual y funcional utilizable.
- Contratos, Certificados e Inventario convertidos a modulos basicos con alta y edicion ligera.
- Los modulos basicos nuevos usan almacenamiento en sesion como puente temporal para registrar y administrar datos sin migraciones nuevas.
- Repositorio Git inicializado y publicado en GitHub.

### Estado tecnico actual

- Las rutas siguen concentradas en `routes/web.php` con closures.
- `Contratos`, `Certificados` e `Inventario` ya no dependen del placeholder generico de `Modules/VisualIndex`.
- El resto de modulos simples sigue usando la vista generica mientras se prioriza la migracion por capas.
- La build frontend esta validando correctamente con `npm run build`.
- `php artisan` no se puede usar en este entorno actual porque Composer exige PHP `>= 8.4.1` y la maquina esta corriendo PHP `8.2.12`.

## Bloqueadores a resolver primero

### 1. Entorno PHP

Sin resolver esto el equipo no puede validar rutas, migraciones ni flujo Laravel completo.

Acciones:

- Subir PHP local a `8.4.1` o superior.
- Confirmar que CLI y servidor web usan la misma version.
- Ejecutar `composer install` si hace falta revalidar dependencias.
- Validar `php artisan about`, `php artisan route:list` y `php artisan test`.

### 2. Base de datos real

Los modulos ya visuales deben empezar a salir de sesion hacia persistencia real.

Acciones:

- Confirmar credenciales en `.env`.
- Importar o revisar `database/erp_gps_base_mysql8.sql`.
- Verificar tablas reales ya existentes para clientes, vehiculos, pagos, renovaciones y videovigilancia.
- Definir si Contratos, Certificados e Inventario se crean con migraciones nuevas o si se conectan a tablas ya definidas por negocio.

## Orden recomendado de continuacion

## Fase 1. Estabilizar entorno y validacion

Objetivo: volver operativo Laravel completo antes de seguir expandiendo modulos.

Entregables:

- PHP actualizado y funcionando con Artisan.
- `.env` validado contra MySQL real.
- Checklist minima de comandos de validacion documentada.

Definition of done:

- `php artisan route:list` ejecuta sin errores.
- `php artisan test` corre al menos el set basico.
- `npm run build` sigue pasando.

## Fase 2. Consolidar los modulos ya iniciados

Objetivo: evitar abrir mas frentes sin terminar los primeros modulos basicos reales.

Prioridad:

1. Contratos
2. Certificados
3. Inventario

Trabajo esperado:

- Reemplazar almacenamiento en sesion por persistencia real.
- Agregar eliminacion simple o cambio de estado, segun negocio.
- Si negocio lo pide, agregar filtros minimos por estado y busqueda por codigo.
- Mantener el mismo layout compacto, sin inflar UI ni agregar dashboards internos innecesarios.

Definition of done:

- Crear, editar y listar persiste en BD.
- El flujo sobrevive al cerrar sesion o recargar navegador.
- Los mensajes de exito y validacion siguen funcionando.

## Fase 3. Siguiente tanda de modulos simples

Objetivo: seguir con los modulos que menos logica dependen y mas valor visual/operativo aportan.

Orden sugerido:

1. Auditoria
2. Videovigilancia
3. Historial Tecnico
4. Incidencias

Razon del orden:

- `Auditoria` puede arrancar como bitacora administrativa simple.
- `Videovigilancia` puede empezar como configuracion/catalogo por unidad.
- `Historial Tecnico` e `Incidencias` pueden compartir estructura de registro operativo.
- `Cobranza` conviene dejarla despues porque cruza mejor con pagos reales y reglas de negocio.

Para cada modulo nuevo repetir este patron:

1. Sacarlo del placeholder generico.
2. Crear Index + Form compactos.
3. Empezar con CRUD minimo, sin metricas falsas.
4. Validar con `npm run build` antes de abrir otro modulo.

## Fase 4. Refactor backend minimo

Objetivo: bajar la carga de `routes/web.php` antes de que siga creciendo.

Trabajo esperado:

- Mover los modulos nuevos desde closures a controladores simples.
- Reubicar helpers como `gpsSessionCatalog()` y `gpsStoreSessionCatalogRecord()` a una capa mas clara si siguen siendo necesarios.
- Separar rutas por dominio cuando el proyecto ya tenga Artisan operativo.

Definition of done:

- `routes/web.php` deja de ser el unico punto de logica de negocio nueva.
- Cada modulo nuevo tiene una superficie backend mas facil de mantener.

## Fase 5. Cierre de placeholders y limpieza final

Objetivo: que no queden vistas que parezcan demo o incompletas por accidente.

Trabajo esperado:

- Revisar `Modules/VisualIndex` modulo por modulo.
- Mantenerlo solo como puente temporal para los modulos aun no migrados.
- Quitar cualquier texto residual que suene a demo o datos inventados.
- Revisar README y documentacion tecnica del proyecto real, porque el README actual sigue siendo el default de Laravel.

## Backlog inmediato sugerido

Si el equipo va a retomar esto en el siguiente bloque de trabajo, el backlog corto recomendado es:

1. Resolver version de PHP y validar Artisan.
2. Confirmar base real en `.env` e importar datos necesarios.
3. Persistir Contratos a BD.
4. Persistir Certificados a BD.
5. Persistir Inventario a BD.
6. Convertir Auditoria en el siguiente modulo basico real.

## Reglas para continuar sin desalinear el proyecto

- No volver a meter datos ficticios en helpers ni en JSX.
- No reinterpretar pantallas ya compactadas hacia layouts mas inflados.
- Validar cada bloque con `npm run build` inmediatamente despues de editar.
- Si un modulo solo administra datos, empezar por CRUD minimo y no por dashboards secundarios.
- Cuando un modulo ya tenga persistencia real, retirar el almacenamiento en sesion de ese dominio.

## Referencias utiles del estado actual

- Layout y tema: `resources/js/Layouts/AppLayout.jsx`
- Navegacion lateral: `resources/js/Components/Navigation/Sidebar.jsx`
- Placeholder generico temporal: `resources/js/Pages/Modules/VisualIndex.jsx`
- Rutas actuales y modulos basicos: `routes/web.php`
- Contexto de migracion original: `docs/MIGRACION_FRONTEND.md`