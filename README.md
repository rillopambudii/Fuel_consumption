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

## Menyesuaikan

- Default asumsi & harga solar: `config/fuel.php` atau ENV
  (`FUEL_ENGINE_HP`, `FUEL_RATED_RPM`, `FUEL_BSFC_K`, `FUEL_PRICE_IDR`, dst).
- Multi-kapal sudah didukung di skema (`vessels` ↔ `voyages`); tinggal tambah
  halaman daftar bila perlu.
