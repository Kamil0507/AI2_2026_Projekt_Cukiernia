@echo off
setlocal

rem ===================================================================
rem  System zamowien w cukierni - uruchomienie calego srodowiska.
rem
rem  Wymagania: Docker Desktop (z WSL2). Nic wiecej nie trzeba
rem  instalowac - PHP, Composer, Node i PostgreSQL siedza w kontenerach.
rem ===================================================================

cd /d "%~dp0"

echo.
echo  [1/3] Sprawdzam Dockera...
docker info >nul 2>&1
if errorlevel 1 (
    echo.
    echo  BLAD: Docker nie odpowiada.
    echo  Uruchom Docker Desktop, poczekaj az ikona przestanie migac i sprobuj ponownie.
    echo.
    pause
    exit /b 1
)

echo  [2/3] Buduje i uruchamiam kontenery...
echo        Pierwsze uruchomienie trwa kilka minut - pobierane sa obrazy
echo        i instalowane zaleznosci.
echo.
docker compose up --build -d
if errorlevel 1 (
    echo.
    echo  BLAD: nie udalo sie uruchomic kontenerow. Szczegoly powyzej.
    echo.
    pause
    exit /b 1
)

echo.
echo  [3/3] Czekam, az API odpowie...

set /a TRIES=0
:waitloop
set /a TRIES+=1
curl -s -o nul -w "" http://localhost:8000/api/v1/health >nul 2>&1
if not errorlevel 1 goto ready
if %TRIES% GEQ 90 goto timeout
timeout /t 2 /nobreak >nul
goto waitloop

:timeout
echo.
echo  UWAGA: API nie odpowiedzialo w ciagu 3 minut.
echo  Sprawdz logi:  docker compose logs api
echo.
pause
exit /b 1

:ready
echo.
echo  ===================================================================
echo   Gotowe.
echo.
echo   Aplikacja        http://localhost:4200
echo   REST API         http://localhost:8000/api/v1
echo   Dokumentacja     http://localhost:8000/api/documentation
echo   Podglad maili    http://localhost:8025
echo.
echo   Zatrzymanie:     docker compose down
echo   Reset bazy:      docker compose down -v
echo  ===================================================================
echo.

start "" http://localhost:4200

endlocal
