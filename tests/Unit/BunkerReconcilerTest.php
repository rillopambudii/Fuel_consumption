<?php

namespace Tests\Unit;

use App\Services\Fuel\BunkerReconciler;
use PHPUnit\Framework\TestCase;

/**
 * Rekonsiliasi tangki: ekspektasi sisa = awal + bunker − konsumsi;
 * selisih = sounding akhir − ekspektasi.
 */
class BunkerReconcilerTest extends TestCase
{
    private BunkerReconciler $svc;

    protected function setUp(): void
    {
        $this->svc = new BunkerReconciler();
    }

    public function test_seimbang_dalam_toleransi(): void
    {
        // ekspektasi = 4000 + 500 − 300 = 4200; akhir 4190 → selisih −10 (< toleransi 20)
        $r = $this->svc->evaluate(4000, 500, 4190, 300);

        $this->assertSame(4200.0, $r['expected_end_l']);
        $this->assertSame(-10.0, $r['deviation_l']);
        $this->assertSame('seimbang', $r['status']);
    }

    public function test_hilang_indikasi_pencurian(): void
    {
        // ekspektasi = 4000 + 0 − 300 = 3700; akhir 3550 → −150 L hilang dari tangki
        $r = $this->svc->evaluate(4000, 0, 3550, 300);

        $this->assertSame('hilang', $r['status']);
        $this->assertSame(-150.0, $r['deviation_l']);
        $this->assertStringContainsString('pencurian', $r['verdict']);
    }

    public function test_surplus_cek_kalibrasi(): void
    {
        // akhir lebih banyak 100 L dari ekspektasi → konsumsi tercatat kebesaran
        $r = $this->svc->evaluate(4000, 0, 3800, 300);

        $this->assertSame('surplus', $r['status']);
        $this->assertSame(100.0, $r['deviation_l']);
        $this->assertStringContainsString('kalibrasi', $r['verdict']);
    }

    public function test_toleransi_pakai_persen_untuk_konsumsi_besar(): void
    {
        // 3% × 2000 L = 60 L > lantai 20 L; selisih −50 masih seimbang
        $r = $this->svc->evaluate(8000, 0, 5950, 2000);

        $this->assertSame(60.0, $r['tolerance_l']);
        $this->assertSame('seimbang', $r['status']);
    }

    public function test_toleransi_lantai_absolut_untuk_konsumsi_kecil(): void
    {
        // 3% × 100 = 3 L → dipaksa ke lantai 20 L (akurasi sounding manual)
        $r = $this->svc->evaluate(1000, 0, 885, 100);

        $this->assertSame(20.0, $r['tolerance_l']);
        $this->assertSame('seimbang', $r['status']); // −15 L masih dalam lantai
    }

    public function test_persentase_null_bila_konsumsi_nol(): void
    {
        $r = $this->svc->evaluate(1000, 0, 1000, 0);

        $this->assertNull($r['deviation_pct']);
        $this->assertSame('seimbang', $r['status']);
    }
}
