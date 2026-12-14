@echo off
title Taxivaxi MMT Browser Service
cd /d "%~dp0"
set MMT_PHP_EXE=C:\xampp\php\php.exe
set MMT_VISIBLE=true
set MMT_BROWSER_PORT=49322
echo ===================================================
echo   Starting Taxivaxi Local MMT Browser Service...
echo ===================================================

:: Free port 49322 if already in use by a previous MMT worker
for /f "tokens=5" %%a in ('netstat -aon ^| findstr :49322 ^| findstr LISTENING') do (
    echo Stopping existing MMT worker on port 49322 PID %%a
    taskkill /f /pid %%a >nul 2>&1
)
timeout /t 1 /nobreak >nul

node services\mmt-browser\server.cjs
echo.
echo Service stopped.
pause
