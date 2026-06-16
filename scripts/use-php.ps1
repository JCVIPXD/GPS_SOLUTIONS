<#
use-php.ps1

Script ligero para alternar la version de PHP en una sesion de PowerShell

Uso basico (sesion actual):
  .\scripts\use-php.ps1 8.4

Para listar versiones disponibles:
  .\scripts\use-php.ps1 list

Para persistir el cambio en la variable `User` PATH (requiere abrir nuevas consolas para ver efecto):
  .\scripts\use-php.ps1 8.4 -Persist

Notas:
- Ajusta las rutas dentro del hashtable `$Versions` segun las carpetas donde tengas PHP instalados.
- El script antepone la carpeta elegida al `PATH` de la sesion actual para que `php` apunte ahi inmediatamente.
- Si usas CMD/Terminal distinto, puedes crear un `use-php.bat` que invoque a `powershell -File`.
#>

param(
    [Parameter(Position = 0, Mandatory = $true)]
    [string]$Version,
    [switch]$Persist
)

Set-StrictMode -Version Latest

# Mapea etiquetas cortas a rutas locales. EDITA estas rutas según tu sistema.
$Versions = @{
    '8.4' = 'C:\php8.4'
    '8.2' = 'C:\php8.2'
    '8.1' = 'C:\php8.1'
    '7.4' = 'C:\php7.4'
}

if ($Version -eq 'list') {
    Write-Host "Versiones conocidas:" -ForegroundColor Cyan
    foreach ($k in $Versions.Keys) {
        $p = $Versions[$k]
        $exists = Test-Path $p
        Write-Host " - $k -> $p`t`[${exists}]"
    }
    return
}

if (-not $Versions.ContainsKey($Version)) {
    Write-Host "Version '$Version' no encontrada en la configuracion. Usa 'list' para ver opciones." -ForegroundColor Yellow
    return 1
}

$phpDir = $Versions[$Version]
if (-not (Test-Path $phpDir)) {
    Write-Host "La carpeta configurada no existe: $phpDir" -ForegroundColor Red
    return 1
}

# Ruta bin que contiene php.exe
$phpBin = $phpDir

# Quitar entradas previas conocidas de PHP del PATH de usuario temporalmente
function Remove-KnownPhpPathsFrom($pathString) {
    $parts = $pathString -split ';' | Where-Object { $_ -ne '' }
    $filtered = $parts | Where-Object { -not ($_ -match '\\php\d') -and -not ($_ -match 'php') }
    return ($filtered -join ';')
}

# PREPENDER para sesion actual
$env:PATH = "$phpBin;{0}" -f $env:PATH

Write-Host "Sesión actual: PHP apuntando a: $phpBin" -ForegroundColor Green

try {
    $phpVer = & php -v 2>$null | Select-Object -First 1
    if ($phpVer) { Write-Host "->`n"; & php -v }
    else { Write-Host "No se pudo ejecutar php en la sesion actual." -ForegroundColor Yellow }
}
catch {
    Write-Host "Error ejecutando php: $_" -ForegroundColor Red
}

if ($Persist) {
    Write-Host "Persistiendo cambio en PATH de usuario (User environment)." -ForegroundColor Cyan

    # Obtener PATH de usuario y quitar posibles rutas antiguas de PHP (simple heuristica)
    $userPath = [Environment]::GetEnvironmentVariable('Path', 'User')
    if (-not $userPath) { $userPath = '' }

    $remaining = Remove-KnownPhpPathsFrom($userPath)

    # Prepend selected phpBin
    $newUserPath = "$phpBin;$remaining"

    try {
        [Environment]::SetEnvironmentVariable('Path', $newUserPath, 'User')
        Write-Host "User PATH actualizado. Cierra y abre nuevas consolas para que tomen efecto." -ForegroundColor Green
    }
    catch {
        Write-Host "No se pudo actualizar PATH de usuario: $_" -ForegroundColor Red
        return 1
    }
}

return 0
