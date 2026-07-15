@echo off
REM ============================================================================
REM Hotel ERP — Portable local-dev stack launcher
REM ----------------------------------------------------------------------------
REM Idempotent. Safe to re-run. Designed to work on a fresh checkout of the
REM repo on any machine that has Docker Desktop installed (Windows, macOS, Linux
REM with WSL2). Brings the entire stack up: postgres, redis, minio, mailhog,
REM api (Laravel + nginx + supervisord), web (Next.js dev), pma (optional).
REM
REM Usage:
REM   .\up.bat            # start everything in the background
REM   .\up.bat --build    # force a fresh build of all images
REM   .\up.bat --logs     # tail the logs after starting
REM   .\up.bat --down    # stop everything (keeps volumes)
REM   .\up.bat --wipe    # DANGER: stop + remove all volumes (deletes DB data)
REM ============================================================================

setlocal EnableDelayedExpansion

set "SCRIPT_DIR=%~dp0"
pushd "%SCRIPT_DIR%" >nul

set "DO_BUILD="
set "DO_LOGS="
set "DO_DOWN="
set "DO_WIPE="
set "DO_WAIT=1"

:parse_args
if "%~1"=="" goto :args_done
if /I "%~1"=="--build" set "DO_BUILD=1" & shift & goto :parse_args
if /I "%~1"=="--logs" set "DO_LOGS=1" & shift & goto :parse_args
if /I "%~1"=="--down" set "DO_DOWN=1" & shift & goto :parse_args
if /I "%~1"=="--wipe" set "DO_WIPE=1" & shift & goto :parse_args
if /I "%~1"=="--no-wait" set "DO_WAIT=" & shift & goto :parse_args
if /I "%~1"=="-h" goto :usage
if /I "%~1"=="--help" goto :usage
echo [ERROR] unknown argument: %~1
goto :usage

:usage
echo Usage: %~nx0 [--build] [--logs] [--down] [--wipe] [--no-wait]
echo.
echo   --build   force rebuild of all images
echo   --logs    tail logs after starting
echo   --down    stop all containers (keeps volumes)
echo   --wipe    stop + delete all volumes (data loss)
echo   --no-wait don't wait for healthchecks
exit /b 1

:args_done

REM ---------------------------------------------------------------------------
REM 1. Check Docker availability. If the daemon is not running, try to start
REM    Docker Desktop on Windows. On other platforms, fail with a clear msg.
REM ---------------------------------------------------------------------------
where docker >nul 2>&1
if errorlevel 1 (
    echo [ERROR] 'docker' CLI not found in PATH.
    echo         Install Docker Desktop: https://www.docker.com/products/docker-desktop
    exit /b 1
)

docker info >nul 2>&1
if not errorlevel 1 goto :docker_ok

echo [INFO] Docker daemon not responding. Attempting to start Docker Desktop...
if /I "%OS%"=="Windows_NT" (
    if exist "C:\Program Files\Docker\Docker\Docker Desktop.exe" (
        start "" "C:\Program Files\Docker\Docker\Docker Desktop.exe"
    ) else if exist "%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe" (
        start "" "%LOCALAPPDATA%\Programs\Docker\Docker\Docker Desktop.exe"
    ) else (
        echo [ERROR] Docker Desktop not found in standard locations.
        echo         Please start Docker Desktop manually and re-run.
        exit /b 1
    )
    echo [INFO] Waiting for Docker daemon (up to 120s)...
    set /a "DOCKER_WAIT=0"
    :wait_docker
    timeout /t 5 /nobreak >nul
    docker info >nul 2>&1
    if not errorlevel 1 goto :docker_ok
    set /a "DOCKER_WAIT+=5"
    if !DOCKER_WAIT! LSS 120 goto :wait_docker
    echo [ERROR] Docker daemon did not start in 120s. Aborting.
    exit /b 1
) else (
    echo [ERROR] Docker daemon not running. Start it and re-run.
    exit /b 1
)

:docker_ok
echo [OK] Docker daemon up.

REM ---------------------------------------------------------------------------
REM 2. Handle --down / --wipe modes
REM ---------------------------------------------------------------------------
if defined DO_WIPE (
    echo [WARN] Wiping all volumes (DB data will be lost)...
    docker compose down -v
    popd
    endlocal
    exit /b 0
)
if defined DO_DOWN (
    echo [INFO] Stopping stack...
    docker compose down
    popd
    endlocal
    exit /b 0
)

REM ---------------------------------------------------------------------------
REM 3. Build images if requested OR if missing
REM ---------------------------------------------------------------------------
if defined DO_BUILD (
    echo [INFO] Building all images (this may take several minutes)...
    docker compose build
) else (
    REM Check if any image is missing — build only those.
    for /f "delims=" %%i in ('docker compose config --images') do (
        docker image inspect %%i >nul 2>&1
        if errorlevel 1 (
            echo [INFO] Image %%i missing, building...
            docker compose build %%i
        )
    )
)

REM ---------------------------------------------------------------------------
REM 4. Start the stack in the background
REM ---------------------------------------------------------------------------
echo [INFO] Starting stack...
docker compose up -d

REM ---------------------------------------------------------------------------
REM 5. Wait for healthchecks (if requested)
REM ---------------------------------------------------------------------------
if not defined DO_WAIT goto :skip_wait
echo [INFO] Waiting for services to be healthy (up to 5 min)...
set /a "WAIT=0"
:wait_healthy
timeout /t 10 /nobreak >nul
set /a "WAIT+=10"
set "UNHEALTHY="
for /f "delims=" %%c in ('docker compose ps --format "{{.Name}}:{{.Status}}"') do (
    for /f "delims=" %%s in ("%%c") do (
        echo %%c | findstr /C:"(healthy)" >nul
        if errorlevel 1 echo %%c | findstr /C:"(unhealthy)" >nul
        if not errorlevel 1 set "UNHEALTHY=%%c"
    )
)
if not defined UNHEALTHY goto :all_healthy
if !WAIT! LSS 300 goto :wait_healthy
echo [WARN] Some services still not healthy after 5 min. Check: docker compose ps
goto :skip_wait

:all_healthy
echo [OK] All services healthy.

:skip_wait
REM ---------------------------------------------------------------------------
REM 6. Print access URLs
REM ---------------------------------------------------------------------------
echo.
echo ===============================================================
echo   Hotel ERP stack is up.
echo ===============================================================
echo   Back-office web app:    http://localhost:3000
echo   API (Laravel 12):       http://localhost:8000
echo   API health:             http://localhost:8000/api/v1/health
echo   Postgres (psql):        localhost:5432  (postgres / postgres)
echo                            DB: hotel_erp, app_user / app_user_password
echo   Redis:                  localhost:6379
echo   MinIO console:          http://localhost:9001  (min-admin / min-admin-password)
echo   MailHog (catch-all):    http://localhost:8025
echo ===============================================================
echo.

REM ---------------------------------------------------------------------------
REM 7. Tail logs if requested
REM ---------------------------------------------------------------------------
if defined DO_LOGS (
    echo [INFO] Tailing logs (Ctrl-C to stop)...
    docker compose logs -f
)

popd
endlocal
exit /b 0
