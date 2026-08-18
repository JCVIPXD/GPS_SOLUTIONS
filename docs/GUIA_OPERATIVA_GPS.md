# Guía operativa — flujo GPS

**Estado:** vigente desde 2026-08-18.  
**Ámbito:** operación interna de demostración y soporte técnico.

## Propósito

El sistema separa deliberadamente el negocio del activo técnico:

`Cliente → Vehículo → Instalación GPS → Comisión → Monitoreo`

El GPS es un activo reutilizable. La instalación es el registro comercial/técnico que lo vincula a una unidad y conserva su historial.

## Flujo para entregar una unidad con GPS

### 1. Cliente y vehículo

1. Registra o ubica el cliente.
2. Registra o ubica el vehículo con su placa, marca y modelo.
3. Abre el expediente de la unidad desde **Vehículos GPS**.

> En el entorno actual, la persistencia completa de estas pantallas es el siguiente bloque de trabajo. Para la demostración existen las unidades `DEM-001` a `DEM-004`.

### 2. Preparar la instalación

1. En el expediente, selecciona **Gestionar GPS · Preparar instalación**.
2. La pantalla **Configuración GPS** abre con la unidad preseleccionada.
3. Si el equipo aún no existe, regístralo primero como dispositivo disponible con su IMEI y tipo.

### 3. Asistente de instalación

El asistente pide la información en tres pasos:

1. **Unidad y equipo:** elegir la placa y un GPS disponible.
2. **Conectividad:** registrar SIM/ICCID, operador, tecnología, fecha de instalación y vigencia.
3. **Revisar:** confirmar el resumen antes de guardar.

Si la unidad tiene un GPS vigente, el sistema avisa que será retirado. No se elimina: queda como historial y el nuevo vínculo se crea de forma transaccional.

### 4. Comisión técnica

Tras guardar, el sistema abre **Comisión GPS**. Esta pantalla no confirma la conexión por intuición: usa el último punto GPS real.

- **Reportando:** recibió un punto durante los últimos 15 minutos. La unidad puede pasar a monitoreo.
- **Esperando primera comunicación:** todavía no existe un punto GPS. Revisar alimentación, antenas, SIM/cobertura/APN y que el equipo haya iniciado sesión.
- **Sin comunicación reciente:** existe un punto, pero supera 15 minutos. Revisar conectividad y estado físico antes de entregar el servicio.

La comisión muestra IMEI, batería si el dispositivo la informa, último ping, sesión activa, coordenadas, precisión y velocidad. El botón **Actualizar estado** vuelve a consultar la información actual.

### 5. Monitoreo diario

Selecciona **Ver en monitoreo** o abre **Monitoreo GPS** desde el menú. El mapa refresca los dispositivos cada 15 segundos, muestra la última posición disponible y permite revisar alertas y reportes.

## Datos demo locales

Para recargar los cuatro flujos de demostración:

```powershell
php artisan db:seed --class=DemoGpsFlowSeeder
```

El seeder es idempotente: puede ejecutarse más de una vez sin duplicar clientes, vehículos, instalaciones, sesiones ni puntos del flujo demo.

## Límites actuales

- La ingesta de hardware real requiere diseñar autenticación de dispositivo antes de producción.
- No existe aún la selección de análisis por sesión ni la visualización histórica de rutas/velocidad.
- La creación y edición persistente de Clientes y Vehículos es la siguiente prioridad para que este flujo sea completamente operativo sin depender de datos demo.
