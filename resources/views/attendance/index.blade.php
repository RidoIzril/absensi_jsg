@extends('layouts.app')

@section('title', 'Data Absensi')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
    <div>
        <div class="text-xs font-bold tracking-widest text-emerald-700 uppercase mb-2">Attendance records</div>
        <h2 class="text-2xl font-extrabold text-slate-900">Data Absensi</h2>
        <p class="text-sm text-slate-600 mt-1">Lihat, filter, dan unduh catatan kehadiran karyawan.</p>
    </div>

    <a href="{{ route('attendance.export', request()->query()) }}"
       class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-3 text-sm font-bold shadow-sm transition">
        <span aria-hidden="true">⇩</span>
        Export Excel
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-5 md:p-6 shadow-sm">
    <form method="GET" action="{{ route('attendance.index') }}"
          class="flex flex-wrap items-end gap-3 mb-5">

        <label class="text-xs font-semibold text-slate-600">
            Tanggal
            <input type="date" name="date" value="{{ request('date') }}"
                   class="block mt-1 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-800">
        </label>

        <label class="text-xs font-semibold text-slate-600">
            Bulan
            <select name="month"
                    class="block mt-1 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-800">
                <option value="">Semua bulan</option>
                @foreach(range(1, 12) as $month)
                    <option value="{{ $month }}" @selected((string) request('month') === (string) $month)>
                        {{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="text-xs font-semibold text-slate-600">
            Tahun
            <select name="year"
                    class="block mt-1 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-800">
                <option value="">Semua tahun</option>
                @foreach(($availableYears ?? range(now()->year + 1, now()->year - 5)) as $year)
                    <option value="{{ $year }}" @selected((string) request('year') === (string) $year)>
                        {{ $year }}
                    </option>
                @endforeach
            </select>
        </label>

        @if(auth()->user()->isManagement())
            <label class="text-xs font-semibold text-slate-600">
                Status
                <select name="status"
                        class="block mt-1 border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-800">
                    <option value="">Semua status</option>
                    <option value="hadir" @selected(request('status') === 'hadir')>Hadir / Tepat waktu</option>
                    <option value="terlambat" @selected(request('status') === 'terlambat')>Terlambat</option>
                </select>
            </label>
        @endif

        <button type="submit"
                class="bg-slate-800 hover:bg-slate-900 text-white rounded-xl px-4 py-2.5 text-sm font-semibold">
            Terapkan
        </button>

        <a href="{{ route('attendance.index') }}"
           class="border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl px-4 py-2.5 text-sm">
            Reset
        </a>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <p class="text-xs text-slate-500">
            Menampilkan {{ $attendances->firstItem() ?? 0 }}–{{ $attendances->lastItem() ?? 0 }}
            dari {{ $attendances->total() }} data absensi.
        </p>
        <p class="text-xs text-slate-500">Export mengikuti filter yang sedang dipilih.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="text-left px-3 py-3">Karyawan</th>
                    <th class="text-left px-3 py-3">Departemen</th>
                    <th class="text-center px-3 py-3">Tanggal</th>
                    <th class="text-center px-3 py-3">Masuk</th>
                    <th class="text-center px-3 py-3">Pulang</th>
                    <th class="text-center px-3 py-3">Status</th>
                    <th class="text-center px-3 py-3">Jarak GPS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $a)
                    <tr class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-3 py-4">
                            <div class="font-semibold text-slate-800">{{ $a->user->name }}</div>
                            <div class="text-xs text-slate-500 mt-1">{{ $a->user->email }}</div>
                        </td>
                        <td class="px-3 py-4 text-slate-600">{{ $a->user->department?->name ?? '-' }}</td>
                        <td class="px-3 py-4 text-center text-slate-700">{{ $a->attendance_date->format('d/m/Y') }}</td>
                        <td class="px-3 py-4 text-center font-semibold text-slate-800">{{ $a->check_in_at?->format('H:i') ?? '-' }}</td>
                        <td class="px-3 py-4 text-center text-slate-700">{{ $a->check_out_at?->format('H:i') ?? '-' }}</td>
                        <td class="px-3 py-4 text-center">
                            @if($a->status === 'terlambat')
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold bg-amber-50 text-amber-800">Terlambat</span>
                            @else
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold bg-emerald-50 text-emerald-800">Hadir</span>
                            @endif
                        </td>
                        <td class="px-3 py-4 text-center text-slate-600">
                            {{ $a->check_in_distance !== null ? $a->check_in_distance.' m' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-500">
                            Data absensi belum tersedia untuk filter tersebut.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination bernomor; query filter tetap dibawa saat berpindah halaman. --}}
    @if($attendances->hasPages())
        @php
            $currentPage = $attendances->currentPage();
            $lastPage = $attendances->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp

        <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                Halaman {{ $currentPage }} dari {{ $lastPage }}
            </p>

            <nav class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
                {{-- Sebelumnya --}}
                @if($attendances->onFirstPage())
                    <span class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-sm text-slate-300 cursor-not-allowed">
                        &laquo;
                    </span>
                @else
                    <a href="{{ $attendances->previousPageUrl() }}"
                       class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50">
                        &laquo;
                    </a>
                @endif

                {{-- Halaman pertama dan elipsis kiri --}}
                @if($startPage > 1)
                    <a href="{{ $attendances->url(1) }}"
                       class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50">1</a>
                    @if($startPage > 2)
                        <span class="px-2 text-sm text-slate-400">...</span>
                    @endif
                @endif

                {{-- Nomor halaman di sekitar halaman aktif --}}
                @for($page = $startPage; $page <= $endPage; $page++)
                    @if($page === $currentPage)
                        <span aria-current="page"
                              class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-800 bg-slate-800 px-3 text-sm font-bold text-white">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $attendances->url($page) }}"
                           class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50">
                            {{ $page }}
                        </a>
                    @endif
                @endfor

                {{-- Elipsis kanan dan halaman terakhir --}}
                @if($endPage < $lastPage)
                    @if($endPage < $lastPage - 1)
                        <span class="px-2 text-sm text-slate-400">...</span>
                    @endif
                    <a href="{{ $attendances->url($lastPage) }}"
                       class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50">
                        {{ $lastPage }}
                    </a>
                @endif

                {{-- Berikutnya --}}
                @if($attendances->hasMorePages())
                    <a href="{{ $attendances->nextPageUrl() }}"
                       class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-sm text-slate-600 hover:bg-slate-50">
                        &raquo;
                    </a>
                @else
                    <span class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-sm text-slate-300 cursor-not-allowed">
                        &raquo;
                    </span>
                @endif
            </nav>
        </div>
    @endif
</div>
@endsection
