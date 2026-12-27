@echo off
title Salin Website Talaga Nila ke XAMPP htdocs
echo ============================================================
echo   MENYALIN PROYEK PHP TALAGA NILA KE XAMPP HTDOCS
echo ============================================================
echo.

if not exist "C:\xampp\htdocs" (
    echo [GAGAL] Folder C:\xampp\htdocs tidak ditemukan.
    echo Pastikan XAMPP sudah terpasang di C:\xampp.
    pause
    exit /b 1
)

set "TARGET=C:\xampp\htdocs\talaga-nila"
echo Menyalin berkas ke %TARGET% ...
robocopy "%~dp0." "%TARGET%" /MIR /XD ".git" "PABW" /XF "Salin-Ke-XAMPP.bat" "Jalankan-PHP-Lokal.bat" > nul

if %errorlevel% leq 7 (
    echo.
    echo [BERHASIL] Proyek siap dijalankan di XAMPP!
    echo.
    echo Pastikan modul Apache dan MySQL di XAMPP Control Panel berstatus Running.
    echo Membuka http://localhost/talaga-nila/ di browser...
    start "" "http://localhost/talaga-nila/"
) else (
    echo [GAGAL] Terjadi kendala saat menyalin berkas. Jalankan skrip sebagai Administrator jika perlu.
)
echo.
pause
