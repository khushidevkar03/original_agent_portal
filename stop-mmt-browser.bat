@echo off
title Stop Taxivaxi MMT Browser Service
cd /d "%~dp0"
echo Stopping service on port 49322...
for /f "tokens=5" %%a in ('netstat -aon ^| findstr :49322 ^| findstr LISTENING') do (
    taskkill /F /PID %%a
    echo Successfully stopped PID %%a
)
echo Done.
pause

