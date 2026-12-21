@extends('layouts.app')
@section('title', 'Payroll')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div><h2 class="text-xl font-bold text-slate-800">Payroll Karyawan</h2><p class="text-sm text-slate-500 mt-1">Perhitungan gaji bulanan berdasarkan absensi dan jadwal kerja.</p></div>
</div>
<div class="bg-white border border-slate-200 rounded-2xl p-5 mb-6">
    <h3 class="font-semibold text-slate-800 mb-3">Buat perhitungan payroll</h3>
    <form method="POST" action="{{ route('payroll.generate') }}" class="flex flex-wrap items-end gap-3">
        @csrf
        <label class="text-sm text-slate-600">Bulan
            <select name="month" required class="block mt-1 rounded-xl border-slate-200 p-3">
                @foreach(range(1,12) as $month)<option value="{{ $month }}" @selected(old('month', now()->month) == $month)>{{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm text-slate-600">Tahun
            <input type="number" name="year" min="2000" max="2100" required value="{{ old('year', now()->year) }}" class="block mt-1 rounded-xl border-slate-200 p-3">
        </label>
        <button class="rounded-xl bg-blue-700 hover:bg-blue-800 text-white px-5 py-3 font-semibold">Hitung Payroll</button>
    </form>
    @error('payroll')<p class="text-sm text-rose-600 mt-3">{{ $message }}</p>@enderror
    <p class="text-xs text-slate-500 mt-3">Draft dapat dihitung ulang. Setelah difinalisasi, nilai payroll menjadi snapshot dan tidak berubah ketika data gaji atau absensi berikutnya diperbarui.</p>
</div>
<div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="bg-slate-50"><tr><th class="text-left px-5 py-4">Periode</th><th class="text-left">Jumlah karyawan</th><th class="text-left">Status</th><th class="text-right px-5">Aksi</th></tr></thead>
        <tbody>
        @forelse($runs as $run)
            <tr class="border-t border-slate-100"><td class="px-5 py-4 font-semibold">{{ \Carbon\Carbon::create($run->year, $run->month)->translatedFormat('F Y') }}</td><td>{{ $run->items_count }}</td><td><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $run->status === 'finalized' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $run->status === 'finalized' ? 'Final' : 'Draft' }}</span></td><td class="px-5 text-right"><a class="font-semibold text-blue-700" href="{{ route('payroll.show', $run) }}">Lihat detail</a></td></tr>
        @empty
            <tr><td colspan="4" class="p-10 text-center text-slate-500">Belum ada payroll yang dihitung.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="p-5 border-t border-slate-100">{{ $runs->links() }}</div>
</div>
@endsection
