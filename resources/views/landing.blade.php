<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SADEWA 007 — Fuel Telemetry Dashboard</title>
    <meta name="description" content="Monitoring RPM ke estimasi konsumsi BBM kapal. Unggah telemetri Excel, lihat laju, biaya, dan perbandingan model vs data nyata.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --ink:#0A1622; --panel-a:#0f2032; --panel-b:#0d1b2b; --bd:#173050; --bd2:#1d3a59;
            --fuel:#F2A43A; --motion:#3FC8CC; --speed:#6FB1E0; --eco:#5FBF8F; --alert:#E5654B;
            --hi:#EAF1F7; --mid:#8BA3B8; --dim:#587089; --line:#1E3A52;
        }
        *{box-sizing:border-box}
        body{margin:0;font-family:Inter,system-ui,sans-serif;color:var(--hi);line-height:1.6;
            background:radial-gradient(1100px 460px at 80% -10%,rgba(63,200,204,.08),transparent 60%),
                       radial-gradient(900px 420px at 4% 2%,rgba(242,164,58,.06),transparent 55%),var(--ink);
            background-attachment:fixed;min-height:100vh;-webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        .wrap{max-width:1120px;margin:0 auto;padding:0 20px}

        /* ---- nav ---- */
        .nav{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 0}
        .brand{display:flex;align-items:center;gap:11px}
        .brand .mark{width:34px;height:34px;border-radius:9px;display:grid;place-items:center;
            background:linear-gradient(180deg,#143150,#0d1f33);border:1px solid var(--bd2)}
        .brand b{font-family:Archivo;font-weight:800;font-size:15px;letter-spacing:-.2px}
        .brand .sub{font-family:'IBM Plex Mono';font-size:9.5px;letter-spacing:2px;color:var(--motion);display:block;margin-top:1px}
        .nav-act{display:flex;align-items:center;gap:10px}
        .who{font-family:'IBM Plex Mono';font-size:11px;color:var(--mid)}

        .btn{font-family:'IBM Plex Mono';font-size:13px;border-radius:9px;padding:10px 18px;cursor:pointer;
            border:1px solid transparent;transition:background .15s,border-color .15s,color .15s;display:inline-flex;
            align-items:center;gap:8px;white-space:nowrap}
        .btn:focus-visible{outline:2px solid var(--motion);outline-offset:2px}
        .btn-primary{background:#13314a;color:var(--motion);border-color:#2a577a}
        .btn-primary:hover{background:#163a56}
        .btn-cta{background:var(--fuel);color:#1a1207;border-color:#c9842b;font-weight:600}
        .btn-cta:hover{background:#f7b357}
        .btn-ghost{background:transparent;color:var(--mid);border-color:var(--bd2)}
        .btn-ghost:hover{color:var(--hi);border-color:#34597d}

        /* ---- hero ---- */
        .hero{display:grid;grid-template-columns:1.15fr .85fr;gap:30px;align-items:center;
            padding:46px 0 30px;border-top:1px solid var(--line);margin-top:4px}
        .eyebrow{font-family:'IBM Plex Mono';font-size:11px;letter-spacing:2.5px;color:var(--motion);margin-bottom:14px}
        .hero h1{font-family:Archivo;font-weight:800;font-size:46px;line-height:1.05;letter-spacing:-1px;margin:0 0 16px}
        .hero h1 .am{color:var(--fuel)}
        .hero p{color:var(--mid);font-size:16px;max-width:520px;margin:0 0 26px}
        .hero-act{display:flex;gap:12px;flex-wrap:wrap}
        .hero-meta{display:flex;gap:26px;flex-wrap:wrap;margin-top:30px;padding-top:22px;border-top:1px solid #16314f}
        .hero-meta .m span{display:block;font-family:'IBM Plex Mono';font-size:10px;letter-spacing:1px;color:var(--dim);margin-bottom:4px}
        .hero-meta .m b{font-family:'IBM Plex Mono';font-weight:600;font-size:20px;color:var(--hi)}
        .hero-meta .m b.f{color:var(--fuel)} .hero-meta .m b.t{color:var(--motion)}

        /* ---- preview card ---- */
        .card{background:linear-gradient(180deg,var(--panel-a),var(--panel-b));border:1px solid var(--bd);border-radius:16px;
            box-shadow:0 1px 0 rgba(255,255,255,.02) inset,0 18px 40px rgba(0,0,0,.34)}
        .prev{padding:18px 20px 14px;position:relative;overflow:hidden}
        .prev:after{content:"";position:absolute;left:0;top:0;height:100%;width:3px;background:linear-gradient(var(--fuel),transparent)}
        .prev-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
        .prev-k{font-family:'IBM Plex Mono';font-size:10px;letter-spacing:2px;color:var(--dim)}
        .prev-num{font-family:'IBM Plex Mono';font-weight:600;font-size:40px;line-height:1;color:var(--fuel);
            text-shadow:0 0 24px rgba(242,164,58,.3);margin:4px 0 2px}
        .prev-num .u{font-size:16px;color:#a9762f;margin-left:6px}
        .legend{display:flex;gap:16px;margin:12px 0 4px}
        .legend span{display:inline-flex;align-items:center;gap:7px;font-family:'IBM Plex Mono';font-size:10.5px;color:var(--mid)}
        .legend i{width:13px;height:3px;border-radius:2px;display:inline-block}

        /* ---- sections ---- */
        section{scroll-margin-top:16px}
        .sec-head{text-align:center;max-width:560px;margin:0 auto 30px}
        .sec-head .eyebrow{margin-bottom:10px}
        .sec-head h2{font-family:Archivo;font-weight:700;font-size:28px;letter-spacing:-.4px;margin:0 0 10px}
        .sec-head p{color:var(--mid);font-size:15px;margin:0}
        .features{padding:54px 0}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
        .feat{padding:22px 20px}
        .feat .ic{width:42px;height:42px;border-radius:11px;display:grid;place-items:center;margin-bottom:16px;
            background:#0c2230;border:1px solid var(--bd2);color:var(--motion)}
        .feat h3{font-family:Archivo;font-weight:600;font-size:16px;margin:0 0 8px}
        .feat p{color:var(--mid);font-size:13.5px;margin:0}

        /* ---- steps ---- */
        .steps{padding:14px 0 60px}
        .steprow{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
        .step{padding:22px 20px;position:relative}
        .step .n{font-family:'IBM Plex Mono';font-weight:600;font-size:13px;color:var(--ink);background:var(--fuel);
            width:28px;height:28px;border-radius:50%;display:grid;place-items:center;margin-bottom:14px}
        .step h3{font-family:Archivo;font-weight:600;font-size:15px;margin:0 0 7px}
        .step p{color:var(--mid);font-size:13px;margin:0}

        /* ---- final cta ---- */
        .final{padding:48px 30px;text-align:center;margin-bottom:54px}
        .final h2{font-family:Archivo;font-weight:800;font-size:30px;letter-spacing:-.5px;margin:0 0 12px}
        .final p{color:var(--mid);font-size:15px;max-width:480px;margin:0 auto 24px}
        .final .hero-act{justify-content:center}

        .foot{font-family:'IBM Plex Mono';font-size:10.5px;line-height:1.8;color:var(--dim);
            padding:22px 0 40px;border-top:1px solid #14304c;text-align:center}

        @media(max-width:860px){
            .hero{grid-template-columns:1fr;gap:24px;padding-top:32px}
            .hero h1{font-size:36px}
            .grid,.steprow{grid-template-columns:1fr}
            .brand .sub{display:none}
        }
        @media(max-width:480px){
            .nav{flex-wrap:wrap;gap:12px;padding:16px 0}
            .nav-act{flex-wrap:wrap;gap:8px}
            .who{display:none}
            .btn{padding:11px 14px}
            .hero{padding-top:26px}
            .hero h1{font-size:28px}
            .hero p{font-size:15px}
            .hero-act{gap:10px}
            .hero-act .btn{flex:1 1 auto;justify-content:center}
            .hero-meta{gap:18px;margin-top:24px}
            .prev-num{font-size:34px}
            .features,.steps{padding:40px 0}
            .sec-head h2{font-size:23px}
            .feat,.step{padding:20px 18px}
            .final{padding:34px 20px;margin-bottom:40px}
            .final h2{font-size:23px}
            .final .hero-act .btn{flex:0 1 auto}
        }
        @media(prefers-reduced-motion:reduce){*{transition:none !important}}
    </style>
</head>
<body>
<div class="wrap">

    {{-- ===================== NAV ===================== --}}
    <nav class="nav">
        <a href="{{ route('home') }}" class="brand" aria-label="SADEWA 007 Fuel Telemetry — beranda">
            <span class="mark" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3FC8CC" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 17l5-5 4 3 7-8"/><path d="M16 4h4v4"/>
                </svg>
            </span>
            <span>
                <b>SADEWA 007</b>
                <span class="sub">FUEL TELEMETRY</span>
            </span>
        </a>
        <div class="nav-act">
            @auth
                <span class="who">{{ auth()->user()->name }}</span>
                <a href="{{ route('fuel.index') }}" class="btn btn-primary">Dashboard</a>
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Keluar</button>
                </form>
            @else
                <a href="{{ route('fuel.index') }}" class="btn btn-ghost">Lihat Dashboard</a>
                <a href="{{ route('login') }}" class="btn btn-primary">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>
                    </svg>
                    Login
                </a>
            @endauth
        </div>
    </nav>

    {{-- ===================== HERO ===================== --}}
    <header class="hero">
        <div>
            <div class="eyebrow">VESSEL FUEL TELEMETRY · RPM → BBM</div>
            <h1>Ubah data <span class="am">RPM</span> kapal menjadi estimasi konsumsi BBM.</h1>
            <p>Unggah telemetri Excel kapal, dan sistem menghitung laju BBM, jarak, biaya solar,
               serta perbandingan model vs data nyata — semua di server, langsung tersaji.</p>
            <div class="hero-act">
                <a href="{{ route('fuel.index') }}" class="btn btn-cta">
                    Buka Dashboard
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
                </a>
                @guest
                    <a href="{{ route('login') }}" class="btn btn-ghost">Login dulu</a>
                @endguest
            </div>
            <div class="hero-meta">
                <div class="m"><span>MODEL</span><b class="t">RPM³</b></div>
                <div class="m"><span>OUTPUT</span><b class="f">L/jam · L/NM</b></div>
                <div class="m"><span>SUMBER</span><b>Excel telemetri</b></div>
            </div>
        </div>

        {{-- pure-SVG preview, echo of the dashboard --}}
        <div class="card prev" aria-hidden="true">
            <div class="prev-head">
                <span class="prev-k">ESTIMASI KONSUMSI</span>
                <span class="prev-k" style="color:var(--motion)">● LIVE</span>
            </div>
            <div class="prev-num">312,4<span class="u">L</span></div>
            <svg viewBox="0 0 360 150" width="100%" height="150" role="img" aria-label="Contoh grafik laju BBM dan RPM">
                <defs>
                    <linearGradient id="fillFuel" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#F2A43A" stop-opacity=".34"/>
                        <stop offset="100%" stop-color="#F2A43A" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <line x1="0" y1="40" x2="360" y2="40" stroke="rgba(30,58,82,.55)"/>
                <line x1="0" y1="80" x2="360" y2="80" stroke="rgba(30,58,82,.55)"/>
                <line x1="0" y1="120" x2="360" y2="120" stroke="rgba(30,58,82,.55)"/>
                <path d="M0,128 L40,120 L80,96 L120,104 L160,70 L200,58 L240,72 L280,40 L320,48 L360,30 L360,150 L0,150 Z" fill="url(#fillFuel)"/>
                <path d="M0,128 L40,120 L80,96 L120,104 L160,70 L200,58 L240,72 L280,40 L320,48 L360,30" fill="none" stroke="#F2A43A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M0,112 L40,108 L80,90 L120,98 L160,76 L200,66 L240,80 L280,58 L320,64 L360,52" fill="none" stroke="#3FC8CC" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 0" opacity=".9"/>
            </svg>
            <div class="legend">
                <span><i style="background:#F2A43A"></i> Laju BBM (L/jam)</span>
                <span><i style="background:#3FC8CC"></i> RPM mesin induk</span>
            </div>
        </div>
    </header>

    {{-- ===================== FEATURES ===================== --}}
    <section class="features" id="fitur">
        <div class="sec-head">
            <div class="eyebrow">APA YANG ANDA DAPAT</div>
            <h2>Dari satu file telemetri, banyak insight</h2>
            <p>Semua perhitungan terpusat di server (PHP) — angka di layar selalu otoritatif.</p>
        </div>
        <div class="grid">
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/><path d="M12 3v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4"/></svg>
                </span>
                <h3>Estimasi dari RPM</h3>
                <p>Propeller law (daya ∝ RPM³) mengubah putaran mesin induk menjadi laju BBM per detik rekaman.</p>
            </div>
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 14l3-4 3 2 4-6"/></svg>
                </span>
                <h3>Model vs Data Nyata</h3>
                <p>Bila file punya kolom flow-meter, hasil model dibandingkan langsung dengan konsumsi sebenarnya.</p>
            </div>
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9"/><path d="M12 12l5-3"/><path d="M12 3a9 9 0 0 1 9 9h-9Z"/></svg>
                </span>
                <h3>Breakdown per Kondisi</h3>
                <p>Cruise, idle/manuver, dan stop dipisah — lihat fase operasi mana yang paling boros.</p>
            </div>
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="M8 8l4-4 4 4"/><path d="M4 20h16"/></svg>
                </span>
                <h3>Upload Excel Otomatis</h3>
                <p>Header TIME / SPEED / RPM / FUEL dideteksi otomatis — letak kolom & satuan dikenali sendiri.</p>
            </div>
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 4v16"/></svg>
                </span>
                <h3>Biaya & Efisiensi</h3>
                <p>Total liter, L/NM, dan estimasi rupiah solar dihitung otomatis dari harga yang bisa Anda atur.</p>
            </div>
            <div class="card feat">
                <span class="ic" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l8 4v6c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6Z"/><path d="M9 12l2 2 4-4"/></svg>
                </span>
                <h3>Aman & Tervalidasi</h3>
                <p>Upload divalidasi (tipe, ukuran), asumsi dibatasi rentang wajar, rate-limit & CSRF aktif.</p>
            </div>
        </div>
    </section>

    {{-- ===================== STEPS ===================== --}}
    <section class="steps" id="cara">
        <div class="sec-head">
            <div class="eyebrow">TIGA LANGKAH</div>
            <h2>Cara kerjanya</h2>
        </div>
        <div class="steprow">
            <div class="card step">
                <div class="n">1</div>
                <h3>Unggah telemetri</h3>
                <p>Pilih file Excel (.xlsx/.xls) berisi kolom waktu, RPM, dan kecepatan kapal.</p>
            </div>
            <div class="card step">
                <div class="n">2</div>
                <h3>Server menghitung</h3>
                <p>Parser membaca file, lalu FuelEstimator menghitung laju, total, jarak, dan biaya.</p>
            </div>
            <div class="card step">
                <div class="n">3</div>
                <h3>Pantau dashboard</h3>
                <p>Grafik, KPI, dan breakdown muncul — ubah asumsi mesin untuk hitung-ulang seketika.</p>
            </div>
        </div>
    </section>

    {{-- ===================== FINAL CTA ===================== --}}
    <section class="card final">
        <h2>Siap melihat konsumsi BBM kapal Anda?</h2>
        <p>Mulai dari data sample SADEWA 007, atau unggah file telemetri Anda sendiri.</p>
        <div class="hero-act">
            <a href="{{ route('fuel.index') }}" class="btn btn-cta">Buka Dashboard
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
            </a>
            @guest<a href="{{ route('login') }}" class="btn btn-ghost">Login</a>@endguest
        </div>
    </section>

    <footer class="foot">
        SADEWA 007 · Fuel Telemetry Dashboard — estimasi konsumsi BBM dari RPM mesin induk.<br>
        Semua angka bersifat estimasi; akurasi meningkat dengan kalibrasi data bunker nyata.
    </footer>

</div>
</body>
</html>
