@echo off
setlocal
title EduMetric - Laravel Server

pushd "%~dp0"
if errorlevel 1 (
    echo ERROR: Could not open the project folder.
    pause
    exit /b 1
)

where php >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP was not found. Install PHP and add it to your Windows PATH.
    popd
    pause
    exit /b 1
)

echo Starting EduMetric. Press Ctrl+C to stop the server.
php artisan serve --no-interaction
set "server_exit_code=%errorlevel%"

popd
pause
exit /b %server_exit_code%
