@echo off
REM Menyalakan ML service (8001), web Laravel (8000), dan queue worker di jendela terpisah.
cd /d "%~dp0"
start "SETIA ML service" cmd /k "cd ml-service && .venv\Scripts\activate && uvicorn ml_service.api:app --host 127.0.0.1 --port 8001"
timeout /t 4 >nul
start "SETIA queue" cmd /k "cd web && php artisan queue:work --tries=3"
start "SETIA web" cmd /k "cd web && php artisan serve --host=127.0.0.1 --port=8000"
timeout /t 3 >nul
start http://127.0.0.1:8000
echo SETIA berjalan di http://127.0.0.1:8000  (login: demo@setia.test / setia2026)
