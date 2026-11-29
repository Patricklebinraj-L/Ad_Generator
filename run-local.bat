@echo off
setlocal
cd /d "%~dp0"
if not exist .env call setup.bat
php -S localhost:8080 -t public
