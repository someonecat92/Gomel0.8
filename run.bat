@echo off
setlocal

if "%~1"=="" (
    echo Используй: run.bat имя_файла.gomel
    exit /b 1
)

set "SCRIPT=%~1"

echo [1/2] Проверка и запуск через run.php...
php run.php "%SCRIPT%"
if errorlevel 1 exit /b 1

echo.
echo [2/2] (Опционально) Экспорт в JSON...
php exporter.php "%SCRIPT%" "%~n1.json"
echo Готово.
