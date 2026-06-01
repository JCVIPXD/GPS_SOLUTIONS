# Migracion del frontend actual hacia Laravel + Inertia

## Fuente actual

- Proyecto visual actual: `C:\xampp\htdocs\ProyectoCliente2`
- Nuevo backend base: `C:\xampp\htdocs\GPS_SOLUTIONS`

## Regla principal

No se copia todo el proyecto viejo completo dentro de Laravel.

Solo se migra la capa visual y sus utilidades hacia `resources/js` una vez que el nuevo proyecto tenga React + Inertia instalados.

## Orden correcto

1. Instalar React + Inertia en `GPS_SOLUTIONS`.
2. Crear la estructura `resources/js/Pages`, `resources/js/Components`, `resources/js/Layouts`, `resources/js/hooks`, `resources/js/utils`.
3. Migrar layout global.
4. Migrar componentes compartidos.
5. Migrar paginas por modulo.
6. Reemplazar llamadas de `src/api` por rutas Laravel, controllers y props Inertia.

## Mapeo de carpetas

- `ProyectoCliente2/src/components/Layout` -> `GPS_SOLUTIONS/resources/js/Layouts`
- `ProyectoCliente2/src/components/UI` -> `GPS_SOLUTIONS/resources/js/Components/UI`
- `ProyectoCliente2/src/components/Forms` -> `GPS_SOLUTIONS/resources/js/Components/Forms`
- `ProyectoCliente2/src/pages/Auth` -> `GPS_SOLUTIONS/resources/js/Pages/Auth`
- `ProyectoCliente2/src/pages/Dashboard` -> `GPS_SOLUTIONS/resources/js/Pages/Dashboard`
- `ProyectoCliente2/src/pages/Clientes` -> `GPS_SOLUTIONS/resources/js/Pages/Clientes`
- `ProyectoCliente2/src/pages/Vehiculos` -> `GPS_SOLUTIONS/resources/js/Pages/Vehiculos`
- `ProyectoCliente2/src/pages/Pagos` -> `GPS_SOLUTIONS/resources/js/Pages/Pagos`
- `ProyectoCliente2/src/pages/Renovaciones` -> `GPS_SOLUTIONS/resources/js/Pages/Renovaciones`
- `ProyectoCliente2/src/pages/Incidencias` -> `GPS_SOLUTIONS/resources/js/Pages/Incidencias`
- `ProyectoCliente2/src/pages/Inventario` -> `GPS_SOLUTIONS/resources/js/Pages/Inventario`
- `ProyectoCliente2/src/pages/Reportes` -> `GPS_SOLUTIONS/resources/js/Pages/Reportes`
- `ProyectoCliente2/src/pages/Auditoria` -> `GPS_SOLUTIONS/resources/js/Pages/Auditoria`
- `ProyectoCliente2/src/hooks` -> `GPS_SOLUTIONS/resources/js/hooks`
- `ProyectoCliente2/src/utils` -> `GPS_SOLUTIONS/resources/js/utils`

## No migrar tal cual

- `src/api`: debe desaparecer de forma progresiva y ser reemplazado por backend Laravel.
- `src/main.jsx`: se reemplaza por el bootstrap de Inertia.
- `src/App.jsx`: su rol pasa al layout principal o a la pagina raiz de Inertia.

## Meta practica

El objetivo inicial no es tener todos los modulos migrados, sino dejar operativos primero:

1. layout principal
2. login
3. dashboard
4. clientes
5. vehiculos

Con eso queda montada la base visual para seguir el resto por fases.