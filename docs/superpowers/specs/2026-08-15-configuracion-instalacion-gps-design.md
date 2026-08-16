# Diseño: Configuración e instalación GPS

**Fecha:** 2026-08-15  
**Estado:** diseño aprobado; pendiente de revisión de esta especificación antes de implementación.  
**Objetivo:** convertir el registro técnico de GPS y su instalación comercial en un flujo operable desde la aplicación, sin romper el módulo de telemetría ya implementado.

## Contexto y problema

El modelo de negocio del ERP define la cadena `Empresa → Cliente → Vehículo → Instalación GPS → Servicio`, mientras el módulo GPS actual implementa `Empresa → GpsDevice → GpsSession → GpsPoint → GpsBatch → GpsAnalysis`.

La tabla de negocio `gps_instalaciones` está definida en `database/erp_gps_base_mysql8.sql`, pero no tiene modelo ni migración Laravel. `GpsDevice` existe y es el registro técnico real del IMEI, pero no está vinculado formalmente con un vehículo o instalación. `GpsSession.vehicle_id` es una referencia de telemetría y no será usada como relación maestra.

## Decisiones

1. `GpsDevice` será el activo técnico: IMEI, tipo de dispositivo, conectividad, batería y último ping.
2. `gps_instalaciones` será el registro de negocio que vincula un GPS con un vehículo, SIM, operador, tecnología, vigencia y condiciones comerciales.
3. Cada instalación tendrá una referencia opcional a `gps_devices.id`. Al registrar o asociar una instalación, el IMEI debe coincidir con el dispositivo enlazado.
4. Una instalación puede cerrarse y conservarse; el reemplazo crea una instalación nueva. La aplicación garantiza en una transacción que un vehículo y un dispositivo tengan como máximo una instalación activa.
5. Los estados técnicos de `GpsDevice` (`active`, `inactive`, `offline`) no se reutilizan como estados comerciales. La instalación tendrá `installed`, `suspended` o `removed` y conservará `es_activa` para compatibilidad con la base heredada.
6. La interfaz puede registrar un dispositivo sin instalarlo. El selector de vehículo es opcional al crear el activo, pero obligatorio al confirmar una instalación.
7. La configuración usará los permisos existentes `vehiculos.ver`, `vehiculos.crear` y `vehiculos.editar`; Administrador y Soporte Técnico podrán administrar. Operador solo podrá consultar si cuenta con `vehiculos.ver`.

## Alcance de la primera entrega

### Persistencia y dominio

- Formalizar en Laravel los esquemas de `clientes`, `vehiculos` y `gps_instalaciones` cuando no existan, preservando tablas importadas desde el SQL legado.
- Crear los modelos `Cliente`, `Vehiculo` y `GpsInstallation`, con relaciones, casts y scope por empresa.
- Extender `gps_instalaciones` con `gps_device_id`, `status` y `removed_at` de forma compatible con instalaciones existentes.
- Migrar la integridad histórica: eliminar la restricción que limita un vehículo o IMEI a una sola fila histórica y controlar una única instalación activa mediante una transacción bloqueada a nivel de vehículo/dispositivo.
- Exponer la instalación vigente desde `GpsDevice` y el dispositivo activo desde `Vehiculo`.

### Aplicación

- Crear un controlador de configuración GPS con rutas Inertia para listar, registrar y editar dispositivos.
- Crear acciones para instalar, suspender y retirar un GPS de un vehículo.
- Crear Form Requests con validación de IMEI, empresa, estado y datos de instalación.
- Añadir una página `Gps/Configuration` con:
  - listado buscable por IMEI, placa y estado;
  - alta de dispositivo sin asignación obligatoria;
  - flujo de instalación sobre un vehículo disponible;
  - visualización de SIM, operador, tecnología, vigencia y estado;
  - retirada controlada que conserva el historial.
- Añadir una entrada de navegación «Configuración GPS» bajo Soporte e Inventario, visible para `vehiculos.ver`.
- Enriquecer `Monitoreo GPS` con placa y estado de instalación cuando el dispositivo esté asociado; los dispositivos sin asignación seguirán pudiendo aparecer si transmiten datos, identificados como «Sin vehículo asignado».

### Pruebas

- Autorización por rol para lectura y administración.
- Aislamiento multiempresa en listados, creación y cambios de estado.
- IMEI único por empresa y coincidencia de IMEI entre dispositivo e instalación.
- Creación de dispositivo sin vehículo.
- Instalación, sustitución y retiro con historial preservado.
- Prevención de dos instalaciones activas para el mismo vehículo o dispositivo.
- Props Inertia de la página y presentación de placa en monitoreo.

## Fuera de alcance

- CRUD completo de Clientes y Vehículos; esta entrega solo los consume como catálogo existente.
- Facturación, pagos, renovaciones, contratos e inventario automatizado.
- Configuración de protocolos físicos, MQTT/TCP, Traccar o autenticación por token para dispositivos externos.
- Gráfico velocidad/tiempo e historial de ruta; continúan dependiendo del endpoint de lotes/análisis por sesión.
- Observer general de auditoría. El historial de instalaciones se garantiza por persistencia; la auditoría transversal será una entrega posterior.

## Flujo de negocio

1. Soporte registra un dispositivo con IMEI, tipo y estado técnico inicial.
2. El equipo aparece como disponible, incluso sin vehículo.
3. Soporte elige un vehículo y registra la instalación con SIM, operador, tecnología, fecha y vigencia.
4. La aplicación cierra de forma transaccional cualquier instalación activa del mismo vehículo o dispositivo antes de abrir la nueva.
5. Monitoreo muestra la placa vinculada cuando exista; la telemetría sigue usando el dispositivo y sus sesiones existentes.
6. Al retirar un GPS, la instalación queda con fecha de retiro y estado `removed`; el dispositivo vuelve a estar disponible para otra instalación.

## Compatibilidad y migración

- Si las tablas ERP ya fueron importadas desde `erp_gps_base_mysql8.sql`, las migraciones no deben recrearlas ni borrar datos.
- El nuevo vínculo `gps_device_id` se añadirá inicialmente como nullable. Las instalaciones existentes podrán asociarse progresivamente por su IMEI desde la pantalla de configuración.
- La migración no alterará los datos financieros/comerciales ya existentes.
- El código seguirá filtrando siempre por `empresa_id`; un usuario nunca podrá consultar ni asociar dispositivos o vehículos de otra empresa.

## Criterios de aceptación

- Administrador o Soporte Técnico pueden crear un GPS, instalarlo, reemplazarlo y retirarlo desde la UI.
- El sistema conserva instalaciones anteriores tras un reemplazo.
- No se puede instalar un dispositivo ajeno, ni duplicar un IMEI en la misma empresa, ni dejar dos instalaciones activas para la misma relación vehículo/dispositivo.
- Operador no puede modificar la configuración.
- La pantalla de monitoreo conserva su funcionamiento y muestra los datos de asignación cuando estén disponibles.
- Las pruebas nuevas pasan junto con la suite existente y el build de Vite se completa.
