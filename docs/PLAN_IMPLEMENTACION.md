# PLAN DE IMPLEMENTACION ACTUAL - SISTEMA ERP GPS EMPRESARIAL
### Version 2.0 | Fecha: 31/05/2026

---

## 1. OBJETIVO DEL DOCUMENTO

Este documento unifica y reemplaza los lineamientos dispersos de planificacion del proyecto. A partir de ahora, este es el plan maestro vigente para el desarrollo del sistema ERP GPS empresarial.

La decision tecnica confirmada por el cliente es:

- Backend: Laravel 13
- Frontend: React
- Puente full stack: Inertia.js
- Base de datos: MySQL 8+
- Estilo de trabajo: monolito moderno con frontend desacoplado por capas dentro del mismo proyecto Laravel

Este enfoque reduce complejidad operativa, facilita mantenimiento y evita separar innecesariamente frontend y backend en dos aplicaciones distintas.

---

## 2. DECISION TECNICA OFICIAL

### 2.1 Stack aprobado

| Capa | Tecnologia | Motivo |
|------|------------|--------|
| Backend | Laravel 13 | Framework principal, maduro, escalable, seguro |
| Frontend | React 19 | UI moderna, componentes reutilizables, buen ecosistema |
| Integracion | Inertia.js | Evita complejidad de una SPA API-first completa y mantiene flujo tipo app |
| Estilos | Tailwind CSS + componentes propios | Velocidad de desarrollo y consistencia visual |
| Estado y data fetching | TanStack Query + formularios controlados | Manejo limpio de estados remotos y formularios |
| Base de datos | MySQL 8+ | Compatibilidad, rendimiento y facilidad operativa |
| Autenticacion | Laravel Breeze o starter con Inertia/React | Base rapida y mantenible |
| Roles y permisos | Spatie Laravel Permission | Control granular por modulo y accion |
| Auditoria | Observers + tabla audit_logs + eventos de dominio | Trazabilidad total |
| Reportes PDF | DomPDF o Snappy | Contratos, certificados y reportes |
| Exportaciones | Laravel Excel | Reportes Excel empresariales |
| Alertas programadas | Scheduler + colas | Vencimientos, mora, renovaciones |
| IA | OpenAI SDK para Laravel | Consultas operativas y resumenes |

### 2.2 Descartado oficialmente

- Blade + Livewire como arquitectura principal
- PHP puro MVC manual
- Frontend separado consumiendo API desde otra aplicacion como primera fase

Estas opciones se descartan para no duplicar mantenimiento ni abrir complejidad innecesaria en despliegue, autenticacion y flujo de trabajo.

---

## 3. ESTADO ACTUAL Y DIRECCION DEL PROYECTO

Actualmente el workspace contiene un frontend en React con Vite y modulos funcionales ya organizados por dominio. Ese trabajo no se pierde: se reutiliza como base visual y funcional para migrarlo a una estructura Laravel 13 + Inertia.

### 3.1 Criterio de migracion

- Se conserva la logica de UI ya valida para el cliente.
- Se adapta la navegacion a Inertia en lugar de mantener una SPA totalmente separada.
- Se centraliza autenticacion, autorizacion, validaciones y reglas de negocio en Laravel.
- Se migra progresivamente cada modulo al nuevo backend, sin rehacer el proyecto desde cero visualmente.

### 3.2 Regla de entorno local en Windows

Para evitar mezclar el frontend actual con el nuevo backend, la implementacion local debe seguir esta regla:

- El proyecto React actual se conserva temporalmente como fuente de UI y referencia funcional.
- Laravel 13 no debe instalarse encima de esta carpeta actual.
- El nuevo proyecto Laravel 13 debe crearse en una carpeta hermana, por ejemplo `C:\xampp\htdocs\ProyectoCliente2-app`.
- El runtime PHP debe venir de Herd o de una instalacion standalone de PHP 8.4 o superior.
- MySQL puede seguir siendo el de XAMPP sin problema.

Esquema recomendado:

```text
C:\xampp\htdocs\ProyectoCliente2       -> frontend actual de referencia
C:\xampp\htdocs\ProyectoCliente2-app   -> Laravel 13 + Inertia + React
MySQL                                    -> servicio de XAMPP
PHP 8.4+                                 -> Herd o instalacion standalone
```

La meta no es mantener dos sistemas en produccion, sino usar el frontend actual como base de migracion mientras el proyecto definitivo se construye correctamente en Laravel.

---

## 4. ALCANCE FUNCIONAL CONSOLIDADO

El sistema debe cubrir estos modulos en una sola plataforma integrada:

1. Autenticacion y seguridad
2. Dashboard gerencial y operativo
3. Clientes
4. Vehiculos GPS
5. Pagos
6. Renovaciones
7. Congelamiento y reactivacion de servicio
8. Historial tecnico
9. Incidencias
10. Mantenimientos
11. Videovigilancia vehicular
12. Inventario y movimientos de stock
13. Contratos
14. Certificados
15. Auditoria integral
16. Reportes y exportaciones
17. IA para consultas operativas

### 4.1 Objetivos funcionales obligatorios

- Control total del expediente vehicular.
- Calculo automatico de vigencias, vencimientos, renovaciones, deuda y mora.
- Historial completo e inmutable de cambios tecnicos, comerciales y financieros.
- Gestion de videovigilancia como servicio adicional integrado al costo del vehiculo.
- Inventario conectado a instalaciones, cambios de equipo y bajas.
- Alertas automaticas de vencimiento y suspension.
- Reportes financieros, tecnicos y gerenciales.

---

## 5. ARQUITECTURA RECOMENDADA

La arquitectura objetivo sera la siguiente:

```text
Usuario
  -> React + Inertia.js
  -> Laravel Controllers / Actions
  -> Services de dominio
  -> Repositories / Query layer
  -> Eloquent Models
  -> MySQL 8+
  -> Jobs / Scheduler / Events / Notifications
```

### 5.1 Principios de arquitectura

- Un solo proyecto Laravel con frontend React embebido mediante Inertia.
- Logica de negocio fuera de los controladores.
- Reglas criticas centralizadas en servicios de dominio.
- Acceso por roles y permisos en rutas, policies y acciones sensibles.
- Auditoria automatica como responsabilidad transversal.
- Escalabilidad preparada desde el inicio con empresa_id, colas y cache.

---

## 6. ESTRUCTURA DE PROYECTO OBJETIVO

```text
proyecto-cliente2/
├── app/
│   ├── Actions/
│   │   ├── Auth/
│   │   ├── Clientes/
│   │   ├── Vehiculos/
│   │   ├── Pagos/
│   │   ├── Renovaciones/
│   │   ├── Congelamientos/
│   │   ├── Inventario/
│   │   ├── Incidencias/
│   │   ├── Certificados/
│   │   ├── Contratos/
│   │   └── Dashboard/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   │   ├── Auditoria/
│   │   ├── Clientes/
│   │   ├── Vehiculos/
│   │   ├── Pagos/
│   │   ├── Renovaciones/
│   │   ├── Congelamientos/
│   │   ├── Inventario/
│   │   ├── Reportes/
│   │   └── IA/
│   ├── Repositories/
│   ├── Observers/
│   ├── Jobs/
│   ├── Events/
│   └── Notifications/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/
│   ├── js/
│   │   ├── app.jsx
│   │   ├── Layouts/
│   │   ├── Pages/
│   │   │   ├── Auth/
│   │   │   ├── Dashboard/
│   │   │   ├── Clientes/
│   │   │   ├── Vehiculos/
│   │   │   ├── Pagos/
│   │   │   ├── Renovaciones/
│   │   │   ├── Incidencias/
│   │   │   ├── Inventario/
│   │   │   ├── Auditoria/
│   │   │   └── Reportes/
│   │   ├── Components/
│   │   │   ├── Forms/
│   │   │   ├── Tables/
│   │   │   ├── UI/
│   │   │   └── Charts/
│   │   ├── hooks/
│   │   ├── lib/
│   │   └── utils/
│   └── views/
│       └── app.blade.php
├── routes/
│   ├── web.php
│   ├── auth.php
│   └── console.php
├── storage/
│   ├── app/private/contratos/
│   ├── app/private/certificados/
│   └── app/private/evidencias/
└── tests/
    ├── Feature/
    └── Unit/
```

### 6.1 Mapeo con el frontend actual

Los modulos React existentes pueden migrarse casi directamente a `resources/js/Pages` y `resources/js/Components`.

Equivalencias sugeridas:

- `src/pages/Clientes` -> `resources/js/Pages/Clientes`
- `src/pages/Vehiculos` -> `resources/js/Pages/Vehiculos`
- `src/pages/Pagos` -> `resources/js/Pages/Pagos`
- `src/pages/Incidencias` -> `resources/js/Pages/Incidencias`
- `src/components/Layout` -> `resources/js/Layouts`
- `src/components/UI` -> `resources/js/Components/UI`
- `src/components/Forms` -> `resources/js/Components/Forms`
- `src/api` -> reemplazo progresivo por props Inertia, actions y endpoints internos Laravel

---

## 7. MODELO DE DATOS CONSOLIDADO

### 7.1 Tablas principales

```text
users
roles
permissions
empresas
clientes
vehiculos
gps_instalaciones
videovigilancias
pagos
renovaciones
congelamientos
inventario_items
movimientos_stock
incidencias
mantenimientos
contratos
certificados
audit_logs
alertas
observaciones_comerciales
```

### 7.2 Campos clave recomendados por modulo

#### clientes

- empresa_id
- tipo_documento
- numero_documento
- razon_social
- nombre_comercial
- direccion
- telefono
- correo
- contacto_pagos
- estado
- deleted_at

#### vehiculos

- empresa_id
- cliente_id
- placa
- marca
- modelo
- anio
- color
- vin
- motor
- estado_servicio
- tiene_videovigilancia
- deleted_at

#### gps_instalaciones

- vehiculo_id
- imei
- sim
- operador
- tecnologia
- fecha_instalacion
- tipo_vigencia
- periodo_meses
- fecha_vencimiento
- precio_instalacion
- precio_renovacion
- monto_mensual
- monto_anual
- descuento
- cortesia
- tipo_contrato
- observaciones_comerciales

#### videovigilancias

- vehiculo_id
- modelo_mdvr
- cantidad_camaras
- tipo_almacenamiento
- capacidad_almacenamiento
- sim_video
- operador_video
- costo_adicional_mensual

#### pagos

- vehiculo_id
- cliente_id
- tipo_pago
- monto
- banco
- metodo_pago
- numero_operacion
- mes_cobertura
- observacion
- fecha_pago
- user_id

#### renovaciones

- vehiculo_id
- pago_id
- fecha_anterior
- fecha_nueva
- periodo_meses
- monto_base
- monto_videovigilancia
- descuento
- cortesia
- monto_final
- user_id

#### congelamientos

- vehiculo_id
- fecha_inicio
- fecha_fin
- dias_congelados
- motivo
- observacion
- user_id

#### audit_logs

- empresa_id
- tabla
- accion
- registro_id
- campo
- valor_anterior
- valor_nuevo
- observacion
- ip
- user_id
- created_at

### 7.3 Reglas obligatorias de base de datos

- Soft deletes en tablas criticas.
- Claves foraneas obligatorias.
- Indices por placa, IMEI, documento, estado_servicio y fecha_vencimiento.
- `empresa_id` desde la primera version para preparar multiempresa.
- Nada de borrado fisico en informacion financiera, contractual o de auditoria.

---

## 8. REGLAS DE NEGOCIO UNIFICADAS

### 8.1 Vigencia y vencimiento

El sistema debe calcular automaticamente:

- fecha de vencimiento
- proxima renovacion
- dias restantes
- deuda acumulada
- mora automatica
- estado del servicio
- monto exacto de renovacion

Tipos de vigencia soportados:

- mensual
- trimestral
- semestral
- anual
- 13 meses
- personalizado

### 8.2 Estados de servicio

Estados oficiales:

- activo
- por vencer
- vencido
- moroso
- suspendido
- congelado
- baja definitiva

### 8.3 Congelamiento de servicio

Al congelar una unidad, el sistema debe:

- cambiar estado a congelado
- guardar fecha de inicio, motivo y observacion
- detener el conteo de vigencia mientras dure el congelamiento

Al reactivar una unidad, el sistema debe:

- calcular dias congelados exactos
- ampliar fecha de vencimiento en la misma cantidad de dias
- recalcular estado y proxima renovacion
- dejar trazabilidad completa en auditoria e historial financiero

### 8.4 Renovaciones

Cuando el cliente renueva, el sistema debe:

- registrar el pago
- extender la vigencia automaticamente segun el plan contratado
- calcular monto final incluyendo videovigilancia, cortesias y descuentos
- generar nuevo contrato
- generar nuevo certificado
- guardar historial de renovacion
- registrar usuario, fecha, hora e IP

### 8.5 Videovigilancia

Si una unidad tiene videovigilancia:

- se habilitan campos tecnicos adicionales del MDVR
- se suma el costo adicional al monto de renovacion
- se muestra visualmente como servicio complementario en el expediente vehicular

### 8.6 Inventario

Cada instalacion, cambio de equipo o baja debe afectar el stock automaticamente.

Se deben registrar movimientos de:

- entrada
- salida
- instalacion
- devolucion
- garantia
- baja

### 8.7 Auditoria total

Todo cambio relevante debe quedar registrado:

- cambio de GPS
- cambio de IMEI
- cambio de SIM
- cambio de operador
- cambio de placa
- traslado de unidad
- cambio de fechas
- cambio de vigencia
- cambio de renovacion
- congelamiento
- reactivacion
- descuentos
- cortesias
- modificaciones financieras

---

## 9. ROLES DEL SISTEMA

| Rol | Alcance |
|-----|---------|
| Administrador | Acceso total al sistema |
| Soporte Tecnico | Vehiculos, GPS, incidencias, mantenimientos, historial tecnico |
| Cobranza | Clientes, pagos, renovaciones, alertas, reportes financieros |
| Operador | Consulta operativa, seguimiento y lectura controlada |

### 9.1 Reglas de permisos

- Los permisos no deben quedar hardcodeados en frontend.
- Toda accion sensible requiere policy o gate server-side.
- Las vistas deben ocultar acciones no autorizadas, pero la seguridad real vive en backend.

---

## 10. EXPERIENCIA DE USUARIO Y FLUJO OPERATIVO

### 10.1 Criterios UX consolidados

- Navegacion por sidebar modular.
- Dashboard inicial orientado a trabajo real, no solo metricas decorativas.
- Formularios divididos por bloques logicos.
- Busquedas globales por RUC, DNI, nombre, telefono, placa e IMEI.
- Estados del servicio siempre visibles con color, texto y semaforizacion.
- Expediente vehicular como vista central de consulta operativa.
- Confirmaciones claras para acciones criticas.
- Historiales consultables sin perder contexto de la unidad o cliente.

### 10.2 Flujo central esperado

1. Registrar cliente.
2. Registrar vehiculo.
3. Registrar instalacion GPS y, si aplica, videovigilancia.
4. Calcular vencimiento y estado inicial.
5. Registrar pagos y renovaciones.
6. Gestionar congelamientos o incidencias si ocurren.
7. Consultar expediente vehicular unificado.
8. Emitir contratos, certificados y reportes.
9. Auditar cualquier cambio relevante.

---

## 11. ROADMAP ACTUAL DE IMPLEMENTACION

## FASE 0 - REPLANTEAMIENTO TECNICO ✅ COMPLETADA

Objetivo: dejar definida la base real del proyecto con Laravel 13 + React + Inertia.

- ✅ Crear un nuevo proyecto Laravel 13 en carpeta hermana, no sobre esta carpeta React actual.
- ✅ Configurar PHP 8.4+ desde Herd o instalacion standalone.
- ✅ Conectar Laravel al MySQL local de XAMPP.
- ✅ Integrar Inertia.js con React.
- ✅ Migrar el layout actual al stack definitivo.
- ✅ Definir convenciones de carpetas, rutas, policies y servicios.
- ✅ Preparar base de datos y seed inicial de roles.

### Entregables tecnicos minimos de Fase 0

- ✅ Nuevo proyecto Laravel 13 levantando correctamente en Windows.
- ✅ Conexion funcional a MySQL de XAMPP.
- ✅ Inertia + React funcionando con una pagina de prueba.
- ✅ Layout principal migrado desde el frontend actual.
- ✅ Variables de entorno locales documentadas.

## FASE 1 - SEGURIDAD Y BASE DEL SISTEMA

- Autenticacion segura.
- Inicio y cierre de sesion.
- Recuperacion de contrasena.
- Proteccion de rutas.
- Roles y permisos.
- Registro de accesos con IP, fecha y hora.
- Layout base con navbar, sidebar y dashboard inicial.
- Auditoria transversal de acciones criticas.

## FASE 2 - CLIENTES

- CRUD completo.
- Busqueda por RUC, DNI, nombre y telefono.
- Estados de cliente.
- Eliminacion logica.
- Vinculacion con historial comercial y financiero.

## FASE 3 - VEHICULOS GPS

- CRUD vehicular.
- Registro de instalacion GPS.
- Calculo automatico de vigencia, vencimiento y dias restantes.
- Manejo de tecnologia, SIM, operador e IMEI.
- Estados automaticos del servicio.
- Busqueda por placa e IMEI.

## FASE 4 - PAGOS, RENOVACIONES Y CONGELAMIENTO

- Registro de pagos de instalacion y renovacion.
- Renovacion automatica de fechas segun plan.
- Calculo de deuda, mora y alertas.
- Congelamiento y reactivacion con calculo exacto de dias.
- Historial financiero por vehiculo y cliente.

## FASE 5 - VIDEOVIGILANCIA, INVENTARIO Y SOPORTE TECNICO

- Activacion condicional de videovigilancia.
- Suma de costo adicional al servicio.
- Inventario con stock y movimientos.
- Descuento automatico de equipos al instalar.
- Incidencias y mantenimientos con evidencias.

## FASE 6 - DOCUMENTOS Y EXPEDIENTE VEHICULAR

- Generacion automatica de contratos PDF.
- Generacion automatica de certificados PDF.
- Historial anual de certificados.
- Historial de contratos por renovacion.
- Expediente vehicular inteligente de 360 grados.

## FASE 7 - DASHBOARD, REPORTES E IA

- Dashboard gerencial con metricas operativas y financieras.
- Graficos con Chart.js.
- Exportaciones a Excel y PDF.
- Consultas asistidas con IA sobre vencimientos, morosidad, pagos e incidencias.

---

## 12. ORDEN PRACTICO DE DESARROLLO RECOMENDADO

Para evitar retrabajo, este debe ser el orden real de ejecucion:

1. Base Laravel 13 + Inertia + React.
2. Login, roles, permisos y layout.
3. Modelado de base de datos y migraciones.
4. Clientes.
5. Vehiculos y GPS.
6. Pagos y renovaciones.
7. Congelamiento de servicio.
8. Videovigilancia.
9. Inventario.
10. Incidencias y mantenimientos.
11. Auditoria avanzada.
12. Contratos y certificados.
13. Dashboard y reportes.
14. IA operativa.

---

## 13. SEGURIDAD Y CUMPLIMIENTO

Requisitos minimos obligatorios:

- Validacion server-side con Form Requests.
- Sanitizacion de entradas.
- Proteccion CSRF.
- Politica de contrasenas robustas.
- Sesiones seguras con expiracion.
- Policies por modulo y accion.
- Registro de IP en acciones criticas.
- Logs de auditoria inmutables.
- HTTPS obligatorio en produccion.
- Restriccion de acceso a documentos privados mediante backend.

---

## 14. ESCALABILIDAD DESDE EL INICIO

- `empresa_id` en entidades de negocio.
- Colas para alertas, generacion de PDFs y procesos pesados.
- Cache para dashboard y consultas costosas.
- Preparacion para API futura si luego se requiere app movil.
- Backups automaticos programados.
- Paginacion server-side para volumen alto.

---

## 15. COMANDOS BASE DE ARRANQUE

```bash
cd C:\xampp\htdocs
composer create-project laravel/laravel:^13.0 ProyectoCliente2-app
cd ProyectoCliente2-app
composer require inertiajs/inertia-laravel
php artisan inertia:middleware
npm install
npm install react react-dom @inertiajs/react
npm install -D tailwindcss postcss autoprefixer
composer require spatie/laravel-permission
composer require barryvdh/laravel-dompdf
composer require maatwebsite/excel
composer require openai-php/laravel
php artisan migrate
npm run dev
php artisan serve
```

Configuracion local recomendada para `.env` del nuevo proyecto:

```env
APP_NAME="ProyectoCliente2"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=proyectocliente2
DB_USERNAME=root
DB_PASSWORD=
```

Secuencia de migracion recomendada del frontend actual:

1. Levantar Laravel 13 limpio en `ProyectoCliente2-app`.
2. Instalar Inertia + React y validar una pagina de prueba.
3. Copiar el layout actual a `resources/js/Layouts`.
4. Migrar paginas desde `src/pages` hacia `resources/js/Pages` por modulo.
5. Migrar componentes compartidos desde `src/components` hacia `resources/js/Components`.
6. Reemplazar `src/api` por rutas web, controllers, Form Requests y props Inertia.

Si se reutiliza este repositorio como base visual, el trabajo inicial debe enfocarse en mover el frontend existente al arbol `resources/js` del nuevo proyecto Laravel, en lugar de instalar Laravel dentro de esta carpeta actual.

---

## 16. DEFINICION ACTUAL FINAL

La implementacion oficial del proyecto queda definida asi:

- Laravel 13 como nucleo del sistema.
- React como capa de interfaz.
- Inertia.js como integracion principal entre backend y frontend.
- MySQL como base de datos operativa.
- Desarrollo modular por dominios del negocio.
- Auditoria total como requisito no negociable.
- Expediente vehicular como eje del producto.

Este documento sustituye cualquier plan anterior que proponga Blade + Livewire o PHP puro como base principal.

---

_Documento maestro actualizado el 31/05/2026 para el Sistema ERP GPS Profesional Empresarial._