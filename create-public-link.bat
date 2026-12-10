@echo off
echo =======================================================
echo    Generating Public Link for Localhost:8000
echo    (Works on ANY Laptop/Phone without Deployment)
echo =======================================================
echo.
echo Make sure your Laravel backend (port 8000) is running!
echo.
echo Starting secure tunnel...
ssh -p 443 -R0:localhost:8000 a.pinggy.io
pause
