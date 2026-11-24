# SETIA — Sistem Prioritisasi Retensi Pelanggan Ritel

Kelompok 1 · Sains Data · Universitas Udayana · Dataset Online Retail II (UCI).

Untuk setiap pelanggan, SETIA menjawab: **tipe apa** (K-Means), **strategi apa** (Matriks Strategi RFM dari jurnal), **seberapa cepat** (prediksi churn × nilai pelanggan), dan **produk apa** (association rules).

| Folder | Isi |
|---|---|
| `ml-service/` | FastAPI + model dari notebook (`models/20261113-134426`). Satu-satunya tempat logika ML. |
| `web-src/` | Kode Laravel 13 SETIA; `pasang-web` membuat `web/` dan menyalin kode ini ke sana. |
| `data/` | Taruh `01_transaksi_clean.csv` dari Drive di sini. |

## Mulai cepat
```bash
# 1. ML service
cd ml-service && python -m venv .venv && source .venv/bin/activate   # Windows: .venv\Scripts\activate
pip install -r requirements.txt && cp .env.example .env               # sesuaikan DATABASE_URL
cd ..

# 2. Web (sekali)
./pasang-web.sh                       # Windows: pasang-web.bat — butuh PHP 8.3+ & Composer
cd web && php artisan migrate --seed
php artisan setia:import ../data/01_transaksi_clean.csv
cd ..

# 3. Nyalakan semuanya, lalu isi data ML
./jalankan.sh                         # Windows: jalankan-windows.bat
cd web && php artisan setia:sync && php artisan setia:score-all && php artisan setia:status
```
Buka http://127.0.0.1:8000 · login `demo@setia.test` / `setia2026`.

## Dokumen
- `PANDUAN_DEMO.md` — instalasi lengkap, skenario demo 10 menit, checklist H-1, jawaban pertanyaan dosen
- `CLAUDE.md` — aturan kode & arsitektur (baca §12 untuk status pengujian)
- `DESIGN_SYSTEM.md` — warna, Poppins, komponen, larangan "AI slop"
- `DATABASE_SCHEMA.md` — tabel, kepemilikan, seed aturan matriks & prioritas

## Test
```bash
cd ml-service && pytest -q          # 22 test; butuh database kosong `setia_mltest` (tabel dibuat otomatis) atau atur DATABASE_URL
cd web && php artisan test
```
