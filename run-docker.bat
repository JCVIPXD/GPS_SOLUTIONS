@echo off
setlocal enabledelayedexpansion
title GPS Solutions - Inicio Rapido con Docker

echo ================================================================
echo           GPS SOLUTIONS - INICIO RAPIDO CON DOCKER
echo ================================================================
echo.

:: 1. Verificar si Docker esta instalado y en ejecucion
echo [1/3] Verificando estado de Docker Desktop...
docker info >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo.
    echo [ERROR] Docker no esta iniciado o no esta instalado.
    echo Por favor, asegurate de abrir "Docker Desktop" y esperar a que este listo.
    echo.
    pause
    exit /b 1
)
echo [OK] Docker se encuentra en ejecucion.
echo.

:: 2. Construir e iniciar contenedores
echo [2/3] Levantando servicios (app + db MySQL 8.0)...
docker compose up -d --build
if %ERRORLEVEL% NEQ 0 (
    echo.
    echo [ERROR] Ocurrio un error al levantar los contenedores.
    echo Revisa la salida anterior para mas detalles.
    echo.
    pause
    exit /b 1
)
echo [OK] Contenedores levantados exitosamente.
echo.

:: 3. Mostrar resumen de acceso y credenciales
echo [3/3] Servicios configurados y listos.
echo.
echo ================================================================
echo                     ACCESO A LA APLICACION
echo ================================================================
echo   URL Aplicacion:       http://localhost:8000
echo   Usuario Admin:        admin@gpssolutions.pe
echo   Password Admin:       admin123456
echo.
echo   MySQL Host (Host):    127.0.0.1:3307
echo   MySQL Database:       gps_solutions
echo   MySQL Usuario:        gps_user
echo   MySQL Password:       gps_password
echo ================================================================
echo.

:: 4. Opciones interactivas
set /p OPEN_BROWSER="Deseas abrir la aplicacion en tu navegador ahora? (S/n): "
if /i "%OPEN_BROWSER%"=="S" (
    start http://localhost:8000
) else if "%OPEN_BROWSER%"=="" (
    start http://localhost:8000
)

echo.
echo Para ver los logs en vivo, ejecuta: docker compose logs -f app
echo Para detener los contenedores:      docker compose down
echo.
pause
