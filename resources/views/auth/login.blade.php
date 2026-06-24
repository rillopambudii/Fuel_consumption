<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — SADEWA 007 Fuel Telemetry</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;700;800&family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --ink:#0A1622; --panel-a:#0f2032; --panel-b:#0d1b2b; --bd:#173050; --bd2:#1d3a59;
            --fuel:#F2A43A; --motion:#3FC8CC; --eco:#5FBF8F; --alert:#E5654B;
            --hi:#EAF1F7; --mid:#8BA3B8; --dim:#587089; --line:#1E3A52;
        }
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;font-family:Inter,system-ui,sans-serif;color:var(--hi);
            display:flex;align-items:center;justify-content:center;padding:24px;
            background:radial-gradient(1000px 460px at 80% -10%,rgba(63,200,204,.08),transparent 60%),
                       radial-gradient(820px 420px at 6% 4%,rgba(242,164,58,.06),transparent 55%),var(--ink);
            -webkit-font-smoothing:antialiased}
        a{color:inherit;text-decoration:none}
        .shell{width:100%;max-width:404px}
        .brand{display:flex;align-items:center;justify-content:center;gap:11px;margin-bottom:22px}
        .brand .mark{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;
            background:linear-gradient(180deg,#143150,#0d1f33);border:1px solid var(--bd2)}
        .brand b{font-family:Archivo;font-weight:800;font-size:16px;letter-spacing:-.2px}
        .brand .sub{font-family:'IBM Plex Mono';font-size:9.5px;letter-spacing:2px;color:var(--motion);display:block;margin-top:1px}

        .card{background:linear-gradient(180deg,var(--panel-a),var(--panel-b));border:1px solid var(--bd);border-radius:16px;
            box-shadow:0 1px 0 rgba(255,255,255,.02) inset,0 18px 40px rgba(0,0,0,.34);padding:28px 26px;position:relative;overflow:hidden}
        .card:after{content:"";position:absolute;left:0;top:0;height:100%;width:3px;background:linear-gradient(var(--motion),transparent)}
        .eyebrow{font-family:'IBM Plex Mono';font-size:10.5px;letter-spacing:2.5px;color:var(--motion)}
        h1{font-family:Archivo;font-weight:700;font-size:22px;letter-spacing:-.3px;margin:8px 0 4px}
        .lead{color:var(--mid);font-size:13px;margin:0 0 22px}

        .field{display:flex;flex-direction:column;gap:7px;margin-bottom:15px}
        .field label{font-family:'IBM Plex Mono';font-size:10.5px;letter-spacing:.8px;color:var(--dim)}
        .field input[type=email],.field input[type=password]{font-family:'IBM Plex Mono';font-size:14px;color:var(--hi);
            background:#0a1826;border:1px solid var(--bd2);border-radius:9px;padding:11px 13px;outline:none;width:100%;
            transition:border-color .15s,box-shadow .15s}
        .field input:focus{border-color:var(--motion);box-shadow:0 0 0 3px rgba(63,200,204,.14)}
        .field input.is-bad{border-color:#4a2420}

        .remember{display:flex;align-items:center;gap:9px;font-size:12.5px;color:var(--mid);margin:4px 0 20px;cursor:pointer}
        .remember input{width:15px;height:15px;accent-color:var(--motion);cursor:pointer}

        .btn{width:100%;font-family:'IBM Plex Mono';font-size:14px;border-radius:9px;padding:12px 16px;cursor:pointer;
            border:1px solid transparent;transition:background .15s;display:inline-flex;align-items:center;justify-content:center;gap:9px}
        .btn:focus-visible{outline:2px solid var(--motion);outline-offset:2px}
        .btn-cta{background:var(--fuel);color:#1a1207;border-color:#c9842b;font-weight:600}
        .btn-cta:hover{background:#f7b357}

        .err{margin:0 0 18px;font-size:12.5px;color:var(--alert);background:#241010;border:1px solid #4a1f1a;
            border-radius:9px;padding:10px 13px;display:flex;gap:8px;align-items:flex-start}
        .hint{font-family:'IBM Plex Mono';font-size:10.5px;color:var(--dim);line-height:1.7;margin-top:18px;
            padding-top:14px;border-top:1px solid #14304c;text-align:center}
        .hint b{color:var(--mid);font-weight:500}
        .back{display:block;text-align:center;margin-top:18px;font-family:'IBM Plex Mono';font-size:11.5px;color:var(--mid)}
        .back:hover{color:var(--hi)}
        @media(max-width:480px){
            body{padding:16px}
            .card{padding:24px 20px}
            h1{font-size:20px}
            .shell{max-width:100%}
        }
        @media(prefers-reduced-motion:reduce){*{transition:none !important}}
    </style>
</head>
<body>
    <main class="shell">
        <a href="{{ route('home') }}" class="brand" aria-label="SADEWA 007 — beranda">
            <span class="mark" aria-hidden="true">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#3FC8CC" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 17l5-5 4 3 7-8"/><path d="M16 4h4v4"/>
                </svg>
            </span>
            <span><b>SADEWA 007</b><span class="sub">FUEL TELEMETRY</span></span>
        </a>

        <div class="card">
            <div class="eyebrow">AKSES TERBATAS</div>
            <h1>Masuk ke dashboard</h1>
            <p class="lead">Gunakan kredensial operator untuk melanjutkan.</p>

            @if ($errors->any())
                <div class="err" role="alert">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf
                <div class="field">
                    <label for="email">EMAIL</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" autofocus required
                           class="{{ $errors->has('email') ? 'is-bad' : '' }}"
                           placeholder="operator@sadewa.test">
                </div>
                <div class="field">
                    <label for="password">KATA SANDI</label>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required
                           class="{{ $errors->has('email') ? 'is-bad' : '' }}"
                           placeholder="••••••••">
                </div>

                <label class="remember" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="btn btn-cta">
                    Masuk
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
                </button>
            </form>

            <div class="hint">
                Akun demo: <b>admin@sadewa.test</b> / <b>password</b>
            </div>
        </div>

        <a href="{{ route('home') }}" class="back">← Kembali ke beranda</a>
    </main>
</body>
</html>
