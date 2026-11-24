#!/usr/bin/env bash
# Menyalakan ML service (8001) + web Laravel (8000) + queue worker. Ctrl+C untuk berhenti semua.
cd "$(dirname "$0")"
trap 'kill 0' EXIT
( cd ml-service && . .venv/bin/activate && uvicorn ml_service.api:app --host 127.0.0.1 --port 8001 ) &
sleep 3
( cd web && php artisan queue:work --tries=3 --quiet ) &
( cd web && php artisan serve --host=127.0.0.1 --port=8000 ) &
echo "SETIA berjalan di http://127.0.0.1:8000  (login: demo@setia.test / setia2026)"
wait
