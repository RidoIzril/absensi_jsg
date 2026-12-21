@extends('layouts.app')

@section('title', 'Pendaftaran Wajah')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="mb-5">
            <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Verifikasi identitas</p>
            <h2 class="mt-2 text-2xl font-extrabold text-slate-900">Daftarkan wajah</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Posisikan wajah di tengah kamera dan pastikan pencahayaan cukup. Sistem menyimpan representasi numerik wajah terenkripsi, bukan foto selfie.
            </p>
        </div>

        @if($hasFace)
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                Wajah sudah terdaftar. Jika mendaftarkan ulang, data wajah lama akan diganti.
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl bg-slate-950">
            <video id="faceVideo" autoplay muted playsinline class="aspect-video w-full object-cover"></video>
        </div>

        <p id="faceMessage" class="mt-3 text-sm text-slate-600" role="status" aria-live="polite">
            Tekan tombol Aktifkan Kamera untuk memulai.
        </p>

        <form id="faceRegisterForm" method="POST" action="{{ route('face.store') }}" class="mt-5 flex flex-wrap gap-3">
            @csrf
            <input type="hidden" name="descriptor" id="faceDescriptor">
            <label class="basis-full flex items-start gap-2 text-xs leading-5 text-slate-600">
                <input type="checkbox" name="biometric_consent" value="1" required class="mt-1 rounded border-slate-300">
                <span>Saya menyetujui pendaftaran dan pemrosesan data biometrik wajah untuk verifikasi absensi. Saya memahami data ini dapat dihapus melalui halaman ini.</span>
            </label>
            <button type="button" id="startCamera" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-700">
                Aktifkan Kamera
            </button>
            <button type="button" id="captureFace" disabled class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-40">
                Ambil Data Wajah
            </button>
            <button type="submit" id="saveFace" disabled class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-500 disabled:cursor-not-allowed disabled:opacity-40">
                Simpan Pendaftaran
            </button>
        </form>

        @if($hasFace)
            <form method="POST" action="{{ route('face.destroy') }}" class="mt-3" onsubmit="return confirm('Hapus data wajah? Anda tidak dapat melakukan absensi sebelum mendaftar ulang.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold text-rose-600 hover:text-rose-700">Hapus data wajah</button>
            </form>
        @endif

        <p class="mt-5 text-xs leading-5 text-slate-500">
            Catatan privasi: pendaftaran wajah adalah data biometrik. Gunakan hanya dengan persetujuan karyawan dan kebijakan retensi/penghapusan data yang jelas.
        </p>
    </section>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const video = document.getElementById('faceVideo');
    const message = document.getElementById('faceMessage');
    const startButton = document.getElementById('startCamera');
    const captureButton = document.getElementById('captureFace');
    const saveButton = document.getElementById('saveFace');
    const descriptorInput = document.getElementById('faceDescriptor');
    let stream = null;
    let modelsReady = false;

    const modelUrl = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model/';

    async function loadModels() {
        if (modelsReady) return;
        if (!window.faceapi) throw new Error('Library pengenalan wajah belum berhasil dimuat. Periksa koneksi internet.');
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
            faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
        ]);
        modelsReady = true;
    }

    startButton.addEventListener('click', async () => {
        try {
            message.textContent = 'Memuat model pengenalan wajah...';
            startButton.disabled = true;
            await loadModels();
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = stream;
            await video.play();
            captureButton.disabled = false;
            message.textContent = 'Kamera aktif. Posisikan wajah di tengah dan lihat ke kamera.';
        } catch (error) {
            message.textContent = error.message || 'Kamera tidak dapat diakses. Izinkan akses kamera dan gunakan HTTPS atau localhost.';
            startButton.disabled = false;
        }
    });

    captureButton.addEventListener('click', async () => {
        try {
            const result = await faceapi
                .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!result) {
                message.textContent = 'Wajah belum terdeteksi. Hadapkan wajah ke kamera dan coba lagi.';
                return;
            }

            descriptorInput.value = JSON.stringify(Array.from(result.descriptor));
            saveButton.disabled = false;
            message.textContent = 'Wajah berhasil dipindai. Tekan Simpan Pendaftaran.';
        } catch (error) {
            message.textContent = 'Gagal membaca wajah. Silakan coba kembali.';
        }
    });

    document.getElementById('faceRegisterForm').addEventListener('submit', (event) => {
        if (!descriptorInput.value) {
            event.preventDefault();
            message.textContent = 'Pindai wajah terlebih dahulu sebelum menyimpan.';
        }
    });

    window.addEventListener('beforeunload', () => stream?.getTracks().forEach(track => track.stop()));
});
</script>
@endsection
