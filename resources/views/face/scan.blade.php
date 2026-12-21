@extends('layouts.app')

@section('title', $mode === 'check-in' ? 'Scan Wajah Check-in' : 'Scan Wajah Check-out')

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
        <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Absensi dengan verifikasi wajah</p>
        <h2 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $mode === 'check-in' ? 'Scan wajah untuk Check-in' : 'Scan wajah untuk Check-out' }}</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Hadapkan wajah ke kamera. Setelah wajah cocok, sistem selalu meminta satu gerakan kepala acak (kiri, kanan, atau atas) pada setiap check-in dan check-out.</p>

        <div class="mt-6 overflow-hidden rounded-2xl bg-slate-950">
            <video id="faceVideo" autoplay muted playsinline class="aspect-video w-full object-cover"></video>
        </div>

        <div class="mt-4 rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Status pemeriksaan</p>
            <h3 id="challengeTitle" class="mt-2 text-lg font-extrabold text-slate-900">Belum dimulai</h3>
            <p id="challengeDescription" class="mt-1 text-sm text-slate-600">Aktifkan kamera untuk memulai pemeriksaan wajah.</p>
        </div>

        <div class="mt-4 flex items-center gap-2 text-sm text-slate-600">
            <span id="scanIndicator" class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
            <span id="faceMessage" role="status" aria-live="polite">Tekan Aktifkan Kamera untuk memulai.</span>
        </div>

        <form id="attendanceFaceForm" method="POST" action="{{ $mode === 'check-in' ? route('attendance.checkin') : route('attendance.checkout') }}" class="mt-5 flex flex-wrap gap-3">
            @csrf
            <input type="hidden" name="face_descriptor" id="faceDescriptor">
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">
            <input type="hidden" name="liveness_token" id="livenessToken">
            <button type="button" id="startCamera" class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-700">Aktifkan Kamera & Mulai Scan</button>
            <a href="{{ route('dashboard') }}" id="cancelScan" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Batal</a>
        </form>
        <p class="mt-5 text-xs leading-5 text-slate-500">Pemeriksaan gerakan ini merupakan lapisan perlindungan dasar, bukan jaminan anti-spoofing. Pemeriksaan gerakan berjalan di browser dan masih dapat dimanipulasi oleh klien teknis.</p>
    </section>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = id => document.getElementById(id);
    const video = $('faceVideo');
    const message = $('faceMessage');
    const indicator = $('scanIndicator');
    const title = $('challengeTitle');
    const description = $('challengeDescription');
    const startButton = $('startCamera');
    const form = $('attendanceFaceForm');
    const mode = @json($mode);
    const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model/';

    let stream = null;
    let modelsReady = false;
    let scanning = false;
    let busy = false;
    let lastScanAt = 0;
    let baseline = null;
    let challengeAction = null;
    let challengeToken = '';
    let stableFrames = 0;
    let challengeFrames = 0;
    let finalDescriptor = null;
    let stage = 'detect'; // detect -> challenge -> submit

    function setStatus(text, color = 'bg-slate-300') {
        message.textContent = text;
        indicator.className = `h-2.5 w-2.5 rounded-full ${color}`;
    }

    function stopCamera() {
        scanning = false;
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        video.srcObject = null;
    }

    async function loadModels() {
        if (modelsReady) return;
        if (!window.faceapi) throw new Error('Library pengenalan wajah gagal dimuat. Periksa koneksi internet.');
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
            faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl)
        ]);
        modelsReady = true;
    }

    function getMetrics(landmarks) {
        const p = landmarks.positions;
        const leftEye = p[36];
        const rightEye = p[45];
        const nose = p[30];
        const eyeWidth = rightEye.x - leftEye.x;
        if (Math.abs(eyeWidth) < 1) return null;
        const eyeY = (p[37].y + p[38].y + p[43].y + p[44].y) / 4;
        const mouthY = (p[62].y + p[66].y) / 2;
        const faceHeight = Math.max(1, mouthY - eyeY);
        return {
            yaw: (nose.x - leftEye.x) / eyeWidth,
            pitch: (nose.y - eyeY) / faceHeight
        };
    }

    async function postJson(url, body = {}) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!csrf) throw new Error('Token CSRF tidak ditemukan. Periksa meta csrf-token pada layout.');
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(body)
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || `Permintaan gagal (${response.status}).`);
        return data;
    }

    async function evaluateFace(descriptor) {
        title.textContent = 'Memeriksa kecocokan wajah';
        description.textContent = 'Membandingkan wajah dengan data yang terdaftar.';
        setStatus('Memeriksa kecocokan wajah...', 'bg-amber-500');
        // Server menghitung ulang jarak descriptor. Hasil dari browser tidak menjadi keputusan akhir.
        await postJson(`/face/${mode}/evaluate`, { descriptor: JSON.stringify(descriptor) });
    }

    async function createRandomChallenge() {
        const data = await postJson(`/face/liveness/${mode}/challenge`);
        if (!data.token || !Array.isArray(data.actions) || !data.actions[0]) {
            throw new Error('Server tidak memberikan instruksi challenge yang valid.');
        }
        challengeToken = data.token;
        challengeAction = data.actions[0];
        $('livenessToken').value = challengeToken;
        const labels = {
            left: ['Tolehkan kepala ke kiri', 'Putar kepala perlahan ke kiri Anda.'],
            right: ['Tolehkan kepala ke kanan', 'Putar kepala perlahan ke kanan Anda.'],
            up: ['Arahkan wajah ke atas', 'Angkat dagu dan arahkan wajah sedikit ke atas.']
        };
        title.textContent = labels[challengeAction][0];
        description.textContent = `${labels[challengeAction][1]} Tahan posisi sebentar sampai terdeteksi.`;
        setStatus('Wajah cocok. Pemeriksaan gerakan wajib sedang berlangsung.', 'bg-amber-500');
        stage = 'challenge';
        challengeFrames = 0;
    }

    function actionDetected(metrics) {
        if (!baseline || !metrics) return false;
        const yawDelta = metrics.yaw - baseline.yaw;
        const pitchDelta = metrics.pitch - baseline.pitch;
        // Preview video di-mirror dengan CSS, tetapi Face API membaca frame asli.
        // Karena itu pemetaan kiri/kanan untuk gerakan fisik dibalik.
        if (challengeAction === 'left') return yawDelta > 0.13;
        if (challengeAction === 'right') return yawDelta < -0.13;
        if (challengeAction === 'up') return pitchDelta < -0.12;
        return false;
    }

    async function getLocationAndSubmit() {
        if (!navigator.geolocation) throw new Error('Browser tidak mendukung GPS.');
        setStatus('Mengambil lokasi GPS...', 'bg-amber-500');
        title.textContent = 'Gerakan terdeteksi';
        description.textContent = 'Mengambil lokasi untuk validasi absensi...';
        const position = await new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(
                resolve,
                error => {
                    const errors = {
                        1: 'Izin lokasi ditolak. Aktifkan izin lokasi browser.',
                        2: 'Lokasi tidak ditemukan. Periksa GPS perangkat.',
                        3: 'Pengambilan lokasi terlalu lama. Silakan coba lagi.'
                    };
                    reject(new Error(errors[error.code] || 'Gagal mengambil lokasi.'));
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
            );
        });
        $('latitude').value = position.coords.latitude;
        $('longitude').value = position.coords.longitude;
        $('faceDescriptor').value = JSON.stringify(finalDescriptor);
        setStatus('Mengirim data absensi untuk validasi server...', 'bg-emerald-500');
        stopCamera();
        startButton.disabled = true;
        HTMLFormElement.prototype.submit.call(form);
    }

    async function scanLoop() {
        if (!scanning || busy) return;
        busy = true;
        try {
            const now = Date.now();
            if (now - lastScanAt < 180) return;
            lastScanAt = now;
            const result = await faceapi
                .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 }))
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!scanning) return;
            if (!result) {
                stableFrames = 0;
                if (stage === 'challenge') challengeFrames = 0;
                setStatus('Posisikan wajah di tengah kamera dan pastikan pencahayaan cukup.', 'bg-amber-500');
                return;
            }

            const currentMetrics = getMetrics(result.landmarks);
            if (!currentMetrics) return;
            stableFrames++;
            if (stableFrames < 4) {
                setStatus('Wajah terdeteksi. Pertahankan posisi...', 'bg-emerald-500');
                return;
            }

            const descriptor = Array.from(result.descriptor);
            if (stage === 'detect') {
                // Jangan meminta gerakan sebelum server menyatakan wajah cocok.
                await evaluateFace(descriptor);
                baseline = currentMetrics;
                finalDescriptor = descriptor;
                await createRandomChallenge(); // selalu dilakukan untuk setiap absensi
                stableFrames = 0;
                return;
            }

            if (stage === 'challenge') {
                if (actionDetected(currentMetrics)) {
                    challengeFrames++;
                    setStatus(`Gerakan terdeteksi. Tahan posisi (${challengeFrames}/5)...`, 'bg-emerald-500');
                    if (challengeFrames >= 5) {
                        finalDescriptor = descriptor;
                        stage = 'submit';
                        scanning = false;
                        await getLocationAndSubmit();
                        return;
                    }
                } else {
                    challengeFrames = 0;
                    setStatus('Ikuti instruksi gerakan yang muncul pada layar.', 'bg-amber-500');
                }
            }
        } catch (error) {
            scanning = false;
            stopCamera();
            startButton.disabled = false;
            title.textContent = 'Pemeriksaan belum berhasil';
            description.textContent = 'Periksa pesan kesalahan, lalu coba kembali.';
            setStatus(error.message || 'Scan gagal. Silakan coba lagi.', 'bg-rose-500');
        } finally {
            busy = false;
            if (scanning) requestAnimationFrame(scanLoop);
        }
    }

    startButton.addEventListener('click', async () => {
        startButton.disabled = true;
        try {
            setStatus('Memuat model pengenalan wajah...', 'bg-amber-500');
            await loadModels();
            if (!navigator.mediaDevices?.getUserMedia) throw new Error('Browser tidak mendukung akses kamera. Gunakan localhost atau HTTPS.');
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
            video.srcObject = stream;
            await new Promise((resolve, reject) => {
                if (video.readyState >= 2) return resolve();
                video.onloadedmetadata = () => video.play().then(resolve).catch(reject);
                video.onerror = () => reject(new Error('Video kamera gagal dimuat.'));
            });
            await video.play();
            baseline = null;
            challengeAction = null;
            challengeToken = '';
            stableFrames = 0;
            challengeFrames = 0;
            finalDescriptor = null;
            stage = 'detect';
            $('livenessToken').value = '';
            $('faceDescriptor').value = '';
            title.textContent = 'Mendeteksi wajah';
            description.textContent = 'Hadapkan wajah ke kamera dan pertahankan posisi. Setelah wajah cocok, ikuti satu instruksi gerakan acak.';
            scanning = true;
            setStatus('Kamera aktif. Posisikan wajah di tengah.', 'bg-emerald-500');
            scanLoop();
        } catch (error) {
            stopCamera();
            startButton.disabled = false;
            title.textContent = 'Kamera tidak dapat dimulai';
            description.textContent = 'Periksa izin kamera dan koneksi pemuatan model.';
            setStatus(error.message || 'Kamera tidak dapat diakses.', 'bg-rose-500');
        }
    });

    window.addEventListener('beforeunload', stopCamera);
});
</script>
@endsection
