# Alternar versiones de PHP (Windows / PowerShell)

Archivo: `scripts/use-php.ps1`

Resumen rapido:

- Ejecuta `.\	emplates\use-php.ps1 <version>` desde PowerShell para apuntar `php` a la carpeta configurada en la sesion actual.
- Usa `.\scripts\use-php.ps1 list` para ver versiones definidas.
- Añade `-Persist` si quieres que el cambio se grabe en la variable `User` PATH (requiere abrir nuevas consolas para ver el efecto).

Pasos recomendados:

1. Edita el hashtable `$Versions` dentro de `scripts/use-php.ps1` para reflejar las carpetas reales donde instalaste PHP (ej. `C:\php8.4`).
2. En PowerShell, ejecuta:

```powershell
.\scripts\use-php.ps1 list
.\scripts\use-php.ps1 8.4
# o para persistir
.\scripts\use-php.ps1 8.4 -Persist
```

3. Para hacer la accion automática en cada nueva sesion, agrega al perfil de PowerShell (`$PROFILE`) una linea que importe el script o un alias, por ejemplo:

```powershell
# en PowerShell (una vez):
notepad $PROFILE
# dentro del archivo agrega, por ejemplo:
Set-Alias use-php C:\xampp\htdocs\GPS_SOLUTIONS\scripts\use-php.ps1
```

Notas de seguridad y operacion:

- `-Persist` modifica la variable `Path` a nivel de usuario; si tienes instaladores o herramientas que dependen de otras rutas, revisa antes.
- El script usa una heuristica simple para eliminar rutas anteriores de PHP; si tu PATH tiene entradas inusuales, ajusta la funcion `Remove-KnownPhpPathsFrom`.
