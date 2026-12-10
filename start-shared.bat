@echo off
echo =======================================================
echo    Starting Laravel Backend for Other Devices/Laptops
echo =======================================================
echo.
echo Local IP Address:
ipconfig | findstr /i "IPv4"
echo.
echo -------------------------------------------------------
echo Other laptops on the SAME Wi-Fi can open:
echo http://192.168.1.21:8000
echo -------------------------------------------------------
echo.
php artisan serve --host=0.0.0.0 --port=8000
pause
