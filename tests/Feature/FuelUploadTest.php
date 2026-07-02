<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Alur unggah end-to-end memakai file dummy hasil `fuel:dummy`:
 * generate → upload → redirect ke dashboard → panel "Rincian Perhitungan"
 * terbuka (session status baru saja di-flash).
 */
class FuelUploadTest extends TestCase
{
    use RefreshDatabase;

    private function makeDummy(array $options = []): string
    {
        $out = storage_path('framework/testing/dummy_upload.xlsx');
        $this->artisan('fuel:dummy', ['--out' => $out] + $options)->assertSuccessful();

        return $out;
    }

    public function test_upload_dummy_menampilkan_rincian_perhitungan(): void
    {
        $user = User::factory()->create();
        $path = $this->makeDummy();

        $upload = $this->actingAs($user)->post(route('fuel.upload'), [
            'file' => new UploadedFile($path, 'dummy_normal.xlsx', null, null, true),
        ]);

        $voyage = Voyage::first();
        $this->assertNotNull($voyage, 'Voyage harus terbentuk setelah upload.');
        $this->assertSame(540, $voyage->point_count);
        $this->assertTrue((bool) $voyage->has_actual_fuel, 'Dummy normal punya kolom FUEL.');
        $upload->assertRedirect(route('fuel.show', $voyage));

        // Ikuti redirect: panel rincian harus ada DAN terbuka (attr `open`).
        $page = $this->actingAs($user)->get(route('fuel.show', $voyage));
        $page->assertOk()
            ->assertSee('Rincian Perhitungan — dari File ke Angka')
            ->assertSee('rincian perhitungan terbuka di bawah')
            ->assertSee('<details open>', false);
    }

    public function test_dashboard_tanpa_flash_panel_rincian_tertutup(): void
    {
        $user = User::factory()->create();
        $path = $this->makeDummy();

        $this->actingAs($user)->post(route('fuel.upload'), [
            'file' => new UploadedFile($path, 'dummy_normal.xlsx', null, null, true),
        ]);

        // GET pertama mengonsumsi flash 'status' dari upload; kunjungan
        // berikutnya (tanpa flash) panel tetap ada tapi tertutup.
        $this->actingAs($user)->get(route('fuel.show', Voyage::first()));
        $page = $this->actingAs($user)->get(route('fuel.show', Voyage::first()));
        $page->assertOk()
            ->assertSee('Rincian Perhitungan — dari File ke Angka')
            ->assertDontSee('<details open>', false);
    }

    public function test_upload_dummy_anomali_memicu_deteksi(): void
    {
        $user = User::factory()->create();
        $path = $this->makeDummy(['--anomali' => true]);

        $this->actingAs($user)->post(route('fuel.upload'), [
            'file' => new UploadedFile($path, 'dummy_anomali.xlsx', null, null, true),
        ]);

        $page = $this->actingAs($user)->get(route('fuel.show', Voyage::first()));
        $page->assertOk()
            ->assertSee('ANOMALI TERDETEKSI')
            ->assertSee('pencurian/bunker');
    }
}
