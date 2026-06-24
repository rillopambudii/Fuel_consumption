<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default fuel-model assumptions
    |--------------------------------------------------------------------------
    | Dipakai saat sebuah vessel baru dibuat. Bisa di-override per-vessel
    | lewat dashboard, atau lewat ENV agar tidak hardcode.
    |
    | Model: BBM (L/jam) = jumlah_mesin x HP x (RPM/RPM_rated)^3 x bsfc_k
    | - propeller law (daya ~ RPM^3) untuk fraksi beban
    | - bsfc_k = liter solar per HP per jam pada beban penuh (~0.20-0.21)
    */
    'defaults' => [
        'engine_count' => (int) env('FUEL_ENGINE_COUNT', 2),
        'engine_hp'    => (int) env('FUEL_ENGINE_HP', 400),
        'rated_rpm'    => (int) env('FUEL_RATED_RPM', 2300),
        'idle_rpm'     => (int) env('FUEL_IDLE_RPM', 1050),
        'bsfc_k'       => (float) env('FUEL_BSFC_K', 0.21),
        'fuel_price'   => (int) env('FUEL_PRICE_IDR', 13000), // Rp / liter
    ],

    // Batas integrasi: lompatan waktu antar titik > nilai ini (detik) di-clamp
    // supaya gap data tidak menggelembungkan total BBM.
    'max_gap_seconds' => (int) env('FUEL_MAX_GAP', 300),

    // Ambang klasifikasi kondisi operasi (RPM).
    'states' => [
        'stop_below'   => 200,   // < 200 rpm  = Stop
        'cruise_above' => 1500,  // >= 1500    = Cruise; antara = Idle/Manuver
    ],

    'upload' => [
        'max_kb' => (int) env('FUEL_UPLOAD_MAX_KB', 8192), // 8 MB
    ],
];
