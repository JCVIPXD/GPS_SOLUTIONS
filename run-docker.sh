#!/usr/bin/env bash
set -e

echo "================================================================"
echo "          GPS SOLUTIONS - INICIO RAPIDO CON DOCKER"
echo "================================================================"
echo ""

# 1. Verificar si Docker está instalado y en ejecución
echo "[1/3] Verificando estado de Docker..."
if ! docker info >/dev/null 2>&1; then
    echo ""
    echo "[ERROR] Docker no está iniciado o no está instalado."
    echo "Por favor, inicia Docker / Docker Desktop y vuelve a intentarlo."
    echo ""
    exit 1
fi
echo "[OK] Docker se encuentra en ejecución."
echo ""

# 2. Construir e iniciar contenedores
echo "[2/3] Levantando servicios (app + db MySQL 8.0)..."
docker compose up -d --build

echo "[OK] Contenedores levantados exitosamente."
echo ""

# 3. Mostrar resumen de acceso y credenciales
echo "[3/3] Servicios configurados y listos."
echo ""
echo "================================================================"
echo "                    ACCESO A LA APLICACION"
echo "================================================================"
echo "  URL Aplicacion:       http://localhost:8000"
echo "  Usuario Admin:        admin@gpssolutions.pe"
echo "  Password Admin:       admin123456"
echo ""
echo "  MySQL Host (Host):    127.0.0.1:3307"
echo "  MySQL Database:       gps_solutions"
echo "  MySQL Usuario:        gps_user"
echo "  MySQL Password:       gps_password"
echo "================================================================"
echo ""
echo "Comandos utiles:"
echo "  Ver logs en vivo:     docker compose logs -f app"
echo "  Detener servicios:    docker compose down"
echo "  Entrar al contenedor: docker compose exec app bash"
echo "================================================================"
