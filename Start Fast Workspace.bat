@echo off
setlocal
title Camayo Magic Touch - Fast Workspace
set "WORKSPACE_PHP="
if exist "C:\xampp\php\php.exe" set "WORKSPACE_PHP=C:\xampp\php\php.exe"
if not defined WORKSPACE_PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined WORKSPACE_PHP set "WORKSPACE_PHP=%%P"
if not defined WORKSPACE_PHP (
    echo PHP was not found. Start XAMPP or install PHP first.
    pause
    exit /b 1
)
"%WORKSPACE_PHP%" -r "$socket = @fsockopen('127.0.0.1', 8003, $error, $message, 0.2); if ($socket) { fclose($socket); exit(0); } exit(1);"
if not errorlevel 1 (
    echo The workspace is already running at http://127.0.0.1:8003
    start "" "http://127.0.0.1:8003"
    exit /b 0
)
for %%P in ("%WORKSPACE_PHP%") do set "WORKSPACE_PHP_DIR=%%~dpP"
set "WORKSPACE_CACHE_ARGS="
"%WORKSPACE_PHP%" -r "exit(extension_loaded('Zend OPcache') ? 0 : 1);"
if errorlevel 1 if exist "%WORKSPACE_PHP_DIR%ext\php_opcache.dll" set WORKSPACE_CACHE_ARGS=-d zend_extension="%WORKSPACE_PHP_DIR%ext\php_opcache.dll"
cd /d "%~dp0public"
echo.
echo Camayo Magic Touch
echo Open http://127.0.0.1:8003 in your browser.
echo Keep this window open while using the system. Press Ctrl+C to stop.
echo Your database server must be running in XAMPP.
echo.
"%WORKSPACE_PHP%" %WORKSPACE_CACHE_ARGS% -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 -S 127.0.0.1:8003 "../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
echo.
echo If port 8003 is already running, open the address above.
pause
