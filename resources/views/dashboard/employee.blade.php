@extends('layouts.app')

@section('title', 'Dashboard Karyawan')

@section('content')

@php
        // Pengamanan variabel
        $approvedLeave = $approvedLeave ?? null;

        // Label jenis pengajuan
        $leaveLabels = [
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'cuti' => 'Cuti',
        ];

        $isOnLeave = (bool) $approvedLeave;

        $leaveLabel = $isOnLeave
            ? ($leaveLabels[$approvedLeave->type] ?? ucfirst($approvedLeave->type))
            : null;

        // Status kehadiran
        $statusLabel = $isOnLeave
            ? $leaveLabel
            : match ($attendance?->status) {
                'hadir' => 'Hadir',
                'terlambat' => 'Terlambat',
                default => 'Belum absen',
            };

        $statusClass = $isOnLeave
            ? 'bg-emerald-50 text-emerald-800'
            : ($attendance?->status === 'terlambat'
                ? 'bg-amber-50 text-amber-800'
                : ($attendance?->status === 'hadir'
                    ? 'bg-emerald-50 text-emerald-800'
                    : 'bg-slate-100 text-slate-700'));
    @endphp


    {{-- HEADER DASHBOARD --}}
    <div class="mb-7">
        <div class="text-xs font-bold tracking-[.18em] text-emerald-700 uppercase mb-2">
            Employee workspace
        </div>

        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-slate-900">
            Selamat datang, {{ auth()->user()->name }}
        </h2>

        <p class="text-sm text-slate-600 mt-2">
            Pantau kehadiran dan aktivitas kerjamu dalam satu tempat.
        </p>

    </div>


    {{-- KARTU UTAMA --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">

        {{-- KARTU PRESENSI --}}
        <section class="employee-hero relative overflow-hidden xl:col-span-2 rounded-3xl p-6 md:p-8 text-white shadow-xl">

            <div class="relative z-10">

                {{-- Label --}}
                <div
                    class="inline-flex items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-1.5 text-[10px] font-bold tracking-wider text-white">

                    <span class="h-2 w-2 rounded-full bg-emerald-300"></span>

                    {{ $isOnLeave ? 'INFORMASI IZIN HARI INI' : 'PRESENSI HARI INI' }}

                </div>


                {{-- Judul --}}
                <h3 class="employee-hero-title text-2xl md:text-3xl font-extrabold mt-5 text-white">

                    @if($isOnLeave)
                        Pengajuan {{ $leaveLabel }} Disetujui!
                    @elseif(!$attendance || !$attendance->check_in_at)
                        Sudah siap untuk mulai bekerja?
                    @elseif(!$attendance->check_out_at)
                        Check-in berhasil. Semangat bekerja!
                    @else
                        Kehadiran hari ini sudah lengkap!
                    @endif

                </h3>


                {{-- Deskripsi --}}
                <p class="text-sm leading-relaxed text-white/90 mt-3 max-w-xl">

                    @if($isOnLeave)

                        Pengajuan {{ strtolower($leaveLabel) }} kamu telah disetujui oleh HRD.
                        Kamu tidak perlu melakukan absensi selama periode pengajuan.

                    @else

                        Pastikan GPS aktif dan izinkan akses lokasi pada browser.
                        Absensi hanya dapat dilakukan dari area kantor.

                    @endif

                </p>


                {{-- TOMBOL / INFORMASI --}}
                <div class="mt-7 flex flex-wrap items-center gap-3">

                    @if($isOnLeave)

                        {{-- Informasi periode izin --}}
                        <div class="bg-white/15 border border-white/25 rounded-xl px-5 py-3">

                            <div class="text-[10px] font-bold tracking-wider text-emerald-100">
                                PERIODE {{ strtoupper($leaveLabel) }}
                            </div>

                            <div class="text-sm font-bold text-white mt-1">
                                {{ $approvedLeave->start_date->format('d/m/Y') }}
                                -
                                {{ $approvedLeave->end_date->format('d/m/Y') }}
                            </div>

                        </div>

                        <span class="text-xs text-white/90">
                            ✓ Absensi dinonaktifkan selama periode ini.
                        </span>

                    @elseif(!$attendance || !$attendance->check_in_at)

                        {{-- CHECK IN DENGAN VERIFIKASI WAJAH --}}
                        @if(!is_array(auth()->user()->face_descriptor))
                            <div class="rounded-xl border border-white/25 bg-white/15 px-5 py-3 text-sm font-semibold text-white">
                                Data wajah belum didaftarkan. Silakan hubungi HRD.
                            </div>
                        @else
                            <a href="{{ route('face.scan', 'check-in') }}" class="attendance-action-btn">
                                <span aria-hidden="true">◎</span>
                                Scan wajah & Check-in
                            </a>
                        @endif

                        <span class="text-xs text-white/80">
                            Setelah kamera aktif, scan berjalan otomatis. Verifikasi wajah dan GPS diperlukan untuk absensi
                            masuk.
                        </span>

                    @elseif(!$attendance->check_out_at)

                        {{-- CHECK OUT DENGAN VERIFIKASI WAJAH --}}
                        @if(!is_array(auth()->user()->face_descriptor))
                            <div class="rounded-xl border border-white/25 bg-white/15 px-5 py-3 text-sm font-semibold text-white">
                                Data wajah belum didaftarkan. Silakan hubungi HRD.
                            </div>
                        @else
                            <a href="{{ route('face.scan', 'check-out') }}" class="attendance-action-btn">
                                <span aria-hidden="true">↗</span>
                                Scan wajah & Check-out
                            </a>
                        @endif

                        <span class="text-xs text-white/80">
                            Setelah kamera aktif, scan berjalan otomatis. Verifikasi wajah dan GPS diperlukan untuk absensi
                            pulang.
                        </span>

                    @else

                        {{-- ABSENSI SELESAI --}}
                        <div
                            class="inline-flex items-center gap-2 rounded-xl bg-white/15 border border-white/25 px-5 py-3 text-sm font-bold text-white">

                            <span class="text-emerald-200">✓</span>
                            Absensi hari ini selesai

                        </div>

                    @endif

                </div>


                {{-- INFORMASI GPS --}}
                @unless($isOnLeave)
                    <p class="location-hint hidden mt-4 text-xs text-white bg-black/20 rounded-lg px-3 py-2" role="status"
                        aria-live="polite">
                    </p>
                @endunless

            </div>

            {{-- DEKORASI BACKGROUND --}}
            <div class="hero-orb hero-orb-one"></div>
            <div class="hero-orb hero-orb-two"></div>

        </section>


        {{-- KARTU STATUS HARI INI --}}
        <section class="rounded-3xl bg-white border border-slate-200 p-6 shadow-sm">

            <div class="flex items-center justify-between">

                <div>
                    <div class="text-xs font-bold tracking-wider text-slate-500">
                        STATUS HARI INI
                    </div>

                    <p class="text-xs text-slate-400 mt-1">
                        Ringkasan kehadiran
                    </p>
                </div>

                <span class="h-11 w-11 rounded-xl bg-emerald-50 text-emerald-800 grid place-items-center text-xl">
                    {{ $isOnLeave ? '✓' : '◷' }}
                </span>

            </div>


            {{-- LABEL STATUS --}}
            <div class="mt-5">

                <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-bold {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>

            </div>


            <p class="text-xs text-slate-500 mt-3">
                {{ now()->translatedFormat('l, d F Y') }}
            </p>


            {{-- JAM MASUK DAN PULANG --}}
            <div class="mt-6 grid grid-cols-2 gap-3">

                <div class="rounded-xl bg-emerald-50 p-3">

                    <div class="text-[10px] font-bold tracking-wider text-emerald-800">
                        CHECK-IN
                    </div>

                    <div class="text-xl font-extrabold text-slate-900 mt-2">
                        {{ $attendance?->check_in_at?->format('H:i') ?? '--:--' }}
                    </div>

                </div>


                <div class="rounded-xl bg-slate-100 p-3">

                    <div class="text-[10px] font-bold tracking-wider text-slate-600">
                        CHECK-OUT
                    </div>

                    <div class="text-xl font-extrabold text-slate-900 mt-2">
                        {{ $attendance?->check_out_at?->format('H:i') ?? '--:--' }}
                    </div>

                </div>

            </div>


            @if($isOnLeave)

                <div class="mt-4 rounded-xl bg-emerald-50 p-3">

                    <p class="text-xs text-emerald-800 leading-relaxed">
                        Pengajuan {{ strtolower($leaveLabel) }} kamu sudah disetujui HRD.
                        Tidak perlu melakukan absensi hari ini.
                    </p>

                </div>

            @endif

        </section>

    </div>


    {{-- RIWAYAT ABSENSI --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 md:p-6 shadow-sm">

        {{-- HEADER RIWAYAT --}}
        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">

            <div>

                <h3 class="font-bold text-base text-slate-900">
                    Riwayat Absensi Terbaru
                </h3>

                <p class="text-xs text-slate-500 mt-1">
                    Rekap waktu masuk dan pulangmu.
                </p>

            </div>

            <a href="{{ route('attendance.index') }}"
                class="text-xs font-bold text-emerald-700 hover:text-emerald-900 transition">

                Lihat semua →

            </a>

        </div>


        {{-- TABEL --}}
        <div class="overflow-x-auto">

            <table class="w-full text-sm">

                <thead>

                    <tr class="text-xs text-slate-500 bg-slate-50">

                        <th class="text-left px-4 py-3 font-bold">
                            TANGGAL
                        </th>

                        <th class="text-center px-4 py-3 font-bold">
                            MASUK
                        </th>

                        <th class="text-center px-4 py-3 font-bold">
                            PULANG
                        </th>

                        <th class="text-center px-4 py-3 font-bold">
                            STATUS
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse($recent as $item)

                        <tr class="border-t border-slate-100 hover:bg-slate-50 transition">

                            <td class="font-semibold text-slate-800 px-4 py-4">
                                {{ $item->attendance_date->format('d/m/Y') }}
                            </td>


                            <td class="text-center text-slate-700 px-4 py-4">
                                {{ $item->check_in_at?->format('H:i') ?? '-' }}
                            </td>


                            <td class="text-center text-slate-700 px-4 py-4">
                                {{ $item->check_out_at?->format('H:i') ?? '-' }}
                            </td>


                            <td class="text-center px-4 py-4">

                                @if($item->status === 'terlambat')

                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold bg-amber-50 text-amber-800">
                                        Terlambat
                                    </span>

                                @else

                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold bg-emerald-50 text-emerald-800">
                                        Hadir
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="4" class="py-9 text-center text-slate-500">
                                Belum ada data absensi.
                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

@endsection