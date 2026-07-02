<?php

namespace App\Http\Controllers;

use App\Http\Requests\BunkerReconciliationRequest;
use App\Models\Voyage;
use Illuminate\Http\RedirectResponse;

class BunkerReconciliationController extends Controller
{
    /**
     * Simpan / perbarui sounding tangki + bunker satu voyage. Hasil
     * rekonsiliasi dihitung saat dashboard dirender (ReportBuilder::bunker).
     */
    public function store(Voyage $voyage, BunkerReconciliationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['bunker_added_l'] = $data['bunker_added_l'] ?? 0;

        $voyage->bunkerReconciliation()->updateOrCreate(['voyage_id' => $voyage->id], $data);

        return redirect()
            ->route('fuel.show', $voyage)
            ->withFragment('bunker-card')
            ->with('bunker_status', 'Rekonsiliasi bunker disimpan — hasil dihitung di bawah.');
    }
}
