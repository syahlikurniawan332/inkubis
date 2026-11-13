@echo off
set "INKUBIS_PORT=%~1"
if not defined INKUBIS_PORT set "INKUBIS_PORT=49152"

set "INKUBIS_PHP_DIR="
set "INKUBIS_WINGET_ROOT=C:\Users\%USERNAME%\AppData\Local\Microsoft\WinGet\Packages"
for /d %%D in ("%INKUBIS_WINGET_ROOT%\PHP.PHP.8.3_*") do (
    if exist "%%~fD\php.exe" set "INKUBIS_PHP_DIR=%%~fD"
)
if not defined INKUBIS_PHP_DIR (
    echo PHP 8.3 WinGet tidak ditemukan.
    exit /b 1
)
set "INKUBIS_PROJECT_ROOT=%~dp0"
set "PHPRC=%~dp0"

pushd "%~dp0public"
"%INKUBIS_PHP_DIR%\php.exe" -S 127.0.0.1:%INKUBIS_PORT% ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
popd
