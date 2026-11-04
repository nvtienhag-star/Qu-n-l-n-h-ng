@echo off
cd /d "%~dp0"
php -c "%~dp0php.ini" -S localhost:8000 -t "%~dp0"
pause
