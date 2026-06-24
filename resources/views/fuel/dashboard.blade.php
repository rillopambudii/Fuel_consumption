@php
    /** @var \App\Models\Voyage|null $voyage */
    $idn = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $T = $estimate['totals'] ?? [];
    $S = $estimate['states'] ?? [];
    $hasA = $T['has_actual'] ?? false;
    $primaryFuel = $hasA ? ($T['actual_fuel_l'] ?? 0) : ($T['fuel_l'] ?? 0);
    $primaryEff  = $hasA ? ($T['actual_eff_lnm'] ?? null) : ($T['eff_lnm'] ?? null);
    $primaryCost = $hasA ? ($T['actual_cost'] ?? 0) : ($T['cost'] ?? 0);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SADEWA 007 — Fuel Telemetry</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --ink:#0A1622; --panel-a:#0f2032; --panel-b:#0d1b2b; --bd:#173050; --bd2:#1d3a59;
            --fuel:#F2A43A; --motion:#3FC8CC; --speed:#6FB1E0; --eco:#5FBF8F; --alert:#E5654B;
            --hi:#EAF1F7; --mid:#8BA3B8; --dim:#587089; --line:#1E3A52;
            --grid:rgba(30,58,82,.55);
        }
        *{box-sizing:border-box}
        body{margin:0;font-family:Inter,system-ui,sans-serif;color:var(--hi);
            background:radial-gradient(1100px 420px at 78% -8%,rgba(63,200,204,.07),transparent 60%),
                       radial-gradient(900px 400px at 6% 4%,rgba(242,164,58,.06),transparent 55%),var(--ink);
            background-attachment:fixed;min-height:100vh;-webkit-font-smoothing:antialiased}
        .wrap{max-width:1120px;margin:0 auto;padding:26px 20px 48px}
        h1{font-family:Archivo;font-weight:800;font-size:27px;letter-spacing:-.5px;margin:5px 0 0;line-height:1.08}
        h2{font-family:Archivo;font-weight:700;font-size:14px;letter-spacing:.2px;margin:0}
        a{color:inherit}
        .eyebrow{font-family:'IBM Plex Mono';font-size:11px;letter-spacing:2.5px;color:var(--motion)}
        .top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px}
        .badge{display:inline-flex;align-items:center;gap:7px;font-family:'IBM Plex Mono';font-size:10px;
            letter-spacing:1.5px;color:var(--fuel);border:1px solid #3a2c14;background:#1a1408;padding:6px 11px;border-radius:999px;white-space:nowrap}
        .badge .dot{width:6px;height:6px;border-radius:50%;background:var(--fuel);box-shadow:0 0 7px var(--fuel);animation:pulse 2.4s ease-in-out infinite}
        @keyframes pulse{0%,100%{opacity:1}50%{opacity:.35}}
        .srcline{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px;font-family:'IBM Plex Mono';font-size:11px;color:var(--dim)}
        .src{color:var(--mid)} .sep{color:#2c4459}
        .card{background:linear-gradient(180deg,var(--panel-a),var(--panel-b));border:1px solid var(--bd);border-radius:14px;
            box-shadow:0 1px 0 rgba(255,255,255,.02) inset,0 14px 30px rgba(0,0,0,.28)}
        .k-label{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:2px;color:var(--dim)}
        section{scroll-margin-top:16px}

        .flash{margin-top:14px;font-size:12.5px;border-radius:9px;padding:10px 13px;font-family:Inter}
        .flash.ok{color:var(--eco);background:#0e2419;border:1px solid #1e4a36}
        .flash.bad{color:var(--alert);background:#241010;border:1px solid #4a1f1a}

        .hero{display:grid;grid-template-columns:1.5fr 1fr;gap:14px;margin-top:16px}
        .hero-main{padding:22px 24px;position:relative;overflow:hidden}
        .hero-main:after{content:"";position:absolute;left:0;top:0;height:100%;width:3px;background:linear-gradient(var(--fuel),transparent)}
        .hero-num{font-family:'IBM Plex Mono';font-weight:600;font-size:62px;line-height:1;color:var(--fuel);
            margin:8px 0 16px;text-shadow:0 0 26px rgba(242,164,58,.35);letter-spacing:-1px}
        .hero-num .u{font-size:24px;margin-left:8px;color:#a9762f}
        .hero-sub{display:flex;gap:26px;flex-wrap:wrap;border-top:1px solid #16314f;padding-top:14px}
        .hero-sub span{display:block;font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--dim);margin-bottom:3px}
        .hero-sub b{font-family:'IBM Plex Mono';font-weight:500;font-size:16px;color:var(--hi)}
        .gauge-card{padding:16px 16px 10px;display:flex;flex-direction:column;align-items:center}
        .gauge-card .k-label{align-self:flex-start}
        #gauge{margin:2px 0}
        .gauge-hint{font-size:10px;color:var(--dim);margin-top:2px}
        .g-num{font-family:'IBM Plex Mono';font-weight:600;font-size:26px;fill:var(--fuel)}
        .g-unit{font-family:'IBM Plex Mono';font-size:8.5px;letter-spacing:2px;fill:var(--dim)}
        .g-rpm{font-family:'IBM Plex Mono';font-size:11px;letter-spacing:1px;fill:var(--motion)}

        .kpis{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:14px}
        .kpi{padding:13px 14px;transition:transform .15s ease,border-color .15s ease}
        .kpi:hover{transform:translateY(-2px);border-color:var(--bd2)}
        .kpi-l{font-family:'IBM Plex Mono';font-size:9.5px;letter-spacing:1.2px;color:var(--dim);margin-bottom:8px;text-transform:uppercase}
        .kpi-v{font-family:'IBM Plex Mono';font-weight:600;font-size:21px;color:var(--hi)}
        .kpi-v small{font-size:11px;color:var(--dim);margin-left:4px;font-weight:400}

        .chart-card{padding:16px 18px 14px;margin-top:14px}
        .chart-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        .seg{display:inline-flex;border:1px solid var(--bd2);border-radius:8px;overflow:hidden}
        .seg button{font-family:'IBM Plex Mono';font-size:11px;letter-spacing:1px;color:var(--mid);background:transparent;border:0;padding:6px 13px;cursor:pointer;transition:background .15s,color .15s}
        .seg button:hover{color:var(--hi)}
        .seg button.on{background:#152c46;color:var(--hi)}
        .legend{display:flex;gap:18px;margin:12px 0 6px;flex-wrap:wrap}
        .legend span{display:inline-flex;align-items:center;gap:7px;font-family:'IBM Plex Mono';font-size:10.5px;color:var(--mid)}
        .legend i{width:12px;height:3px;border-radius:2px;display:inline-block}
        .legend i.area{height:9px;width:12px;border-radius:2px}

        /* ---- pure-SVG chart ---- */
        .chart-box{position:relative;width:100%}
        #chart{display:block;width:100%;height:auto;touch-action:none}
        .ax-txt{font-family:'IBM Plex Mono';font-size:11px;fill:var(--dim)}
        .ax-txt.r{fill:var(--motion)}
        .grid-l{stroke:var(--grid);stroke-width:1}
        .cross-l{stroke:#cdd9e4;stroke-width:1;stroke-dasharray:3 4;opacity:.5}
        .tip{position:absolute;pointer-events:none;opacity:0;transform:translateX(-50%);transition:opacity .12s;
            background:#0c1a29;border:1px solid #224263;border-radius:8px;padding:8px 10px;font-family:'IBM Plex Mono';
            font-size:11px;color:var(--hi);white-space:nowrap;box-shadow:0 8px 20px rgba(0,0,0,.4);z-index:5;min-width:118px}
        .tip .tt{color:var(--motion);margin-bottom:5px;font-size:10px;letter-spacing:1px}
        .tip .tr{display:flex;justify-content:space-between;gap:14px;line-height:1.7}
        .tip .tr i{width:8px;height:8px;border-radius:2px;display:inline-block;margin-right:6px}
        .tip .tr b{font-weight:600}

        /* ---- compare: model vs actual ---- */
        .compare-card{padding:16px 18px;margin-top:14px}
        .compare-card.is-on{border-color:#1e4a36;box-shadow:0 1px 0 rgba(255,255,255,.02) inset,0 14px 30px rgba(0,0,0,.28),0 0 0 1px rgba(95,191,143,.12)}
        .acc-badge{font-family:'IBM Plex Mono';font-size:11px;letter-spacing:1px;color:var(--eco);border:1px solid #1e4a36;background:#0e2419;padding:5px 11px;border-radius:999px;white-space:nowrap}
        .cmp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:14px}
        .cmp-col{padding:14px 16px;background:#0b1a2b;border:1px solid #143150;border-radius:11px}
        .cmp-col .k-label{margin-bottom:2px}
        .cmp-num{font-family:'IBM Plex Mono';font-weight:600;font-size:30px;color:var(--hi);margin-top:8px;line-height:1}
        .cmp-num small{font-size:14px;color:var(--dim);margin-left:5px}
        .cmp-num.eco{color:var(--eco)} .cmp-num.fuel{color:var(--fuel)}
        .cmp-sub{font-family:'IBM Plex Mono';font-size:11px;color:var(--mid);margin-top:9px}
        .cmp-note{font-size:11.5px;color:var(--dim);margin-top:12px;line-height:1.5}

        /* ---- breakdown: donut + bars ---- */
        .break-card{padding:16px 18px;margin-top:14px}
        .break-grid{display:grid;grid-template-columns:208px 1fr;gap:24px;align-items:center;margin-top:12px}
        .donut-wrap{position:relative;display:flex;align-items:center;justify-content:center}
        .donut-seg{transition:opacity .15s;cursor:default}
        .donut-center{position:absolute;text-align:center}
        .donut-center .dc-v{font-family:'IBM Plex Mono';font-weight:600;font-size:23px;color:var(--hi)}
        .donut-center .dc-l{font-family:'IBM Plex Mono';font-size:9px;letter-spacing:2px;color:var(--dim);margin-top:2px}
        .srow{margin-bottom:15px}.srow:last-child{margin-bottom:0}
        .srow-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px}
        .sname{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:500}
        .sname i{width:11px;height:11px;border-radius:3px}
        .sval{font-family:'IBM Plex Mono';font-size:12px;color:var(--hi)}
        .track{height:7px;background:#0c1c2c;border-radius:4px;overflow:hidden;border:1px solid #13314d}
        .fill{height:100%;border-radius:4px;transition:width .45s cubic-bezier(.4,0,.2,1)}
        .spct{font-family:'IBM Plex Mono';font-size:10px;color:var(--dim);margin-top:5px}

        /* ---- detail table ---- */
        .table-card{padding:16px 18px 14px;margin-top:14px}
        .tbl-meta{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--dim)}
        .tbl-scroll{max-height:330px;overflow:auto;margin-top:12px;border:1px solid #122b44;border-radius:10px}
        .tbl-scroll::-webkit-scrollbar{width:9px;height:9px}
        .tbl-scroll::-webkit-scrollbar-thumb{background:#1d3a59;border-radius:6px}
        .tbl-scroll::-webkit-scrollbar-track{background:#0b1a24}
        table{width:100%;border-collapse:collapse;font-family:'IBM Plex Mono';font-size:12px}
        thead th{position:sticky;top:0;background:#0e2032;color:var(--dim);font-weight:500;text-align:right;
            letter-spacing:.5px;font-size:10px;text-transform:uppercase;padding:9px 14px;border-bottom:1px solid #1d3a59;z-index:1}
        thead th:first-child{text-align:left}
        tbody td{padding:7px 14px;text-align:right;color:var(--hi);border-bottom:1px solid #0f2540}
        tbody td:first-child{text-align:left;color:var(--mid)}
        tbody tr:hover{background:#102338}
        tbody tr:last-child td{border-bottom:0}
        td .burn{color:var(--fuel)} td .rpmc{color:var(--motion)} td .spdc{color:var(--speed)}

        .model-card{padding:16px 18px;margin-top:14px}
        .model-note{font-size:12px;color:var(--mid);line-height:1.5;margin:8px 0 14px}
        .reset{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--mid);background:transparent;border:1px solid var(--bd2);border-radius:7px;padding:6px 12px;cursor:pointer}
        .reset:hover{color:var(--hi);border-color:#34597d}
        .fields{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
        .field{display:flex;flex-direction:column;gap:6px}
        .field label{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:.8px;color:var(--dim)}
        .field input{font-family:'IBM Plex Mono';font-size:14px;color:var(--hi);background:#0a1826;border:1px solid var(--bd2);border-radius:8px;padding:9px 11px;outline:none;width:100%;transition:border-color .15s,box-shadow .15s}
        .field input:focus{border-color:var(--motion);box-shadow:0 0 0 3px rgba(63,200,204,.12)}
        .row-actions{display:flex;gap:10px;align-items:center;margin-top:14px;flex-wrap:wrap}
        .btn{font-family:'IBM Plex Mono';font-size:13px;border-radius:8px;padding:9px 16px;cursor:pointer;border:1px solid transparent;transition:background .15s}
        .btn-primary{background:#13314a;color:var(--motion);border-color:#2a577a}
        .btn-primary:hover{background:#163a56}
        .btn-up{background:#0c2230;color:var(--fuel);border:1px dashed #6a4d20}
        .btn-up:hover{background:#11202b}
        .err{margin-top:12px;font-size:12px;color:var(--alert);background:#241010;border:1px solid #4a1f1a;border-radius:8px;padding:9px 12px}
        .save-state{font-family:'IBM Plex Mono';font-size:11px;color:var(--eco)}

        .upload-card{padding:26px;margin-top:18px;text-align:center}
        .upload-card h2{margin-bottom:8px}
        .upload-card p{color:var(--mid);font-size:13px;max-width:440px;margin:0 auto 18px;line-height:1.6}
        .file-line{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;align-items:center}
        input[type=file]{font-family:'IBM Plex Mono';font-size:12px;color:var(--mid)}
        input[type=file]::file-selector-button{font-family:'IBM Plex Mono';font-size:12px;color:var(--motion);background:#0c2230;border:1px solid #2a577a;border-radius:7px;padding:7px 12px;margin-right:10px;cursor:pointer}

        .foot{font-family:'IBM Plex Mono';font-size:10.5px;line-height:1.7;color:var(--dim);margin-top:18px;padding-top:14px;border-top:1px solid #14304c}

        @media(max-width:820px){
            .break-grid{grid-template-columns:1fr;gap:16px}
            .donut-wrap{max-width:208px;margin:0 auto}
        }
        @media(max-width:760px){
            .hero{grid-template-columns:1fr}
            .kpis{grid-template-columns:repeat(2,1fr)}
            .fields{grid-template-columns:1fr 1fr}
            .hero-num{font-size:50px}
        }
        @media(max-width:560px){
            .wrap{padding:16px 14px 36px}
            .top{flex-wrap:wrap}
            h1{font-size:21px}
            .hero{gap:12px;margin-top:12px}
            .hero-main{padding:18px 16px}
            .hero-num{font-size:40px}
            .hero-sub{gap:16px}
            .cmp-grid{grid-template-columns:1fr}
            .cmp-num{font-size:26px}
            .fields{grid-template-columns:1fr}
            .chart-card,.compare-card,.break-card,.table-card,.model-card,.upload-card{padding-left:14px;padding-right:14px}
            .legend{gap:12px}
            .seg button{padding:7px 11px}
            thead th,tbody td{padding-left:10px;padding-right:10px}
            .file-line{flex-direction:column;align-items:stretch}
        }
        @media(prefers-reduced-motion:reduce){.fill,.kpi,.badge .dot{transition:none;animation:none}}
    </style>
</head>
<body>
<div class="wrap">

    <header class="top">
        <div>
            <div class="eyebrow">{{ $voyage?->vessel?->name ?? 'SADEWA 007' }} — VESSEL FUEL TELEMETRY</div>
            <h1>Monitoring RPM &rarr; Konsumsi BBM</h1>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:10px">
            <div class="badge"><span class="dot"></span> ESTIMASI MODEL</div>
            @auth
                <form method="POST" action="{{ route('logout') }}" style="margin:0;display:flex;align-items:center;gap:9px">
                    @csrf
                    <span style="font-family:'IBM Plex Mono';font-size:10.5px;color:var(--mid)">{{ auth()->user()->name }}</span>
                    <button type="submit" class="reset" style="cursor:pointer">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary" style="text-decoration:none;font-size:11px;padding:7px 13px">Login</a>
            @endauth
        </div>
    </header>

    @if ($voyage)
        <div class="srcline">
            <span class="src">{{ $voyage->label ?? $voyage->source_filename }}</span>
            <span class="sep">·</span><span>{{ $idn($T['hours'] ?? 0, 2) }} jam rekam</span>
            <span class="sep">·</span><span>{{ $voyage->point_count }} titik data</span>
        </div>
    @endif

    @if (session('status'))
        <div class="flash ok">{{ session('status') }}</div>
    @endif
    @error('file')
        <div class="flash bad">⚠ {{ $message }}</div>
    @enderror

    @if (! $voyage)
        {{-- ===================== EMPTY STATE ===================== --}}
        <div class="card upload-card">
            <h2>Belum ada data telemetri</h2>
            <p>Unggah file Excel hasil export kapal (berisi kolom <b>TIME</b>, <b>SPEED</b>, dan <b>RPM</b>).
               Sistem akan membaca, menghitung estimasi BBM di server, dan menampilkannya di sini.</p>
            <form method="POST" action="{{ route('fuel.upload') }}" enctype="multipart/form-data" class="file-line">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls" required>
                <button class="btn btn-primary" type="submit">Unggah &amp; Hitung</button>
            </form>
        </div>
    @else
        {{-- ===================== HERO + GAUGE ===================== --}}
        <section class="hero">
            <div class="card hero-main">
                <div class="k-label" id="hero-label">{{ $hasA ? 'TOTAL BBM — DATA NYATA' : 'TOTAL ESTIMASI BBM' }}</div>
                <div class="hero-num"><span id="t-fuel">{{ $idn($primaryFuel, 1) }}</span><span class="u">L</span></div>
                <div class="hero-sub">
                    <div><span>Efisiensi</span><b id="t-eff">{{ $primaryEff !== null ? $idn($primaryEff,1).' L/nm' : '—' }}</b></div>
                    <div><span>Jarak</span><b id="t-dist">{{ $idn($T['dist_nm'] ?? 0, 1) }} nm</b></div>
                    <div><span>Perkiraan biaya</span><b id="t-cost">Rp {{ $idn($primaryCost) }}</b></div>
                    <div id="hero-model" style="{{ $hasA ? '' : 'display:none' }}"><span>Model RPM</span><b id="t-model">{{ $idn($T['fuel_l'] ?? 0,1) }} L</b></div>
                </div>
            </div>
            <div class="card gauge-card">
                <div class="k-label" id="gauge-label">RATA-RATA SAAT JALAN</div>
                <div id="gauge"></div>
                <div class="gauge-hint">arahkan kursor ke grafik untuk menelusuri</div>
            </div>
        </section>

        {{-- ===================== KPI STRIP ===================== --}}
        <section class="kpis">
            <div class="card kpi"><div class="kpi-l">Laju rata-rata</div><div class="kpi-v"><span id="t-avg">{{ $idn($T['avg_rate'] ?? 0,1) }}</span><small>L/jam</small></div></div>
            <div class="card kpi"><div class="kpi-l">Laju puncak</div><div class="kpi-v" style="color:var(--alert)"><span id="t-peak">{{ $idn($T['peak_rate'] ?? 0,1) }}</span><small>L/jam</small></div></div>
            <div class="card kpi"><div class="kpi-l">RPM rata-rata</div><div class="kpi-v" style="color:var(--motion)"><span id="t-rpm">{{ $idn($T['avg_rpm'] ?? 0) }}</span><small>rpm</small></div></div>
            <div class="card kpi"><div class="kpi-l">Speed maks</div><div class="kpi-v" style="color:var(--speed)"><span id="t-spd">{{ $idn($T['max_speed'] ?? 0,1) }}</span><small>knot</small></div></div>
            <div class="card kpi"><div class="kpi-l">Durasi rekam</div><div class="kpi-v" style="color:var(--mid)"><span id="t-hrs">{{ $idn($T['hours'] ?? 0,2) }}</span><small>jam</small></div></div>
        </section>

        {{-- ===================== COMPARE: model vs actual ===================== --}}
        <section class="card compare-card" id="compare-card" style="{{ $hasA ? '' : 'display:none' }}">
            <div class="chart-head">
                <h2>Akurasi — Model RPM vs Data Nyata</h2>
                <span class="acc-badge" id="acc-badge">—</span>
            </div>
            <div class="cmp-grid">
                <div class="cmp-col">
                    <div class="k-label">DATA NYATA (FLOW-METER)</div>
                    <div class="cmp-num eco"><span id="c-actual">{{ $idn($T['actual_fuel_l'] ?? 0,1) }}</span><small>L</small></div>
                    <div class="cmp-sub" id="c-actual-sub">≈ {{ $idn($T['actual_avg_rate'] ?? 0,1) }} L/jam rata-rata</div>
                </div>
                <div class="cmp-col">
                    <div class="k-label">MODEL RPM (ESTIMASI)</div>
                    <div class="cmp-num fuel"><span id="c-model">{{ $idn($T['fuel_l'] ?? 0,1) }}</span><small>L</small></div>
                    <div class="cmp-sub" id="c-model-sub">≈ {{ $idn($T['avg_rate'] ?? 0,1) }} L/jam rata-rata</div>
                </div>
                <div class="cmp-col">
                    <div class="k-label">SELISIH MODEL</div>
                    <div class="cmp-num" id="c-delta" style="font-size:22px">—</div>
                    <div class="cmp-sub">model dibanding data nyata</div>
                </div>
            </div>
            <p class="cmp-note">Angka utama di atas memakai <b>data nyata</b> dari flow-meter. Model RPM ditampilkan sebagai
               pembanding — makin kecil selisihnya, makin pas asumsi mesin di bawah. Setel <b>BSFC k</b>/<b>HP</b> agar model mendekati data nyata.</p>
        </section>

        {{-- ===================== TIMELINE (pure SVG) ===================== --}}
        <section class="card chart-card">
            <div class="chart-head">
                <h2>Profil Perjalanan</h2>
                <div class="seg">
                    <button id="m-rpm" class="on" type="button" onclick="setMode('rpm')">RPM</button>
                    <button id="m-speed" type="button" onclick="setMode('speed')">Speed</button>
                </div>
            </div>
            <div class="legend">
                <span><i class="area" style="background:var(--fuel)"></i>Model BBM (L/jam)</span>
                <span id="leg-actual" style="{{ $hasA ? '' : 'display:none' }}"><i style="background:var(--eco)"></i>BBM nyata (L/jam)</span>
                <span><i id="leg-line" style="background:var(--motion)"></i><span id="leg-txt">RPM</span></span>
            </div>
            <div class="chart-box" id="chart-box">
                <svg id="chart" viewBox="0 0 1000 340" preserveAspectRatio="none"></svg>
                <div class="tip" id="tip"></div>
            </div>
        </section>

        {{-- ===================== BREAKDOWN: donut + bars ===================== --}}
        <section class="card break-card">
            <h2>Rincian per Kondisi Operasi</h2>
            <div class="break-grid">
                <div class="donut-wrap">
                    <svg id="donut" viewBox="0 0 180 180" width="180" height="180"></svg>
                    <div class="donut-center">
                        <div class="dc-v" id="donut-hours">{{ $idn($T['hours'] ?? 0,1) }}</div>
                        <div class="dc-l">JAM TOTAL</div>
                    </div>
                </div>
                <div id="states"></div>
            </div>
        </section>

        {{-- ===================== DETAIL TABLE ===================== --}}
        <section class="card table-card">
            <div class="chart-head">
                <h2>Tabel Detail Titik Telemetri</h2>
                <span class="tbl-meta" id="tbl-count"></span>
            </div>
            <div class="tbl-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>RPM</th>
                            <th>Speed (kt)</th>
                            <th>Model (L/jam)</th>
                            <th id="th-actual" style="{{ $hasA ? '' : 'display:none' }}">Nyata (L/jam)</th>
                            <th>Kumulatif (L)</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-body"></tbody>
                </table>
            </div>
        </section>

        {{-- ===================== ASSUMPTIONS ===================== --}}
        <section class="card model-card">
            <div class="chart-head">
                <h2>Asumsi Model</h2>
                <span class="save-state" id="save-state"></span>
            </div>
            <p class="model-note">Estimasi memakai hukum baling-baling (daya &prop; RPM³) &times; BSFC diesel.
               Ubah angka agar cocok dengan mesin asli {{ $voyage->vessel->name }}; perhitungan diperbarui dari server secara langsung.</p>

            <form id="assume" method="POST" action="{{ route('fuel.assumptions', $voyage->vessel) }}">
                @csrf
                <div class="fields">
                    <div class="field"><label>Jumlah mesin</label><input type="number" name="engine_count" id="f_engine_count" value="{{ $a['engine_count'] }}" step="1" min="1" max="8"></div>
                    <div class="field"><label>Daya / mesin (HP)</label><input type="number" name="engine_hp" id="f_engine_hp" value="{{ $a['engine_hp'] }}" step="10" min="10"></div>
                    <div class="field"><label>RPM rated (maks)</label><input type="number" name="rated_rpm" id="f_rated_rpm" value="{{ $a['rated_rpm'] }}" step="50" min="500"></div>
                    <div class="field"><label>RPM idle</label><input type="number" name="idle_rpm" id="f_idle_rpm" value="{{ $a['idle_rpm'] }}" step="50" min="0"></div>
                    <div class="field"><label>BSFC k (L/HP·jam)</label><input type="number" name="bsfc_k" id="f_bsfc_k" value="{{ $a['bsfc_k'] }}" step="0.01" min="0.05" max="0.6"></div>
                    <div class="field"><label>Harga solar (Rp/L)</label><input type="number" name="fuel_price" id="f_fuel_price" value="{{ $a['fuel_price'] }}" step="500" min="0"></div>
                </div>
                <div class="row-actions">
                    <button class="btn btn-primary" type="submit">Simpan ke kapal</button>
                    <button class="reset" type="button" onclick="document.getElementById('upfile').click()">Ganti data (.xlsx)</button>
                    <span class="gauge-hint" style="margin:0">Perubahan langsung terlihat di grafik &amp; angka di atas.</span>
                </div>
            </form>

            <form method="POST" action="{{ route('fuel.upload') }}" enctype="multipart/form-data" id="upform" style="display:none">
                @csrf
                <input type="file" name="file" id="upfile" accept=".xlsx,.xls" onchange="document.getElementById('upform').submit()">
            </form>
        </section>

        <footer class="foot">
            Model: BBM (L/jam) = Σ mesin × HP × (RPM/RPM_rated)³ × {{ $idn($a['bsfc_k'],2) }} &nbsp;|&nbsp;
            Angka perkiraan tanpa flow-meter — akurasi naik bila daya mesin, RPM rated, &amp; BSFC diisi nilai asli.
        </footer>
    @endif
</div>

@if ($voyage)
<script>
(function () {
    const CSRF = document.querySelector('meta[name=csrf-token]').content;
    const ESTIMATE_URL = @json(route('fuel.estimate', $voyage));
    let est = @json($estimate);
    let mode = 'rpm';

    const idn = (n, d = 0) => Number(n ?? 0).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    const $ = (id) => document.getElementById(id);
    const ratedRpm = () => Math.max(1, +$('f_rated_rpm').value || 2300);
    const gaugeMax = () => Math.max(2500, Math.ceil((ratedRpm() + 300) / 500) * 500);
    const niceMax = (v) => { v = Math.max(v, 1); const p = Math.pow(10, Math.floor(Math.log10(v))); const n = v / p; const step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10; return step * p; };

    const C = { fuel: '#F2A43A', motion: '#3FC8CC', speed: '#6FB1E0', eco: '#5FBF8F', alert: '#E5654B', dim: '#587089' };
    const stateColor = (k) => k === 'Cruise' ? C.fuel : (k === 'Stop' ? C.dim : C.motion);
    const HAS_ACTUAL = () => !!(est.totals && est.totals.has_actual);

    /* ===================== TACHOMETER GAUGE ===================== */
    function gaugeSVG(rpm, rate) {
        const max = gaugeMax(), cx = 116, cy = 116, R = 92;
        const ang = (f) => ((135 + 270 * f) * Math.PI) / 180;
        const pt = (a, r) => [cx + r * Math.cos(a), cy + r * Math.sin(a)];
        const arc = (f0, f1, r) => { const [x0, y0] = pt(ang(f0), r), [x1, y1] = pt(ang(f1), r); return `M ${x0} ${y0} A ${r} ${r} 0 ${f1 - f0 > 0.5 ? 1 : 0} 1 ${x1} ${y1}`; };
        const vf = Math.min(Math.max(rpm / max, 0), 1), redF = Math.min(ratedRpm() / max, 1);
        let ticks = '';
        for (let v = 0; v <= max; v += 500) { const f = v / max; const [a0x, a0y] = pt(ang(f), R - 13), [a1x, a1y] = pt(ang(f), R - 4); ticks += `<line x1="${a0x}" y1="${a0y}" x2="${a1x}" y2="${a1y}" stroke="${f >= redF ? '#E5654B' : '#3a5a6f'}" stroke-width="2"/>`; }
        const [nx, ny] = pt(ang(vf), R - 20);
        return `<svg viewBox="0 0 232 220" width="100%" style="max-width:232px">
            <path d="${arc(0, 1, R)}" fill="none" stroke="#16304a" stroke-width="9" stroke-linecap="round"/>
            <path d="${arc(redF, 1, R)}" fill="none" stroke="#5a2622" stroke-width="9" stroke-linecap="round"/>
            <path d="${arc(0, vf, R)}" fill="none" stroke="#F2A43A" stroke-width="9" stroke-linecap="round" style="filter:drop-shadow(0 0 6px rgba(242,164,58,.55))"/>
            ${ticks}
            <line x1="${cx}" y1="${cy}" x2="${nx}" y2="${ny}" stroke="#F2A43A" stroke-width="3" stroke-linecap="round" style="filter:drop-shadow(0 0 4px rgba(242,164,58,.8))"/>
            <circle cx="${cx}" cy="${cy}" r="6" fill="#0A1622" stroke="#F2A43A" stroke-width="2"/>
            <text x="${cx}" y="${cy + 44}" text-anchor="middle" class="g-num">${idn(rate, 1)}</text>
            <text x="${cx}" y="${cy + 62}" text-anchor="middle" class="g-unit">LITER / JAM</text>
            <text x="${cx}" y="${cy + 84}" text-anchor="middle" class="g-rpm">${idn(rpm)} RPM</text>
        </svg>`;
    }
    function setGauge(rpm, rate, label) { $('gauge').innerHTML = gaugeSVG(rpm, rate); $('gauge-label').textContent = label; }
    function gaugeDefault() { setGauge(est.totals.avg_rpm, est.totals.avg_rate, 'RATA-RATA SAAT JALAN'); }

    /* ===================== TIMELINE CHART (pure SVG) ===================== */
    const VBW = 1000, VBH = 340, PADL = 52, PADR = 46, PADT = 14, PADB = 30;
    const PW = VBW - PADL - PADR, PH = VBH - PADT - PADB;
    let geo = null; // {n, fuelMax, secMax, xs:[], yf:[], ys:[]}

    const xAt = (i, n) => PADL + (n <= 1 ? PW / 2 : (i / (n - 1)) * PW);

    function drawChart() {
        const s = est.series, n = s.length;
        const secKey = mode === 'rpm' ? 'r' : 's';
        const secLabel = mode === 'rpm' ? 'RPM' : 'Speed';
        const secCol = mode === 'rpm' ? C.motion : C.speed;
        const ha = HAS_ACTUAL();
        const fuelPeak = Math.max(0.0001, ...s.map((p) => Math.max(p.rate, ha && p.arate != null ? p.arate : 0)));
        const fuelMax = niceMax(fuelPeak);
        const secMax = niceMax(Math.max(0.0001, ...s.map((p) => p[secKey])));

        const yf = (v) => PADT + PH - (v / fuelMax) * PH;
        const ys = (v) => PADT + PH - (v / secMax) * PH;
        const xs = s.map((_, i) => xAt(i, n));

        // horizontal grid + dual y labels
        const STEPS = 4;
        let grid = '', leftLab = '', rightLab = '';
        for (let g = 0; g <= STEPS; g++) {
            const y = PADT + (PH * g) / STEPS;
            grid += `<line class="grid-l" x1="${PADL}" y1="${y.toFixed(1)}" x2="${PADL + PW}" y2="${y.toFixed(1)}"/>`;
            const fv = fuelMax * (1 - g / STEPS), sv = secMax * (1 - g / STEPS);
            leftLab += `<text class="ax-txt" x="${PADL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end">${idn(fv, fv < 10 ? 1 : 0)}</text>`;
            rightLab += `<text class="ax-txt r" x="${PADL + PW + 8}" y="${(y + 4).toFixed(1)}" text-anchor="start">${idn(sv)}</text>`;
        }

        // area (fuel) + line strokes
        let area = `M ${xs[0].toFixed(1)} ${yf(s[0].rate).toFixed(1)}`;
        let fLine = area, sLine = `M ${xs[0].toFixed(1)} ${ys(s[0][secKey]).toFixed(1)}`;
        let aLine = ha ? `M ${xs[0].toFixed(1)} ${yf(s[0].arate ?? 0).toFixed(1)}` : '';
        for (let i = 1; i < n; i++) {
            area += ` L ${xs[i].toFixed(1)} ${yf(s[i].rate).toFixed(1)}`;
            fLine += ` L ${xs[i].toFixed(1)} ${yf(s[i].rate).toFixed(1)}`;
            sLine += ` L ${xs[i].toFixed(1)} ${ys(s[i][secKey]).toFixed(1)}`;
            if (ha) aLine += ` L ${xs[i].toFixed(1)} ${yf(s[i].arate ?? 0).toFixed(1)}`;
        }
        const areaFill = area + ` L ${xs[n - 1].toFixed(1)} ${(PADT + PH).toFixed(1)} L ${xs[0].toFixed(1)} ${(PADT + PH).toFixed(1)} Z`;

        // x time labels (~7)
        const want = Math.min(7, n), xLab = [];
        for (let k = 0; k < want; k++) {
            const i = Math.round((k / (want - 1)) * (n - 1));
            xLab.push(`<text class="ax-txt" x="${xs[i].toFixed(1)}" y="${VBH - 8}" text-anchor="middle">${s[i].hm}</text>`);
        }

        $('chart').innerHTML = `
            <defs>
                <linearGradient id="fuelGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#F2A43A" stop-opacity="0.42"/>
                    <stop offset="1" stop-color="#F2A43A" stop-opacity="0.02"/>
                </linearGradient>
            </defs>
            ${grid}
            <line class="grid-l" x1="${PADL}" y1="${PADT}" x2="${PADL}" y2="${PADT + PH}"/>
            <path d="${areaFill}" fill="url(#fuelGrad)" stroke="none"/>
            <path d="${sLine}" fill="none" stroke="${secCol}" stroke-width="1.7" stroke-linejoin="round" data-sec/>
            <path d="${fLine}" fill="none" stroke="#F2A43A" stroke-width="1.7" stroke-linejoin="round" style="filter:drop-shadow(0 0 3px rgba(242,164,58,.4))"/>
            ${ha ? `<path d="${aLine}" fill="none" stroke="#5FBF8F" stroke-width="2" stroke-linejoin="round" style="filter:drop-shadow(0 0 3px rgba(95,191,143,.45))"/>` : ''}
            ${leftLab}${rightLab}${xLab.join('')}
            <g id="cross" style="display:none">
                <line class="cross-l" id="cross-l" x1="0" y1="${PADT}" x2="0" y2="${PADT + PH}"/>
                <circle id="cross-f" r="4" fill="#F2A43A" stroke="#0A1622" stroke-width="1.5"/>
                ${ha ? `<circle id="cross-a" r="4" fill="#5FBF8F" stroke="#0A1622" stroke-width="1.5"/>` : ''}
                <circle id="cross-s" r="4" fill="${secCol}" stroke="#0A1622" stroke-width="1.5"/>
            </g>
            <rect id="hit" x="${PADL}" y="${PADT}" width="${PW}" height="${PH}" fill="transparent"/>`;

        geo = { n, fuelMax, secMax, secKey, secLabel, secCol, xs, yf, ys, ha };
        attachHover();
    }

    let hoverBound = false;
    function attachHover() {
        const svg = $('chart');
        const move = (clientX) => {
            if (!geo) return;
            const rect = svg.getBoundingClientRect();
            const vbX = ((clientX - rect.left) / rect.width) * VBW;
            let i = Math.round(((vbX - PADL) / PW) * (geo.n - 1));
            i = Math.max(0, Math.min(geo.n - 1, i));
            showPoint(i, rect);
        };
        if (hoverBound) return;
        svg.addEventListener('pointermove', (e) => move(e.clientX));
        svg.addEventListener('pointerdown', (e) => move(e.clientX));
        svg.addEventListener('pointerleave', hidePoint);
        hoverBound = true;
    }

    function showPoint(i, rect) {
        const p = est.series[i];
        const x = geo.xs[i], yfv = geo.yf(p.rate), ysv = geo.ys(p[geo.secKey]);
        $('cross').style.display = '';
        $('cross-l').setAttribute('x1', x); $('cross-l').setAttribute('x2', x);
        $('cross-f').setAttribute('cx', x); $('cross-f').setAttribute('cy', yfv);
        $('cross-s').setAttribute('cx', x); $('cross-s').setAttribute('cy', ysv);
        const crossA = $('cross-a');
        if (crossA && p.arate != null) { crossA.setAttribute('cx', x); crossA.setAttribute('cy', geo.yf(p.arate)); crossA.style.display = ''; }
        else if (crossA) { crossA.style.display = 'none'; }
        setGauge(p.r, p.rate, 'TITIK: ' + p.hm);

        const tip = $('tip');
        const secTxt = mode === 'rpm' ? `${idn(p.r)} rpm` : `${idn(p.s, 1)} kt`;
        const actualRow = (geo.ha && p.arate != null)
            ? `<div class="tr"><span><i style="background:${C.eco}"></i>Nyata</span><b>${idn(p.arate, 1)} L/j</b></div>` : '';
        tip.innerHTML = `<div class="tt">${p.t}</div>
            <div class="tr"><span><i style="background:${C.fuel}"></i>Model</span><b>${idn(p.rate, 1)} L/j</b></div>
            ${actualRow}
            <div class="tr"><span><i style="background:${geo.secCol}"></i>${geo.secLabel}</span><b>${secTxt}</b></div>
            <div class="tr"><span><i style="background:${C.dim}"></i>Kumulatif</span><b>${idn(p.cum, 1)} L</b></div>`;
        const px = (x / VBW) * rect.width;
        tip.style.left = Math.max(70, Math.min(rect.width - 70, px)) + 'px';
        tip.style.top = '6px';
        tip.style.opacity = 1;
    }
    function hidePoint() { const c = $('cross'); if (c) c.style.display = 'none'; $('tip').style.opacity = 0; gaugeDefault(); }

    window.setMode = function (m) {
        mode = m;
        $('m-rpm').classList.toggle('on', m === 'rpm');
        $('m-speed').classList.toggle('on', m === 'speed');
        const col = m === 'rpm' ? C.motion : C.speed;
        $('leg-line').style.background = col;
        $('leg-txt').textContent = m === 'rpm' ? 'RPM' : 'Speed (kt)';
        drawChart();
    };

    /* ===================== DONUT (condition breakdown) ===================== */
    function drawDonut() {
        const cx = 90, cy = 90, R = 66, W = 18;
        const total = est.states.reduce((a, s) => a + s.hours, 0) || 1;
        const arc = (f0, f1) => {
            const a0 = (-90 + 360 * f0) * Math.PI / 180, a1 = (-90 + 360 * f1) * Math.PI / 180;
            const x0 = cx + R * Math.cos(a0), y0 = cy + R * Math.sin(a0);
            const x1 = cx + R * Math.cos(a1), y1 = cy + R * Math.sin(a1);
            return `M ${x0.toFixed(2)} ${y0.toFixed(2)} A ${R} ${R} 0 ${f1 - f0 > 0.5 ? 1 : 0} 1 ${x1.toFixed(2)} ${y1.toFixed(2)}`;
        };
        let acc = 0, segs = `<circle cx="${cx}" cy="${cy}" r="${R}" fill="none" stroke="#0c1c2c" stroke-width="${W}"/>`;
        est.states.forEach((s) => {
            const f = s.hours / total;
            if (f <= 0.0005) return;
            const f0 = acc, f1 = acc + f; acc = f1;
            const gap = f < 0.02 ? 0 : 0.006;
            segs += `<path class="donut-seg" d="${arc(f0 + gap, f1 - gap)}" fill="none" stroke="${stateColor(s.key)}" stroke-width="${W}" stroke-linecap="round"/>`;
        });
        $('donut').innerHTML = segs;
        $('donut-hours').textContent = idn(est.totals.hours, 1);
    }

    /* ===================== STATE BARS ===================== */
    function renderStates() {
        $('states').innerHTML = est.states.map((s) => `
            <div class="srow">
              <div class="srow-top">
                <span class="sname"><i style="background:${stateColor(s.key)}"></i>${s.key}</span>
                <span class="sval">${idn(s.fuel, 1)} L &nbsp;·&nbsp; ${idn(s.hours, 2)} jam</span>
              </div>
              <div class="track"><div class="fill" style="width:${s.pct}%;background:${stateColor(s.key)}"></div></div>
              <div class="spct">${idn(s.pct)}% waktu · ${idn(s.dist, 1)} nm</div>
            </div>`).join('');
    }

    /* ===================== DETAIL TABLE ===================== */
    function renderTable() {
        const s = est.series, ha = HAS_ACTUAL();
        $('tbl-count').textContent = s.length + ' titik';
        const rows = new Array(s.length);
        for (let i = 0; i < s.length; i++) {
            const p = s[i];
            rows[i] = `<tr><td>${p.t}</td>`
                + `<td><span class="rpmc">${idn(p.r)}</span></td>`
                + `<td><span class="spdc">${idn(p.s, 1)}</span></td>`
                + `<td><span class="burn">${idn(p.rate, 1)}</span></td>`
                + (ha ? `<td><span style="color:${C.eco}">${p.arate == null ? '—' : idn(p.arate, 1)}</span></td>` : '')
                + `<td>${idn(p.cum, 1)}</td></tr>`;
        }
        $('tbl-body').innerHTML = rows.join('');
    }

    /* ===================== KPIs / HERO ===================== */
    function renderTotals() {
        const T = est.totals;
        const ha = !!T.has_actual;
        const primFuel = ha ? T.actual_fuel_l : T.fuel_l;
        const primEff  = ha ? T.actual_eff_lnm : T.eff_lnm;
        const primCost = ha ? T.actual_cost : T.cost;
        $('hero-label').textContent = ha ? 'TOTAL BBM — DATA NYATA' : 'TOTAL ESTIMASI BBM';
        $('t-fuel').textContent = idn(primFuel, 1);
        $('t-eff').textContent = (primEff == null) ? '—' : idn(primEff, 1) + ' L/nm';
        $('t-dist').textContent = idn(T.dist_nm, 1) + ' nm';
        $('t-cost').textContent = 'Rp ' + idn(primCost);
        $('hero-model').style.display = ha ? '' : 'none';
        $('t-model').textContent = idn(T.fuel_l, 1) + ' L';
        $('t-avg').textContent = idn(T.avg_rate, 1);
        $('t-peak').textContent = idn(T.peak_rate, 1);
        $('t-rpm').textContent = idn(T.avg_rpm);
        $('t-spd').textContent = idn(T.max_speed, 1);
        $('t-hrs').textContent = idn(T.hours, 2);
    }

    /* ===================== COMPARE (model vs actual) ===================== */
    function renderCompare() {
        const T = est.totals, card = $('compare-card'), ha = !!T.has_actual;
        $('leg-actual').style.display = ha ? '' : 'none';
        $('th-actual').style.display = ha ? '' : 'none';
        if (!ha) { card.style.display = 'none'; card.classList.remove('is-on'); return; }
        card.style.display = ''; card.classList.add('is-on');
        $('c-actual').textContent = idn(T.actual_fuel_l, 1);
        $('c-actual-sub').textContent = '≈ ' + idn(T.actual_avg_rate, 1) + ' L/jam rata-rata';
        $('c-model').textContent = idn(T.fuel_l, 1);
        $('c-model-sub').textContent = '≈ ' + idn(T.avg_rate, 1) + ' L/jam rata-rata';
        const dp = T.delta_pct ?? 0, dl = T.delta_l, sign = dp > 0 ? '+' : '';
        const cd = $('c-delta');
        cd.textContent = (dl == null) ? '—' : `${sign}${idn(dl, 1)} L · ${sign}${idn(dp, 1)}%`;
        cd.style.color = Math.abs(dp) <= 5 ? C.eco : (Math.abs(dp) <= 15 ? C.fuel : C.alert);
        const acc = T.accuracy_pct ?? 0, badge = $('acc-badge');
        badge.textContent = 'Akurasi model ' + idn(acc, 1) + '%';
        const col = acc >= 90 ? C.eco : (acc >= 75 ? C.fuel : C.alert);
        badge.style.color = col; badge.style.borderColor = col + '66';
    }

    function renderAll() { renderTotals(); renderCompare(); drawChart(); drawDonut(); renderStates(); renderTable(); gaugeDefault(); }

    /* ===================== LIVE RECOMPUTE (server) ===================== */
    let timer = null;
    function recompute() {
        const body = {
            engine_count: +$('f_engine_count').value, engine_hp: +$('f_engine_hp').value,
            rated_rpm: +$('f_rated_rpm').value, idle_rpm: +$('f_idle_rpm').value,
            bsfc_k: +$('f_bsfc_k').value, fuel_price: +$('f_fuel_price').value,
        };
        $('save-state').style.color = ''; $('save-state').textContent = 'menghitung…';
        fetch(ESTIMATE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(body),
        })
            .then((r) => { if (!r.ok) throw new Error('Nilai asumsi tidak valid.'); return r.json(); })
            .then((data) => { est = data; renderAll(); $('save-state').textContent = ''; })
            .catch((e) => { $('save-state').textContent = e.message; $('save-state').style.color = '#E5654B'; });
    }
    document.querySelectorAll('#assume input').forEach((el) => {
        el.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(recompute, 280); });
    });
    window.addEventListener('resize', () => { /* SVG scales via viewBox; tooltip recalculates on next hover */ });

    /* init */
    renderAll();
})();
</script>
@endif
</body>
</html>
