@echo off
setlocal
cd /d "%~dp0"

where php.exe >nul 2>&1
if errorlevel 1 if exist "%SystemDrive%\xampp\php\php.exe" set "PATH=%SystemDrive%\xampp\php;%PATH%"
php -r "exit(PHP_VERSION_ID < 80200 ? 1 : 0);" >nul 2>&1
if errorlevel 1 (
    echo PHP 8.2 atau lebih baru diperlukan. Masukkan folder PHP ke PATH.
    goto failed
)

if not exist ".env" (
    echo File .env belum ada. Ikuti penyiapan database di README.md.
    goto failed
)
if not exist "vendor\autoload.php" (
    echo Dependensi PHP belum ada. Jalankan composer install.
    goto failed
)
if not exist "public\build\manifest.json" (
    echo Aset belum siap. Jalankan npm ci lalu npm run build.
    goto failed
)
if exist "public\hot" (
    echo Jalankan npm run build untuk menggunakan aset lokal tanpa server Vite.
    goto failed
)

php -r "exit(preg_match('/^APP_KEY=[ \t]*\r?$/m', file_get_contents('.env')) === 1 ? 0 : 1);"
if not errorlevel 1 (
    php artisan key:generate --no-interaction
    if errorlevel 1 goto failed
)

echo Buka http://127.0.0.1:8000 di browser pada laptop ini.
echo Biarkan jendela ini tetap terbuka selama TokoKasir digunakan.
if exist "storage\app\private\mariadb\admin.cnf" if exist "storage\app\private\start-tokokasir.ps1" (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "storage\app\private\start-tokokasir.ps1"
    if errorlevel 1 goto server_failed
    exit /b 0
)

php artisan serve --host=127.0.0.1 --port=8000 --tries=0 --no-reload
if errorlevel 1 goto server_failed
exit /b 0

:server_failed
echo Jika port 8000 sedang dipakai, tutup proses yang memakainya lalu coba lagi.
:failed
pause
exit /b 1
