<?php

namespace App\Services\Fuel;

/**
 * BunkerReconciler — rekonsiliasi tangki per voyage (anti-pencurian).
 * ----------------------------------------------------------------------------
 * Menutup lingkaran yang tidak bisa dijangkau deteksi spike flow-meter:
 *
 *   ekspektasi sisa tangki = sounding awal + bunker masuk − konsumsi voyage
 *   selisih               = sounding akhir − ekspektasi
 *
 * Selisih NEGATIF melebihi toleransi = BBM keluar dari tangki tanpa lewat
 * mesin/flow-meter → indikasi pencurian. Selisih POSITIF melebihi toleransi
 * = konsumsi tercatat lebih besar dari kenyataan → cek kalibrasi flow-meter
 * atau kesalahan sounding.
 */
final class BunkerReconciler
{
    /** Toleransi relatif terhadap konsumsi (ketidakpastian sounding + meter). */
    public const TOLERANCE_PCT = 0.03;

    /** Lantai toleransi absolut (liter) — sounding manual jarang lebih teliti. */
    public const TOLERANCE_MIN_L = 20.0;

    /**
     * @param float $tankStartL    sounding tangki sebelum berangkat (L)
     * @param float $bunkerAddedL  BBM diisi/dibeli selama voyage (L)
     * @param float $tankEndL      sounding tangki setelah tiba (L)
     * @param float $consumedL     konsumsi voyage (L) — data nyata bila ada, model bila tidak
     * @return array{
     *   expected_end_l: float, deviation_l: float, deviation_pct: float|null,
     *   tolerance_l: float, status: string, verdict: string
     * }
     */
    public function evaluate(float $tankStartL, float $bunkerAddedL, float $tankEndL, float $consumedL): array
    {
        $expected = $tankStartL + $bunkerAddedL - $consumedL;
        $deviation = $tankEndL - $expected;
        $tolerance = max(self::TOLERANCE_PCT * $consumedL, self::TOLERANCE_MIN_L);

        if ($deviation < -$tolerance) {
            $status = 'hilang';
            $verdict = sprintf(
                'BBM hilang %s L dari tangki tanpa melewati mesin — indikasi pencurian/kebocoran tangki. Periksa segel & log kru.',
                number_format(abs($deviation), 1, ',', '.'),
            );
        } elseif ($deviation > $tolerance) {
            $status = 'surplus';
            $verdict = sprintf(
                'Sisa tangki %s L lebih banyak dari ekspektasi — konsumsi tercatat terlalu besar. Cek kalibrasi flow-meter atau kesalahan sounding.',
                number_format($deviation, 1, ',', '.'),
            );
        } else {
            $status = 'seimbang';
            $verdict = 'Tangki seimbang: sounding akhir cocok dengan ekspektasi dalam toleransi.';
        }

        return [
            'expected_end_l' => round($expected, 1),
            'deviation_l'    => round($deviation, 1),
            'deviation_pct'  => $consumedL > 0.0001 ? round(($deviation / $consumedL) * 100, 1) : null,
            'tolerance_l'    => round($tolerance, 1),
            'status'         => $status,
            'verdict'        => $verdict,
        ];
    }
}
