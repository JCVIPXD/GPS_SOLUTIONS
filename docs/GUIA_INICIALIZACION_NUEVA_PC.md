# Guía de inicialización del proyecto en una nueva PC

Este documento sirve como referencia rápida para levantar el proyecto en otra computadora, ya sea con Windows, usando el flujo más simple y confiable.

## 1. Requisitos previos

### Software necesario
- Git
- PHP 8.4.x
- Composer 2.x
- Node.js 20.x o 22.x
- npm
- Un servidor de base de datos opcional:
  - Opción recomendada: SQLite (no requiere configuración extra)
  - Opción alternativa: MySQL 8 / MariaDB
- Opcional: XAMPP o Laragon para tener PHP + MySQL localmente

### Extensiones de PHP recomendadas
Asegúrate de tener habilitadas, al menos:
- curl
- dom
- fileinfo
- mbstring
- openssl
- pdo
- pdo_sqlite (si usarás SQLite)
- tokenizer
- xml
- zip

> En Windows, lo más simple suele ser instalar XAMPP o Laragon y verificar que PHP esté en PATH.

---

## 2. Clonar el repositorio

```powershell
git clone <url-del-repo>
cd GPS_SOLUTIONS
```

---

## 3. Crear el archivo de entorno

Copia el archivo de ejemplo:

```powershell
Copy-Item .env.example .env
```

Luego ajusta lo mínimo en el archivo `.env`:

```env
APP_NAME=GPS_SOLUTIONS
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
```

### Opción recomendada: SQLite
```env
DB_CONNECTION=sqlite
```

Asegúrate de que exista el archivo de base de datos:

```powershell
if (!(Test-Path "database/database.sqlite")) {
    New-Item -ItemType File -Path "database/database.sqlite" -Force | Out-Null
}
```

### Opción alternativa: MySQL
Si prefieres MySQL, configura algo como:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gps_solutions
DB_USERNAME=root
DB_PASSWORD=
```

Y crea la base de datos antes de correr las migraciones.

---

## 4. Instalar dependencias PHP

```powershell
composer install
```

Si el proyecto aún no tiene la llave de aplicación:

```powershell
php artisan key:generate
```

---

## 5. Ejecutar migraciones

```powershell
php artisan migrate
```

Si se requiere poblar datos base:

```powershell
php artisan db:seed
```

---

## 6. Instalar dependencias de frontend

```powershell
npm install
```

Para compilar assets del frontend:

```powershell
npm run build
```

---

## 7. Crear enlace de storage (si aplica)

```powershell
php artisan storage:link
```

---

## 8. Levantar el proyecto

### Opción rápida
```powershell
composer run dev
```

Esto intenta iniciar el servidor, la cola de trabajo y Vite en un solo comando.

### Opción manual
Abrir 3 terminales diferentes:

Terminal 1 - servidor web:
```powershell
php artisan serve
```

Terminal 2 - cola de trabajo:
```powershell
php artisan queue:listen --tries=1 --timeout=0
```

Terminal 3 - frontend Vite:
```powershell
npm run dev
```

Luego abrir en el navegador:

```text
http://127.0.0.1:8000
```

---

## 9. Verificación final

Una vez levantado, verifica que:
- La aplicación carga correctamente en el navegador.
- No aparecen errores de base de datos.
- Los assets se cargan sin problemas.
- El login y el flujo principal funcionan.

---

## 10. Problemas comunes

### Error: "No application encryption key has been specified"
Ejecuta:
```powershell
php artisan key:generate
```

### Error: "Class "PDO" not found" o driver de SQLite no disponible
Revisa que la extensión `pdo_sqlite` esté habilitada en PHP.

### Error: "vendor/autoload.php not found"
Ejecuta:
```powershell
composer install
```

### Error: assets/frontend no cargan
Ejecuta:
```powershell
npm install
npm run build
```

### Error al crear la base de datos
Verifica que el archivo `database/database.sqlite` exista o que MySQL esté corriendo y accesible.

---

## 11. Resumen rápido

Si todo está bien instalado, este es el flujo mínimo:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

---

## 12. Sugerencia recomendada para nuevas PCs

Para que el arranque sea lo más simple posible:
- Usa SQLite por defecto.
- Mantén PHP, Composer y Node.js actualizados.
- Usa `composer run dev` para una primera prueba rápida.
- Si el proyecto se comparte entre varios desarrolladores, conviene dejar este documento en el repositorio y actualizarlo cuando cambie la configuración.
