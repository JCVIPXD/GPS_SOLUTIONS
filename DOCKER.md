# 🐳 Guía de Despliegue y Uso con Docker - GPS Solutions

Esta guía detalla la arquitectura, el arranque rápido y los comandos de operación para ejecutar el ERP **GPS Solutions** en un entorno de contenedores optimizado para producción o desarrollo local.

---

## 🏗️ Arquitectura de Contenedores

La infraestructura en Docker está diseñada con una arquitectura multi-servicio desacoplada y multi-stage:

```
[ Cliente / Navegador ]
          │ (Puerto 8000)
          ▼
┌───────────────────────────────────────────────────────────┐
│ Contenedor: gps_solutions_app                             │
│                                                           │
│  ┌──────────────┐         FastCGI        ┌──────────────┐ │
│  │    Nginx     │ ─────────────────────> │  PHP 8.4 FPM │ │
│  │  (Puerto 80) │                        │127.0.0.1:9000│ │
│  └──────────────┘                        └──────────────┘ │
│         │                                        │        │
│         │ Servir Assets                          │        │
│         ▼                                        ▼        │
│  [ React / Vite Assets ]                  [ Laravel 13 ]  │
│                                                  │        │
│  ┌───────────────────────────────────────────────┴──────┐ │
│  │ Supervisor Daemon:                                   │ │
│  │  • php-fpm (gestor de procesos PHP)                  │ │
│  │  • nginx (servidor web HTTP)                         │ │
│  │  • queue:work (procesador de colas en background)    │ │
│  └──────────────────────────────────────────────────────┘ │
└─────────────────────────────┬─────────────────────────────┘
                              │ Red interna: gps_network
                              ▼ (Puerto 3306 interno)
┌───────────────────────────────────────────────────────────┐
│ Contenedor: gps_solutions_db (MySQL 8.0)                  │
│                                                           │
│  • Base de datos: gps_solutions                           │
│  • Expuesto al host en: 127.0.0.1:3307                    │
│    (Evita conflictos con XAMPP / MySQL local en 3306)     │
│  • Volumen persistente: gps_db_data                       │
│  • Healthcheck activo con mysqladmin ping                 │
└───────────────────────────────────────────────────────────┘
```

---

## 🚀 Requisitos Previos

1. **Docker Desktop** (Windows / macOS) o **Docker Engine + Docker Compose** (Linux).
2. En Windows, asegúrate de tener activado el backend de **WSL2**.
3. Docker Desktop debe estar iniciado antes de ejecutar los comandos o scripts.

---

## ⚡ Inicio Rápido (1-Click)

### En Windows:
Haz doble clic en el archivo o ejecútalo desde PowerShell / CMD:
```bat
run-docker.bat
```

### En Linux / macOS:
Otorga permisos de ejecución e inicia el script:
```bash
chmod +x run-docker.sh
./run-docker.sh
```

### O mediante Docker Compose estándar:
```bash
docker compose up -d --build
```

---

## 🔑 Credenciales y Accesos

| Servicio | URL / Host | Usuario / Email | Contraseña | Notas |
| :--- | :--- | :--- | :--- | :--- |
| **Aplicación Web** | [http://localhost:8000](http://localhost:8000) | `admin@gpssolutions.pe` | `admin123456` | Acceso con rol de Administrador total |
| **MySQL (desde el Host)** | `127.0.0.1:3307` | `gps_user` | `gps_password` | Para DBeaver, TablePlus, phpMyAdmin o Workbench |
| **MySQL (Root desde Host)** | `127.0.0.1:3307` | `root` | `gps_root_password` | Acceso administrativo a la BD |
| **MySQL (red interna app)**| `db:3306` | `gps_user` | `gps_password` | Comunicación directa entre contenedores |

---

## ⚙️ Automatización del Entrypoint

El contenedor de la aplicación incluye un script inteligente (`docker/entrypoint.sh`) que realiza las siguientes operaciones en orden en cada arranque:

1. **Configuración de entorno:** Verifica la existencia de `.env`, creándolo a partir de `.env.example` si fuera necesario.
2. **Generación de APP_KEY:** Genera automáticamente la clave de cifrado si no está configurada.
3. **Verificación de Base de Datos:** Realiza un bucle de reintentos mediante PHP PDO hasta confirmar que el contenedor `db` esté completamente listo para aceptar conexiones.
4. **Storage Link:** Ejecuta `php artisan storage:link --force`.
5. **Migraciones:** Ejecuta `php artisan migrate --force` para sincronizar el esquema.
6. **Seeders:** Ejecuta `php artisan db:seed --force` garantizando la creación de roles, permisos y el usuario Administrador inicial.
7. **Caché y Optimización:** Ejecuta `config:cache`, `route:cache` y `view:cache` para máximo rendimiento.
8. **Permisos:** Ajusta los propietarios y permisos (`www-data`) en `storage/` y `bootstrap/cache/`.
9. **Supervisión:** Inicia Supervisord para gestionar concurrentemente Nginx, PHP-FPM y el Worker de colas.

---

## 🛠️ Comandos Útiles de Gestión

### Ver logs en tiempo real
```bash
# Todos los servicios
docker compose logs -f

# Solo la aplicación (Nginx, PHP, Colas)
docker compose logs -f app

# Solo la base de datos MySQL
docker compose logs -f db
```

### Ejecutar comandos Artisan dentro del contenedor
```bash
# Estado de migraciones
docker compose exec app php artisan migrate:status

# Ejecutar Tinker
docker compose exec app php artisan tinker

# Limpiar todas las cachés
docker compose exec app php artisan optimize:clear

# Ejecutar suite de pruebas PHPUnit
docker compose exec app php artisan test
```

### Acceder a la terminal del contenedor
```bash
docker compose exec app bash
```

### Detener los servicios
```bash
# Detener contenedores manteniendo datos intactos
docker compose down

# Detener contenedores y ELIMINAR volúmenes de datos (reset total)
docker compose down -v
```

### Reconstruir tras cambios en dependencias o Dockerfile
```bash
docker compose up -d --build
```

---

## ❓ Solución de Problemas Comunes (FAQ)

### 1. ¿El puerto 8000 o 3307 ya está en uso?
Si tienes otra aplicación ocupando estos puertos, edita el mapeo en `docker-compose.yml`:
```yaml
ports:
  - "8080:80"   # Cambia 8000 por 8080 en el servicio app
```
o para MySQL:
```yaml
ports:
  - "3308:3306" # Cambia 3307 por 3308 en el servicio db
```

### 2. ¿No conecta a MySQL al iniciar?
El contenedor `app` espera hasta 60 segundos a que MySQL termine su inicialización inicial. Si es la primera vez que se levanta MySQL, la creación de schemas y usuarios puede tardar unos segundos extra. Revisa los logs con `docker compose logs -f db`.

### 3. ¿Cómo restablecer la base de datos a un estado limpio desde cero?
Ejecuta:
```bash
docker compose down -v
docker compose up -d --build
```
Esto borrará el volumen `gps_db_data` y volverá a crear la base de datos limpia con todas las migraciones y seeders automáticos.

---

## 📦 Estructura de Archivos Docker

```
GPS_SOLUTIONS/
├── .dockerignore                     # Exclusiones para build liviano
├── Dockerfile                        # Multi-stage build (Node 22 + Composer 2 + PHP 8.4 FPM)
├── docker-compose.yml                # Orquestación de app y MySQL 8.0
├── run-docker.bat                    # Script 1-click para Windows
├── run-docker.sh                     # Script 1-click para Linux/Mac
├── DOCKER.md                         # Esta documentación
└── docker/
    ├── entrypoint.sh                 # Script de inicialización y migración automática
    ├── nginx/
    │   └── default.conf              # Configuración virtualhost Nginx FastCGI
    ├── php/
    │   ├── php.ini                   # Directivas de producción PHP 8.4
    │   └── opcache.ini               # Optimización OPcache
    └── supervisor/
        └── supervisord.conf          # Configuración Nginx + FPM + Queue Worker
```
