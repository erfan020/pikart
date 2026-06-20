@echo off
title PHP Project Local Server + Public Tunnel
echo =======================================================
echo Starting local PHP server on port 8000...
echo =======================================================
:: Start the PHP built-in web server in the background
start /B C:\xampp\php\php.exe -S 127.0.0.1:8000
timeout /t 2 >nul

echo PHP server started on http://127.0.0.1:8000/
echo.
echo =======================================================
echo Starting Pinggy SSH tunnel...
echo Keep this window open to keep the public URL active.
echo =======================================================
:: Start the SSH tunnel
ssh -tt -p 443 -o StrictHostKeyChecking=no -R0:127.0.0.1:8000 free.pinggy.io
