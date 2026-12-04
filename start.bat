@echo off
title DreamSheets - PHP & MySQL Local Server
cd /d "%~dp0"

echo ============================================================
echo           Starting DreamSheets (PHP 8.3 + MySQL)
echo ============================================================
echo.

set "PATH=C:\Users\VVA-IT001\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe;D:\php;D:\mysql\bin;%PATH%"

tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo [OK] MySQL Server is already running.
) else (
    echo [INFO] Starting MySQL Server daemon...
    start /B "" "D:\mysql\bin\mysqld.exe" --defaults-file="D:\mysql\my.ini" --console
    timeout /t 2 /nobreak >nul
)

echo [INFO] Opening browser at http://localhost:8000...
start http://localhost:8000

echo [OK] Starting PHP built-in server on http://localhost:8000
echo      Press Ctrl+C to terminate PHP server.
echo.
php -d "extension_dir=C:\Users\VVA-IT001\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\ext" -d extension=curl -d extension=openssl -d extension=mbstring -d extension=pdo_mysql -d extension=pdo_sqlite -d extension=mysqli -S 127.0.0.1:8000 router.php
pause
