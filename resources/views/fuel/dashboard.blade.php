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
        .voyage-select{font-family:'IBM Plex Mono';font-size:11px;color:var(--motion);background:#0a1826;
            border:1px solid var(--bd2);border-radius:7px;padding:4px 26px 4px 9px;cursor:pointer;outline:none;
            max-width:300px;appearance:none;-webkit-appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%233FC8CC' stroke-width='1.6' fill='none'/%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:right 9px center}
        .voyage-select:focus{border-color:var(--motion);box-shadow:0 0 0 3px rgba(63,200,204,.12)}
        .voyage-select option{background:#0c1a29;color:var(--hi)}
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

        /* ---- calc: rincian perhitungan ---- */
        .calc-card{padding:16px 18px;margin-top:14px}
        .calc-card summary{display:flex;justify-content:space-between;align-items:center;gap:12px;cursor:pointer;list-style:none;flex-wrap:wrap}
        .calc-card summary::-webkit-details-marker{display:none}
        .calc-card summary .chev{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--dim)}
        .calc-card details[open] summary .chev-closed{display:none}
        .calc-card details:not([open]) summary .chev-open{display:none}
        .calc-steps{display:flex;flex-direction:column;gap:10px;margin-top:14px}
        .calc-step{display:grid;grid-template-columns:28px 1fr;gap:12px;padding:13px 15px;background:#0b1a2b;border:1px solid #143150;border-radius:11px}
        .calc-no{width:28px;height:28px;border-radius:50%;background:#13314a;color:var(--motion);font-family:'IBM Plex Mono';font-size:12px;font-weight:600;display:flex;align-items:center;justify-content:center;border:1px solid #2a577a}
        .calc-t{font-family:Archivo;font-weight:700;font-size:12.5px;letter-spacing:.4px;margin:5px 0 7px}
        .calc-f{font-family:'IBM Plex Mono';font-size:12px;color:var(--mid);line-height:2;overflow-x:auto}
        .calc-f b{color:var(--fuel);font-weight:600}
        .calc-f b.res{color:var(--hi)}
        .calc-f em{color:var(--motion);font-style:normal}
        .calc-note{font-size:11px;color:var(--dim);margin-top:10px;line-height:1.5}
        @keyframes calcGlow{0%{box-shadow:0 0 0 2px rgba(63,200,204,.55)}100%{box-shadow:0 0 0 2px rgba(63,200,204,0)}}
        .calc-fresh{animation:calcGlow 2.2s ease-out 2}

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

        /* ---- anomaly panel (PRD Modul 1) ---- */
        .anomaly-card{padding:16px 18px;margin-top:14px}
        .anom-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:14px}
        .anom-tile{padding:14px 15px;background:#0b1a2b;border:1px solid #143150;border-radius:11px}
        .anom-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:9px}
        .anom-name{font-family:'IBM Plex Mono';font-size:12px;letter-spacing:2px;color:var(--hi)}
        .anom-pill{font-family:'IBM Plex Mono';font-size:9.5px;letter-spacing:1px;border:1px solid;border-radius:999px;padding:3px 9px;white-space:nowrap}
        .anom-desc{font-size:11.5px;color:var(--mid);line-height:1.5}
        .anom-stat{font-family:'IBM Plex Mono';font-size:11px;color:var(--dim);margin-top:10px;line-height:1.5}
        .anom-flag{font-family:'IBM Plex Mono';font-size:11.5px;color:var(--hi);margin-top:8px;line-height:1.5}
        .anom-caveat{font-size:10.5px;color:var(--fuel);margin-top:8px;line-height:1.45}
        @media(max-width:760px){.anom-grid{grid-template-columns:1fr}}

        /* ---- health ribbon ---- */
        .ribbon{display:flex;align-items:center;gap:14px;margin-top:16px;padding:13px 18px;border-radius:13px;border:1px solid}
        .ribbon .rb-dot{width:11px;height:11px;border-radius:50%;flex:none;background:currentColor;box-shadow:0 0 10px currentColor;animation:pulse 2.4s ease-in-out infinite}
        .ribbon .rb-main{font-family:Archivo;font-weight:700;font-size:15px;letter-spacing:.3px}
        .ribbon .rb-sub{font-family:'IBM Plex Mono';font-size:11px;color:var(--mid);margin-top:3px;line-height:1.5}
        .ribbon-sehat{background:#0e2419;border-color:#1e4a36;color:var(--eco)}
        .ribbon-perhatian{background:#1a1408;border-color:#3a2c14;color:var(--fuel)}
        .ribbon-anomali{background:#241010;border-color:#4a1f1a;color:var(--alert)}

        /* ---- viz: residual + scatter (pure SVG) ---- */
        .viz-box{position:relative;width:100%;margin-top:8px}
        .viz svg{display:block;width:100%;height:auto}
        .scatter-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-top:14px}
        .scatter-cell{background:#0b1a2b;border:1px solid #143150;border-radius:11px;padding:12px 12px 8px}
        .scatter-cap{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--dim);margin:2px 2px 4px;display:flex;justify-content:space-between}
        @media(max-width:680px){.scatter-grid{grid-template-columns:1fr}}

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
            @if ($voyage)
                <div style="display:flex;gap:8px">
                    <a href="{{ route('fuel.report', $voyage) }}" class="reset" style="text-decoration:none">Laporan</a>
                    <a href="{{ route('fuel.export', $voyage) }}" class="reset" style="text-decoration:none">&#8681; Excel</a>
                </div>
            @endif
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
            @if (($voyages ?? collect())->count() > 1)
                <span class="sep">·</span>
                <select class="voyage-select" onchange="if(this.value)location.href=this.value" aria-label="Pilih voyage">
                    @foreach ($voyages as $v)
                        <option value="{{ route('fuel.show', $v) }}" @selected($v->id === $voyage->id)>
                            #{{ $v->id }} — {{ $v->label ?? $v->source_filename }}
                        </option>
                    @endforeach
                </select>
            @endif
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
        {{-- ===================== HEALTH RIBBON ===================== --}}
        @php
            $rbAn   = $anomaly ?? ['available' => false];
            $rbRes  = $rbAn['result'] ?? null;
            $rbSig  = $signals ?? ['available' => false];
            $rbSpike = (bool) ($rbRes['spike']['detected'] ?? false);
            $rbDrift = (bool) ($rbRes['drift']['detected'] ?? false);
            $rbFaults = (int) ($rbRes['sensor_faults'] ?? 0);

            $rbAlerts = [];
            if ($rbSpike) {
                $rbAlerts[] = 'Spike: '.str_replace('_', ' ', $rbRes['spike']['likely']).' ('.$rbRes['spike']['regime'].')';
            }
            if ($rbDrift) {
                $rbAlerts[] = 'Drift: fouling';
            }
            foreach (($rbSig['signals'] ?? []) as $rbKey => $rbR) {
                if (! empty($rbR['alert'])) {
                    $rbAlerts[] = ($rbKey === 'voltage' ? 'AVR/voltage' : 'Frekuensi').' menyimpang';
                }
            }
            // Rekonsiliasi bunker: BBM hilang dari tangki tanpa lewat mesin.
            $rbBk = ($bunker ?? null)['result'] ?? null;
            if (($rbBk['status'] ?? null) === 'hilang') {
                $rbAlerts[] = 'Bunker: '.number_format(abs($rbBk['deviation_l']), 1, ',', '.').' L hilang dari tangki';
            }

            $rbLevel = count($rbAlerts) > 0 ? 'anomali' : ($rbFaults > 0 ? 'perhatian' : 'sehat');
            $rbTitle = ['anomali' => 'ANOMALI TERDETEKSI', 'perhatian' => 'PERLU PERHATIAN', 'sehat' => 'KAPAL SEHAT'][$rbLevel];
            if ($rbFaults > 0) {
                $rbAlerts[] = 'Sensor: '.$rbFaults.' pembacaan rusak';
            }
            $rbSub = $rbLevel === 'sehat'
                ? 'Semua indikator BBM & sinyal dalam batas normal.'
                : implode('  ·  ', $rbAlerts);
        @endphp
        @if ($rbAn['available'] || $rbSig['available'] || ($bunker ?? null))
            <div class="ribbon ribbon-{{ $rbLevel }}">
                <span class="rb-dot"></span>
                <div style="flex:1;min-width:0">
                    <div class="rb-main">{{ $rbTitle }}</div>
                    <div class="rb-sub">{{ $rbSub }}</div>
                </div>
            </div>
        @endif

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

        {{-- ===================== RINCIAN PERHITUNGAN ===================== --}}
        <section class="card calc-card {{ session('status') ? 'calc-fresh' : '' }}" id="calc-card">
            <details {{ session('status') ? 'open' : '' }}>
                <summary>
                    <h2>Rincian Perhitungan — dari File ke Angka</h2>
                    <span class="chev"><span class="chev-closed">&#9656; klik untuk membuka</span><span class="chev-open">&#9662; klik untuk menutup</span></span>
                </summary>
                <div class="calc-steps" id="calc-body"></div>
                <p class="calc-note">&Delta;t = jeda waktu antar dua titik telemetri; jeda &gt; {{ (int) config('fuel.max_gap_seconds', 300) }} detik dipotong
                   agar bolong data tidak menggelembungkan total. Semua angka di panel ini dihitung ulang otomatis saat <b>Asumsi Model</b> di bawah diubah.</p>
            </details>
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

        {{-- ===================== ANOMALI BBM (PRD Modul 1) ===================== --}}
        @php
            $an = $anomaly ?? ['available' => false];
            $R  = $an['result'] ?? null;
            $spike = $R['spike'] ?? null;
            $drift = $R['drift'] ?? null;
            $faults = $R['sensor_faults'] ?? 0;
            $spikeOn = (bool) ($spike['detected'] ?? false);
            $driftOn = (bool) ($drift['detected'] ?? false);
            $statusCol = fn ($on) => $on ? 'var(--alert)' : 'var(--eco)';
        @endphp
        <section class="card anomaly-card">
            <div class="chart-head">
                <h2>Analisis Anomali BBM — Residual vs Ekspektasi</h2>
                @if ($an['available'])
                    <span class="tbl-meta">R² {{ $idn($an['r_squared'] ?? 0, 3) }} · n={{ $idn($an['sample_count'] ?? 0) }} · {{ $idn($an['reading_count'] ?? 0) }} pembacaan</span>
                @endif
            </div>

            @if (! $an['available'])
                <p class="model-note" style="margin-top:10px">{{ $an['reason'] ?? 'Analisis tidak tersedia.' }}</p>
            @else
                <p class="model-note" style="margin-top:8px">
                    Ekspektasi (propeller law): <b>fuel = {{ $idn($an['baseline']['coef_a'], 2) }} + {{ $idn($an['baseline']['coef_b'], 2) }} · (rpm/{{ $an['baseline']['rpm_scale'] }})³</b>
                    · sumber baseline: <b>{{ $an['source'] }}</b>.
                    Yang dipantau adalah selisih terhadap ekspektasi (residual), bukan nilai BBM mentah.
                </p>

                <div class="anom-grid">
                    {{-- SPIKE --}}
                    <div class="anom-tile" style="border-color:{{ $spikeOn ? '#4a1f1a' : '#1e4a36' }}">
                        <div class="anom-h">
                            <span class="anom-name">SPIKE</span>
                            <span class="anom-pill" style="color:{{ $statusCol($spikeOn) }};border-color:{{ $statusCol($spikeOn) }}55">
                                {{ $spikeOn ? 'TERDETEKSI' : 'AMAN' }}
                            </span>
                        </div>
                        <div class="anom-desc">Lonjakan mendadak (k-of-n) — potensi pencurian/kebocoran.</div>
                        <div class="anom-stat">
                            {{ $spike['flagged_count'] ?? 0 }}/{{ $spike['window_size'] ?? 0 }} pembacaan terakhir melewati ambang
                        </div>
                        @if ($spikeOn)
                            <div class="anom-flag">
                                Regime: <b>{{ $spike['regime'] }}</b> · dugaan: <b>{{ str_replace('_', ' ', $spike['likely']) }}</b>
                                @if ($spike['peak_z'] !== null) · z puncak {{ $idn($spike['peak_z'], 1) }} @endif
                            </div>
                            @if ($spike['regime'] === 'cruise')
                                <div class="anom-caveat">⚠ Caveat: tanpa GPS speed, lonjakan saat cruise bisa rancu dengan lawan arus (delta Mahakam).</div>
                            @endif
                        @endif
                    </div>

                    {{-- DRIFT --}}
                    <div class="anom-tile" style="border-color:{{ $driftOn ? '#4a1f1a' : '#1e4a36' }}">
                        <div class="anom-h">
                            <span class="anom-name">DRIFT</span>
                            <span class="anom-pill" style="color:{{ $statusCol($driftOn) }};border-color:{{ $statusCol($driftOn) }}55">
                                {{ $driftOn ? 'TERDETEKSI' : 'AMAN' }}
                            </span>
                        </div>
                        <div class="anom-desc">Kenaikan pelan & bertahan (EWMA) — potensi fouling lambung/propeler.</div>
                        <div class="anom-stat">
                            EWMA residual {{ $idn($drift['ewma'] ?? 0, 1) }} L/jam · ambang {{ $idn($drift['threshold'] ?? 0, 1) }}
                        </div>
                        @if ($driftOn && ($drift['ewma_excess_pct'] ?? null) !== null)
                            <div class="anom-flag">≈ {{ $idn($drift['ewma_excess_pct'], 1) }}% di atas ekspektasi rata-rata</div>
                        @endif
                    </div>

                    {{-- SENSOR FAULTS --}}
                    <div class="anom-tile" style="border-color:{{ $faults > 0 ? '#3a2c14' : '#1e4a36' }}">
                        <div class="anom-h">
                            <span class="anom-name">SENSOR</span>
                            <span class="anom-pill" style="color:{{ $faults > 0 ? 'var(--fuel)' : 'var(--eco)' }};border-color:{{ $faults > 0 ? 'var(--fuel)' : 'var(--eco)' }}55">
                                {{ $faults > 0 ? $idn($faults).' RUSAK' : 'BERSIH' }}
                            </span>
                        </div>
                        <div class="anom-desc">Pembacaan mustahil dikeluarkan dari analisis — bukan dialarmkan.</div>
                        <div class="anom-stat">
                            {{ $an['total_flagged'] }} pembacaan menyimpang sepanjang voyage
                            @if (($R['mean_excess_pct'] ?? null) !== null)
                                · rata-rata {{ $idn($R['mean_excess_pct'], 1) }}% vs ekspektasi
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </section>

        {{-- ===================== CHART RESIDUAL (FW-4) ===================== --}}
        @if ($an['available'])
            <section class="card chart-card viz">
                <div class="chart-head">
                    <h2>Aktual vs Ekspektasi — Kurva Propeller-law</h2>
                    <span class="tbl-meta">pita normal ±3.5σ</span>
                </div>
                <div class="legend">
                    <span><i style="background:var(--motion);height:3px"></i>Kurva ekspektasi</span>
                    <span><i class="area" style="background:rgba(63,200,204,.22)"></i>Pita normal ±3.5σ</span>
                    <span><i style="width:9px;height:9px;border-radius:50%;background:var(--mid)"></i>Aktual</span>
                    <span><i style="width:9px;height:9px;border-radius:50%;background:var(--alert)"></i>Anomali (flagged)</span>
                    <span><i style="width:8px;height:8px;background:var(--dim)"></i>Sensor rusak</span>
                </div>
                <div class="viz-box">
                    <svg id="resid-chart" viewBox="0 0 1000 360" preserveAspectRatio="none"></svg>
                </div>
            </section>
        @endif

        {{-- ===================== REKONSILIASI BUNKER (anti-pencurian) ===================== --}}
        @php
            $bk = $bunker ?? null;
            $bkIn = $bk['input'] ?? null;
            $bkRes = $bk['result'] ?? null;
            $bkCol = ['seimbang' => 'var(--eco)', 'hilang' => 'var(--alert)', 'surplus' => 'var(--fuel)'][$bkRes['status'] ?? ''] ?? 'var(--mid)';
            $bkBorder = ['seimbang' => '#1e4a36', 'hilang' => '#4a1f1a', 'surplus' => '#3a2c14'][$bkRes['status'] ?? ''] ?? '#143150';
        @endphp
        <section class="card anomaly-card" id="bunker-card">
            <div class="chart-head">
                <h2>Rekonsiliasi Bunker — Tangki vs Konsumsi</h2>
                @if ($bkRes)
                    <span class="anom-pill" style="color:{{ $bkCol }};border-color:{{ $bkCol }}55;font-size:11px">{{ strtoupper($bkRes['status']) }}</span>
                @endif
            </div>
            <p class="model-note" style="margin-top:8px">
                Menutup celah pencurian yang tidak lewat flow-meter:
                <b>ekspektasi sisa tangki = sounding awal + bunker masuk &minus; konsumsi voyage</b>, dibandingkan
                dengan sounding akhir yang dibaca kru. Konsumsi memakai
                <b>{{ ($T['has_actual'] ?? false) ? 'data nyata flow-meter' : 'estimasi model RPM' }}</b>.
            </p>

            @if (session('bunker_status'))
                <div class="flash ok" style="margin-top:2px">{{ session('bunker_status') }}</div>
            @endif
            @if ($errors->hasAny(['tank_start_l', 'bunker_added_l', 'tank_end_l', 'note']))
                <div class="err">&#9888; {{ $errors->first('tank_start_l') ?: ($errors->first('tank_end_l') ?: $errors->first()) }}</div>
            @endif

            <form method="POST" action="{{ route('fuel.bunker', $voyage) }}" style="margin-top:12px">
                @csrf
                <div class="fields" style="grid-template-columns:repeat(4,1fr)">
                    <div class="field"><label>Sounding tangki awal (L)</label>
                        <input type="number" name="tank_start_l" step="0.1" min="0" required
                               value="{{ old('tank_start_l', $bkIn->tank_start_l ?? '') }}" placeholder="mis. 4200"></div>
                    <div class="field"><label>Bunker masuk / dibeli (L)</label>
                        <input type="number" name="bunker_added_l" step="0.1" min="0"
                               value="{{ old('bunker_added_l', $bkIn->bunker_added_l ?? 0) }}"></div>
                    <div class="field"><label>Sounding tangki akhir (L)</label>
                        <input type="number" name="tank_end_l" step="0.1" min="0" required
                               value="{{ old('tank_end_l', $bkIn->tank_end_l ?? '') }}" placeholder="mis. 3970"></div>
                    <div class="field"><label>Catatan (opsional)</label>
                        <input type="text" name="note" maxlength="191" value="{{ old('note', $bkIn->note ?? '') }}" placeholder="no. nota bunker, petugas sounding…"></div>
                </div>
                <div class="row-actions">
                    <button class="btn btn-primary" type="submit">{{ $bk ? 'Perbarui & hitung ulang' : 'Simpan & rekonsiliasi' }}</button>
                    <span class="gauge-hint" style="margin:0">angka sounding dari tabel ullage/dipstick tangki</span>
                </div>
            </form>

            @if ($bk)
                <div class="anom-grid" style="margin-top:16px">
                    <div class="anom-tile">
                        <div class="k-label">EKSPEKTASI SISA TANGKI</div>
                        <div class="cmp-num" style="font-size:24px;margin-top:8px">{{ $idn($bkRes['expected_end_l'], 1) }}<small>L</small></div>
                        <div class="anom-stat">{{ $idn($bkIn->tank_start_l, 1) }} + {{ $idn($bkIn->bunker_added_l, 1) }} &minus; {{ $idn($bk['consumed_l'], 1) }}
                            <br>konsumsi: {{ $bk['consumed_source'] }}</div>
                    </div>
                    <div class="anom-tile">
                        <div class="k-label">SOUNDING AKHIR (NYATA)</div>
                        <div class="cmp-num" style="font-size:24px;margin-top:8px">{{ $idn($bkIn->tank_end_l, 1) }}<small>L</small></div>
                        <div class="anom-stat">dibaca kru setelah tiba{{ $bkIn->note ? ' · '.$bkIn->note : '' }}</div>
                    </div>
                    <div class="anom-tile" style="border-color:{{ $bkBorder }}">
                        <div class="k-label">SELISIH</div>
                        <div class="cmp-num" style="font-size:24px;margin-top:8px;color:{{ $bkCol }}">{{ $bkRes['deviation_l'] > 0 ? '+' : '' }}{{ $idn($bkRes['deviation_l'], 1) }}<small>L</small></div>
                        <div class="anom-stat">toleransi &plusmn;{{ $idn($bkRes['tolerance_l'], 1) }} L{{ $bkRes['deviation_pct'] !== null ? ' · '.$idn($bkRes['deviation_pct'], 1).'% dari konsumsi' : '' }}</div>
                    </div>
                </div>
                <div class="anom-flag" style="color:{{ $bkCol }};margin-top:12px">{{ $bkRes['verdict'] }}</div>
            @endif
        </section>

        {{-- ===================== KORELASI SINYAL (PRD Modul 2) ===================== --}}
        @php
            $sig = $signals ?? ['available' => false];
            $sigList = $sig['signals'] ?? [];
            $sigMeta = [
                'frequency' => ['title' => 'FREKUENSI', 'unit' => 'Hz', 'exp' => 'kuat (terkopel ke RPM)'],
                'voltage'   => ['title' => 'VOLTAGE',   'unit' => 'V',  'exp' => 'tak tentu (diregulasi AVR)'],
            ];
            $strLabel = ['kuat' => 'KUAT', 'sedang' => 'SEDANG', 'lemah' => 'LEMAH', 'tidak_ada' => 'TIDAK ADA', 'tak_tentu' => 'TAK TENTU'];
        @endphp
        <section class="card anomaly-card">
            <div class="chart-head">
                <h2>Korelasi Sinyal — RPM &harr; Frekuensi &amp; Voltage</h2>
            </div>

            @if (! $sig['available'])
                <p class="model-note" style="margin-top:10px">{{ $sig['reason'] ?? 'Tidak tersedia.' }}</p>
            @else
                <p class="model-note" style="margin-top:8px">
                    Hubungan diuji linear (R² = r²). Ekspektasi fisik: <b>frekuensi</b> terkopel ke RPM (genset:
                    f = P·N/120) &rarr; korelasi <b>kuat</b>; <b>voltage</b> diregulasi AVR &rarr; <b>tak tentu</b>.
                    Yang dialarmkan adalah perubahan status dari ekspektasi, bukan nilai r mentah.
                </p>

                <div class="anom-grid" style="grid-template-columns:repeat(2,1fr)">
                    @foreach ($sigList as $key => $r)
                        @php
                            $meta = $sigMeta[$key] ?? ['title' => strtoupper($key), 'unit' => '', 'exp' => '—'];
                            $alert = (bool) ($r['alert'] ?? false);
                        @endphp
                        <div class="anom-tile" style="border-color:{{ $alert ? '#4a1f1a' : '#1e4a36' }}">
                            <div class="anom-h">
                                <span class="anom-name">{{ $meta['title'] }}</span>
                                <span class="anom-pill" style="color:{{ $alert ? 'var(--alert)' : 'var(--eco)' }};border-color:{{ $alert ? 'var(--alert)' : 'var(--eco)' }}55">
                                    {{ $alert ? 'ALERT' : 'SEHAT' }}
                                </span>
                            </div>
                            <div class="anom-stat" style="margin-top:2px">
                                Status: <b style="color:var(--hi)">{{ $strLabel[$r['strength']] ?? strtoupper($r['strength']) }}</b>
                                · ekspektasi: {{ $meta['exp'] }}
                            </div>
                            <div class="anom-stat">
                                Pearson r = <b style="color:var(--hi)">{{ $r['pearson_r'] === null ? '—' : $idn($r['pearson_r'], 3) }}</b>
                                @if ($r['pearson_r'] !== null) · R² {{ $idn($r['r_squared'], 3) }} @endif
                                · CV {{ $r['y_cv_pct'] === null ? '—' : $idn($r['y_cv_pct'], 2).'%' }}
                            </div>
                            @if (! empty($r['equation']))
                                <div class="anom-stat">{{ $r['equation'] }}</div>
                            @endif
                            <div class="anom-flag" style="color:{{ $alert ? 'var(--fuel)' : 'var(--mid)' }}">
                                {{ $r['health'] ?? '' }}
                            </div>
                            @if (! empty($r['reason']))
                                <div class="anom-caveat" style="color:var(--dim)">{{ $r['reason'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="scatter-grid viz">
                    @isset($sigList['frequency'])
                        <div class="scatter-cell">
                            <div class="scatter-cap"><span>RPM → FREKUENSI (Hz)</span><span>r = {{ $sigList['frequency']['pearson_r'] === null ? '—' : $idn($sigList['frequency']['pearson_r'], 3) }}</span></div>
                            <svg id="scatter-freq" viewBox="0 0 460 260" preserveAspectRatio="none"></svg>
                        </div>
                    @endisset
                    @isset($sigList['voltage'])
                        <div class="scatter-cell">
                            <div class="scatter-cap"><span>RPM → VOLTAGE (V)</span><span>r = {{ $sigList['voltage']['pearson_r'] === null ? '—' : $idn($sigList['voltage']['pearson_r'], 3) }}</span></div>
                            <svg id="scatter-volt" viewBox="0 0 460 260" preserveAspectRatio="none"></svg>
                        </div>
                    @endisset
                </div>
            @endif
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
                @if (($anomaly['available'] ?? false) && ($anomaly['total_flagged'] ?? 0) + ($anomaly['result']['sensor_faults'] ?? 0) > 0)
                    <span><i style="width:9px;height:9px;border-radius:50%;background:var(--alert)"></i>Anomali / sensor rusak</span>
                @endif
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

        {{-- ===================== BASELINE KAPAL ===================== --}}
        @php $bl = $baseline ?? null; @endphp
        <section class="card model-card" id="baseline-card">
            <div class="chart-head">
                <h2>Baseline Kapal — Pola Normal Konsumsi</h2>
                @if ($bl)
                    <span class="tbl-meta">diperbarui {{ $bl->updated_at?->format('d M Y H:i') }}</span>
                @endif
            </div>
            @error('baseline')
                <div class="err">&#9888; {{ $message }}</div>
            @enderror
            @if ($bl)
                <p class="model-note" style="margin-top:8px">
                    fuel = <b>{{ $idn($bl->coef_a, 2) }} + {{ $idn($bl->coef_b, 2) }} &middot; (rpm/{{ $bl->rpm_scale }})&sup3;</b>
                    &middot; R&sup2; <b>{{ $idn($bl->r_squared, 3) }}</b>
                    &middot; {{ $idn($bl->sample_count) }} sampel
                    @if ($bl->trained_from) &middot; data {{ $bl->trained_from->format('d M Y') }} &ndash; {{ $bl->trained_to?->format('d M Y') }} @endif
                    <br>Baseline ini menjadi acuan "pola normal" deteksi anomali lintas-voyage. Fit ulang setelah
                    menambah voyage baru, atau setelah perawatan besar (ganti propeler / cuci lambung) agar pola normal ikut bergeser.
                    @if ($bl->r_squared < 0.7)
                        <span style="color:var(--fuel)">&#9888; R&sup2; di bawah 0,7 — kualitas baseline rendah, tambah data voyage ber-flow-meter.</span>
                    @endif
                </p>
            @else
                <p class="model-note" style="margin-top:8px">
                    <b>Belum ada baseline aktif</b> — deteksi anomali saat ini memakai fit sementara dari voyage yang
                    sedang dibuka. Fit baseline dari seluruh riwayat voyage agar deteksi lintas-voyage lebih stabil
                    dan drift (fouling) bisa dibandingkan antar pelayaran.
                </p>
            @endif
            <form method="POST" action="{{ route('fuel.baseline.fit', $voyage->vessel) }}" class="row-actions" style="margin-top:6px">
                @csrf
                <button class="btn btn-primary" type="submit">{{ $bl ? 'Fit ulang baseline' : 'Fit baseline sekarang' }}</button>
                <span class="gauge-hint" style="margin:0">memakai seluruh telemetri {{ $voyage->vessel->name }} yang punya data flow-meter (min. 100 titik valid)</span>
            </form>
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
@php
    $viz = ['flags' => [], 'anomaly' => null, 'signals' => null];
    if ($anomaly['available'] ?? false) {
        $rd = $anomaly['result']['readings'];
        $viz['flags'] = array_map(fn ($x) => $x['sensor_fault'] ? 2 : ($x['flagged'] ? 1 : 0), $rd);
        $viz['anomaly'] = [
            'baseline' => $anomaly['baseline'],
            'readings' => array_map(fn ($x) => [
                'rpm' => $x['rpm'], 'fuel' => $x['fuel'], 'expected' => $x['expected'],
                'flagged' => $x['flagged'], 'fault' => $x['sensor_fault'],
            ], $rd),
        ];
    }
    if ($signals['available'] ?? false) {
        $viz['signals'] = [
            'points' => array_map(fn ($p) => ['r' => $p['r'], 'fz' => $p['fz'], 'vt' => $p['vt']], $points),
            'freq' => $signals['signals']['frequency'] ?? null,
            'volt' => $signals['signals']['voltage'] ?? null,
        ];
    }
@endphp
<script>window.VIZ = @json($viz);</script>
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

        // anomaly markers: flagged (red dot on actual/model) + sensor faults (grey tick on top)
        const FLAGS = (window.VIZ && window.VIZ.flags) || [];
        let markers = '';
        if (FLAGS.length === n) {
            for (let i = 0; i < n; i++) {
                if (FLAGS[i] === 1) {
                    const yv = (ha && s[i].arate != null) ? yf(s[i].arate) : yf(s[i].rate);
                    markers += `<circle cx="${xs[i].toFixed(1)}" cy="${yv.toFixed(1)}" r="3.6" fill="#E5654B" stroke="#0A1622" stroke-width="1"/>`;
                } else if (FLAGS[i] === 2) {
                    markers += `<rect x="${(xs[i] - 1.5).toFixed(1)}" y="${PADT}" width="3" height="8" fill="#587089"/>`;
                }
            }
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
            ${markers}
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

    /* ===================== RINCIAN PERHITUNGAN ===================== */
    function renderCalc() {
        const el = $('calc-body');
        if (!el) return;
        const T = est.totals, n = est.series.length;
        const cnt = +$('f_engine_count').value || 1, hp = +$('f_engine_hp').value || 0;
        const rated = ratedRpm(), k = +$('f_bsfc_k').value || 0, price = +$('f_fuel_price').value || 0;
        const cad = n > 1 ? (T.hours * 3600) / (n - 1) : 0;
        const load = Math.min(Math.max(Math.pow((T.avg_rpm || 0) / rated, 3), 0), 1);
        const contoh = cnt * hp * load * k;
        const ha = !!T.has_actual;

        const step = (no, title, body) =>
            `<div class="calc-step"><div class="calc-no">${no}</div><div><div class="calc-t">${title}</div><div class="calc-f">${body}</div></div></div>`;

        let html = step(1, 'BACA DATA TELEMETRI',
            `File terbaca <b class="res">${idn(n)}</b> titik &middot; durasi <b class="res">${idn(T.hours, 2)}</b> jam &middot; interval rata-rata &asymp; <b class="res">${idn(cad)}</b> detik`
            + (ha ? ' &middot; kolom flow-meter <em>ditemukan</em> — BBM nyata ikut dihitung.' : ' &middot; tanpa kolom flow-meter — murni estimasi model.'));

        html += step(2, 'LAJU BBM TIAP TITIK — PROPELLER LAW',
            `BBM (L/jam) = jml mesin &times; HP &times; (RPM &divide; RPM rated)&sup3; &times; BSFC k<br>`
            + `Contoh di RPM rata-rata <em>${idn(T.avg_rpm)}</em>: ${cnt} &times; ${idn(hp)} &times; (${idn(T.avg_rpm)} &divide; ${idn(rated)})&sup3; &times; ${k} `
            + `= ${cnt} &times; ${idn(hp)} &times; ${load.toFixed(3)} &times; ${k} = <b>${idn(contoh, 1)} L/jam</b>`);

        html += step(3, 'INTEGRASI SEPANJANG WAKTU',
            `Total BBM model = &Sigma; (laju &times; &Delta;t &divide; 3600) = <b>${idn(T.fuel_l, 1)} L</b><br>`
            + `Jarak tempuh = &Sigma; (speed &times; &Delta;t &divide; 3600) = <b class="res">${idn(T.dist_nm, 1)} nm</b><br>`
            + `Jam efektif = &Sigma; &Delta;t &divide; 3600 = <b class="res">${idn(T.hours, 2)} jam</b>`);

        html += step(4, 'ANGKA TURUNAN',
            `Laju rata-rata = ${idn(T.fuel_l, 1)} L &divide; ${idn(T.hours, 2)} jam = <b class="res">${idn(T.avg_rate, 1)} L/jam</b><br>`
            + `Efisiensi = ${idn(T.fuel_l, 1)} L &divide; ${idn(T.dist_nm, 1)} nm = <b class="res">${T.eff_lnm == null ? '—' : idn(T.eff_lnm, 1) + ' L/nm'}</b><br>`
            + `Biaya model = ${idn(T.fuel_l, 1)} L &times; Rp ${idn(price)} = <b class="res">Rp ${idn(T.cost)}</b>`);

        if (ha) {
            const dp = T.delta_pct ?? 0, sign = dp > 0 ? '+' : '';
            html += step(5, 'VALIDASI DENGAN FLOW-METER (DATA NYATA)',
                `BBM nyata = &Sigma; (flow &times; &Delta;t &divide; 3600) = <b>${idn(T.actual_fuel_l, 1)} L</b> &rarr; biaya nyata <b class="res">Rp ${idn(T.actual_cost)}</b><br>`
                + `Selisih model = ${idn(T.fuel_l, 1)} &minus; ${idn(T.actual_fuel_l, 1)} = <b class="res">${sign}${idn(T.delta_l, 1)} L (${sign}${idn(dp, 1)}%)</b><br>`
                + `Akurasi model = 100 &minus; |${idn(dp, 1)}| = <b>${idn(T.accuracy_pct, 1)}%</b> — angka utama dashboard memakai data nyata.`);
        }
        el.innerHTML = html;
    }

    function renderAll() { renderTotals(); renderCompare(); renderCalc(); drawChart(); drawDonut(); renderStates(); renderTable(); gaugeDefault(); }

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
    @if (session('status'))
    // Baru selesai upload: bawa pengguna ke rincian perhitungan yang terbuka.
    setTimeout(() => document.getElementById('calc-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 450);
    @endif
})();
</script>

{{-- ===================== VIZ: residual chart + correlation scatter ===================== --}}
<script>
(function () {
    const VIZ = window.VIZ || {};
    const C = { fuel: '#F2A43A', motion: '#3FC8CC', eco: '#5FBF8F', alert: '#E5654B', mid: '#8BA3B8', dim: '#587089' };
    const idn = (n, d = 0) => Number(n ?? 0).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    const niceMax = (v) => { v = Math.max(v, 1); const p = Math.pow(10, Math.floor(Math.log10(v))); const n = v / p; const step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10; return step * p; };

    /* ---------- RESIDUAL CHART: aktual vs ekspektasi (kurva propeller-law) ---------- */
    function drawResidual() {
        const svg = document.getElementById('resid-chart');
        if (!svg || !VIZ.anomaly) return;
        const b = VIZ.anomaly.baseline, rows = VIZ.anomaly.readings;
        const VBW = 1000, VBH = 360, PADL = 56, PADR = 18, PADT = 16, PADB = 34;
        const PW = VBW - PADL - PADR, PH = VBH - PADT - PADB;

        // Skala sumbu.
        let rpmMax = 0, fuelMax = 0;
        rows.forEach((r) => {
            if (r.rpm != null && r.rpm <= 5000) rpmMax = Math.max(rpmMax, r.rpm);
            if (r.fuel != null && r.fuel <= 5000) fuelMax = Math.max(fuelMax, r.fuel, r.expected);
        });
        rpmMax = niceMax(Math.max(rpmMax, 1));
        fuelMax = niceMax(Math.max(fuelMax, 1));

        const X = (rpm) => PADL + (rpm / rpmMax) * PW;
        const Y = (v) => PADT + PH - (v / fuelMax) * PH;
        const expAt = (rpm) => b.coef_a + b.coef_b * Math.pow(rpm / b.rpm_scale, 3);
        const sigma = b.residual_mad / 0.6745;       // sebaran setara
        const band = 3.5 * sigma;                     // ambang flag (modified-z)

        // Grid + label.
        const STEPS = 4;
        let grid = '', leftLab = '', botLab = '';
        for (let g = 0; g <= STEPS; g++) {
            const y = PADT + (PH * g) / STEPS;
            grid += `<line class="grid-l" x1="${PADL}" y1="${y.toFixed(1)}" x2="${PADL + PW}" y2="${y.toFixed(1)}"/>`;
            const fv = fuelMax * (1 - g / STEPS);
            leftLab += `<text class="ax-txt" x="${PADL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end">${idn(fv, fv < 10 ? 1 : 0)}</text>`;
            const rx = PADL + (PW * g) / STEPS, rv = rpmMax * (g / STEPS);
            botLab += `<text class="ax-txt r" x="${rx.toFixed(1)}" y="${VBH - 10}" text-anchor="middle">${idn(rv)}</text>`;
        }

        // Kurva ekspektasi + pita normal (sampling halus sepanjang rpm).
        let curve = '', bandTop = '', bandBot = [];
        const N = 60;
        for (let i = 0; i <= N; i++) {
            const rpm = (i / N) * rpmMax, e = expAt(rpm);
            const cmd = i === 0 ? 'M' : 'L';
            curve += ` ${cmd} ${X(rpm).toFixed(1)} ${Y(e).toFixed(1)}`;
            bandTop += ` ${cmd} ${X(rpm).toFixed(1)} ${Y(Math.max(0, e + band)).toFixed(1)}`;
            bandBot.push(`${X(rpm).toFixed(1)} ${Y(Math.max(0, e - band)).toFixed(1)}`);
        }
        const bandPath = bandTop + ' L ' + bandBot.reverse().join(' L ') + ' Z';

        // Titik aktual (lewati fuel mustahil/null → tampil sebagai tick sensor-fault di bawah).
        let pts = '', faults = '';
        rows.forEach((r) => {
            if (r.fault || r.rpm == null) {
                const rx = r.rpm != null && r.rpm <= 5000 ? X(r.rpm) : PADL + PW / 2;
                faults += `<rect x="${(rx - 1.5).toFixed(1)}" y="${(PADT + PH + 4).toFixed(1)}" width="3" height="7" fill="${C.dim}"/>`;
                return;
            }
            if (r.fuel == null || r.fuel > 5000) return;
            const col = r.flagged ? C.alert : C.mid;
            const rad = r.flagged ? 4 : 2.6;
            pts += `<circle cx="${X(r.rpm).toFixed(1)}" cy="${Y(r.fuel).toFixed(1)}" r="${rad}" fill="${col}" ${r.flagged ? 'stroke="#0A1622" stroke-width="1"' : 'opacity="0.7"'}/>`;
        });

        svg.innerHTML = `
            ${grid}
            <line class="grid-l" x1="${PADL}" y1="${PADT}" x2="${PADL}" y2="${PADT + PH}"/>
            <line class="grid-l" x1="${PADL}" y1="${PADT + PH}" x2="${PADL + PW}" y2="${PADT + PH}"/>
            <path d="${bandPath}" fill="rgba(63,200,204,.13)" stroke="none"/>
            <path d="${curve}" fill="none" stroke="${C.motion}" stroke-width="2" stroke-linejoin="round"/>
            ${pts}${faults}
            ${leftLab}${botLab}
            <text class="ax-txt" x="${PADL}" y="${PADT - 4}" font-size="10">BBM L/jam</text>
            <text class="ax-txt r" x="${PADL + PW}" y="${VBH - 10}" text-anchor="end">RPM</text>`;
    }

    /* ---------- SCATTER: korelasi RPM ↔ sinyal ---------- */
    function drawScatter(svgId, key, sigInfo) {
        const svg = document.getElementById(svgId);
        if (!svg || !VIZ.signals || !sigInfo) return;
        const pts = VIZ.signals.points.map((p) => ({ x: p.r, y: p[key] })).filter((p) => p.x != null && p.y != null && isFinite(p.x) && isFinite(p.y));
        if (!pts.length) return;
        const VBW = 460, VBH = 260, PADL = 44, PADR = 12, PADT = 12, PADB = 26;
        const PW = VBW - PADL - PADR, PH = VBH - PADT - PADB;
        let xMin = Infinity, xMax = -Infinity, yMin = Infinity, yMax = -Infinity;
        pts.forEach((p) => { xMin = Math.min(xMin, p.x); xMax = Math.max(xMax, p.x); yMin = Math.min(yMin, p.y); yMax = Math.max(yMax, p.y); });
        const yPad = (yMax - yMin) * 0.12 || 1; yMin -= yPad; yMax += yPad;
        const xPad = (xMax - xMin) * 0.04 || 1; const x0 = xMin - xPad, x1 = xMax + xPad;
        const X = (v) => PADL + ((v - x0) / (x1 - x0)) * PW;
        const Y = (v) => PADT + PH - ((v - yMin) / (yMax - yMin)) * PH;

        let grid = '', yLab = '';
        for (let g = 0; g <= 3; g++) {
            const y = PADT + (PH * g) / 3;
            grid += `<line class="grid-l" x1="${PADL}" y1="${y.toFixed(1)}" x2="${PADL + PW}" y2="${y.toFixed(1)}"/>`;
            const yv = yMax - ((yMax - yMin) * g) / 3;
            yLab += `<text class="ax-txt" x="${PADL - 6}" y="${(y + 4).toFixed(1)}" text-anchor="end" font-size="9">${idn(yv, Math.abs(yv) < 10 ? 1 : 0)}</text>`;
        }

        const alert = !!sigInfo.alert;
        const dotCol = alert ? C.alert : C.eco;
        let dots = '';
        pts.forEach((p) => { dots += `<circle cx="${X(p.x).toFixed(1)}" cy="${Y(p.y).toFixed(1)}" r="2.2" fill="${dotCol}" opacity="0.6"/>`; });

        // Garis regresi (bila slope tersedia & korelasi bermakna).
        let line = '';
        if (sigInfo.slope != null && sigInfo.pearson_r != null) {
            const f = (x) => sigInfo.slope * x + sigInfo.intercept;
            line = `<line x1="${X(x0).toFixed(1)}" y1="${Y(f(x0)).toFixed(1)}" x2="${X(x1).toFixed(1)}" y2="${Y(f(x1)).toFixed(1)}" stroke="${C.motion}" stroke-width="2"/>`;
        }

        svg.innerHTML = `${grid}
            <line class="grid-l" x1="${PADL}" y1="${PADT}" x2="${PADL}" y2="${PADT + PH}"/>
            <line class="grid-l" x1="${PADL}" y1="${PADT + PH}" x2="${PADL + PW}" y2="${PADT + PH}"/>
            ${dots}${line}${yLab}
            <text class="ax-txt r" x="${PADL + PW}" y="${VBH - 8}" text-anchor="end" font-size="9">RPM</text>`;
    }

    drawResidual();
    if (VIZ.signals) {
        drawScatter('scatter-freq', 'fz', VIZ.signals.freq);
        drawScatter('scatter-volt', 'vt', VIZ.signals.volt);
    }
})();
</script>
@endif
</body>
</html>
