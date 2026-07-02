<?php

namespace App\Console\Commands;

use App\Services\FuelEstimator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Generator file Excel telemetri DUMMY untuk demo / uji fitur unggah.
 *
 *   php artisan fuel:dummy                → voyage normal (TIME/SPEED/RPM/FUEL)
 *   php artisan fuel:dummy --anomali      → + pola pencurian BBM saat idle
 *                                            (spike di akhir voyage) + 2 glitch
 *                                            sensor (fuel > 5000, tersaring FR-FIT-1)
 *   php artisan fuel:dummy --tanpa-bbm    → tanpa kolom FUEL (jalur estimasi murni)
 *
 * Profil voyage khas delta Mahakam: idle → manuver naik → cruise panjang →
 * manuver turun → idle → stop. FUEL dibangkitkan dari model propeller-law yang
 * sama dengan FuelEstimator + derau ±3% + beban aux, sehingga panel "Akurasi
 * Model vs Data Nyata" menampilkan angka masuk akal (~95%+).
 */
class MakeDummyTelemetry extends Command
{
    protected $signature = 'fuel:dummy
        {--jam=3 : Durasi voyage dalam jam}
        {--anomali : Sisipkan pencurian BBM saat idle + glitch sensor}
        {--tanpa-bbm : Hilangkan kolom FUEL (uji estimasi tanpa flow-meter)}
        {--out= : Path file output .xlsx (default: storage/app/dummy)}';

    protected $description = 'Generate file .xlsx telemetri dummy untuk diunggah ke dashboard fuel.';

    /** Interval antar titik (detik) — sama dengan cadence fallback parser. */
    private const CADENCE_S = 20;

    /** Voyage dimulai pukul 07:00:00. */
    private const START_S = 7 * 3600;

    /** Beban aux (genset/pompa) yang selalu ikut terbaca flow-meter, L/jam. */
    private const AUX_LPH = 6.0;

    /** Tambahan flow saat pencurian (siphoning) di akhir voyage, L/jam. */
    private const THEFT_LPH = 25.0;

    public function handle(): int
    {
        mt_srand(20260702); // deterministik: file yang sama tiap kali digenerate

        $hours = max(0.5, (float) $this->option('jam'));
        $anomali = (bool) $this->option('anomali');
        $noFuel = (bool) $this->option('tanpa-bbm');
        $a = config('fuel.defaults');

        $n = (int) round($hours * 3600 / self::CADENCE_S);
        $rows = [];
        for ($i = 0; $i < $n; $i++) {
            [$rpm, $spd] = $this->profile($i / ($n - 1));

            $fuel = null;
            if (! $noFuel) {
                // Flow-meter "nyata" = model propeller-law + derau ±3% + aux.
                $fuel = $rpm > 0
                    ? FuelEstimator::rate($rpm, $a) * (1 + mt_rand(-30, 30) / 1000) + self::AUX_LPH
                    : 0.0;
            }

            $rows[] = [
                'sec'  => self::START_S + $i * self::CADENCE_S,
                'spd'  => $spd,
                'rpm'  => $rpm,
                'fuel' => $fuel,
            ];
        }

        if ($anomali && ! $noFuel) {
            // Pencurian (siphoning): mesin sudah MATI (rpm 0, regime idle bagi
            // detektor) tapi flow-meter tetap membaca aliran. Disuntik di 14
            // pembacaan TERAKHIR agar masuk jendela spike k-of-n (5 dari 10, z > 3.5).
            for ($i = max(0, $n - 14); $i < $n; $i++) {
                $rows[$i]['fuel'] = self::THEFT_LPH + mt_rand(-15, 15) / 10;
            }
            // Dua glitch sensor terisolasi (fuel > MAX_PLAUSIBLE_FUEL) —
            // harus tampil sebagai "SENSOR RUSAK", bukan alarm anomali.
            $rows[(int) ($n * 0.40)]['fuel'] = 6200.0;
            $rows[(int) ($n * 0.55)]['fuel'] = 6200.0;
        }

        $path = $this->writeXlsx($rows, $noFuel, $anomali);

        $this->info('File dummy dibuat: '.$path);
        $this->line(sprintf(
            '%d titik · %.1f jam · interval %d dtk · %s',
            $n,
            $hours,
            self::CADENCE_S,
            $noFuel ? 'tanpa kolom FUEL' : ($anomali ? 'dengan anomali (pencurian + glitch sensor)' : 'voyage normal'),
        ));
        $this->line('Unggah lewat dashboard: menu "Ganti data (.xlsx)" atau form unggah awal.');

        return self::SUCCESS;
    }

    /**
     * Profil RPM & speed pada fraksi waktu f (0..1).
     *
     * Fase: idle 8% → manuver naik 7% → cruise 60% → manuver turun 10% →
     * idle 7% → stop 8% (di fase stop inilah pencurian varian anomali disuntikkan).
     *
     * @return array{0: int, 1: float}  [rpm, speed_kt]
     */
    private function profile(float $f): array
    {
        $idleRpm = 780;
        $cruiseRpm = 1950;

        // Gelombang pelan (arus sungai) + derau titik-ke-titik.
        $wob = sin($f * 40);
        $jitter = fn (int $amp) => mt_rand(-$amp, $amp);

        if ($f < 0.08) {          // pemanasan di dermaga
            $rpm = $idleRpm + $jitter(25);
            $spd = 0.2 + mt_rand(0, 3) / 10;
        } elseif ($f < 0.15) {    // manuver keluar / RPM naik
            $t = ($f - 0.08) / 0.07;
            $rpm = (int) round($idleRpm + ($cruiseRpm - $idleRpm) * $t) + $jitter(30);
            $spd = 0.5 + 7.5 * $t + $jitter(2) / 10;
        } elseif ($f < 0.75) {    // cruise panjang
            $rpm = $cruiseRpm + (int) round(45 * $wob) + $jitter(25);
            $spd = 8.4 + 0.5 * sin($f * 40 + 1) + $jitter(2) / 10;
        } elseif ($f < 0.85) {    // manuver masuk / RPM turun
            $t = ($f - 0.75) / 0.10;
            $rpm = (int) round($cruiseRpm - ($cruiseRpm - $idleRpm) * $t) + $jitter(30);
            $spd = max(0.3, 8.0 - 7.5 * $t + $jitter(2) / 10);
        } elseif ($f < 0.92) {    // idle di dermaga
            $rpm = $idleRpm + $jitter(25);
            $spd = 0.2 + mt_rand(0, 3) / 10;
        } else {                  // mesin mati
            $rpm = 0;
            $spd = 0.0;
        }

        return [max(0, $rpm), round(max(0.0, $spd), 1)];
    }

    /**
     * Tulis .xlsx meniru layout export kapal: judul 2 baris + baris kosong,
     * header di baris 4 (menguji autodeteksi header parser), data mulai baris 5.
     *
     * @param array<int, array{sec: int, spd: float, rpm: int, fuel: float|null}> $rows
     */
    private function writeXlsx(array $rows, bool $noFuel, bool $anomali): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('TELEMETRI');

        $sheet->setCellValue('A1', 'SADEWA 007 — EXPORT TELEMETRI (DUMMY)');
        $sheet->setCellValue('A2', 'Perekaman: '.now()->toDateString().' · interval '.self::CADENCE_S.' detik');

        $sheet->setCellValue('A4', 'TIME');
        $sheet->setCellValue('B4', 'SPEED (KNOT)');
        $sheet->setCellValue('C4', 'RPM');
        if (! $noFuel) {
            $sheet->setCellValue('D4', 'FUEL FLOW (L/JAM)');
        }

        $r = 5;
        foreach ($rows as $row) {
            $sec = $row['sec'];
            $sheet->setCellValue('A'.$r, sprintf('%02d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60));
            $sheet->setCellValue('B'.$r, $row['spd']);
            $sheet->setCellValue('C'.$r, $row['rpm']);
            if (! $noFuel) {
                $sheet->setCellValue('D'.$r, round((float) $row['fuel'], 1));
            }
            $r++;
        }

        $out = $this->option('out');
        if (! $out) {
            $name = 'dummy_'.($noFuel ? 'tanpa-bbm' : ($anomali ? 'anomali' : 'normal')).'.xlsx';
            $out = storage_path('app/dummy/'.$name);
        }
        File::ensureDirectoryExists(dirname($out));

        (new Xlsx($book))->save($out);
        $book->disconnectWorksheets();

        return $out;
    }
}
