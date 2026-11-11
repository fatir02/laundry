@echo off
cd /d "%~dp0"
title KARTIKA LAUNDRY (PHP + MySQL)

echo ================================================================
echo   🧺 KARTIKA LAUNDRY - Sistem Manajemen & Lacak Cucian
echo   Bahasa: PHP | Database: MySQL (laundry_db)
echo ================================================================
echo.
echo Menjalankan PHP Built-in Server di port 8000...
echo Buka browser di: http://localhost:8000
echo.
echo Tekan Ctrl+C untuk menghentikan server kapan saja.
echo.

start http://localhost:8000/track
php -S localhost:8000 index.php
pause
