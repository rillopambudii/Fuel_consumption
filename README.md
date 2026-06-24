# Fuel Telemetry Dashboard (Laravel + Blade)

Modul monitoring **RPM → estimasi konsumsi BBM** untuk kapal (mis. SADEWA 007).
Parsing Excel & seluruh perhitungan dilakukan **di server (PHP)**; front-end hanya
menampilkan dan meminta hitung-ulang lewat endpoint API saat asumsi diubah.

## Isi

```
app/Models/                 Vessel, Voyage, TelemetryPoint
app/Services/FuelEstimator  rumus BBM (satu-satunya sumber kebenaran)
app/Services/TelemetryParser baca .xlsx, deteksi header otomatis, validasi
app/Http/Requests/          validasi upload & asumsi
app/Http/Controllers/       FuelDashboardController
config/fuel.php             default asumsi (bisa via ENV)
database/migrations/        3 tabel
database/seeders/           data sample SADEWA 007 (31 Mar 2024)
routes/fuel.php             definisi route
resources/views/fuel/       dashboard.blade.php (UI)
```

## Cara pasang

1. **Salin folder** `app/`, `config/`, `database/`, `routes/`, `resources/`
   ke project Laravel Anda (struktur sudah sama).

2. **Dependency parsing Excel** (PhpSpreadsheet):
   ```bash
   composer require phpoffice/phpspreadsheet
   ```
   (Jika sudah pakai `maatwebsite/excel`, PhpSpreadsheet sudah ikut terpasang.)

3. **Daftarkan route.** Tambahkan di `routes/web.php`:
   ```php
   require __DIR__.'/fuel.php';
   ```
   Tambahkan middleware `auth` di `routes/fuel.php` bila dashboard harus login.

4. **Migrasi & (opsional) seed data sample:**
   ```bash
   php artisan migrate
   php artisan db:seed --class=Database\\Seeders\\SadewaSampleSeeder
   ```

5. Buka **`/fuel`**. Tanpa data → muncul uploader. Dengan data → dashboard.
   Unggah file Excel berisi kolom **TIME, SPEED, RPM**, dan **FUEL** (opsional).

   - Kolom **FUEL/FLOW** (mis. dari flow-meter) dikenali otomatis dari header
     (`fuel`, `flow`, `bbm`, `konsumsi`, `lph`, `lpm`, dst). Nilainya selalu
     dinormalkan ke **L/jam** — header yang mengandung `menit`/`min`/`lpm`
     dianggap L/menit lalu dikali 60.
   - Bila kolom fuel ada, dashboard memakai **data nyata** sebagai angka utama
     dan menampilkan **model RPM sebagai pembanding** (selisih + akurasi).
     Tanpa kolom fuel, sistem jatuh ke estimasi RPM seperti biasa.

## Model perhitungan

```
BBM (L/jam) = jumlah_mesin × HP × (RPM / RPM_rated)³ × bsfc_k
```
- `(RPM/RPM_rated)³` → fraksi beban via *propeller law* (clamp 0..1)
- `bsfc_k` → liter solar per HP per jam pada beban penuh (diesel ≈ 0,20–0,21)
- Integrasi waktu memakai selisih antar titik; gap data di-clamp di
  `config('fuel.max_gap_seconds')` agar tidak menggelembungkan total.

Semua angka adalah **estimasi** (tanpa flow-meter). Akurasi meningkat saat
**daya & RPM rated mesin asli** diisi, dan idealnya dikalibrasi dengan satu
catatan bunker nyata (liter terisi vs jam jalan).

## Catatan keamanan & validasi

- Upload divalidasi (`TelemetryUploadRequest`): wajib file, `mimes:xlsx,xls`,
  cek MIME, batas ukuran (`config('fuel.upload.max_kb')`). File **tidak disimpan
  permanen** — diproses dari path sementara lalu dibuang.
- Asumsi divalidasi ketat (`AssumptionRequest`): rentang min/max tiap field,
  sehingga input front-end tidak bisa menyuntik nilai liar.
- Endpoint `upload` & `estimate` diberi `throttle` (rate limit).
- Semua form ber-CSRF; endpoint `estimate` mengirim header `X-CSRF-TOKEN`.
- Tidak ada rumus "kembar" di JavaScript — front-end selalu memakai hasil
  hitung server, jadi tidak ada celah manipulasi perhitungan di klien.

## Menyesuaikan

- Default asumsi & harga solar: `config/fuel.php` atau ENV
  (`FUEL_ENGINE_HP`, `FUEL_RATED_RPM`, `FUEL_BSFC_K`, `FUEL_PRICE_IDR`, dst).
- Multi-kapal sudah didukung di skema (`vessels` ↔ `voyages`); tinggal tambah
  halaman daftar bila perlu.
