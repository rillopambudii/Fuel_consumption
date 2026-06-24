<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use RuntimeException;

/**
 * TelemetryParser
 * ----------------------------------------------------------------------------
 * Membaca file .xlsx/.xls hasil export kapal, mendeteksi baris header secara
 * otomatis (kolom TIME / SPEED / RPM / FUEL bisa berada di baris ke-berapa pun),
 * lalu mengembalikan daftar titik telemetri yang sudah bersih & tervalidasi.
 *
 * Kolom FUEL bersifat OPSIONAL. Bila ada (mis. flow-meter), nilainya selalu
 * dinormalkan ke L/jam: header yang mengandung "menit/min/lpm" dianggap L/menit
 * lalu dikali 60. Bila tidak ada kolom fuel, field 'f' bernilai null dan sistem
 * jatuh ke estimasi dari RPM.
 *
 * Output: list of ['t'=>'HH:MM:SS', 'sec'=>int, 's'=>float, 'r'=>int, 'f'=>?float]
 */
class TelemetryParser
{
    private const SCAN_ROWS = 80;

    public function parse(string $absolutePath): array
    {
        $sheet = IOFactory::load($absolutePath)->getActiveSheet();
        // Nilai mentah (Excel serial untuk tanggal tetap numerik) + alamat sel.
        $rows = $sheet->toArray(null, true, false, false);

        [$headerIdx, $cTime, $cSpeed, $cRpm, $cFuel, $fuelPerMinute] = $this->locateHeader($rows);

        if ($headerIdx === null || $cRpm === null) {
            throw new RuntimeException('Kolom "RPM" tidak ditemukan. Pastikan file punya kolom TIME, SPEED, dan RPM.');
        }

        $points = [];
        $seq = 0;
        for ($i = $headerIdx + 1, $m = count($rows); $i < $m; $i++) {
            $row = $rows[$i];
            $rpmRaw = $row[$cRpm] ?? null;
            if ($rpmRaw === null || $rpmRaw === '' || !is_numeric($rpmRaw)) {
                continue;
            }
            $rpm = (int) round((float) $rpmRaw);

            $sec = $this->resolveSeconds($cTime !== null ? ($row[$cTime] ?? null) : null, $seq);

            $spdRaw = $cSpeed !== null ? ($row[$cSpeed] ?? null) : null;
            $spd = is_numeric($spdRaw) ? (float) $spdRaw : 0.0;
            if ($spd < 0) {
                $spd = 0.0;
            }

            // Flow BBM nyata (opsional) -> selalu dinormalkan ke L/jam.
            $fuel = null;
            if ($cFuel !== null) {
                $fRaw = $row[$cFuel] ?? null;
                if (is_numeric($fRaw)) {
                    $fuel = max(0.0, (float) $fRaw);
                    if ($fuelPerMinute) {
                        $fuel *= 60.0;
                    }
                    $fuel = round($fuel, 2);
                }
            }

            $points[] = [
                't'   => sprintf('%02d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60),
                'sec' => $sec,
                's'   => round($spd, 1),
                'r'   => max(0, $rpm),
                'f'   => $fuel,
            ];
            $seq++;
        }

        if (count($points) < 2) {
            throw new RuntimeException('Baris data RPM terlalu sedikit (minimal 2 baris diperlukan).');
        }

        return $points;
    }

    /** Cari baris header + indeks kolom TIME / SPEED / RPM / FUEL (+ unit fuel). */
    private function locateHeader(array $rows): array
    {
        $limit = min(self::SCAN_ROWS, count($rows));
        for ($i = 0; $i < $limit; $i++) {
            $cTime = $cSpeed = $cRpm = $cFuel = null;
            $fuelPerMinute = false;
            foreach ($rows[$i] as $j => $cell) {
                if (!is_string($cell)) {
                    continue;
                }
                $t = mb_strtolower(trim($cell));
                if ($cRpm === null && preg_match('/rpm|putaran/', $t)) {
                    $cRpm = $j;
                }
                if ($cTime === null && preg_match('/time|waktu|local|tanggal/', $t)) {
                    $cTime = $j;
                }
                if ($cSpeed === null && preg_match('/speed|knot|kecepatan|sog/', $t)) {
                    $cSpeed = $j;
                }
                // Kolom fuel/flow. Hindari salah-tangkap "fuel level/tank" (itu sisa tangki, bukan flow).
                if ($cFuel === null
                    && preg_match('/fuel|flow|bbm|konsumsi|consumption|solar|lph|lpm/', $t)
                    && !preg_match('/level|tank|tangki|sisa|remain/', $t)) {
                    $cFuel = $j;
                    $fuelPerMinute = (bool) preg_match('/menit|\bmin\b|lpm|l\/m|per ?menit/', $t);
                }
            }
            if ($cRpm !== null) {
                return [$i, $cTime, $cSpeed, $cRpm, $cFuel, $fuelPerMinute];
            }
        }

        return [null, null, null, null, null, false];
    }

    /** Konversi nilai sel waktu (Date, serial Excel, atau string) ke detik-dalam-hari. */
    private function resolveSeconds(mixed $value, int $fallbackSeq): int
    {
        if (is_numeric($value)) {
            // Excel menyimpan waktu sebagai pecahan hari; tanggal+waktu sebagai serial.
            try {
                $dt = XlsDate::excelToDateTimeObject((float) $value);
                return ((int) $dt->format('H')) * 3600 + ((int) $dt->format('i')) * 60 + (int) $dt->format('s');
            } catch (\Throwable) {
                $frac = ((float) $value) - floor((float) $value);
                return (int) round($frac * 86400);
            }
        }

        if (is_string($value) && preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?/', $value, $m)) {
            return ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (int) ($m[3] ?? 0);
        }

        // Tidak ada info waktu valid -> pakai cadence seragam 20 detik.
        return $fallbackSeq * 20;
    }
}
