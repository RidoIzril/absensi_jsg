
@extends('layouts.app')

@section('title', 'Pengajuan Izin & Cuti')

@section('content')

<div class="grid lg:grid-cols-3 gap-5">

    {{-- FORM PENGAJUAN KARYAWAN --}}
    @if(auth()->user()->role === 'karyawan')

        <div class="bg-white rounded-2xl border border-slate-200 p-6 h-fit shadow-sm">

            <div class="mb-5">
                <h3 class="font-bold text-slate-900 text-lg">
                    Buat Pengajuan
                </h3>

                <p class="text-xs text-slate-500 mt-1">
                    Isi formulir pengajuan izin, sakit, atau cuti.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('leaves.store') }}"
                enctype="multipart/form-data"
                class="space-y-4"
            >

                @csrf

                {{-- JENIS PENGAJUAN --}}
                <label class="block text-sm font-semibold text-slate-700">

                    Jenis Pengajuan

                    <select
                        name="type"
                        id="leave_type"
                        required
                        class="mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
                    >
                        <option value="izin" @selected(old('type') === 'izin')>
                            Izin
                        </option>

                        <option value="sakit" @selected(old('type') === 'sakit')>
                            Sakit
                        </option>

                        <option value="cuti" @selected(old('type') === 'cuti')>
                            Cuti
                        </option>
                    </select>

                </label>

                {{-- TANGGAL MULAI --}}
                <label class="block text-sm font-semibold text-slate-700">

                    Tanggal Mulai

                    <input
                        type="date"
                        name="start_date"
                        value="{{ old('start_date') }}"
                        required
                        class="mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
                    >

                </label>

                {{-- TANGGAL SELESAI --}}
                <label class="block text-sm font-semibold text-slate-700">

                    Tanggal Selesai

                    <input
                        type="date"
                        name="end_date"
                        value="{{ old('end_date') }}"
                        required
                        class="mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
                    >

                </label>

                {{-- ALASAN --}}
                <label class="block text-sm font-semibold text-slate-700">

                    Alasan Pengajuan

                    <textarea
                        name="reason"
                        required
                        rows="4"
                        maxlength="1000"
                        placeholder="Tuliskan alasan pengajuan..."
                        class="mt-2 w-full border border-slate-200 rounded-xl p-3 text-sm"
                    >{{ old('reason') }}</textarea>

                </label>

                {{-- UPLOAD SURAT DOKTER --}}
                <div
                    id="doctor_letter_section"
                    class="{{ old('type') === 'sakit' ? '' : 'hidden' }}"
                >

                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">

                        <div class="flex items-start gap-2 mb-3">

                            <div>
                                <p class="font-bold text-sm text-amber-900">
                                    Surat Keterangan Dokter
                                    <span class="text-red-600">*</span>
                                </p>

                                <p class="text-xs text-amber-800 mt-1">
                                    Wajib dilampirkan untuk pengajuan sakit.
                                </p>
                            </div>

                        </div>

                        <input
                            type="file"
                            name="doctor_letter"
                            id="doctor_letter"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-xs text-slate-700
                                   file:mr-3 file:rounded-lg file:border-0
                                   file:bg-emerald-700 file:px-3 file:py-2
                                   file:text-white file:font-semibold
                                   hover:file:bg-emerald-800"
                        >

                        <p class="text-xs text-slate-500 mt-2">
                            Format PDF, JPG, JPEG, PNG. Maksimal 5 MB.
                        </p>

                    </div>

                    @error('doctor_letter')
                        <p class="text-xs text-red-600 mt-2">
                            {{ $message }}
                        </p>
                    @enderror

                </div>

                {{-- TOMBOL KIRIM --}}
                <button
                    type="submit"
                    class="bg-emerald-700 hover:bg-emerald-800
                           text-white rounded-xl px-4 py-3 w-full
                           font-semibold text-sm transition"
                >
                    Kirim Pengajuan
                </button>

            </form>

        </div>

    @endif


    {{-- DAFTAR PENGAJUAN --}}
    <div class="{{ auth()->user()->role === 'karyawan' ? 'lg:col-span-2' : 'lg:col-span-3' }}
                bg-white rounded-2xl border border-slate-200
                p-5 md:p-6 shadow-sm">

        {{-- HEADER --}}
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">

            <div>
                <h3 class="font-bold text-slate-900 text-lg">
                    Daftar Pengajuan
                </h3>

                <p class="text-xs text-slate-500 mt-1">

                    @if(request()->boolean('active_today'))

                        Pengajuan disetujui yang mencakup hari ini.

                    @elseif(request('status') === 'menunggu')

                        Pengajuan yang menunggu persetujuan.

                    @else

                        Riwayat pengajuan izin, sakit, dan cuti.

                    @endif

                </p>
            </div>

            {{-- FILTER ADMIN / HRD --}}
            @if(auth()->user()->isManagement())

                <form method="GET" class="flex flex-wrap gap-2">

                    <select
                        name="status"
                        class="border border-slate-200 rounded-lg px-3 py-2 text-xs"
                    >

                        <option value="">Semua status</option>

                        <option
                            value="menunggu"
                            @selected(request('status') === 'menunggu')
                        >
                            Menunggu
                        </option>

                        <option
                            value="disetujui"
                            @selected(request('status') === 'disetujui')
                        >
                            Disetujui
                        </option>

                        <option
                            value="ditolak"
                            @selected(request('status') === 'ditolak')
                        >
                            Ditolak
                        </option>

                    </select>

                    <button class="bg-slate-800 text-white rounded-lg px-3 py-2 text-xs">
                        Filter
                    </button>

                    <a
                        href="{{ route('leaves.index') }}"
                        class="border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-600"
                    >
                        Reset
                    </a>

                </form>

            @endif

        </div>


        {{-- RIWAYAT --}}
        <div class="space-y-4">

            @forelse($requests as $r)

                <div class="border border-slate-200 rounded-xl p-4 hover:border-slate-300 transition">

                    {{-- NAMA DAN STATUS --}}
                    <div class="flex flex-wrap justify-between items-center gap-2">

                        <div>
                            <b class="text-slate-800 text-sm">
                                {{ $r->user->name }}
                            </b>

                            <span class="text-slate-400">·</span>

                            <span class="capitalize text-sm font-semibold text-slate-700">
                                {{ $r->type }}
                            </span>
                        </div>

                        <span class="text-xs capitalize rounded-full px-3 py-1 font-semibold

                            {{ $r->status === 'disetujui'
                                ? 'bg-emerald-50 text-emerald-800'
                                : ($r->status === 'ditolak'
                                    ? 'bg-rose-50 text-rose-800'
                                    : 'bg-amber-50 text-amber-800') }}">

                            {{ $r->status }}

                        </span>

                    </div>


                    {{-- TANGGAL DAN DEPARTEMEN --}}
                    <div class="text-xs text-slate-500 mt-2">

                        {{ $r->start_date->format('d/m/Y') }}
                        –
                        {{ $r->end_date->format('d/m/Y') }}

                        @if(auth()->user()->isManagement())

                            · {{ $r->user->department?->name ?? 'Tanpa departemen' }}

                        @endif

                    </div>


                    {{-- ALASAN --}}
                    <div class="mt-3">

                        <p class="text-xs font-semibold text-slate-500 mb-1">
                            Alasan Pengajuan
                        </p>

                        <p class="text-sm text-slate-700">
                            {{ $r->reason }}
                        </p>

                    </div>


                    {{-- LAMPIRAN SURAT DOKTER --}}
                    @if($r->doctor_letter_path)

                        <div class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 p-3">

                            <div class="flex flex-wrap items-center justify-between gap-3">

                                <div class="flex items-center gap-3">

                                    <div class="w-10 h-10 rounded-lg bg-white flex items-center justify-center text-emerald-700">
                                        <span class="text-lg">▤</span>
                                    </div>

                                    <div>
                                        <p class="text-sm font-bold text-slate-800">
                                            Surat Keterangan Dokter
                                        </p>

                                        <p class="text-xs text-slate-500 mt-1">
                                            Lampiran pengajuan sakit
                                        </p>
                                    </div>

                                </div>

                                <a
                                    href="{{ route('leaves.attachment', $r) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2 bg-white border border-emerald-200
                                           text-emerald-700 rounded-lg px-3 py-2 text-xs font-bold
                                           hover:bg-emerald-100 transition"
                                >
                                    ↗ Lihat Surat
                                </a>

                            </div>

                        </div>

                    @elseif($r->type === 'sakit')

                        <p class="mt-3 text-xs text-rose-600">
                            Lampiran surat dokter belum tersedia.
                        </p>

                    @endif


                    {{-- FORM PERSETUJUAN --}}
                    @if(auth()->user()->isManagement() && $r->status === 'menunggu')

                        <form
                            method="POST"
                            action="{{ route('leaves.review', $r) }}"
                            class="flex flex-wrap gap-2 mt-4 pt-4 border-t border-slate-100"
                        >

                            @csrf
                            @method('PATCH')

                            <input
                                name="review_note"
                                placeholder="Catatan HRD (opsional)"
                                class="flex-1 min-w-40 border border-slate-200 rounded-lg px-3 py-2 text-sm"
                            >

                            <button
                                name="status"
                                value="disetujui"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg px-4 py-2 text-sm font-semibold"
                            >
                                Setujui
                            </button>

                            <button
                                name="status"
                                value="ditolak"
                                class="bg-rose-600 hover:bg-rose-700 text-white rounded-lg px-4 py-2 text-sm font-semibold"
                            >
                                Tolak
                            </button>

                        </form>

                    @elseif($r->review_note)

                        <div class="mt-3 pt-3 border-t border-slate-100">

                            <p class="text-xs text-slate-500">
                                <b>Catatan HRD:</b>
                                {{ $r->review_note }}
                            </p>

                        </div>

                    @endif

                </div>

            @empty

                <div class="py-12 text-center">

                    <div class="text-3xl text-slate-300 mb-3">
                        ▤
                    </div>

                    <p class="text-sm font-semibold text-slate-600">
                        Tidak ada pengajuan untuk filter tersebut.
                    </p>

                    <p class="text-xs text-slate-400 mt-1">
                        Data pengajuan akan muncul di sini.
                    </p>

                </div>

            @endforelse

        </div>


        {{-- PAGINATION --}}
        <div class="mt-5">
            {{ $requests->links() }}
        </div>

    </div>

</div>


{{-- JAVASCRIPT UPLOAD SURAT DOKTER --}}
@if(auth()->user()->role === 'karyawan')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const typeSelect = document.getElementById('leave_type');
    const section = document.getElementById('doctor_letter_section');
    const fileInput = document.getElementById('doctor_letter');

    function toggleDoctorLetter() {

        const isSick = typeSelect.value === 'sakit';

        section.classList.toggle('hidden', !isSick);

        fileInput.required = isSick;

        if (!isSick) {
            fileInput.value = '';
        }
    }

    typeSelect.addEventListener('change', toggleDoctorLetter);

    toggleDoctorLetter();

});
</script>

@endif

@endsection
