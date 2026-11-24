# PANDUAN_DEMO.md — SETIA

Panduan dari nol sampai demo di depan dosen: memasang, menjalankan, mengecek, dan membawakan demo 10 menit. Kerjakan berurutan.

> **Status:** ML service sudah selesai dan lolos 22 test. Kode web (`web-src/`) lengkap tetapi belum pernah dijalankan di Laravel 13 (sesi pembuatan tidak bisa mengakses Packagist). Setelah `pasang-web`, wajib jalankan `php artisan test` dan klik semua halaman (§5) sebelum demo.

---

## 1. Persiapan sekali saja

### 1.1 Perangkat
| Kebutuhan | Versi | Cek |
|---|---|---|
| PHP | 8.3+ untuk Laravel 13 (ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `intl`) | `php -v` |
| Composer | 2.x | `composer -V` |
| MySQL / MariaDB | 8.0 / 10.6+ | Laragon/XAMPP sudah menyertakan |
| Python | 3.11–3.13 | `python --version` |
| Git | apa saja | |

Windows: paling mudah **Laragon** (PHP + MySQL + Composer sekaligus). Linux/macOS: paket bawaan.

### 1.2 Bahan dari notebook
1. Jalankan `A_Kelompok1_Modeling_3_.ipynb` di Colab sampai selesai (**Run All**). Folder `KELOMPOK1_SAINSDATA/ml-service/models/<versi>/` akan berisi 4 file + `current.json`.
2. Unduh dari Drive ke repo:
   - `data/01_transaksi_clean.csv`
   - seluruh folder `ml-service/models/`
3. Pastikan `metadata.json` berisi kunci `rfm_matrix` dan `priority`. Kalau tidak ada, notebook yang dijalankan masih versi lama.

> Versi library di Colab **harus** sama dengan `ml-service/requirements.txt` (sel pertama notebook sudah mengecek dan menyamakannya). Kalau berbeda, `joblib.load` di ML service bisa gagal.

### 1.3 Susunan repo
```
setia/
├── README.md  CLAUDE.md  DESIGN_SYSTEM.md  DATABASE_SCHEMA.md  PANDUAN_DEMO.md
├── pasang-web.sh / .bat   jalankan.sh / jalankan-windows.bat   tools/set-env.php
├── data/01_transaksi_clean.csv          <- taruh dari Drive (tidak ikut zip, ± 90 MB)
├── ml-service/                          <- sudah berisi model 20261113-134426
└── web-src/                             <- kode Laravel SETIA
```
Lalu `git init` dan commit awal (tambahkan `data/`, `web/vendor/`, `ml-service/.venv/` ke `.gitignore`).

---

## 2. Mengembangkan lebih lanjut dengan Claude Code

Kode Fase 0–9 sudah ada. Prompt pertama di Claude Code: *"Baca CLAUDE.md §12. Jalankan pasang-web, migrate:fresh --seed, php artisan test, lalu buka semua halaman dan perbaiki galat tanpa mengubah aturan §3."* Tabel di bawah dipakai bila ingin membangun ulang atau mengubah satu bagian. Kirim prompt per fase, **satu fase satu sesi**.

| Fase | Prompt yang dikirim |
|---|---|
| 0 | "Baca CLAUDE.md, DESIGN_SYSTEM.md, DATABASE_SCHEMA.md. Kerjakan **Fase 0** saja: buat project Laravel 13 di `web/`, `config/setia.php`, `public/css/tokens.css` persis dari DESIGN_SYSTEM §10, font Poppins lokal 400/500/600, layout dengan sidebar biru dan topbar tanggal acuan. Belum ada halaman isi. Tunjukkan cara saya mengeceknya." |
| 1 | "Kerjakan **Fase 1**: migration semua tabel sesuai DATABASE_SCHEMA.md, seeder `ml_rfm_segments` dan `ml_priority_rules` persis tabel §6, user demo, dan `php artisan setia:import`. Laporkan jumlah baris tiap tabel setelah impor." |
| 2 | "Kerjakan **Fase 2**: paket `ml_service` sesuai CLAUDE.md §4–5 dan muat model dari `ml-service/models/current.json`. Buat `tests/fixtures/parity_sample.json` dari notebook dan test parity. Jalankan `score-all`, lalu tunjukkan distribusi `urgency` dan `rfm_segment_code`." |
| 3 | "Kerjakan **Fase 3**: halaman Ringkasan dan Prioritas mengikuti DESIGN_SYSTEM §6.3, §6.4, §6.8, §7. Kalimat pembuka dari query. Cek checklist §11." |
| 4 | "Kerjakan **Fase 4**: detail pelanggan dengan panel keputusan 4 kolom (§6.5), Kenapa? (§6.6), matriks kecil dengan panah (§6.7), riwayat, invoice, rekomendasi, log tindakan. Uji dengan pelanggan 14590." |
| 5 | "Kerjakan **Fase 5**: halaman Matriks RFM (grid 5×5 bisa diklik, tabel strategi + sitasi) dan Segmen." |
| 6 | "Kerjakan **Fase 6**: form invoice baru, capping dari `/model`, queue `RescoreCustomer`, toast sebelum → sesudah (§6.10)." |
| 7 | "Kerjakan **Fase 7**: Rekomendasi (penguji keranjang) dan Simulasi dengan 8 preset kasus dari PANDUAN_DEMO §4.3." |
| 8 | "Kerjakan **Fase 8**: halaman Model dan Cara kerja. Angka harus sama dengan metadata model." |
| 9 | "Kerjakan **Fase 9**: audit semua halaman terhadap DESIGN_SYSTEM §1 (larangan) dan §11 (checklist), mode offline ML, `jalankan.sh` dan `jalankan-windows.bat`. Laporkan temuan dan perbaikannya." |

Setelah setiap fase:
1. Jalankan perintah cek yang diberikan Claude Code, buka browsernya sendiri.
2. Kalau tampilan terasa "template" (kartu berikon, gradien, judul generik), minta: *"Halaman ini melanggar DESIGN_SYSTEM §1 bagian … Perbaiki sesuai §7."*
3. Commit: `git commit -am "fase N: ..."`.

---

## 3. Menjalankan untuk demo

### 3.1 Konfigurasi `.env`
`web/.env`
```
APP_NAME=SETIA
APP_LOCALE=id
DB_CONNECTION=mysql
DB_DATABASE=setia
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
SETIA_DATE_MODE=dataset
SETIA_CURRENCY=£
ML_URL=http://127.0.0.1:8001
ML_API_TOKEN=setia-demo-token
ML_TIMEOUT=10
```
`ml-service/.env`
```
DATABASE_URL=mysql+pymysql://root:@127.0.0.1:3306/setia
ML_API_TOKEN=setia-demo-token
ML_REFERENCE_DATE_MODE=max_data
MODELS_DIR=models
```

### 3.2 Pertama kali
```bash
# terminal 1: ML service
cd ml-service && python -m venv .venv && source .venv/bin/activate   # Windows: .venv\Scripts\activate
pip install -r requirements.txt
uvicorn ml_service.api:app --port 8001

# terminal 2: web (pasang-web cukup sekali)
./pasang-web.sh                      # Windows: pasang-web.bat
cd web
php artisan migrate:fresh --seed
php artisan setia:import ../data/01_transaksi_clean.csv
php artisan setia:sync
php artisan setia:score-all
php artisan serve --port=8000

# terminal 3: queue (cadangan bila ML service mati saat invoice dibuat)
cd web && php artisan queue:work --tries=3
```
Buka `http://127.0.0.1:8000`, login `demo@setia.test` / `setia2026`.

### 3.3 Hari demo
Cukup jalankan `jalankan-windows.bat` (atau `./jalankan.sh`): ML service, web, dan queue menyala sekaligus. Lalu buka browser. Cek kesiapan: `php artisan setia:status`.

### 3.4 Reset ke kondisi bersih (setelah latihan)
Invoice latihan membuat data berubah. Sebelum demo sungguhan:
```bash
php artisan setia:reset-demo --force   # hapus invoice source='web', log & tindakan, lalu score-all ulang
```

---

## 4. Skenario demo (± 10 menit)

Prinsip: **cerita dulu, fitur kemudian**. Setiap langkah menjawab satu pertanyaan dosen. Siapkan dua tab: Ringkasan dan detail pelanggan 14590.

> Angka di skenario ini mengikuti notebook (data replika). Sesuaikan dengan hasil Run All kalian, terutama ID pelanggan contoh.

### 4.1 Alur
| Menit | Layar | Yang dilakukan | Yang diucapkan |
|---|---|---|---|
| 0–1 | **Cara kerja** | tunjuk 4 lapisan | "SETIA menjawab empat pertanyaan untuk setiap pelanggan: tipe apa, strategi apa, seberapa cepat, dan produk apa. Masing-masing dijawab model yang berbeda." |
| 1–2 | **Ringkasan** | baca kalimat pembuka, tunjuk strip KPI | "Dari 5.852 pelanggan, {n} KRITIS. Nilai yang terancam £ {x}. Tim cukup mulai dari antrean ini." |
| 2–3 | **Segmen** | tunjuk grafik porsi pelanggan vs pendapatan | "Lima segmen K-Means. LOYAL hanya 21 % pelanggan tapi 70 % pendapatan. Kami memilih k = 5, bukan k = 3, karena k = 3 mencampur LOYAL dengan pelanggan yang mulai pergi. Churn aktualnya 16 % vs 44 %." *(poin dosen 1 & 2)* |
| 3–5 | **Matriks RFM** | klik sel *Can't Lose Them* | "Strategi tidak kami tentukan sendiri. Skor R dan FM menempatkan pelanggan di matriks dari Samidi dkk. 2023, dan strateginya dari Robo dkk. 2024. Kalau R turun, strategi bergeser dari mempertahankan ke menyelamatkan." *(poin dosen 3)* |
| 5–7 | **Detail 14590** | baca panel keputusan kiri ke kanan, lalu "Kenapa?" | "Pelanggan ini tetap LOYAL karena riwayatnya besar, 20 kali belanja. Tapi biasanya ia belanja tiap 16 hari dan sudah 425 hari diam, 25 kali ritme normalnya. Matriks menaruhnya di Jangan Sampai Hilang (Can't Lose Them), model churn memberi 91 %, jadi urgensinya KRITIS. Loyal tidak berarti aman." *(poin dosen 4)* |
| 7–9 | **Transaksi → Invoice baru** | buat invoice untuk 14590 (3 produk), simpan, tunggu toast | "Sekarang ia belanja lagi." → toast: KRITIS → RUTIN, Can't Lose Them → Juara. "Keempat lapisan langsung dihitung ulang tanpa retrain." |
| 9–10 | **Simulasi** | pilih preset E lalu H | "Kebalikannya juga ada: segmen BERISIKO tapi risiko churn rendah (tidak perlu voucher), dan pelanggan HILANG bernilai kecil yang cukup ditangani otomatis. Itu sebabnya klasifikasi dipakai sebagai pendukung segmentasi." |

### 4.2 Kalimat penutup
"Segmen menjawab siapa, matriks RFM menjawab strategi apa, klasifikasi churn menjawab seberapa cepat, dan association rules menjawab produk apa. Semua model berversi dan bisa diperbarui tanpa mengubah web."

### 4.3 Preset kasus di halaman Simulasi
Preset ini mengikuti studi kasus notebook §6.3.

Nilai preset = pelanggan nyata yang paling khas untuk tiap kasus (sudah tertanam di `SimulationController::PRESETS`, diuji di `ml-service/tests/test_api.py` dengan model `20261113-134426`).

| Kode | Situasi | R · F · M · tenure | Hasil (teruji) |
|---|---|---|---|
| A | Loyal dan aman | 17 hari · 12× · £ 4.308 · 551 | LOYAL · Champions · RENDAH · RUTIN |
| B | Loyal tetapi risiko TINGGI | 416 · 15× · £ 4.390 · 312 | LOYAL · Can't Lose Them · TINGGI · **KRITIS** |
| C | Loyal dengan risiko SEDANG | 12 · 8× · £ 1.820 · 651 | LOYAL · Champions · SEDANG · TINGGI |
| D | Potensial yang menjauh | 429 · 3× · £ 1.185 · 147 | POTENSIAL · At Risk · TINGGI · **KRITIS** |
| E | Berisiko tetapi risiko RENDAH | 46 · 4× · £ 1.049 · 218 | BERISIKO · Potential Loyalists · RENDAH · RUTIN |
| F | Baru yang menjanjikan | 10 · 3× · £ 642 · 53 | BARU · Potential Loyalists · RENDAH · RUTIN |
| G | Baru yang hampir hilang | 88 · 1× · £ 162 · 0 | BARU · About to Sleep · TINGGI · SEDANG |
| H | Hilang, nilai kecil | 433 · 1× · £ 241 · 0 | HILANG · Hibernating · TINGGI · SEDANG |

---

## 5. Checklist H-1 demo

**Data & model**
- [ ] `GET /health` → `status: ok`, versi model = versi terbaru dari notebook.
- [ ] Halaman Model: ROC-AUC 0,811 · silhouette 0,254 · Hit@5 11,8 % (sama dengan notebook).
- [ ] Jumlah pelanggan di Ringkasan = 5.852 (atau sesuai `clu` kalian).
- [ ] Topbar menampilkan **Tanggal acuan 10 Des 2011**, bukan tahun 2026.
- [ ] Pelanggan contoh (14590 atau ID dari notebook kalian) berstatus KRITIS.

**Alur demo**
- [ ] Invoice baru → toast muncul ≤ 5 detik (queue worker menyala).
- [ ] Klik sel matriks → daftar pelanggan sel itu.
- [ ] 8 preset simulasi menghasilkan tabel §4.3.
- [ ] Penguji keranjang "Green + Pink Regency Teacup" → Regency Cakestand muncul.
- [ ] `setia:reset-demo` sudah dijalankan setelah latihan terakhir.

**Tampilan**
- [ ] Semua halaman lolos DESIGN_SYSTEM §11 (tidak ada emoji, gradien, kartu KPI berikon, judul grafik generik).
- [ ] Proyektor/layar 1280×800: tidak ada tabel terpotong, teks terbaca dari belakang kelas (zoom browser 110 % bila perlu).
- [ ] Font Poppins tampil walau Wi-Fi mati (font lokal).

**Cadangan**
- [ ] Matikan ML service → halaman tetap terbuka dengan banner offline. (Latih ini; jangan kaget saat demo.)
- [ ] Rekaman layar 3 menit alur 4.1 langkah 5–8, bila laptop bermasalah.
- [ ] Notebook terbuka di tab lain, posisi di §3.4 (k=3 vs k=5) dan §6.2 (segmen × risiko).

---

## 6. Pertanyaan dosen yang mungkin muncul

| Pertanyaan | Jawaban singkat | Tunjukkan |
|---|---|---|
| Kenapa k = 5, padahal silhouette k = 3 lebih tinggi? | Silhouette hanya mengukur kerapatan. k = 3 mencampur LOYAL (churn ± 16 %, belanja ± 4.700) dengan POTENSIAL/BERISIKO (± 44 %, ± 1.250–2.000). k = 5 menjelaskan lebih banyak variasi Frequency, Monetary, dan churn (η²). | notebook §3.4, halaman Segmen |
| Strateginya dari mana? | Matriks R × FM Samidi dkk. (2023) Tabel 1 dan strategi Robo dkk. (2024) Tabel 5. Satu-satunya penyesuaian: sel New Customers memakai strategi Promising karena jurnal tidak memberi strategi. | halaman Matriks RFM (sitasi di bawah tabel) |
| Apakah matriks itu cocok untuk data ini? | Divalidasi: churn aktual Champions ± 17 % sampai Hibernating ± 84 %, urutannya sesuai logika matriks. | notebook §5.3 |
| Ada pelanggan loyal tapi churn tinggi? | Ada. LOYAL berisiko SEDANG churn ± 42 %, berisiko TINGGI hampir semuanya pergi (jumlahnya kecil tapi nilainya besar). Contoh pelanggan 14590. | detail pelanggan, notebook §6.2–6.3 |
| Kenapa urgensi tidak hanya dari probabilitas churn? | Pelanggan HILANG bernilai kecil juga berisiko tinggi; mengejarnya personal tidak sebanding. Urgensi = nilai × risiko (Verbeke dkk., 2012; Ascarza, 2018). | halaman Prioritas (matriks 3×3) |
| Bagaimana kalau ada transaksi baru? | Fitur dihitung ulang dari seluruh riwayat, keempat lapisan diprediksi ulang tanpa retrain. Retrain churn bulanan dengan quality gate. | demo invoice, halaman Model |
| Kenapa tanggalnya 2011? | Dataset berakhir 9 Des 2011. Recency dihitung dari tanggal acuan itu agar masuk akal; di produksi mode diganti `realtime`. | topbar |
| Prediksi pasti benar? | Tidak; itu peluang. Yang diuji adalah tingkat churn kelompoknya. Level risiko tervalidasi: 21 % / 55 % / 84 % churn aktual. | halaman Model |

---

## 7. Masalah umum

| Gejala | Penyebab | Solusi |
|---|---|---|
| Invoice tersimpan, muncul peringatan "ML service tidak merespons" | ML service mati | nyalakan uvicorn; `queue:work` akan menghitung ulang otomatis |
| `composer create-project` gagal | PHP < 8.3 atau Composer lama | Laravel 13 butuh PHP 8.3+; `composer self-update` |
| Semua pelanggan KRITIS/HILANG | mode tanggal `realtime` | set `SETIA_DATE_MODE=dataset` dan `ML_REFERENCE_DATE_MODE=max_data`, lalu `setia:score-all` |
| `ModuleNotFoundError` / gagal memuat `.joblib` | versi library berbeda | `pip install -r requirements.txt` di `.venv`, latih ulang di notebook bila perlu |
| Banner "ML service offline" | uvicorn belum jalan / token beda | cek terminal 1 dan `ML_API_TOKEN` di kedua `.env` |
| Nama segmen/strategi lama | model baru belum disinkron | `php artisan setia:sync` |
| Font bukan Poppins | file woff2 tidak ada | cek `web/public/fonts/` |
| Halaman lambat | indeks belum ada | `php artisan migrate:fresh --seed` lalu impor ulang |
