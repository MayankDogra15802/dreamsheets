@echo off
title Stop DreamSheets Services
cd /d "%~dp0"

echo ============================================================
echo           Stopping DreamSheets Services
echo ============================================================
echo.

set "PATH=D:\php;D:\mysql\bin;%PATH%"

echo Stopping MySQL Server...
mysqladmin.exe -u root shutdown 2>nul
if "%ERRORLEVEL%"=="0" (
    echo [OK] MySQL Server stopped gracefully.
) else (
    echo [INFO] MySQL was not running or has already stopped.
)

taskkill /F /IM php.exe /T 2>nul

echo.
echo All services stopped.
pause
