@extends('layouts.app')
@section('title', 'Detail Payroll')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div><h2 class="text-xl font-bold text-slate-800">Payroll {{ \Carbon\Carbon::create($payroll->year, $payroll->month)->translatedFormat('F Y') }}</h2><p class="text-sm text-slate-500 mt-1">{{ $payroll->status === 'finalized' ? 'Payroll telah difinalisasi.' : 'Periksa data sebelum finalisasi.' }}</p></div>
    <a href="{{ route('payroll.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">Kembali</a>
</div>
@if($payroll->status === 'draft')
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 mb-5 text-sm text-amber-800">Finalisasi akan mengunci snapshot gaji, jumlah hari kerja, absensi, dan potongan. Pastikan seluruh jadwal serta absensi sudah benar.</div>
    <form method="POST" action="{{ route('payroll.finalize', $payroll) }}" onsubmit="return confirm('Finalisasi payroll? Setelah final, data tidak dapat dihitung ulang.')" class="mb-5">@csrf @method('PATCH')<button class="rounded-xl bg-emerald-700 px-5 py-3 text-white font-semibold">Finalisasi Payroll</button></form>
@endif
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[1050px]">
        <thead class="bg-slate-50"><tr><th class="text-left px-4 py-4">Karyawan</th><th class="text-right px-3">Gaji Bulanan</th><th class="text-center px-3">Hari Terjadwal</th><th class="text-center px-3">Hadir</th><th class="text-center px-3">Tidak Hadir</th><th class="text-right px-3">Potongan/Hari</th><th class="text-right px-3">Total Potongan</th><th class="text-right px-4">Gaji Bersih</th></tr></thead>
        <tbody>
        @forelse($payroll->items as $item)
            <tr class="border-t border-slate-100"><td class="px-4 py-4"><div class="font-semibold">{{ $item->employee_name }}</div><div class="text-xs text-slate-500">{{ $item->employee_code }} · {{ $item->department_name }}</div></td><td class="text-right px-3">Rp{{ number_format($item->monthly_salary, 0, ',', '.') }}</td><td class="text-center px-3">{{ $item->scheduled_workdays }}</td><td class="text-center px-3">{{ $item->present_days }}</td><td class="text-center px-3">{{ $item->absence_days }}</td><td class="text-right px-3">Rp{{ number_format($item->daily_deduction, 0, ',', '.') }}</td><td class="text-right px-3 text-rose-700">Rp{{ number_format($item->total_deduction, 0, ',', '.') }}</td><td class="text-right px-4 font-bold">Rp{{ number_format($item->net_salary, 0, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="8" class="p-10 text-center text-slate-500">Belum ada item payroll.</td></tr>
        @endforelse
        </tbody>
        <tfoot class="bg-slate-50 font-bold"><tr><td colspan="7" class="text-right px-4 py-4">Total gaji bersih</td><td class="text-right px-4">Rp{{ number_format($payroll->items->sum('net_salary'), 0, ',', '.') }}</td></tr></tfoot>
    </table></div>
</div>
<div class="mt-4 text-xs text-slate-500">Catatan: detail tanggal terjadwal, hadir, absen, dan libur nasional tersimpan pada calculation detail setiap item. Absensi di tanggal libur nasional tidak menambah hari hadir payroll reguler.</div>
@endsection
