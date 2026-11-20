#!/bin/sh
set -e

echo "=== [GPS Solutions] Iniciando contenedor de aplicacion ==="

# 1. Verificar y preparar .env
if [ ! -f /var/www/html/.env ]; then
    echo ">> Creando .env desde .env.example..."
    cp /var/www/html/.env.example /var/www/html/.env
fi

# 2. Asegurar directorios de almacenamiento y logs
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs \
         /var/www/html/storage/app/public \
         /var/www/html/bootstrap/cache \
         /var/log/supervisor

# Limpiar caches de bootstrap antes de cualquier comando de artisan
rm -f /var/www/html/bootstrap/cache/*.php

# 3. Generar APP_KEY si no esta configurada
if [ -z "$APP_KEY" ] && ! grep -q "^APP_KEY=base64:" /var/www/html/.env; then
    echo ">> Generando APP_KEY..."
    php artisan key:generate --force
fi

# 4. Esperar a que la base de datos MySQL este lista
echo ">> Comprobando conexion a MySQL ($DB_HOST:$DB_PORT)..."
max_retries=30
count=0

until php -r "
try {
    \$host = getenv('DB_HOST') ?: '127.0.0.1';
    \$port = getenv('DB_PORT') ?: '3306';
    \$db   = getenv('DB_DATABASE') ?: 'gps_solutions';
    \$user = getenv('DB_USERNAME') ?: 'root';
    \$pass = getenv('DB_PASSWORD') ?: '';
    \$pdo  = new PDO(\"mysql:host={\$host};port={\$port};dbname={\$db}\", \$user, \$pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3
    ]);
    exit(0);
} catch (Throwable \$e) {
    exit(1);
}
"; do
    count=$((count + 1))
    if [ $count -ge $max_retries ]; then
        echo "!! ERROR: No se pudo conectar a la base de datos despues de $max_retries intentos."
        exit 1
    fi
    echo ">> Base de datos no disponible todavia. Reintentando ($count/$max_retries)..."
    sleep 2
done

echo ">> Base de datos MySQL conectada exitosamente."

# 5. Descubrimiento de paquetes de Laravel
echo ">> Ejecutando descubrimiento de paquetes..."
php artisan package:discover --ansi

# 6. Enlace simbolico para storage
echo ">> Creando symlink para storage..."
php artisan storage:link --force || true

# 7. Migraciones y Seeders
echo ">> Ejecutando migraciones de base de datos..."
php artisan migrate --force

echo ">> Ejecutando seeders iniciales..."
php artisan db:seed --force

# 8. Optimizacion y cache de Laravel
echo ">> Generando cache de configuracion, rutas y vistas..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 9. Ajuste final de permisos
echo ">> Ajustando permisos de storage y bootstrap/cache..."
mkdir -p /var/www/html/storage/framework/{sessions,views,cache} /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/log/supervisor
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

echo "=== [GPS Solutions] Aplicacion lista para recibir peticiones ==="

# Si se pasan comandos personalizados (ej. tinker, bash), ejecutarlos
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

# Por defecto, iniciar supervisord (php-fpm, nginx, worker)
exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/supervisord.conf
