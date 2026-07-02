@php
    /** Data dari ReportBuilder::build() — angka identik dengan dashboard. */
    $idn = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $T = $estimate['totals'];
    $ha = (bool) ($T['has_actual'] ?? false);
    $primaryFuel = $ha ? $T['actual_fuel_l'] : $T['fuel_l'];
    $primaryCost = $ha ? $T['actual_cost'] : $T['cost'];
    $an = $anomaly;
    $R = $an['result'] ?? null;
    $spikeOn = (bool) ($R['spike']['detected'] ?? false);
    $driftOn = (bool) ($R['drift']['detected'] ?? false);
    $faults = (int) ($R['sensor_faults'] ?? 0);
    $bkIn = $bunker['input'] ?? null;
    $bkRes = $bunker['result'] ?? null;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Voyage #{{ $voyage->id }} — {{ $voyage->vessel->name }}</title>
    <style>
        :root{ --ink:#16222e; --mid:#5b6b7a; --line:#d8dee5; --accent:#0e6f74; --warn:#b06a12; --bad:#b13325; --ok:#1e7a4c; }
        *{box-sizing:border-box}
        body{margin:0;font-family:"Segoe UI",Inter,system-ui,sans-serif;color:var(--ink);background:#eef1f4;font-size:13px;line-height:1.55}
        .sheet{max-width:820px;margin:0 auto;background:#fff;padding:38px 44px 46px;min-height:100vh}
        h1{font-size:21px;margin:0 0 2px;letter-spacing:.2px}
        h2{font-size:13px;letter-spacing:1.6px;text-transform:uppercase;color:var(--accent);margin:26px 0 8px;border-bottom:2px solid var(--accent);padding-bottom:5px}
        .meta{color:var(--mid);font-size:12px}
        .mono{font-family:Consolas,"IBM Plex Mono",monospace}
        .toolbar{display:flex;gap:10px;justify-content:flex-end;max-width:820px;margin:0 auto;padding:12px 0}
        .toolbar a,.toolbar button{font-size:12.5px;padding:8px 15px;border-radius:7px;border:1px solid #b9c4cf;background:#fff;color:var(--ink);cursor:pointer;text-decoration:none}
        .toolbar .primary{background:var(--accent);border-color:var(--accent);color:#fff}
        .hero{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:16px}
        .tile{border:1px solid var(--line);border-radius:9px;padding:11px 13px}
        .tile .l{font-size:10px;letter-spacing:1.4px;color:var(--mid);text-transform:uppercase}
        .tile .v{font-size:19px;font-weight:600;margin-top:4px}
        .tile .v small{font-size:11px;color:var(--mid);font-weight:400}
        table{width:100%;border-collapse:collapse;font-size:12.5px}
        th{text-align:left;color:var(--mid);font-weight:600;font-size:11px;text-transform:uppercase;letter-spacing:.8px;padding:7px 9px;border-bottom:1.5px solid var(--line)}
        td{padding:7px 9px;border-bottom:1px solid var(--line);vertical-align:top}
        td.num,th.num{text-align:right;font-family:Consolas,monospace}
        .steps{counter-reset:s;margin:0;padding:0;list-style:none}
        .steps li{counter-increment:s;padding:9px 0 9px 34px;position:relative;border-bottom:1px dashed var(--line)}
        .steps li:before{content:counter(s);position:absolute;left:0;top:10px;width:22px;height:22px;border-radius:50%;
            background:var(--accent);color:#fff;font-size:11.5px;font-weight:700;display:flex;align-items:center;justify-content:center}
        .steps b{color:var(--ink)}
        .steps .f{font-family:Consolas,monospace;font-size:12px;color:#31414f;display:block;margin-top:3px}
        .pill{display:inline-block;font-size:10.5px;font-weight:700;letter-spacing:1px;border-radius:999px;padding:3px 11px;border:1.5px solid}
        .pill.ok{color:var(--ok);border-color:var(--ok)} .pill.bad{color:var(--bad);border-color:var(--bad)} .pill.warn{color:var(--warn);border-color:var(--warn)}
        .verdict{margin-top:9px;padding:9px 13px;border-radius:8px;font-size:12.5px}
        .verdict.ok{background:#eaf6ef;color:var(--ok)} .verdict.bad{background:#fbeceb;color:var(--bad)} .verdict.warn{background:#fdf3e4;color:var(--warn)}
        .sign{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:44px}
        .sign div{text-align:center;font-size:12px;color:var(--mid)}
        .sign .line{margin-top:64px;border-top:1px solid var(--ink);padding-top:6px;color:var(--ink)}
        .foot{margin-top:28px;padding-top:12px;border-top:1px solid var(--line);color:var(--mid);font-size:10.5px;line-height:1.7}
        @media print{
            body{background:#fff}
            .sheet{max-width:none;padding:0;min-height:0}
            .toolbar{display:none}
            h2{break-after:avoid}
            .tile,.steps li,tr{break-inside:avoid}
        }
        @page{size:A4;margin:16mm 14mm}
    </style>
</head>
<body>

<div class="toolbar">
    <a href="{{ route('fuel.show', $voyage) }}">&larr; Kembali ke dashboard</a>
    <a href="{{ route('fuel.export', $voyage) }}">&#8681; Export Excel</a>
    <button class="primary" onclick="window.print()">&#128424; Cetak / Simpan PDF</button>
</div>

<div class="sheet">
    <h1>Laporan Voyage — {{ $voyage->vessel->name }}</h1>
    <div class="meta">
        Voyage #{{ $voyage->id }} · {{ $voyage->label ?? $voyage->source_filename }}
        · file sumber: <span class="mono">{{ $voyage->source_filename }}</span><br>
        {{ $voyage->recorded_on?->format('d F Y') ?? 'tanggal rekam tidak dicatat' }}
        · laporan dibuat {{ $generated_at->format('d F Y H:i') }} WITA
    </div>

    {{-- ============ ANGKA UTAMA ============ --}}
    <div class="hero">
        <div class="tile"><div class="l">{{ $ha ? 'Total BBM (nyata)' : 'Total BBM (model)' }}</div>
            <div class="v">{{ $idn($primaryFuel, 1) }} <small>L</small></div></div>
        <div class="tile"><div class="l">Jarak tempuh</div>
            <div class="v">{{ $idn($T['dist_nm'], 1) }} <small>nm</small></div></div>
        <div class="tile"><div class="l">Durasi rekam</div>
            <div class="v">{{ $idn($T['hours'], 2) }} <small>jam</small></div></div>
        <div class="tile"><div class="l">Perkiraan biaya</div>
            <div class="v">Rp {{ $idn($primaryCost) }}</div></div>
    </div>

    {{-- ============ KONSUMSI BBM ============ --}}
    <h2>Konsumsi BBM</h2>
    <table>
        <thead><tr><th>Indikator</th><th class="num">Model RPM</th>@if ($ha)<th class="num">Data Nyata</th>@endif</tr></thead>
        <tbody>
            <tr><td>Total BBM (L)</td><td class="num">{{ $idn($T['fuel_l'], 1) }}</td>@if ($ha)<td class="num">{{ $idn($T['actual_fuel_l'], 1) }}</td>@endif</tr>
            <tr><td>Laju rata-rata (L/jam)</td><td class="num">{{ $idn($T['avg_rate'], 1) }}</td>@if ($ha)<td class="num">{{ $idn($T['actual_avg_rate'], 1) }}</td>@endif</tr>
            <tr><td>Laju puncak (L/jam)</td><td class="num">{{ $idn($T['peak_rate'], 1) }}</td>@if ($ha)<td class="num">{{ $idn($T['actual_peak_rate'], 1) }}</td>@endif</tr>
            <tr><td>Efisiensi (L/nm)</td><td class="num">{{ $T['eff_lnm'] !== null ? $idn($T['eff_lnm'], 1) : '—' }}</td>@if ($ha)<td class="num">{{ $T['actual_eff_lnm'] !== null ? $idn($T['actual_eff_lnm'], 1) : '—' }}</td>@endif</tr>
            <tr><td>Biaya (Rp)</td><td class="num">{{ $idn($T['cost']) }}</td>@if ($ha)<td class="num">{{ $idn($T['actual_cost']) }}</td>@endif</tr>
        </tbody>
    </table>
    @if ($ha)
        <p class="meta" style="margin-top:8px">
            Selisih model terhadap data nyata: <b class="mono">{{ $T['delta_pct'] > 0 ? '+' : '' }}{{ $idn($T['delta_l'], 1) }} L ({{ $T['delta_pct'] > 0 ? '+' : '' }}{{ $idn($T['delta_pct'], 1) }}%)</b>
            → akurasi model <b class="mono">{{ $idn($T['accuracy_pct'], 1) }}%</b>. Angka utama laporan memakai data nyata flow-meter.
        </p>
    @endif

    {{-- ============ RINCIAN PERHITUNGAN ============ --}}
    <h2>Rincian Perhitungan</h2>
    <ol class="steps">
        <li><b>Baca data telemetri.</b> File terbaca {{ $idn($calc['n']) }} titik, durasi {{ $idn($T['hours'], 2) }} jam,
            interval rata-rata &plusmn;{{ $idn($calc['cadence_s']) }} detik.
            Jeda antar titik (&Delta;t) lebih dari {{ $calc['max_gap_s'] }} detik dipotong agar bolong data tidak menggelembungkan total.
            {{ $ha ? 'Kolom flow-meter ditemukan — BBM nyata ikut dihitung.' : 'Tanpa kolom flow-meter — seluruh angka estimasi model.' }}</li>
        <li><b>Laju BBM tiap titik (propeller law).</b>
            <span class="f">BBM (L/jam) = jml mesin &times; HP &times; (RPM &divide; RPM rated)&sup3; &times; BSFC k</span>
            <span class="f">contoh di RPM rata-rata {{ $idn($T['avg_rpm']) }}: {{ $a['engine_count'] }} &times; {{ $idn($a['engine_hp']) }} &times; ({{ $idn($T['avg_rpm']) }} &divide; {{ $idn($a['rated_rpm']) }})&sup3; &times; {{ $a['bsfc_k'] }} = {{ $a['engine_count'] }} &times; {{ $idn($a['engine_hp']) }} &times; {{ number_format($calc['load_frac'], 3, ',', '.') }} &times; {{ $a['bsfc_k'] }} = <b>{{ $idn($calc['example_rate'], 1) }} L/jam</b></span></li>
        <li><b>Integrasi sepanjang waktu.</b>
            <span class="f">total BBM model = &Sigma; (laju &times; &Delta;t &divide; 3600) = <b>{{ $idn($T['fuel_l'], 1) }} L</b></span>
            <span class="f">jarak tempuh = &Sigma; (speed &times; &Delta;t &divide; 3600) = <b>{{ $idn($T['dist_nm'], 1) }} nm</b> · jam efektif = <b>{{ $idn($T['hours'], 2) }} jam</b></span></li>
        <li><b>Angka turunan.</b>
            <span class="f">laju rata-rata = {{ $idn($T['fuel_l'], 1) }} &divide; {{ $idn($T['hours'], 2) }} = <b>{{ $idn($T['avg_rate'], 1) }} L/jam</b>
            · efisiensi = <b>{{ $T['eff_lnm'] !== null ? $idn($T['eff_lnm'], 1).' L/nm' : '—' }}</b>
            · biaya = {{ $idn($T['fuel_l'], 1) }} &times; Rp {{ $idn($a['fuel_price']) }} = <b>Rp {{ $idn($T['cost']) }}</b></span></li>
        @if ($ha)
        <li><b>Validasi dengan flow-meter.</b>
            <span class="f">BBM nyata = &Sigma; (flow &times; &Delta;t &divide; 3600) = <b>{{ $idn($T['actual_fuel_l'], 1) }} L</b>
            · selisih model = {{ $T['delta_pct'] > 0 ? '+' : '' }}{{ $idn($T['delta_l'], 1) }} L ({{ $T['delta_pct'] > 0 ? '+' : '' }}{{ $idn($T['delta_pct'], 1) }}%)
            · akurasi = <b>{{ $idn($T['accuracy_pct'], 1) }}%</b></span></li>
        @endif
    </ol>

    {{-- ============ KONDISI OPERASI ============ --}}
    <h2>Kondisi Operasi</h2>
    <table>
        <thead><tr><th>Kondisi</th><th class="num">Jam</th><th class="num">% Waktu</th><th class="num">BBM model (L)</th><th class="num">Jarak (nm)</th></tr></thead>
        <tbody>
            @foreach ($estimate['states'] as $st)
                <tr>
                    <td>{{ $st['key'] }}</td>
                    <td class="num">{{ $idn($st['hours'], 2) }}</td>
                    <td class="num">{{ $idn($st['pct']) }}%</td>
                    <td class="num">{{ $idn($st['fuel'], 1) }}</td>
                    <td class="num">{{ $idn($st['dist'], 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ============ ANOMALI ============ --}}
    <h2>Analisis Anomali BBM</h2>
    @if (! $an['available'])
        <p class="meta">{{ $an['reason'] }}</p>
    @else
        <p class="meta" style="margin-bottom:8px">
            Ekspektasi (propeller law): <span class="mono">fuel = {{ $idn($an['baseline']['coef_a'], 2) }} + {{ $idn($an['baseline']['coef_b'], 2) }} · (rpm/{{ $an['baseline']['rpm_scale'] }})³</span>
            · sumber: {{ $an['source'] }} · R² {{ $idn($an['r_squared'], 3) }} · n={{ $idn($an['sample_count']) }}
        </p>
        <table>
            <thead><tr><th>Pemeriksaan</th><th>Status</th><th>Keterangan</th></tr></thead>
            <tbody>
                <tr>
                    <td>Spike (pencurian / kebocoran)</td>
                    <td><span class="pill {{ $spikeOn ? 'bad' : 'ok' }}">{{ $spikeOn ? 'TERDETEKSI' : 'AMAN' }}</span></td>
                    <td>{{ $spikeOn ? 'Regime '.$R['spike']['regime'].', dugaan '.str_replace('_', ' ', $R['spike']['likely']).($R['spike']['peak_z'] !== null ? ', z puncak '.$idn($R['spike']['peak_z'], 1) : '') : ($R['spike']['flagged_count'] ?? 0).'/'.($R['spike']['window_size'] ?? 0).' pembacaan terakhir melewati ambang' }}</td>
                </tr>
                <tr>
                    <td>Drift (fouling lambung/propeler)</td>
                    <td><span class="pill {{ $driftOn ? 'bad' : 'ok' }}">{{ $driftOn ? 'TERDETEKSI' : 'AMAN' }}</span></td>
                    <td>EWMA residual {{ $idn($R['drift']['ewma'] ?? 0, 1) }} L/jam · ambang {{ $idn($R['drift']['threshold'] ?? 0, 1) }}{{ $driftOn && ($R['drift']['ewma_excess_pct'] ?? null) !== null ? ' · ≈'.$idn($R['drift']['ewma_excess_pct'], 1).'% di atas ekspektasi' : '' }}</td>
                </tr>
                <tr>
                    <td>Sensor</td>
                    <td><span class="pill {{ $faults > 0 ? 'warn' : 'ok' }}">{{ $faults > 0 ? $idn($faults).' RUSAK' : 'BERSIH' }}</span></td>
                    <td>{{ $idn($an['total_flagged']) }} pembacaan menyimpang sepanjang voyage; pembacaan mustahil dikeluarkan dari analisis.</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- ============ REKONSILIASI BUNKER ============ --}}
    <h2>Rekonsiliasi Bunker</h2>
    @if (! $bunker)
        <p class="meta">Belum diisi — masukkan sounding tangki awal/akhir & bunker masuk di dashboard untuk menutup lingkaran anti-pencurian.</p>
    @else
        <table>
            <tbody>
                <tr><td>Sounding tangki awal</td><td class="num">{{ $idn($bkIn->tank_start_l, 1) }} L</td></tr>
                <tr><td>Bunker masuk / dibeli</td><td class="num">{{ $idn($bkIn->bunker_added_l, 1) }} L</td></tr>
                <tr><td>Konsumsi voyage ({{ $bunker['consumed_source'] }})</td><td class="num">&minus; {{ $idn($bunker['consumed_l'], 1) }} L</td></tr>
                <tr><td><b>Ekspektasi sisa tangki</b></td><td class="num"><b>{{ $idn($bkRes['expected_end_l'], 1) }} L</b></td></tr>
                <tr><td>Sounding tangki akhir (nyata)</td><td class="num">{{ $idn($bkIn->tank_end_l, 1) }} L</td></tr>
                <tr><td><b>Selisih</b> (toleransi &plusmn;{{ $idn($bkRes['tolerance_l'], 1) }} L)</td>
                    <td class="num"><b>{{ $bkRes['deviation_l'] > 0 ? '+' : '' }}{{ $idn($bkRes['deviation_l'], 1) }} L</b></td></tr>
            </tbody>
        </table>
        <div class="verdict {{ ['seimbang' => 'ok', 'hilang' => 'bad', 'surplus' => 'warn'][$bkRes['status']] }}">
            <b>{{ strtoupper($bkRes['status']) }}</b> — {{ $bkRes['verdict'] }}
        </div>
        @if ($bkIn->note)
            <p class="meta" style="margin-top:6px">Catatan kru: {{ $bkIn->note }}</p>
        @endif
    @endif

    {{-- ============ ASUMSI ============ --}}
    <h2>Asumsi Model</h2>
    <table>
        <tbody>
            <tr>
                <td>Jumlah mesin &times; daya</td><td class="num">{{ $a['engine_count'] }} &times; {{ $idn($a['engine_hp']) }} HP</td>
                <td>RPM rated / idle</td><td class="num">{{ $idn($a['rated_rpm']) }} / {{ $idn($a['idle_rpm']) }}</td>
            </tr>
            <tr>
                <td>BSFC k (L/HP·jam)</td><td class="num">{{ $a['bsfc_k'] }}</td>
                <td>Harga solar</td><td class="num">Rp {{ $idn($a['fuel_price']) }}/L</td>
            </tr>
        </tbody>
    </table>

    <div class="sign">
        <div>Disiapkan oleh,<div class="line">Operator Monitoring</div></div>
        <div>Diketahui oleh,<div class="line">Pemilik / Manajer Armada</div></div>
    </div>

    <div class="foot">
        Model estimasi: BBM (L/jam) = &Sigma; mesin &times; HP &times; (RPM/RPM_rated)&sup3; &times; {{ $a['bsfc_k'] }} (propeller law &times; BSFC diesel).
        Laporan dibuat otomatis oleh SADEWA 007 Fuel Telemetry Dashboard — angka identik dengan tampilan dashboard saat laporan dibuat.
    </div>
</div>

</body>
</html>
