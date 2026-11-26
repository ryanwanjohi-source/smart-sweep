@echo off
setlocal

set "PHP_EXE=C:\xampp\php\php.exe"
if not exist "%PHP_EXE%" (
    echo PHP was not found at %PHP_EXE%.
    echo Install XAMPP or update PHP_EXE in this file.
    pause
    exit /b 1
)

echo Make sure MySQL is running in XAMPP before submitting the form.
start "Smart Sweep PHP Server" "%PHP_EXE%" -S 127.0.0.1:8000 -t "%~dp0"
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8000/index.html"
