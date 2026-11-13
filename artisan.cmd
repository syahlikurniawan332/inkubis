@echo off
setlocal

set "INKUBIS_PHP_DIR="
set "INKUBIS_WINGET_ROOT=C:\Users\%USERNAME%\AppData\Local\Microsoft\WinGet\Packages"
for /d %%D in ("%INKUBIS_WINGET_ROOT%\PHP.PHP.8.3_*") do (
    if exist "%%~fD\php.exe" set "INKUBIS_PHP_DIR=%%~fD"
)

if not defined INKUBIS_PHP_DIR (
    echo PHP 8.3 WinGet tidak ditemukan. Instal dengan: winget install PHP.PHP.8.3
    exit /b 1
)

set "INKUBIS_PROJECT_ROOT=%~dp0"
set "PHPRC=%~dp0"
"%INKUBIS_PHP_DIR%\php.exe" "%~dp0artisan" %*

exit /b %ERRORLEVEL%
