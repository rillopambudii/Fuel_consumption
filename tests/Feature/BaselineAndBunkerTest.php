<?php

namespace Tests\Feature;

use App\Models\FuelBaseline;
use App\Models\User;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * UI manajemen baseline (tombol "Fit ulang"), rekonsiliasi bunker,
 * dan laporan voyage (HTML cetak + export Excel).
 */
class BaselineAndBunkerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** Upload dummy normal → voyage siap dipakai. */
    private function uploadDummy(): Voyage
    {
        $out = storage_path('framework/testing/dummy_upload.xlsx');
        $this->artisan('fuel:dummy', ['--out' => $out])->assertSuccessful();

        $this->actingAs($this->user)->post(route('fuel.upload'), [
            'file' => new UploadedFile($out, 'dummy_normal.xlsx', null, null, true),
        ]);

        return Voyage::latest('id')->firstOrFail();
    }

    public function test_fit_ulang_baseline_dari_ui(): void
    {
        $voyage = $this->uploadDummy();

        $resp = $this->actingAs($this->user)
            ->from(route('fuel.show', $voyage))
            ->post(route('fuel.baseline.fit', $voyage->vessel));

        $resp->assertRedirect(route('fuel.show', $voyage))
            ->assertSessionHas('status');

        $baseline = FuelBaseline::where('vessel_id', $voyage->vessel_id)->where('is_active', true)->get();
        $this->assertCount(1, $baseline, 'Tepat satu baseline aktif per kapal.');
        $this->assertGreaterThan(0.9, $baseline[0]->r_squared, 'Dummy mengikuti propeller law → R² tinggi.');

        // Fit kedua: swap atomik — yang lama nonaktif, tetap satu yang aktif.
        $this->actingAs($this->user)->post(route('fuel.baseline.fit', $voyage->vessel));
        $this->assertSame(1, FuelBaseline::where('vessel_id', $voyage->vessel_id)->where('is_active', true)->count());
        $this->assertSame(2, FuelBaseline::where('vessel_id', $voyage->vessel_id)->count());

        // Dashboard kini memakai baseline aktif kapal + panel baseline tampil.
        $page = $this->actingAs($this->user)->get(route('fuel.show', $voyage));
        $page->assertOk()
            ->assertSee('baseline aktif kapal')
            ->assertSee('Baseline Kapal — Pola Normal Konsumsi')
            ->assertSee('Fit ulang baseline');
    }

    public function test_fit_baseline_gagal_bila_data_kurang(): void
    {
        // Vessel tanpa telemetri sama sekali → fitter menolak (MIN_SAMPLES).
        $vessel = \App\Models\Vessel::create(array_merge(['name' => 'KOSONG'], config('fuel.defaults')));

        $resp = $this->actingAs($this->user)->post(route('fuel.baseline.fit', $vessel));

        $resp->assertSessionHasErrors('baseline');
        $this->assertSame(0, FuelBaseline::count());
    }

    public function test_rekonsiliasi_bunker_deteksi_bbm_hilang(): void
    {
        $voyage = $this->uploadDummy();
        // Konsumsi nyata dummy normal (deterministik) ±225,6 L.
        // Ekspektasi = 4000 + 0 − 225,6 = 3774,4; sounding akhir 3650 → ±124 L hilang.
        $resp = $this->actingAs($this->user)->post(route('fuel.bunker', $voyage), [
            'tank_start_l' => 4000,
            'bunker_added_l' => 0,
            'tank_end_l' => 3650,
            'note' => 'sounding pagi oleh KKM',
        ]);

        $resp->assertRedirect()->assertSessionHas('bunker_status');
        $this->assertDatabaseHas('bunker_reconciliations', ['voyage_id' => $voyage->id, 'note' => 'sounding pagi oleh KKM']);

        $page = $this->actingAs($this->user)->get(route('fuel.show', $voyage));
        $page->assertOk()
            ->assertSee('Rekonsiliasi Bunker — Tangki vs Konsumsi')
            ->assertSee('HILANG')
            ->assertSee('indikasi pencurian')
            ->assertSee('L hilang dari tangki'); // ikut naik ke health ribbon

        // Update angka (updateOrCreate, bukan baris baru): kini seimbang.
        $this->actingAs($this->user)->post(route('fuel.bunker', $voyage), [
            'tank_start_l' => 4000,
            'bunker_added_l' => 0,
            'tank_end_l' => 3774,
        ]);
        $this->assertSame(1, \App\Models\BunkerReconciliation::count());
        $this->actingAs($this->user)->get(route('fuel.show', $voyage))->assertSee('SEIMBANG');
    }

    public function test_laporan_html_berisi_semua_bagian(): void
    {
        $voyage = $this->uploadDummy();
        $this->actingAs($this->user)->post(route('fuel.bunker', $voyage), [
            'tank_start_l' => 4000, 'bunker_added_l' => 0, 'tank_end_l' => 3774,
        ]);

        $page = $this->actingAs($this->user)->get(route('fuel.report', $voyage));
        $page->assertOk()
            ->assertSee('Laporan Voyage — '.$voyage->vessel->name)
            ->assertSee('Rincian Perhitungan')
            ->assertSee('Analisis Anomali BBM')
            ->assertSee('Rekonsiliasi Bunker')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('akurasi model', false); // baris validasi flow-meter
    }

    public function test_export_excel_terunduh(): void
    {
        $voyage = $this->uploadDummy();

        $resp = $this->actingAs($this->user)->get(route('fuel.export', $voyage));

        $resp->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $resp->headers->get('content-type'),
        );
        $this->assertStringContainsString('laporan_voyage_'.$voyage->id, $resp->headers->get('content-disposition'));
        $this->assertNotEmpty($resp->streamedContent());
    }
}
