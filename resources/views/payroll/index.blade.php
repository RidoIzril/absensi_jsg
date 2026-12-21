@extends('layouts.app')

@section('title', 'Payroll')

@section('content')
<div class="mb-6">
    <div class="mb-2 flex items-center gap-2 text-xs text-slate-400">
        <span>Workspace</span>
        <span>/</span>
        <span>Payroll</span>
    </div>

    <h2 class="text-xl font-bold text-slate-800">Payroll Karyawan</h2>
    <p class="mt-1 text-sm text-slate-500">
        Perhitungan gaji bulanan berdasarkan absensi dan jadwal kerja.
    </p>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="mb-4">
        <h3 class="font-semibold text-slate-800">Buat perhitungan payroll</h3>
        <p class="mt-1 text-xs text-slate-500">Pilih periode untuk menghitung payroll karyawan.</p>
    </div>

    <form method="POST" action="{{ route('payroll.generate') }}" class="flex flex-wrap items-end gap-3">
        @csrf

        <label class="block text-sm font-medium text-slate-600">
            Bulan
            <select
                name="month"
                required
                class="mt-1 block min-w-[130px] rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >
                @foreach(range(1, 12) as $month)
                    <option value="{{ $month }}" @selected(old('month', now()->month) == $month)>
                        {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="block text-sm font-medium text-slate-600">
            Tahun
            <input
                type="number"
                name="year"
                min="2000"
                max="2100"
                required
                value="{{ old('year', now()->year) }}"
                class="mt-1 block w-[120px] rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >
        </label>

        <button
            type="submit"
            class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-100"
        >
            Hitung Payroll
        </button>
    </form>

    @error('payroll')
        <p class="mt-3 text-sm text-rose-600">{{ $message }}</p>
    @enderror

    <div class="mt-4 flex items-start gap-2 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-500">
        <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 11v5m0-8h.01"></path>
        </svg>
        <p>
            Draft dapat dihitung ulang. Setelah difinalisasi, nilai payroll menjadi snapshot dan tidak berubah
            ketika data gaji atau absensi berikutnya diperbarui.
        </p>
    </div>
</div>

{{-- Tabel dibuat dalam card yang lebih proporsional agar kolom tidak saling berjauhan. --}}
<div class="w-full max-w-[1080px] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-semibold text-slate-800">Riwayat Payroll</h3>
                <p class="mt-0.5 text-xs text-slate-500">Daftar perhitungan gaji berdasarkan periode.</p>
            </div>
            <span class="text-xs text-slate-400">{{ $runs->total() }} periode</span>
        </div>
    </div>

    <div class="w-full overflow-x-auto">
        <table class="w-full min-w-[760px] table-fixed border-collapse text-sm">
            <colgroup>
                <col style="width:25%">
                <col style="width:19%">
                <col style="width:24%">
                <col style="width:32%">
            </colgroup>

            <thead class="bg-slate-50">
                <tr>
                    <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Periode
                    </th>
                    <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Jumlah karyawan
                    </th>
                    <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Status
                    </th>
                    <th style="text-align:right !important; padding-right:16px !important; padding-left:10px !important;"
                        class="py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($runs as $run)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-4 font-medium text-slate-700">
                            {{ \Carbon\Carbon::create($run->year, $run->month)->translatedFormat('F Y') }}
                        </td>

                        <td class="px-4 py-4 text-slate-600">
                            {{ $run->items_count }} karyawan
                        </td>

                        <td class="px-4 py-4">
                            @if($run->status === 'finalized')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Final
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Draft
                                </span>
                            @endif
                        </td>

                        <td style="text-align:right !important; padding-right:16px !important; padding-left:10px !important; white-space:nowrap;">
                            <div style="display:inline-flex !important; width:max-content !important; margin-left:auto !important; align-items:center !important; justify-content:flex-end !important; gap:8px !important; vertical-align:middle; white-space:nowrap;">
                                <a
                                    href="{{ route('payroll.show', $run) }}"
                                    class="inline-flex items-center rounded-lg px-2.5 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 hover:text-blue-800"
                                >
                                    Lihat detail
                                </a>

                                @if($run->items_count > 0)
                                    <a
                                        href="{{ route('payroll.export', $run) }}"
                                        title="Export Excel periode ini"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-100"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                                            <path d="M14 3v6h6M8 13l4 5m0-5-4 5m6-5h2m-2 5h2"></path>
                                        </svg>
                                        Export Excel
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center">
                            <div class="mx-auto flex max-w-sm flex-col items-center">
                                <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                        <path d="M8 9h8M8 13h5"></path>
                                    </svg>
                                </span>
                                <p class="font-semibold text-slate-700">Belum ada payroll</p>
                                <p class="mt-1 text-xs text-slate-500">Pilih bulan dan tahun di atas untuk membuat perhitungan payroll.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($runs->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">
            {{ $runs->links() }}
        </div>
    @endif
</div>
@endsection
