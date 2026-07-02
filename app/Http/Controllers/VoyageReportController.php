<?php

namespace App\Http\Controllers;

use App\Models\Voyage;
use App\Services\ReportBuilder;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan voyage untuk atasan/pemilik kapal:
 *  - GET /fuel/{voyage}/laporan → halaman cetak (Cetak / Simpan PDF via browser)
 *  - GET /fuel/{voyage}/export  → file .xlsx (RINGKASAN + TELEMETRI)
 * Keduanya memakai ReportBuilder — angka identik dengan dashboard.
 */
class VoyageReportController extends Controller
{
    public function __construct(private ReportBuilder $reports)
    {
    }

    public function show(Voyage $voyage)
    {
        return view('fuel.report', $this->reports->build($voyage));
    }

    public function excel(Voyage $voyage): StreamedResponse
    {
        $data = $this->reports->build($voyage);
        $book = new Spreadsheet();

        $this->summarySheet($book->getActiveSheet(), $data);
        $this->telemetrySheet($book->createSheet(), $data);
        $book->setActiveSheetIndex(0);

        $name = 'laporan_voyage_'.$voyage->id.'_'.now()->format('Ymd').'.xlsx';

        return response()->streamDownload(
            function () use ($book) {
                (new Xlsx($book))->save('php://output');
                $book->disconnectWorksheets();
            },
            $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /** Sheet 1 — ringkasan: identitas, totals, rincian perhitungan, anomali, bunker. */
    private function summarySheet(Worksheet $s, array $d): void
    {
        $voyage = $d['voyage'];
        $T = $d['estimate']['totals'];
        $a = $d['a'];
        $calc = $d['calc'];
        $ha = (bool) ($T['has_actual'] ?? false);

        $s->setTitle('RINGKASAN');
        $s->getColumnDimension('A')->setWidth(42);
        $s->getColumnDimension('B')->setWidth(30);

        $r = 1;
        $title = function (string $text) use ($s, &$r) {
            $s->setCellValue('A'.$r, $text);
            $s->getStyle('A'.$r)->getFont()->setBold(true);
            $r++;
        };
        $kv = function (string $k, mixed $v) use ($s, &$r) {
            $s->setCellValue('A'.$r, $k);
            $s->setCellValue('B'.$r, $v);
            $r++;
        };
        $blank = function () use (&$r) {
            $r++;
        };

        $title('LAPORAN VOYAGE — '.$voyage->vessel->name);
        $kv('Voyage', '#'.$voyage->id.' — '.($voyage->label ?? $voyage->source_filename));
        $kv('File sumber', $voyage->source_filename);
        $kv('Dibuat', $d['generated_at']->format('Y-m-d H:i'));
        $blank();

        $title('RINGKASAN OPERASI');
        $kv('Durasi rekam (jam)', $T['hours']);
        $kv('Jumlah titik telemetri', $calc['n']);
        $kv('Jarak tempuh (nm)', $T['dist_nm']);
        $kv('RPM rata-rata / maks', $T['avg_rpm'].' / '.$T['max_rpm']);
        $kv('Speed maks (knot)', $T['max_speed']);
        $blank();

        $title('KONSUMSI BBM');
        $kv('Total model RPM (L)', $T['fuel_l']);
        $kv('Laju rata-rata model (L/jam)', $T['avg_rate']);
        $kv('Biaya model (Rp)', $T['cost']);
        if ($ha) {
            $kv('Total nyata flow-meter (L)', $T['actual_fuel_l']);
            $kv('Laju rata-rata nyata (L/jam)', $T['actual_avg_rate']);
            $kv('Biaya nyata (Rp)', $T['actual_cost']);
            $kv('Selisih model (L / %)', $T['delta_l'].' / '.$T['delta_pct'].'%');
            $kv('Akurasi model (%)', $T['accuracy_pct']);
        } else {
            $kv('Data nyata flow-meter', 'tidak tersedia — semua angka estimasi model');
        }
        $blank();

        $title('RINCIAN PERHITUNGAN');
        $kv('1. Baca data', $calc['n'].' titik, interval rata-rata ±'.$calc['cadence_s'].' dtk (gap > '.$calc['max_gap_s'].' dtk dipotong)');
        $kv('2. Laju BBM per titik', sprintf(
            'BBM = %d mesin × %d HP × (RPM/%d)³ × %s; contoh di RPM %d: fraksi beban %s → %s L/jam',
            $a['engine_count'], $a['engine_hp'], $a['rated_rpm'], $a['bsfc_k'],
            $T['avg_rpm'], $calc['load_frac'], $calc['example_rate'],
        ));
        $kv('3. Integrasi waktu', sprintf('Σ laju×Δt = %s L; Σ speed×Δt = %s nm; Σ Δt = %s jam', $T['fuel_l'], $T['dist_nm'], $T['hours']));
        $kv('4. Angka turunan', sprintf('%s L/jam rata-rata; %s L/nm; Rp %s', $T['avg_rate'], $T['eff_lnm'] ?? '—', number_format($T['cost'], 0, ',', '.')));
        if ($ha) {
            $kv('5. Validasi flow-meter', sprintf('nyata %s L; selisih %s L (%s%%); akurasi %s%%', $T['actual_fuel_l'], $T['delta_l'], $T['delta_pct'], $T['accuracy_pct']));
        }
        $blank();

        $title('KONDISI OPERASI');
        foreach ($d['estimate']['states'] as $st) {
            $kv($st['key'], sprintf('%s jam (%s%%) · %s L · %s nm', $st['hours'], $st['pct'], $st['fuel'], $st['dist']));
        }
        $blank();

        $title('ANALISIS ANOMALI BBM');
        $an = $d['anomaly'];
        if (! $an['available']) {
            $kv('Status', $an['reason']);
        } else {
            $R = $an['result'];
            $kv('Sumber baseline', $an['source'].' (R² '.round($an['r_squared'], 3).', n='.$an['sample_count'].')');
            $kv('Spike (pencurian/kebocoran)', ($R['spike']['detected'] ?? false)
                ? 'TERDETEKSI — regime '.$R['spike']['regime'].', dugaan '.str_replace('_', ' ', $R['spike']['likely'])
                : 'aman');
            $kv('Drift (fouling)', ($R['drift']['detected'] ?? false) ? 'TERDETEKSI' : 'aman');
            $kv('Sensor rusak', ($R['sensor_faults'] ?? 0).' pembacaan dikeluarkan dari analisis');
            $kv('Total pembacaan menyimpang', $an['total_flagged']);
        }
        $blank();

        $title('REKONSILIASI BUNKER');
        $bk = $d['bunker'];
        if (! $bk) {
            $kv('Status', 'belum diisi — masukkan sounding tangki di dashboard');
        } else {
            $in = $bk['input'];
            $res = $bk['result'];
            $kv('Sounding tangki awal (L)', $in->tank_start_l);
            $kv('Bunker masuk (L)', $in->bunker_added_l);
            $kv('Konsumsi voyage (L)', $bk['consumed_l'].' — '.$bk['consumed_source']);
            $kv('Ekspektasi sisa tangki (L)', $res['expected_end_l']);
            $kv('Sounding tangki akhir (L)', $in->tank_end_l);
            $kv('Selisih (L)', $res['deviation_l'].' (toleransi ±'.$res['tolerance_l'].')');
            $kv('Kesimpulan', strtoupper($res['status']).' — '.$res['verdict']);
        }
    }

    /** Sheet 2 — tabel telemetri per titik, sama dengan tabel detail dashboard. */
    private function telemetrySheet(Worksheet $s, array $d): void
    {
        $ha = (bool) ($d['estimate']['totals']['has_actual'] ?? false);

        $s->setTitle('TELEMETRI');
        $head = ['Waktu', 'RPM', 'Speed (kt)', 'Model (L/jam)'];
        if ($ha) {
            $head[] = 'Nyata (L/jam)';
        }
        $head[] = 'Kumulatif model (L)';
        if ($ha) {
            $head[] = 'Kumulatif nyata (L)';
        }
        $s->fromArray($head, null, 'A1');
        $s->getStyle('A1:'.chr(ord('A') + count($head) - 1).'1')->getFont()->setBold(true);

        $rows = [];
        foreach ($d['estimate']['series'] as $p) {
            $row = [$p['t'], $p['r'], $p['s'], $p['rate']];
            if ($ha) {
                $row[] = $p['arate'];
            }
            $row[] = $p['cum'];
            if ($ha) {
                $row[] = $p['acum'];
            }
            $rows[] = $row;
        }
        $s->fromArray($rows, null, 'A2');

        foreach (range('A', chr(ord('A') + count($head) - 1)) as $col) {
            $s->getColumnDimension($col)->setWidth(18);
        }
    }
}
