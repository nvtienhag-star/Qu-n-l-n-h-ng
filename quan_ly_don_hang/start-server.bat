@echo off
setlocal
cd /d "%~dp0"

set "PHP_EXE=%~dp0.runtime\php\php.exe"
if not exist "%PHP_EXE%" (
    set "PHP_EXE="
    for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%P"
)

if defined PHP_EXE for %%I in ("%PHP_EXE%") do set "PHP_DIR=%%~dpI"

if defined PHP_EXE (
    "%PHP_EXE%" -c "%~dp0php.ini" -d extension_dir="%PHP_DIR%ext" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('sqlite3') ? 0 : 1);" >nul 2>nul
    if errorlevel 1 set "PHP_EXE="
)

if not defined PHP_EXE (
    echo PHP with SQLite extensions was not found. Downloading a portable PHP runtime...
    powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-php.ps1"
    if errorlevel 1 (
        echo ERROR: PHP download failed. Check your internet connection and try again.
        pause
        exit /b 1
    )
    set "PHP_EXE=%~dp0.runtime\php\php.exe"
    set "PHP_DIR=%~dp0.runtime\php\"
)

"%PHP_EXE%" -c "%~dp0php.ini" -d extension_dir="%PHP_DIR%ext" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('sqlite3') ? 0 : 1);"
if errorlevel 1 (
    echo ERROR: PHP is missing pdo_sqlite or sqlite3. The app cannot open its local database.
    pause
    exit /b 1
)

echo Preparing the local SQLite database...
"%PHP_EXE%" -c "%~dp0php.ini" -d extension_dir="%PHP_DIR%ext" -r "include 'install.php';"
if errorlevel 1 (
    echo ERROR: Could not initialize the local database.
    pause
    exit /b 1
)

echo.
for /f "delims=" %%P in ('powershell -NoProfile -Command "$tcp=New-Object Net.Sockets.TcpListener([Net.IPAddress]::Loopback,0); $tcp.Start(); $port=$tcp.LocalEndpoint.Port; $tcp.Stop(); $port"') do set "SERVER_PORT=%%P"
if not defined SERVER_PORT (
    echo ERROR: Could not select an available local port.
    pause
    exit /b 1
)

echo Opening http://127.0.0.1:%SERVER_PORT%/login.php in your browser...
echo Press Ctrl+C to stop the server.
start "" /min powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process 'http://127.0.0.1:%SERVER_PORT%/login.php'"
"%PHP_EXE%" -c "%~dp0php.ini" -d extension_dir="%PHP_DIR%ext" -S 127.0.0.1:%SERVER_PORT% -t "%~dp0"
pause
