# DESIGN_SYSTEM.md — SETIA

Design system untuk web **SETIA** (Sistem Prioritisasi Retensi Pelanggan Ritel, Kelompok 1 Sains Data).
Dokumen ini **wajib** diikuti oleh semua halaman. Kalau ada keputusan tampilan yang tidak tercakup di sini, pilih yang paling sederhana dan konsisten dengan yang sudah ada, lalu tambahkan aturannya ke dokumen ini.

> Implementasi: `web/public/css/tokens.css` (token) + `web/public/css/app.css` (komponen). Blade + CSS polos, **tanpa npm build**.

---

## 1. Prinsip

SETIA adalah **alat kerja tim retensi**, bukan landing page. Pengguna datang untuk menjawab: *siapa yang harus dihubungi hari ini, dengan strategi apa, dan kenapa*. Setiap keputusan desain diuji dengan pertanyaan itu.

| Prinsip | Artinya di layar |
|---|---|
| **Keputusan dulu, angka kemudian** | Setiap halaman dibuka dengan jawaban (mis. "12 pelanggan KRITIS perlu dihubungi minggu ini"), baru tabel/grafik pendukung. |
| **Setiap angka bisa ditelusuri** | Angka agregat bisa diklik → daftar pelanggan yang membentuknya. Model dan sumber aturan disebut di bawah tabel/grafik. |
| **Satu warna = satu arti** | Biru = aksi & identitas. Merah/oranye/kuning = urgensi. Tidak ada warna dekoratif. |
| **Padat tapi bernapas** | Tabel rapat (baris 44px), tapi antarbagian diberi jarak tegas (32–48px). |
| **Bahasa manusia** | Label dalam Bahasa Indonesia yang dipakai tim pemasaran, bukan nama variabel. `RecencyRatio 6,1` ditampilkan sebagai "diam 6× lebih lama dari biasanya". |

### Yang dilarang (anti "AI slop")
- Gradien di header/hero, glassmorphism, blob dekoratif, ilustrasi 3D, bayangan tebal di semua kartu.
- Emoji di UI. Ikon di dalam lingkaran berwarna di setiap kartu KPI.
- Empat kartu KPI identik berbaris sebagai pembuka setiap halaman. KPI ditampilkan sebagai **satu strip** (lihat §6.3) dan hanya di Ringkasan.
- Sapaan basa-basi ("Selamat datang kembali!", "Mari mulai perjalanan data Anda").
- Judul grafik generik ("Grafik Segmen", "Statistik"). Judul grafik = **temuannya** ("LOYAL 21 % pelanggan, 70 % pendapatan").
- Legend terpisah bila label bisa ditaruh langsung di grafik. Pie/donut chart lebih dari 3 irisan. Grafik 3D.
- Teks rata tengah untuk paragraf/tabel. Huruf kapital semua untuk kalimat (kecuali kode segmen seperti `LOYAL`, `KRITIS`).
- Placeholder "Lorem ipsum", angka karangan, atau data dummy di demo. Semua angka dari database.
- Animasi yang tidak membawa informasi (bounce, shimmer berulang, confetti).
- Warna sebagai satu-satunya pembawa arti. Badge selalu punya teks.

---

## 2. Warna

### 2.1 Primary — Biru SETIA
Skala disusun manual (bukan biru default Tailwind/Bootstrap) agar identitas terasa milik sendiri.

| Token | Hex | Pakai untuk |
|---|---|---|
| `--blue-50` | `#EEF3FD` | latar baris terpilih, latar sel matriks "Kembangkan" |
| `--blue-100` | `#DCE6FB` | latar tab aktif, badge info |
| `--blue-200` | `#B9CDF6` | border fokus lembut, garis grid grafik terpilih |
| `--blue-300` | `#8BABEE` | seri grafik sekunder |
| `--blue-400` | `#5A84E2` | segmen POTENSIAL di grafik |
| `--blue-500` | `#3565D4` | hover tombol primary |
| **`--blue-600`** | **`#2350BD`** | **primary**: tombol utama, link, sidebar aktif, segmen LOYAL |
| `--blue-700` | `#1C409A` | tombol primary saat ditekan, teks link hover |
| `--blue-800` | `#18357C` | latar sidebar |
| `--blue-900` | `#142B61` | teks di atas `--blue-50` bila perlu kontras tinggi |

Kontras: `--blue-600` di atas putih = 7,1 : 1 (lolos AA untuk teks normal).

### 2.2 Netral (sedikit kebiruan agar menyatu dengan primary)
| Token | Hex | Pakai untuk |
|---|---|---|
| `--ink-900` | `#141A26` | judul, angka penting |
| `--ink-700` | `#3A4354` | teks isi |
| `--ink-500` | `#667085` | teks sekunder, label kolom, keterangan |
| `--ink-300` | `#C5CBD5` | border input |
| `--ink-200` | `#DDE1E8` | garis tabel, divider |
| `--ink-100` | `#ECEEF2` | latar header tabel, latar badge netral |
| `--canvas` | `#F6F7F9` | latar halaman |
| `--surface` | `#FFFFFF` | latar panel/tabel |

### 2.3 Semantik — urgensi & risiko
Urgensi dan risiko **selalu** ditampilkan dengan teks. Warna hanya penguat. Urutan kecerahan dibuat berbeda agar tetap terbaca oleh pengguna buta warna.

| Arti | Teks | Latar | Contoh |
|---|---|---|---|
| Urgensi **KRITIS** | `#A3180F` | `#FDE8E6` | badge `KRITIS` |
| Urgensi **TINGGI** | `#A54400` | `#FEEEDC` | badge `TINGGI` |
| Urgensi **SEDANG** | `#715400` | `#FBF3D2` | badge `SEDANG` |
| Urgensi **RUTIN** | `#475467` | `#ECEEF2` | badge `RUTIN` |
| Risiko churn **TINGGI** (p ≥ 0,7) | `#A3180F` | `#FDE8E6` | |
| Risiko churn **SEDANG** (0,4–0,7) | `#715400` | `#FBF3D2` | |
| Risiko churn **RENDAH** (< 0,4) | `#17663F` | `#E3F3EA` | |
| Sukses (form tersimpan) | `#17663F` | `#E3F3EA` | alert |
| Galat | `#A3180F` | `#FDE8E6` | alert |

### 2.4 Warna segmen K-Means (grafik & penanda)
Warna mengikuti makna, bukan pelangi: biru = aktif bernilai, teal = baru datang, amber = mulai pergi, abu = sudah pergi.

| Segmen | Hex | Alasan |
|---|---|---|
| `LOYAL` | `#2350BD` | primary: aset utama |
| `POTENSIAL` | `#7FA0E8` | biru muda: aktif, nilai menengah |
| `BARU` | `#0E7C86` | teal: berbeda dari biru, "baru tumbuh" |
| `BERISIKO` | `#C26A12` | amber: peringatan |
| `HILANG` | `#98A2B3` | abu: sudah tidak aktif |

Di tabel, segmen tampil sebagai **teks + kotak kecil 8×8 px** berwarna (bukan pill penuh warna), agar tabel tidak ramai.

### 2.5 Warna kelompok strategi pada Matriks RFM
Lima kelompok untuk membaca arah strategi (warna saja; isi strategi tetap dari jurnal).

| Kelompok | Sel matriks | Latar | Teks |
|---|---|---|---|
| Pertahankan | Champions, Loyal Customers | `#2350BD` | `#FFFFFF` |
| Kembangkan | Potential Loyalists, Promising, New Customers | `#DCE6FB` | `#142B61` |
| Ingatkan | Need Attention, About to Sleep | `#FBF0D2` | `#5C4300` |
| Selamatkan | At Risk, Can't Lose Them | `#F7D9D3` | `#7A1A10` |
| Bangunkan (biaya rendah) | Hibernating | `#E4E7EC` | `#3A4354` |

---

## 3. Tipografi

Satu keluarga: **Poppins** (Google Fonts), di-*self-host* di `web/public/fonts/` agar demo tetap rapi tanpa internet.

```html
<!-- layouts/app.blade.php -->
<link rel="preload" href="/fonts/poppins-500.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/css/tokens.css">
<link rel="stylesheet" href="/css/app.css">
```

Bobot yang dipakai hanya **400, 500, 600**. Jangan memakai 700+ (Poppins tebal terlalu "berteriak" untuk dashboard).

| Token | Ukuran / line-height | Bobot | Pakai untuk |
|---|---|---|---|
| `--fs-display` | 32 / 40 | 600 | angka utama di strip KPI, angka keputusan di detail pelanggan |
| `--fs-h1` | 24 / 32 | 600 | judul halaman |
| `--fs-h2` | 18 / 26 | 600 | judul bagian, judul grafik (berupa temuan) |
| `--fs-body` | 14 / 22 | 400 | teks isi, sel tabel |
| `--fs-label` | 13 / 18 | 500 | label kolom, label form, badge |
| `--fs-caption` | 12 / 16 | 400 | sumber, keterangan model, timestamp |

Aturan:
- Poppins lebar, jadi teks isi **14 px** (bukan 16) dan lebar paragraf maksimal **72ch**.
- Angka di tabel: rata kanan + `font-variant-numeric: tabular-nums`.
- Format Indonesia: `1.234,56`, persen `54,2 %`, mata uang `£ 4.472` (dataset dalam Pound sterling, tulis jelas di header kolom).
- Label kolom **sentence case**: "Terakhir belanja", bukan "TERAKHIR BELANJA".
- Huruf kapital hanya untuk **kode** (`LOYAL`, `KRITIS`, `RENDAH`) yang memang nilai data.

---

## 4. Ruang, grid, bentuk

| Token | Nilai |
|---|---|
| Satuan dasar | 4 px |
| `--space-1..8` | 4, 8, 12, 16, 24, 32, 48, 64 |
| Sidebar | 232 px, latar `--blue-800` |
| Konten | max-width 1280 px, padding 32 px |
| Grid halaman | 12 kolom, gutter 24 px |
| Radius | `--r-sm` 4 px (badge, input), `--r-md` 8 px (panel, tombol). Tidak ada radius > 8 px. |
| Border | 1 px `--ink-200`. Panel memakai border, **bukan** bayangan. |
| Bayangan | hanya untuk elemen melayang (dropdown, toast, modal): `0 8px 24px rgba(20,26,38,.12)` |
| Tinggi baris tabel | 44 px; header 36 px |
| Tinggi kontrol | input/tombol 36 px; tombol kecil 30 px |

---

## 5. Ikon & grafik

- Ikon: set garis tunggal (mis. Lucide/Heroicons outline) sebagai SVG inline 16–18 px, `stroke-width: 1.75`, warna mengikuti teks. Ikon hanya di sidebar, tombol aksi, dan status. **Tidak** di setiap judul.
- Grafik: **Chart.js 4** disalin ke `web/public/vendor/chart.umd.min.js` (tanpa CDN saat demo).
  - Maksimal 2 warna + abu. Seri yang dibahas berwarna, sisanya `--ink-300`.
  - Label nilai langsung di ujung bar. Legend hanya bila > 2 seri.
  - Sumbu Y mulai dari 0 untuk bar. Grid horizontal saja, warna `--ink-100`.
  - Di bawah setiap grafik ada satu baris caption: sumber data + model versi (mis. "Data uji 1.315 pelanggan · model 20261124-0130").
- Jenis grafik yang dipakai: bar horizontal (perbandingan kategori), bar bertumpuk 100 % (komposisi), line (riwayat probabilitas churn satu pelanggan), heatmap/grid (matriks RFM, segmen × risiko). **Tidak ada** pie dengan > 3 irisan, radar, atau gauge.

---

## 6. Komponen

Nama kelas CSS dan partial Blade disebut di setiap komponen. Gunakan partial; jangan menyalin markup.

### 6.1 Tombol — `.btn` · `partials/button`
| Varian | Tampilan | Pakai |
|---|---|---|
| `.btn-primary` | latar `--blue-600`, teks putih | satu aksi utama per layar ("Simpan invoice", "Tandai dihubungi") |
| `.btn-secondary` | border `--ink-300`, latar putih, teks `--ink-900` | aksi lain |
| `.btn-ghost` | tanpa border, teks `--blue-600` | aksi ringan di tabel ("Lihat") |
| `.btn-danger` | teks `#A3180F`, border `#F1B9B2` | hapus/batal invoice |

Label tombol = kata kerja + objek: "Hitung ulang prediksi", bukan "Submit" atau "Proses".

### 6.2 Badge
- `partials/badge-urgency` → `KRITIS` / `TINGGI` / `SEDANG` / `RUTIN` (warna §2.3, tinggi 22 px, radius 4).
- `partials/badge-risk` → `RENDAH` / `SEDANG` / `TINGGI` + persen di sebelahnya: `TINGGI 81 %`.
- `partials/segment-tag` → kotak 8 px warna segmen + kode segmen. `title` = nama panjang.
- `partials/rfm-tag` → nama sel matriks dalam Bahasa Indonesia + skor kecil: `Jangan Sampai Hilang · 2-5-5`.

### 6.3 Strip KPI — `.kpi-strip` (hanya di Ringkasan)
Satu panel horizontal, 4–5 angka dipisah garis vertikal. Setiap angka: label (13 px, `--ink-500`) di atas, angka (32 px, 600) di bawah, lalu satu baris konteks (12 px): "naik 3 dari kemarin" atau "dari 5.852 pelanggan". Angka yang menuntut tindakan (pelanggan KRITIS) berwarna teks `#A3180F`. Tidak ada ikon.

### 6.4 Tabel — `.table`
- Header latar `--ink-100`, label 13 px 500, **sticky** saat scroll.
- Kolom angka rata kanan. Kolom pertama (pelanggan) berisi ID + negara kecil di bawahnya.
- Baris bisa diklik (seluruh baris = link ke detail), hover latar `--blue-50`.
- Pagination di bawah kanan: "1–25 dari 312". Filter aktif tampil sebagai chip di atas tabel dengan tombol hapus.
- Empty state: satu kalimat penjelasan + satu aksi. Contoh: "Belum ada pelanggan KRITIS. Jalankan scoring di menu Model, atau ubah filter."

### 6.5 Panel Keputusan — `partials/decision-panel` (inti detail pelanggan)
Empat kolom sejajar, membaca dari kiri ke kanan seperti kalimat:

```
┌ SIAPA ─────────┬ STRATEGI ───────────────┬ SEBERAPA CEPAT ─────┬ TAWARKAN ─────────────┐
│ ▪ LOYAL         │ Jangan Sampai Hilang     │ KRITIS              │ Regency Cakestand     │
│ Pelanggan Loyal │ Can't Lose Them · 2-5-5  │ ≤ 7 hari, personal  │ Roses Regency Teacup  │
│ Bernilai Tinggi │ Tawaran pembelian ulang  │ Risiko TINGGI 81 %  │ (dari riwayat belanja)│
│                 │ eksklusif, layanan VIP   │ Nilai TINGGI (FM 5) │                       │
│ K-Means k=5     │ Samidi 2023; Robo 2024   │ Random Forest       │ FP-Growth             │
└─────────────────┴──────────────────────────┴─────────────────────┴───────────────────────┘
```
Baris bawah setiap kolom (12 px, `--ink-500`) menyebut **sumber keputusan**, agar dosen langsung melihat lapisan mana yang menjawab apa.

### 6.6 Kotak "Kenapa?" — `partials/why`
Di bawah panel keputusan. Maksimal 3 kalimat, dibangkitkan dari fitur (bukan teks bebas), contoh:
- "Biasanya belanja tiap ± 16 hari, tetapi sudah 335 hari tidak belanja (21× ritme normalnya)."
- "Total belanja £ 2.982 dalam 20 transaksi, termasuk 20 % teratas (skor F = 5, M = 5)."
- "Karena nilainya tinggi dan risikonya tinggi, pelanggan ini masuk urgensi KRITIS."

### 6.7 Matriks RFM — `partials/rfm-matrix`
- Grid 5 × 5: baris R = 5 (atas) → 1 (bawah), kolom FM = 1 (kiri) → 5 (kanan). Sel 100 % lebar kolom, tinggi 72 px.
- Isi sel: nama sel (13 px 500) + jumlah pelanggan (18 px 600). Warna kelompok §2.5.
- Sel bisa diklik → daftar pelanggan sel itu. Sel yang sedang difilter diberi border 2 px `--ink-900`.
- Di detail pelanggan: matriks versi kecil (sel 28 px) dengan titik di posisi pelanggan, dan **panah titik-titik** dari posisi sebelumnya bila ada (menunjukkan "naik-turun").
- Label sumbu wajib: "R: makin atas makin baru belanja", "FM: makin kanan makin bernilai". Caption sumber: "Matriks: Samidi dkk. (2023) · Strategi: Robo dkk. (2024)".

### 6.8 Matriks prioritas — `partials/priority-matrix`
Grid 3 × 3 (nilai × risiko) berisi level urgensi + jumlah pelanggan. Dipakai di halaman Prioritas dan halaman "Cara kerja".

### 6.9 Form
- Label di atas input, 13 px 500. Bantuan di bawah, 12 px `--ink-500`.
- Galat di bawah input, teks `#A3180F`, input border `#D92D20`.
- Form invoice: tabel item yang bisa ditambah baris, autocomplete produk, total dihitung langsung, rekomendasi produk muncul di panel kanan saat item ditambahkan.

### 6.10 Toast perubahan prediksi — `partials/rescore-toast`
Setelah invoice disimpan, toast di kanan bawah selama 8 detik (bisa ditutup):
"Prediksi #14590 diperbarui: risiko TINGGI 81 % → SEDANG 46 % · sel Can't Lose Them → Champions · urgensi KRITIS → RUTIN. Lihat detail"
Ini momen demo terpenting: perubahan ditulis **sebelum → sesudah** dengan panah.

### 6.11 Status sistem (topbar)
Kanan atas: "Tanggal acuan 10 Des 2011" · titik hijau/merah + "Model 20261124-0130" atau "ML service offline (memakai hasil terakhir)". Tidak ada avatar besar atau lonceng notifikasi kosong.

---

## 7. Pola halaman

| Halaman | Kalimat pembuka (dinamis) | Isi utama |
|---|---|---|
| Ringkasan | "**{n} pelanggan KRITIS** dan {m} TINGGI perlu ditangani. Nilai yang terancam £ {x}." | strip KPI · 10 antrean teratas · matriks RFM mini · segmen (porsi pelanggan vs pendapatan) |
| Prioritas | "Urutkan kerja dari atas: urgensi, lalu kerugian yang diharapkan." | matriks prioritas 3×3 · tabel antrean + filter · aksi "Tandai dihubungi" |
| Pelanggan (detail) | ID, negara, "pelanggan sejak …" | panel keputusan · kenapa · matriks kecil · riwayat probabilitas · invoice · rekomendasi · log tindakan |
| Matriks RFM | "Strategi ditentukan oleh posisi skor R dan FM." | grid 5×5 · tabel strategi + sumber · churn aktual per sel (validasi) |
| Segmen | "5 segmen; LOYAL {a} % pelanggan menyumbang {b} % pendapatan." | profil median · porsi pelanggan vs pendapatan · sebaran segmen ke sel matriks |
| Transaksi | — | daftar invoice · form invoice baru (memicu rescore) |
| Rekomendasi | "Coba isi keranjang." | penguji keranjang · daftar rule teratas |
| Simulasi | "Ubah perilaku pelanggan, lihat keputusannya berubah." | form fitur + 8 preset kasus (A–H) · panel keputusan hasil |
| Model | versi aktif + metrik | metrik 3 model · riwayat versi · quality gate · riwayat job · tombol jalankan job |
| Cara kerja | — | alur 4 lapisan dengan angka evaluasi (halaman untuk dosen) |

Struktur setiap halaman: **judul (h1) → kalimat pembuka → konten utama → catatan sumber**. Breadcrumb hanya di halaman detail.

---

## 8. Penulisan (microcopy)

| Hindari | Pakai |
|---|---|
| "Churn Probability: 0.8123" | "Peluang tidak belanja 90 hari ke depan: **81 %**" |
| "Cluster 3" | "LOYAL · Pelanggan Loyal Bernilai Tinggi" |
| "Data berhasil diproses!" | "Invoice WEB000012 tersimpan. Prediksi #14590 diperbarui." |
| "Error 500" | "ML service tidak merespons. Prediksi memakai hasil terakhir (02:00). Coba lagi atau cek menu Model." |
| "Lihat Insight" | "Lihat pelanggan di sel ini" |
| "Rekomendasi AI" | "Sering dibeli bersama" |

Istilah baku: *pelanggan*, *invoice*, *segmen*, *sel matriks*, *risiko churn*, *urgensi*, *strategi*, *kerugian yang diharapkan*, *tanggal acuan*. Jangan mencampur "customer"/"pelanggan" di UI.

---

## 9. Aksesibilitas & kualitas

- Kontras teks ≥ 4,5 : 1. Fokus keyboard: outline 2 px `--blue-600` offset 2 px.
- Semua grafik punya ringkasan teks (caption/temuan) dan tabel data bisa dibuka.
- Lebar minimum yang didukung 1280 px (laptop demo). Di bawah 1024 px, sidebar menjadi ikon saja.
- Waktu muat halaman < 1 detik dengan data penuh (pakai pagination & indeks, lihat DATABASE_SCHEMA.md).

---

## 10. Token CSS (salin ke `web/public/css/tokens.css`)

```css
@font-face{font-family:"Poppins";src:url("/fonts/poppins-400.woff2") format("woff2");font-weight:400;font-display:swap}
@font-face{font-family:"Poppins";src:url("/fonts/poppins-500.woff2") format("woff2");font-weight:500;font-display:swap}
@font-face{font-family:"Poppins";src:url("/fonts/poppins-600.woff2") format("woff2");font-weight:600;font-display:swap}

:root{
  /* primary */
  --blue-50:#EEF3FD;--blue-100:#DCE6FB;--blue-200:#B9CDF6;--blue-300:#8BABEE;--blue-400:#5A84E2;
  --blue-500:#3565D4;--blue-600:#2350BD;--blue-700:#1C409A;--blue-800:#18357C;--blue-900:#142B61;
  /* netral */
  --ink-900:#141A26;--ink-700:#3A4354;--ink-500:#667085;--ink-300:#C5CBD5;--ink-200:#DDE1E8;--ink-100:#ECEEF2;
  --canvas:#F6F7F9;--surface:#FFFFFF;
  /* urgensi */
  --krit-fg:#A3180F;--krit-bg:#FDE8E6;--tinggi-fg:#A54400;--tinggi-bg:#FEEEDC;
  --sedang-fg:#715400;--sedang-bg:#FBF3D2;--rutin-fg:#475467;--rutin-bg:#ECEEF2;
  --rendah-fg:#17663F;--rendah-bg:#E3F3EA;
  /* segmen */
  --seg-loyal:#2350BD;--seg-potensial:#7FA0E8;--seg-baru:#0E7C86;--seg-berisiko:#C26A12;--seg-hilang:#98A2B3;
  /* matriks RFM */
  --rfm-keep-bg:#2350BD;--rfm-keep-fg:#FFFFFF;--rfm-grow-bg:#DCE6FB;--rfm-grow-fg:#142B61;
  --rfm-remind-bg:#FBF0D2;--rfm-remind-fg:#5C4300;--rfm-save-bg:#F7D9D3;--rfm-save-fg:#7A1A10;
  --rfm-sleep-bg:#E4E7EC;--rfm-sleep-fg:#3A4354;
  /* tipografi */
  --font:"Poppins",system-ui,-apple-system,"Segoe UI",sans-serif;
  --fs-display:32px;--fs-h1:24px;--fs-h2:18px;--fs-body:14px;--fs-label:13px;--fs-caption:12px;
  /* ruang & bentuk */
  --space-1:4px;--space-2:8px;--space-3:12px;--space-4:16px;--space-5:24px;--space-6:32px;--space-7:48px;--space-8:64px;
  --r-sm:4px;--r-md:8px;--line:1px solid var(--ink-200);
  --shadow-float:0 8px 24px rgba(20,26,38,.12);
  --sidebar-w:232px;--content-max:1280px;--row-h:44px;--control-h:36px;
}
html{font-family:var(--font);font-size:var(--fs-body);color:var(--ink-700);background:var(--canvas)}
.num{font-variant-numeric:tabular-nums;text-align:right}
```

---

## 11. Checklist sebelum halaman dianggap selesai

- [ ] Judul h1 + kalimat pembuka dinamis (berisi angka dari database).
- [ ] Hanya satu tombol primary.
- [ ] Semua badge punya teks; warna sesuai §2.3–2.5.
- [ ] Angka rata kanan, format Indonesia, satuan jelas.
- [ ] Grafik berjudul temuan + caption sumber/model.
- [ ] Empty state, loading, dan kondisi ML service offline sudah ditangani.
- [ ] Tidak ada satu pun item di daftar "Yang dilarang" (§1).
- [ ] Dicek di 1280 × 800 (resolusi proyektor kelas).
