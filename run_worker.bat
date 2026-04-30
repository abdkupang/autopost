@echo off
title AutoPost Background Worker
color 0A

echo =======================================================
echo          AUTOPOST BACKGROUND WORKER
echo =======================================================
echo.
echo Biarkan jendela command prompt ini terbuka!
echo Selama jendela ini terbuka, sistem AutoPost akan terus
echo berjalan mengirimkan pesan secara otomatis ke Discord,
echo BUKAN bergantung pada browser yang terbuka/logout.
echo.
echo Jika Anda ingin mematikan worker secara paksa,
echo tekan Ctrl + C atau silang (tutup) jendela ini.
echo.
echo Memulai koneksi ke database...
echo.

:: Eksekusi worker.php yang memiliki infinite loop di dalamnya
php worker.php

echo.
echo Worker berhenti secara tidak terduga.
pause
