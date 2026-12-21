<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login · Absensi JSG</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    <style>
        * { box-sizing: border-box; }
        body { margin:0; font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        html, body { height:100%; }
        body { overflow:hidden; }
        .login-page {
            height:100vh; height:100svh; min-height:600px;
            display:grid; grid-template-columns:minmax(0,1.05fr) minmax(420px,.95fr);
            overflow:hidden; background:#f4f7f8;
        }
        .login-showcase {
            position:relative; overflow:hidden; display:flex; flex-direction:column; justify-content:space-between;
            padding:clamp(24px,4vh,42px) clamp(32px,6vw,88px); color:#fff;
            background:linear-gradient(145deg,#102c43 0%,#12485a 55%,#087e70 100%);
        }
        .login-showcase:before,.login-showcase:after {
            content:""; position:absolute; border:1px solid rgba(255,255,255,.10); border-radius:50%; pointer-events:none;
        }
        .login-showcase:before { width:560px;height:560px;right:-220px;top:-180px; }
        .login-showcase:after { width:390px;height:390px;right:-130px;top:-95px; }
        .showcase-content,.showcase-footer,.login-brand { position:relative; z-index:1; }
        .login-brand { display:flex;align-items:center;gap:15px; }
        .login-logo { width:92px;height:76px;border-radius:17px;background:#fff;display:flex;align-items:center;justify-content:center;padding:7px;box-shadow:0 12px 30px rgba(0,0,0,.15); }
        .login-logo img { width:100%;height:100%;object-fit:contain; }
        .brand-name { font-size:14px;font-weight:850;letter-spacing:1.5px; }
        .brand-sub { margin-top:5px;font-size:11px;color:#c4d9df;letter-spacing:.3px; }
        .showcase-content { max-width:560px;margin:0; }
        .eyebrow { display:inline-flex;align-items:center;gap:9px;padding:8px 12px;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.08);font-size:10px;font-weight:800;letter-spacing:1.5px;color:#d8f5ed; }
        .eyebrow span { width:7px;height:7px;border-radius:50%;background:#5ee2b8;box-shadow:0 0 0 4px rgba(94,226,184,.14); }
        .showcase-content h1 { margin:18px 0 12px;font-size:clamp(32px,3.6vw,49px);line-height:1.06;letter-spacing:-1.6px;font-weight:850;color:#fff; }
        .showcase-content p { max-width:470px;margin:0;color:#d2e5e9;font-size:15px;line-height:1.85; }
        .showcase-points { display:flex;flex-wrap:wrap;gap:10px;margin-top:22px; }
        .showcase-point { display:flex;align-items:center;gap:9px;padding:11px 13px;border:1px solid rgba(255,255,255,.13);border-radius:12px;background:rgba(255,255,255,.07);font-size:11px;color:#effcf9; }
        .showcase-point b { color:#77e4c2;font-size:15px; }
        .showcase-footer { font-size:11px;color:#b7d0d8; }
        .login-side { display:flex;align-items:center;justify-content:center;padding:20px 28px;background:linear-gradient(135deg,#f7fafb,#edf3f5);min-height:0; }
        .login-card { width:100%;max-width:430px;background:#fff;border:1px solid #e5ecef;border-radius:25px;padding:clamp(23px,3vh,34px) clamp(24px,3vw,38px);box-shadow:0 24px 70px rgba(18,53,70,.09); }
        .mobile-brand { display:none;align-items:center;gap:11px;margin-bottom:30px; }
        .mobile-brand img { width:64px;height:52px;object-fit:contain;background:#fff; }
        .mobile-brand strong { display:block;color:#17384d;font-size:12px;letter-spacing:1px; }
        .mobile-brand small { display:block;color:#81919b;font-size:10px;margin-top:4px; }
        .form-kicker { font-size:10px;font-weight:850;letter-spacing:1.7px;color:#07816e;text-transform:uppercase; }
        .login-card h2 { margin:12px 0 8px;color:#17384d;font-size:29px;line-height:1.2;letter-spacing:-.8px;font-weight:850; }
        .login-description { margin:0 0 21px;color:#71818c;font-size:13px;line-height:1.6; }
        .login-error { margin-bottom:19px;padding:12px 14px;border-radius:12px;background:#fff1f1;border:1px solid #ffdada;color:#b42318;font-size:12px;line-height:1.5; }
        .field { display:block;margin-bottom:14px; }
        .field-label { display:block;margin-bottom:8px;color:#344d5c;font-size:12px;font-weight:750; }
        .field input { width:100%;height:46px;padding:0 15px;border:1px solid #dce6e9;border-radius:12px;background:#fbfdfd;color:#193849;font-size:13px;outline:none;transition:.2s; }
        .field input::placeholder { color:#a5b2b9; }
        .field input:focus { border-color:#15977e;background:#fff;box-shadow:0 0 0 4px rgba(21,151,126,.11); }
        .login-options { display:flex;align-items:center;justify-content:space-between;margin:0 0 18px; }
        .remember { display:flex;align-items:center;gap:8px;color:#647781;font-size:11px; }
        .remember input { accent-color:#0b8a73;width:14px;height:14px; }
        .login-button { width:100%;height:47px;border:0;border-radius:12px;background:linear-gradient(100deg,#087d6b,#159c80);color:#fff;font-size:13px;font-weight:800;letter-spacing:.2px;box-shadow:0 10px 20px rgba(8,125,107,.2);cursor:pointer;transition:.2s; }
        .login-button:hover { transform:translateY(-1px);box-shadow:0 13px 25px rgba(8,125,107,.27); }
        .login-button:focus-visible { outline:3px solid #8ee5d0;outline-offset:3px; }
        .account-note { margin-top:17px;padding:13px 14px;border-radius:12px;background:#f4f8f8;border:1px solid #e8efef;color:#6c7f88;font-size:11px;line-height:1.65; }
        .account-note strong { color:#355364; }
        .login-copyright { margin-top:17px;text-align:center;color:#9aa9b0;font-size:10px; }
        @media(max-width:900px) {
            body { overflow:auto; }
            .login-page { height:100svh;min-height:620px;grid-template-columns:1fr; }
            .login-showcase { display:none; }
            .login-side { min-height:0;padding:18px;overflow-y:auto; }
            .login-card { max-width:460px;padding:25px 28px; }
            .mobile-brand { display:flex;margin-bottom:20px; }
            .login-card h2 { font-size:26px; }
            .login-description { margin-bottom:18px; }
            .account-note { margin-top:15px; }
            .login-copyright { margin-top:13px; }
        }
        @media(max-height:700px) and (min-width:901px) {
            .login-showcase { padding-top:20px;padding-bottom:20px; }
            .login-logo { width:76px;height:62px; }
            .showcase-content h1 { font-size:36px;margin:12px 0 9px; }
            .showcase-content p { font-size:13px;line-height:1.6; }
            .showcase-points { margin-top:15px;gap:8px; }
            .showcase-point { padding:8px 10px; }
            .login-card { padding:20px 27px; }
            .login-card h2 { font-size:25px;margin:8px 0 5px; }
            .login-description { margin-bottom:14px; }
            .field { margin-bottom:11px; }
            .account-note { margin-top:12px;padding:10px 12px; }
            .login-copyright { margin-top:10px; }
        }
        @media(max-width:420px) {
            .login-side { padding:12px; }
            .login-card { padding:22px 20px; }
        }
    </style>
</head>
<body>
<div class="login-page">
    <section class="login-showcase">
        <div class="login-brand">
            <div class="login-logo">
                <img src="{{ asset('images/jsg.png') }}" alt="Logo Juwara Solution Global">
            </div>
            <div>
                <div class="brand-name">JUWARA SOLUTION GLOBAL</div>
                <div class="brand-sub">People & Workforce Management</div>
            </div>
        </div>

        <div class="showcase-content">
            <div class="eyebrow"><span></span> SISTEM ABSENSI</div>
            <h1>Kelola kehadiran.<br>Bangun produktivitas.</h1>
            <p>Satu portal untuk mencatat kehadiran, memantau jadwal kerja, serta mengelola izin dan cuti karyawan dengan lebih praktis.</p>
            <div class="showcase-points">
                <div class="showcase-point"><b>✓</b> Absensi berbasis lokasi</div>
                <div class="showcase-point"><b>◷</b> Jadwal & shift kerja</div>
                <div class="showcase-point"><b>▤</b> Izin dan cuti</div>
            </div>
        </div>

        <div class="showcase-footer">© {{ date('Y') }} PT. Juwara Solution Global. Internal employee portal.</div>
    </section>

    <main class="login-side">
        <div class="login-card">
            <div class="mobile-brand">
                <img src="{{ asset('images/jsg_logo.png') }}" alt="Logo JSG">
                <div><strong>JUWARA SOLUTION GLOBAL</strong><small>SISTEM ABSENSI</small></div>
            </div>

            <div class="form-kicker">Secure employee portal</div>
            <h2>Selamat datang</h2>
            <p class="login-description">Masuk menggunakan akun yang telah diberikan oleh Admin atau HRD perusahaan.</p>

            @if($errors->any())
                <div class="login-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <label class="field">
                    <span class="field-label">Alamat email</span>
                    <input name="email" type="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus autocomplete="username">
                </label>

                {{-- PASSWORD --}}
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                        Password
                    </label>
  
                    <div class="relative">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password Anda"
                            class="w-full rounded-xl border border-slate-200 bg-white
                                px-4 py-3 pr-12 text-sm text-slate-800
                                placeholder:text-slate-400
                                focus:border-emerald-500 focus:ring-2
                                focus:ring-emerald-100 outline-none transition"
                        >

                        <button
                            type="button"
                            id="togglePassword"
                            class="absolute inset-y-0 right-0 flex items-center
                                px-4 text-slate-400 hover:text-emerald-700 transition"
                            aria-label="Tampilkan password"
                        >
                            {{-- Ikon mata --}}
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg"
                                width="21" height="21" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember">
                        <input type="checkbox" name="remember" value="1">
                        Ingat saya
                    </label>
                </div>

                <button type="submit" class="login-button">Login <span aria-hidden="true">→</span></button>
            </form>

            <div class="account-note">
                <strong>Belum memiliki akun?</strong><br>
                Silakan hubungi Admin atau HRD untuk mendapatkan akses ke sistem absensi.
            </div>

            <div class="login-copyright">© {{ date('Y') }} JSG Attendance · All rights reserved</div>
        </div>
    </main>
</div>
</body>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    const icon = document.getElementById('eyeIcon');

    toggle.addEventListener('click', function () {
        const isHidden = password.type === 'password';

        password.type = isHidden ? 'text' : 'password';

        toggle.setAttribute(
            'aria-label',
            isHidden ? 'Sembunyikan password' : 'Tampilkan password'
        );

        icon.innerHTML = isHidden
            ? `
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A11 11 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-3 3.8"/>
                <path d="M6.6 6.6C3.7 8.5 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.6-.8"/>
              `
            : `
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
                <circle cx="12" cy="12" r="3"/>
              `;
    });
});
</script>
</html>
