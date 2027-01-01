@echo off
rem Menjalankan CampusCare di http://localhost:8000 (MySQL harus sudah Start di XAMPP)
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
echo Buka http://localhost:8000  (tekan Ctrl+C untuk berhenti)
"%PHP%" -S localhost:8000
pause
