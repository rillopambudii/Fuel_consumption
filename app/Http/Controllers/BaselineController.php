<?php

namespace App\Http\Controllers;

use App\Models\Vessel;
use App\Services\Fuel\BaselineManager;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class BaselineController extends Controller
{
    /**
     * Tombol "Fit ulang baseline" di dashboard — pembungkus non-teknis
     * untuk logika yang sama dengan `php artisan fuel:fit-baselines`.
     */
    public function fit(Vessel $vessel, BaselineManager $manager): RedirectResponse
    {
        try {
            $baseline = $manager->refit($vessel);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['baseline' => 'Fit baseline gagal: '.$e->getMessage()]);
        }

        return back()->with('status', sprintf(
            'Baseline %s diperbarui: fuel = %s + %s·(rpm/%d)³ · R² %s · %s sampel.',
            $vessel->name,
            number_format($baseline->coef_a, 2, ',', '.'),
            number_format($baseline->coef_b, 2, ',', '.'),
            $baseline->rpm_scale,
            number_format($baseline->r_squared, 3, ',', '.'),
            number_format($baseline->sample_count, 0, ',', '.'),
        ));
    }
}
