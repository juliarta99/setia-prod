# DATABASE_SCHEMA.md — SETIA

Database: **MySQL 8 / MariaDB 10.6+**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Satu database (`setia`) dipakai bersama oleh Laravel (web) dan ML service (Python).

- Semua tabel **dibuat oleh migration Laravel** (`web-src/database/migrations`, tersalin ke `web/` oleh `pasang-web`). Jalankan `php artisan migrate --seed`. Tidak ada SQL manual.
- Untuk test ML service tanpa Laravel, `python -m ml_service.jobs dev-schema` membuat tabel yang sama dari `db.py`.
- `ml-service/ml_service/db.py` hanya **mencerminkan** kolom yang dibaca/ditulis Python. Mengubah kolom = ubah **migration + db.py + dokumen ini** dalam satu commit.
- Waktu disimpan tanpa zona waktu (DATETIME). Dataset Online Retail II memakai waktu Inggris; aplikasi menampilkan apa adanya.

---

## 1. Kepemilikan tabel

| Kelompok | Tabel | Ditulis oleh | Dibaca oleh |
|---|---|---|---|
| Transaksi | `customers`, `products`, `invoices`, `invoice_items` | **Laravel** (form, `php artisan setia:import`) | Laravel, ML service |
| Hasil ML per pelanggan | `customer_ml_profiles`, `ml_prediction_logs` | **ML service** | Laravel |
| Katalog model | `ml_model_versions`, `ml_segments`, `ml_association_rules`, `ml_popular_products` | **ML service** | Laravel |
| Aturan keputusan | `ml_rfm_segments`, `ml_priority_rules` | **Seeder Laravel** (isi dari jurnal & notebook), disinkronkan ML service bila metadata berubah | Laravel, ML service |
| Tindakan retensi | `retention_actions` | **Laravel** (tim pemasaran) | Laravel |
| Monitoring | `ml_job_runs` | **ML service** | Laravel |
| Bawaan Laravel | `users`, `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens` | Laravel | Laravel |

Aturan keras:
1. Laravel **tidak pernah** menghitung atau menulis hasil ML (probabilitas, segmen, skor RFM, urgensi). Satu-satunya tempat logika itu adalah ML service.
2. ML service **tidak pernah** menulis tabel transaksi.
3. Pengecualian: `php artisan setia:prune-logs` menghapus `ml_prediction_logs` lama.

---

## 2. ERD

```mermaid
erDiagram
    customers ||--o{ invoices : melakukan
    invoices ||--|{ invoice_items : berisi
    products ||--o{ invoice_items : "dijual sebagai"
    customers ||--o| customer_ml_profiles : "keputusan terkini"
    customers ||--o{ ml_prediction_logs : "riwayat keputusan"
    customers ||--o{ retention_actions : "ditindaklanjuti"
    users ||--o{ retention_actions : mencatat
    ml_segments ||--o{ customer_ml_profiles : segment_code
    ml_rfm_segments ||--o{ customer_ml_profiles : rfm_segment_code
    ml_priority_rules ||--o{ customer_ml_profiles : "value_tier + risk_level"
    ml_model_versions ||--o{ customer_ml_profiles : model_version
    ml_model_versions ||--o{ ml_association_rules : model_version
    ml_model_versions ||--o{ ml_popular_products : model_version
```

---

## 3. Tabel transaksi (milik Laravel)

### `customers`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | = `Customer ID` dataset (12346–18287). Pelanggan baru dari web: `MAX(id)+1`. |
| `name` | VARCHAR(120) NULL | Dataset tidak punya nama → tampilkan "Pelanggan #12346". |
| `email` | VARCHAR(160) NULL | |
| `country` | VARCHAR(80) | |
| `created_at`, `updated_at` | TIMESTAMP | |

### `products`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | |
| `stock_code` | VARCHAR(20) UNIQUE | |
| `description` | VARCHAR(255) | **kunci yang dipakai association rules** (rule memakai `Description`) |
| `unit_price` | DECIMAL(10,2) | harga terakhir |
| `is_active` | BOOLEAN default 1 | |
| `created_at`, `updated_at` | TIMESTAMP | |
Indeks: `INDEX(description)` untuk autocomplete.

### `invoices`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | |
| `invoice_no` | VARCHAR(20) UNIQUE | dataset: `536365`, batal: `C536379`; web: `WEB000001` |
| `customer_id` | BIGINT UNSIGNED FK → customers.id | |
| `invoice_date` | DATETIME | invoice web, mode `dataset`: = tanggal invoice terakhir di DB, agar tanggal acuan tidak bergeser (CLAUDE.md §6) |
| `country` | VARCHAR(80) | |
| `is_cancelled` | BOOLEAN | `true` bila diawali `C` |
| `source` | ENUM('dataset','web') default 'dataset' | menandai invoice demo |
| `created_at`, `updated_at` | TIMESTAMP | |
Indeks: `(customer_id, invoice_date)`, `(invoice_date)`.

### `invoice_items`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK AI | |
| `invoice_id` | FK → invoices.id ON DELETE CASCADE | |
| `product_id` | FK → products.id NULL | |
| `stock_code` | VARCHAR(20) | disalin, agar histori tetap utuh bila produk diubah |
| `description` | VARCHAR(255) | disalin |
| `quantity` | INT | **sudah di-capping** (≤ batas `cleaning.cap_upper.Quantity` di metadata model) |
| `unit_price` | DECIMAL(10,2) | **sudah di-capping** (≤ `cap_upper.Price`) |
| `line_total` | DECIMAL(12,2) | `quantity × unit_price` |
Indeks: `(invoice_id)`, `(description)`.

> Capping dilakukan Laravel saat menyimpan invoice web, memakai batas dari `GET /model` ML service (bukan angka yang ditulis di kode).

---

## 4. Tabel hasil ML (ditulis ML service)

### `customer_ml_profiles` — satu baris per pelanggan, keputusan terkini
Inilah "tabel keputusan" yang dibaca hampir semua halaman.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `customer_id` | BIGINT UNSIGNED PK, FK → customers.id | |
| `model_version` | VARCHAR(32) FK → ml_model_versions.version | |
| `reference_date` | DATE | tanggal acuan saat dihitung |
| `scored_at` | DATETIME | |
| **Fitur** | | |
| `recency` | INT | hari sejak belanja terakhir |
| `frequency` | INT | jumlah invoice (tidak batal) |
| `monetary` | DECIMAL(12,2) | total belanja |
| `avg_basket_value` | DECIMAL(10,2) | rata-rata nilai per baris belanja |
| `unique_products` | INT | |
| `tenure_days` | INT | hari antara belanja pertama & terakhir |
| `customer_age` | INT | `recency + tenure_days` |
| `recency_ratio` | DECIMAL(10,3) | `recency / (rata-rata jarak belanja + 1)` |
| `return_rate` | DECIMAL(5,4) | invoice batal / invoice belanja (maks. 1), hanya untuk tampilan |
| `last_invoice_at` | DATETIME | |
| **Lapisan 1 — Segmen (K-Means)** | | |
| `segment_code` | VARCHAR(16) FK → ml_segments.code | `LOYAL` / `POTENSIAL` / `BERISIKO` / `HILANG` / `BARU` |
| **Lapisan 2 — Matriks RFM** | | |
| `r_score`, `f_score`, `m_score`, `fm_score` | TINYINT | 1–5 |
| `rfm_segment_code` | VARCHAR(32) FK → ml_rfm_segments.code | mis. `cant_lose_them` |
| **Lapisan 3 — Risiko & urgensi** | | |
| `churn_probability` | DECIMAL(6,4) | 0–1 |
| `churn_label` | TINYINT | 1 bila ≥ threshold model |
| `risk_level` | ENUM('RENDAH','SEDANG','TINGGI') | |
| `value_tier` | ENUM('RENDAH','SEDANG','TINGGI') | dari `fm_score` |
| `urgency` | ENUM('KRITIS','TINGGI','SEDANG','RUTIN') | dari `ml_priority_rules` |
| `urgency_order` | TINYINT | KRITIS=1 … RUTIN=4 (untuk ORDER BY) |
| `expected_loss` | DECIMAL(12,2) | `churn_probability × monetary` |
| **Penjelasan** | | |
| `reasons` | JSON | daftar kalimat "Kenapa?" (maks. 3), dibangkitkan ML service dari fitur |
| `previous_rfm_segment_code` | VARCHAR(32) NULL | sel sebelum scoring terakhir (untuk panah naik-turun) |
| `previous_urgency` | VARCHAR(8) NULL | |
| `previous_churn_probability` | DECIMAL(6,4) NULL | |
| `updated_at` | DATETIME | |

Indeks:
- `INDEX idx_queue (urgency_order, expected_loss DESC)` → antrean Prioritas
- `INDEX (segment_code)`, `INDEX (rfm_segment_code)`, `INDEX (r_score, fm_score)`, `INDEX (risk_level)`

### `ml_prediction_logs` — riwayat setiap scoring
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT PK AI | |
| `customer_id` | BIGINT UNSIGNED, INDEX | |
| `model_version` | VARCHAR(32) | |
| `triggered_by` | VARCHAR(10) | `nightly` / `invoice` / `manual` / `retrain` / `import` (bukan `trigger`, karena kata itu dicadangkan MySQL) |
| `invoice_id` | BIGINT NULL | diisi bila `triggered_by = invoice` |
| `churn_probability` | DECIMAL(6,4) | |
| `risk_level`, `segment_code`, `rfm_segment_code`, `urgency` | VARCHAR | snapshot |
| `r_score`, `fm_score` | TINYINT | |
| `created_at` | DATETIME, INDEX | |
Indeks: `(customer_id, created_at)`. Dipakai untuk grafik riwayat dan panah perubahan di matriks kecil.

---

## 5. Katalog model (ditulis ML service)

### `ml_model_versions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `version` | VARCHAR(32) PK | mis. `20261124-013000` |
| `status` | ENUM('active','candidate','rejected','archived') | hanya satu `active` |
| `churn_algorithm` | VARCHAR(40) | `RandomForest` |
| `churn_test_auc` | DECIMAL(5,4) | 0,811 |
| `churn_threshold` | DECIMAL(5,4) | Youden's J |
| `segment_k` | TINYINT | 5 |
| `segment_silhouette` | DECIMAL(5,4) | 0,254 |
| `rules_count` | INT | 1.731 |
| `rules_hit_at5` | DECIMAL(5,4) | 0,118 |
| `rfm_edges` | JSON | batas kuintil `{"Recency":[...],"Frequency":[...],"Monetary":[...]}` |
| `gate_result` | JSON | hasil quality gate |
| `metadata` | JSON | salinan penuh `metadata.json` |
| `created_at`, `activated_at` | DATETIME | |

### `ml_segments`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `code` | VARCHAR(16) PK | |
| `name` | VARCHAR(80) | "Pelanggan Loyal Bernilai Tinggi" |
| `description` | TEXT | ciri segmen (dari notebook §3.3) |
| `dominant_rfm_segment_code` | VARCHAR(32) | sel matriks terbanyak di segmen ini |
| `default_action` | TEXT | = strategi sel dominan (tidak ditulis manual) |
| `median_profile` | JSON | median R, F, M, dst. |
| `customer_count` | INT | |
| `revenue_share` | DECIMAL(5,4) | porsi pendapatan |
| `sort_order` | TINYINT | LOYAL=1 … BARU=5 |
| `model_version` | VARCHAR(32) | |

### `ml_association_rules`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT PK AI | |
| `model_version` | VARCHAR(32), INDEX | |
| `antecedents` | JSON | array `Description` |
| `consequents` | JSON | |
| `antecedent_key` | VARCHAR(255), INDEX | antecedent diurutkan & digabung `|` (untuk pencarian cepat fallback) |
| `support`, `confidence`, `lift` | DECIMAL(8,5) | |

### `ml_popular_products`
| `id` | `model_version` | `rank` (1–50) | `description` |
|---|---|---|---|
Dipakai sebagai cadangan rekomendasi bila tidak ada rule yang cocok atau ML service mati.

---

## 6. Aturan keputusan (seed dari jurnal, disinkronkan dengan metadata model)

### `ml_rfm_segments` — 10 sel Matriks Strategi RFM
| Kolom | Tipe | Keterangan |
|---|---|---|
| `code` | VARCHAR(32) PK | snake_case |
| `name_en` | VARCHAR(40) | nama di jurnal |
| `name_id` | VARCHAR(40) | nama di UI |
| `r_min`, `r_max`, `fm_min`, `fm_max` | TINYINT | rentang skor |
| `action_group` | ENUM('pertahankan','kembangkan','ingatkan','selamatkan','bangunkan') | warna di UI |
| `strategy` | TEXT | strategi |
| `source` | VARCHAR(160) | sitasi |
| `sort_order` | TINYINT | |

Isi seed (`RfmSegmentSeeder`), **jangan diubah tanpa mengubah notebook**:

| code | name_en | name_id | R | FM | group | strategy |
|---|---|---|---|---|---|---|
| `champions` | Champions | Juara | 5 | 4–5 | pertahankan | Beri hadiah khusus, akses prioritas produk baru, program loyalitas eksklusif |
| `loyal_customers` | Loyal Customers | Pelanggan Setia | 3–4 | 4–5 | pertahankan | Tawaran eksklusif, email personal, bundling produk, program referral |
| `potential_loyalists` | Potential Loyalists | Calon Setia | 4–5 | 2–3 | kembangkan | Diskon pembelian berikutnya, konten edukasi produk, layanan proaktif |
| `promising` | Promising | Menjanjikan | 4 | 1 | kembangkan | Promo pembelian kedua, upselling dan cross-selling |
| `new_customers` | New Customers | Pelanggan Baru | 5 | 1 | kembangkan | Promo pembelian kedua, upselling dan cross-selling (mengikuti sel Promising) |
| `need_attention` | Need Attention | Perlu Perhatian | 3 | 3 | ingatkan | Penawaran terbatas waktu, pengingat produk yang sering dibeli, survei kepuasan |
| `about_to_sleep` | About to Sleep | Hampir Tidur | 3 | 1–2 | ingatkan | Diskon besar, kontak personal, email pengingat |
| `at_risk` | At Risk | Berisiko | 1–2 | 3–4 | selamatkan | Survei alasan berhenti, tawaran untuk kembali, layanan khusus |
| `cant_lose_them` | Can't Lose Them | Jangan Sampai Hilang | 1–2 | 5 | selamatkan | Tawaran pembelian ulang eksklusif, pengingat produk favorit, layanan VIP |
| `hibernating` | Hibernating | Tertidur | 1–2 | 1–2 | bangunkan | Penawaran menarik (diskon besar, bundling), kampanye email pengingat |

`source`: rentang = Samidi, Suladi & Kusumaningsih (2023), Jurnal RESTI 7(6), Tabel 1; strategi = Robo dkk. (2024), IJISTECH 8(3), Tabel 5.

### `ml_priority_rules` — 9 aturan urgensi
| Kolom | Tipe |
|---|---|
| `value_tier` | ENUM('RENDAH','SEDANG','TINGGI') |
| `risk_level` | ENUM('RENDAH','SEDANG','TINGGI') |
| `urgency` | ENUM('KRITIS','TINGGI','SEDANG','RUTIN') |
| `sla_days` | SMALLINT NULL |
| `sla_label` | VARCHAR(60) |
PK: `(value_tier, risk_level)`.

| value_tier \ risk | RENDAH | SEDANG | TINGGI |
|---|---|---|---|
| TINGGI (FM 4–5) | RUTIN | TINGGI | KRITIS |
| SEDANG (FM 3) | RUTIN | SEDANG | TINGGI |
| RENDAH (FM 1–2) | RUTIN | RUTIN | SEDANG |

SLA: KRITIS 7 hari "kontak personal", TINGGI 14 hari "kampanye terpersonalisasi", SEDANG 30 hari "kampanye otomatis", RUTIN NULL "program reguler".

---

## 7. Tindakan retensi (milik Laravel)

### `retention_actions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT PK AI | |
| `customer_id` | FK → customers.id | |
| `user_id` | FK → users.id | |
| `urgency_at_action` | VARCHAR(8) | snapshot saat dicatat |
| `rfm_segment_code` | VARCHAR(32) | snapshot |
| `channel` | ENUM('email','telepon','whatsapp','voucher','lainnya') | |
| `status` | ENUM('direncanakan','dihubungi','berhasil','tidak_respons') | |
| `note` | TEXT NULL | |
| `due_at` | DATE | dari SLA urgensi |
| `done_at` | DATETIME NULL | |
| `created_at`, `updated_at` | TIMESTAMP | |
Indeks: `(customer_id, created_at)`, `(status, due_at)`.

### `ml_job_runs`
| `id` | `job_name` (score-all, score-customer, retrain, sync) | `status` (running/success/failed/skipped) | `triggered_by` (cli/api) | `rows_affected` | `message` TEXT | `started_at` | `finished_at` |
|---|---|---|---|---|---|---|---|

---

## 8. Query penting (acuan Eloquent/Query Builder)

**Antrean prioritas** (halaman Prioritas & Ringkasan):
```sql
SELECT p.*, c.country, s.name_id AS rfm_name, s.strategy
FROM customer_ml_profiles p
JOIN customers c ON c.id = p.customer_id
JOIN ml_rfm_segments s ON s.code = p.rfm_segment_code
LEFT JOIN retention_actions a ON a.customer_id = p.customer_id AND a.status IN ('direncanakan','dihubungi')
WHERE p.urgency IN ('KRITIS','TINGGI') AND a.id IS NULL
ORDER BY p.urgency_order, p.expected_loss DESC
LIMIT 25;
```

**Isi matriks RFM 5×5:**
```sql
SELECT r_score, fm_score, rfm_segment_code, COUNT(*) n
FROM customer_ml_profiles GROUP BY r_score, fm_score, rfm_segment_code;
```

**Segmen × sel matriks (persen per baris):**
```sql
SELECT segment_code, rfm_segment_code, COUNT(*) n
FROM customer_ml_profiles GROUP BY segment_code, rfm_segment_code;
```

**Segmen × risiko (inti argumen "loyal tapi churn tinggi"):**
```sql
SELECT segment_code, risk_level, COUNT(*) n, ROUND(AVG(churn_probability),3) avg_p
FROM customer_ml_profiles GROUP BY segment_code, risk_level;
```

**Riwayat satu pelanggan:**
```sql
SELECT created_at, churn_probability, urgency, rfm_segment_code, triggered_by
FROM ml_prediction_logs WHERE customer_id = ? ORDER BY created_at DESC LIMIT 30;
```

---

## 9. Volume & performa

| Tabel | Baris (dataset penuh) |
|---|---|
| `invoice_items` | ± 808 ribu |
| `invoices` | ± 44 ribu |
| `customers` | ± 5,9 ribu |
| `customer_ml_profiles` | ± 5,9 ribu |
| `ml_association_rules` | ± 1,7 ribu |

- Impor memakai `LOAD DATA`/insert batch 5.000 baris, indeks dibuat setelah impor (± 30 detik).
- Semua halaman daftar memakai pagination 25 baris; tidak ada query tanpa `LIMIT` di halaman web.
