@echo off
title Server PHP Lokal - Wisata Talaga Nila Majalengka
echo ============================================================
echo   MENJALANKAN WEBSITE PHP TALAGA NILA MAJALENGKA (LOCALHOST:8080)
echo ============================================================
echo.
echo Pastikan modul MySQL pada XAMPP Control Panel sudah berjalan (Start).
echo.

set "PHP_BIN=C:\xampp\php\php.exe"
if not exist "%PHP_BIN%" (
    where php > nul 2>&1
    if %errorlevel% equ 0 (
        set "PHP_BIN=php"
    ) else (
        echo [GAGAL] PHP tidak ditemukan di C:\xampp\php\php.exe maupun PATH.
        pause
        exit /b 1
    )
)

echo Menggunakan PHP: %PHP_BIN%
echo Membuka http://localhost:8080/index.php ...
start "" "http://localhost:8080/index.php"
"%PHP_BIN%" -S localhost:8080 -t "%~dp0."
pause
