@extends('layouts.app')

@section('title', 'Pendaftaran Wajah Karyawan')

@section('content')
    <style>
        /* Mirror hanya preview video seperti kamera selfie.
           Elemen lain (teks, tombol, instruksi) tidak ikut terbalik. */
        #faceVideo {
            display: block;
            width: 100%;
            transform: scaleX(-1);
            -webkit-transform: scaleX(-1);
            transform-origin: center;
        }
    </style>
    <div class="mx-auto max-w-3xl space-y-6">
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <a href="{{ route('employees.edit', $employee) }}" class="text-sm font-semibold text-emerald-700">← Kembali ke
                akun karyawan</a>
            <div class="mt-5">
                <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Pendaftaran biometrik oleh HRD</p>
                <h2 class="mt-2 text-2xl font-extrabold text-slate-900">Daftarkan wajah karyawan</h2>
                <p class="mt-2 text-sm text-slate-600">Hadapkan wajah ke kamera untuk mengambil data awal, lalu lakukan tiga
                    gerakan verifikasi: kiri, kanan, dan atas. Tidak ada instruksi berkedip atau kembali ke depan di akhir.
                </p>
            </div>
            @if(session('success'))
            <div class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
            @if($errors->any())
            <div class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>@endif
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                <div class="font-bold text-slate-900">{{ $employee->name }}</div>
                <div class="mt-1 text-slate-500">{{ $employee->employee_code }} · {{ $employee->email }}</div>
                <div class="mt-1 text-slate-500">{{ $employee->department?->name ?? 'Departemen belum diatur' }}</div>
                <div class="mt-3">@if($hasFace)<span
                    class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Wajah sudah
                terdaftar · {{ $employee->face_registered_at?->format('d/m/Y H:i') }}</span>@else<span
                            class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Belum ada data
                        wajah</span>@endif</div>
            </div>
            <div class="mt-6">
                <div class="flex justify-between"><span class="text-sm font-bold">Progres pendaftaran</span><span
                        id="progressText" class="text-xs font-semibold text-emerald-700">0/4 tahap</span></div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div id="progressBar" class="h-full w-0 bg-emerald-500 transition-all"></div>
                </div>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach(['Hadap depan', 'Kiri', 'Kanan', 'Atas'] as $i => $label)
                    <div class="step-card rounded-xl border border-slate-200 bg-white p-3 text-center" data-step="{{ $i }}">
                        <div
                            class="step-number mx-auto flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500">
                            {{ $i + 1 }}</div>
                        <p class="mt-2 text-xs font-bold text-slate-800">{{ $label }}</p>
                        <p class="step-status mt-1 text-[10px] text-slate-500">Menunggu</p>
                    </div>
                @endforeach
            </div>
            <div class="relative mt-6 overflow-hidden rounded-2xl bg-slate-950">
                <video id="faceVideo" autoplay muted playsinline class="aspect-video w-full object-cover"></video>
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div class="h-64 w-48 max-h-[80%] max-w-[65%] rounded-[48%] border-2 border-dashed border-white/70">
                    </div>
                </div>
            </div>
            <div class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                <p class="text-xs font-bold uppercase text-emerald-700">Instruksi saat ini</p>
                <p id="instructionTitle" class="mt-1 text-lg font-extrabold text-slate-900">Siap memulai</p>
                <p id="faceMessage" class="mt-1 text-sm text-slate-600" role="status" aria-live="polite">Aktifkan kamera
                    untuk memulai pendaftaran wajah.</p>
            </div>
            <form id="faceRegisterForm" method="POST" action="{{ route('employees.face.store', $employee) }}"
                class="mt-5 flex flex-wrap gap-3">
                @csrf
                <input type="hidden" name="descriptor" id="faceDescriptor">
                <label class="basis-full flex items-start gap-2 text-xs leading-5 text-slate-600"><input type="checkbox" id="biometricConsent"
                        name="biometric_consent" value="1" required class="mt-1 rounded border-slate-300"><span>Karyawan
                        telah memberikan persetujuan untuk pendaftaran dan pemrosesan data biometrik wajah untuk verifikasi
                        absensi.</span></label>
                <button type="button" id="startCamera" disabled
                    class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition disabled:cursor-not-allowed disabled:opacity-40">Aktifkan Kamera</button>
                <button type="button" id="restartScan" disabled
                    class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 disabled:opacity-40">Ulangi
                    Scan</button>
                <button type="submit" id="saveFace" disabled
                    class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white disabled:opacity-40">Simpan Data
                    Wajah</button>
            </form>
            <p class="mt-5 text-xs leading-5 text-slate-500">Data wajah merupakan data biometrik sensitif. Batasi akses,
                dokumentasikan persetujuan, tetapkan masa retensi, dan sediakan mekanisme penghapusan.</p>
        </section>
    </div>
    <script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const $ = id => document.getElementById(id), video = $('faceVideo'), message = $('faceMessage'), title = $('instructionTitle');
            const start = $('startCamera'), restart = $('restartScan'), save = $('saveFace'), form = $('faceRegisterForm'), descriptorInput = $('faceDescriptor');
            const consent = $('biometricConsent');

            // Kamera hanya dapat diaktifkan setelah persetujuan dicentang.
            function syncConsentState() {
                start.disabled = !consent.checked || scanning;
            }
            consent.addEventListener('change', syncConsentState);
            syncConsentState();
            const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model/';
            const steps = [
                { title: 'Tahap 1: Hadap depan', text: 'Posisikan wajah lurus menghadap kamera. Data wajah akan diambil pada tahap ini.' },
                { title: 'Tahap 2: Menoleh kiri', text: 'Putar kepala perlahan ke kiri Anda dan tahan sebentar.' },
                { title: 'Tahap 3: Menoleh kanan', text: 'Putar kepala perlahan ke kanan Anda dan tahan sebentar.' },
                { title: 'Tahap 4: Mendongak ke atas', text: 'Setelah menoleh kanan, kembalikan wajah ke posisi tengah terlebih dahulu.' }
            ];
            let stream = null, modelsReady = false, scanning = false, busy = false, step = 0, stable = 0, front = null, lastScan = 0, completed = false, upReady = false;
            function say(t, m) { title.textContent = t; message.textContent = m; }
            function stop() { scanning = false; if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; } video.srcObject = null; }
            function progress() {
                $('progressText').textContent = `${step}/4 tahap`; $('progressBar').style.width = `${step / 4 * 100}%`;
                document.querySelectorAll('.step-card').forEach((card, i) => {
                    const n = card.querySelector('.step-number'), s = card.querySelector('.step-status');
                    if (i < step) { card.className = 'step-card rounded-xl border border-emerald-300 bg-emerald-50 p-3 text-center'; n.className = 'step-number mx-auto flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white'; n.textContent = '✓'; s.textContent = 'Selesai'; }
                    else if (i === step && !completed) { card.className = 'step-card rounded-xl border border-blue-300 bg-blue-50 p-3 text-center'; n.className = 'step-number mx-auto flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white'; n.textContent = i + 1; s.textContent = 'Sedang proses'; }
                    else { s.textContent = 'Menunggu'; }
                });
            }
            async function load() { if (modelsReady) return; if (!window.faceapi) throw new Error('Library pengenalan wajah gagal dimuat.'); await Promise.all([faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl), faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl), faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl)]); modelsReady = true; }
            function getMetrics(landmarks) { const p = landmarks.positions, left = p[36], right = p[45], nose = p[30], width = right.x - left.x; if (Math.abs(width) < 1) return null; const eyeY = (p[37].y + p[38].y + p[43].y + p[44].y) / 4, mouthY = (p[62].y + p[66].y) / 2; return { yaw: (nose.x - left.x) / width, pitch: (nose.y - eyeY) / Math.max(1, mouthY - eyeY) }; }
            function getDelta(m) { return { yaw: m.yaw - front.yaw, pitch: m.pitch - front.pitch }; }
            function pass(m) {
                if (!front || !m) return false; const { yaw, pitch } = getDelta(m);
                // Preview video di-mirror dengan CSS. Face API tetap membaca frame asli,
                // sehingga pemetaan arah fisik kiri/kanan perlu dibalik.
                if (step === 1) return yaw > 0.13;
                if (step === 2) return yaw < -0.13;
                // Gerakan mendongak hanya boleh dinilai setelah kepala kembali ke tengah.
                // Ini mencegah perubahan landmark akibat menoleh kanan terbaca sebagai gerakan atas.
                if (step === 3) return upReady && Math.abs(yaw) < 0.09 && pitch < -0.12;
                return false;
            }
            function advance() { step++; stable = 0; upReady = false; progress(); if (step < 4) say(steps[step].title, steps[step].text); }
            async function loop() {
                if (!scanning || busy) return; busy = true; try {
                    if (Date.now() - lastScan < 120) { busy = false; requestAnimationFrame(loop); return; } lastScan = Date.now();
                    const result = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 })).withFaceLandmarks().withFaceDescriptor();
                    if (!scanning) return; if (!result) { stable = 0; say(steps[step].title, 'Wajah belum terdeteksi. Posisikan wajah di tengah kamera.'); return; }
                    const m = getMetrics(result.landmarks); if (!m) return;
                    if (step === 0) {
                        if (!front) front = m; if (Math.abs(m.yaw - front.yaw) < 0.09 && Math.abs(m.pitch - front.pitch) < 0.12) stable++; else stable = 0;
                        say(steps[0].title, `Pertahankan posisi wajah lurus (${Math.min(stable, 5)}/5).`);
                        if (stable >= 5) {
                            // Simpan descriptor saat wajah masih menghadap depan.
                            descriptorInput.value = JSON.stringify(Array.from(result.descriptor));
                            advance();
                        }
                    } else if (step === 3 && !upReady) {
                        const yawDelta = m.yaw - front.yaw;
                        if (Math.abs(yawDelta) < 0.09) {
                            stable++;
                            say(steps[3].title, `Posisi kepala sudah kembali ke tengah. Tahan sebentar (${Math.min(stable, 5)}/5).`);
                            if (stable >= 5) { upReady = true; stable = 0; say(steps[3].title, 'Sekarang dongakkan kepala ke atas dan tahan sebentar.'); }
                        } else { stable = 0; say(steps[3].title, 'Kembalikan wajah ke posisi tengah setelah menoleh kanan.'); }
                    } else if (pass(m)) {
                        stable++; say(steps[step].title, `Gerakan terdeteksi. Tahan sebentar (${Math.min(stable, 8)}/8).`); if (stable >= 8) {
                            if (step === 3) { completed = true; scanning = false; step = 4; progress(); say('Pendaftaran siap disimpan', 'Data wajah sudah diambil pada tahap awal. Semua gerakan verifikasi selesai. Klik Simpan Data Wajah.'); save.disabled = false; restart.disabled = false; start.disabled = true; stop(); }
                            else advance();
                        }
                    }
                    else { stable = 0; say(steps[step].title, step === 3 ? 'Dongakkan kepala ke atas secara perlahan.' : steps[step].text); }
                } catch (e) { scanning = false; say('Terjadi kesalahan', e.message || 'Gagal membaca wajah. Silakan ulangi.'); restart.disabled = false; } finally { busy = false; if (scanning) requestAnimationFrame(loop); }
            }
            start.addEventListener('click', async () => {
                if (!consent.checked) {
                    say('Persetujuan diperlukan', 'Centang persetujuan pemrosesan data biometrik sebelum mengaktifkan kamera.');
                    syncConsentState();
                    return;
                }
                start.disabled = true;
                try { say('Menyiapkan kamera', 'Memuat model pengenalan wajah...'); await load(); stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false }); video.srcObject = stream; await video.play(); step = 0; stable = 0; front = null; completed = false; upReady = false; descriptorInput.value = ''; save.disabled = true; restart.disabled = true; progress(); say(steps[0].title, steps[0].text); scanning = true; loop(); } catch (e) { stop(); syncConsentState(); say('Kamera gagal diaktifkan', e.message || 'Periksa izin kamera browser.'); } });
            restart.addEventListener('click', () => { stop(); step = 0; stable = 0; front = null; completed = false; upReady = false; descriptorInput.value = ''; save.disabled = true; syncConsentState(); restart.disabled = true; progress(); say('Siap mengulang', 'Tekan Aktifkan Kamera untuk mengulang seluruh tahapan.'); });
            form.addEventListener('submit', e => { if (!completed || !descriptorInput.value) { e.preventDefault(); say('Pendaftaran belum selesai', 'Selesaikan tahap hadap depan, kiri, kanan, kembali ke tengah, dan atas terlebih dahulu.'); } });
            window.addEventListener('beforeunload', stop); progress();
        });
    </script>
@endsection 