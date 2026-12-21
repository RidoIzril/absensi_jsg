@extends('layouts.app')
@section('title', 'Detail Payroll')
@section('content')
@php($period = \Carbon\Carbon::create($payroll->year, $payroll->month, 1))
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div><h2 class="text-xl font-bold text-slate-800">Payroll {{ $period->translatedFormat('F Y') }}</h2><p class="text-sm text-slate-500 mt-1">{{ $payroll->status === 'finalized' ? 'Payroll telah difinalisasi dan terkunci.' : 'Periksa komponen gaji dan lembur sebelum finalisasi.' }}</p></div>
    <div class="flex flex-wrap gap-2">
        @if($payroll->status === 'draft')
            <a href="{{ route('payroll.components', $payroll) }}" class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">Input Komponen Payroll</a>
        @endif
        <a href="{{ route('payroll.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">Kembali</a>
    </div>
</div>
@if($payroll->status === 'draft')
<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 mb-5 text-sm text-amber-900">Periode {{ $period->translatedFormat('F Y') }} mencakup tanggal 1–{{ $period->copy()->endOfMonth()->format('d/m/Y') }}. Atur tunjangan, lembur, dan kepesertaan BPJS melalui halaman Input Komponen Payroll, lalu periksa hasilnya sebelum finalisasi. Setelah final, snapshot tidak dapat diubah.</div>
@endif
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
<div class="overflow-x-auto"><table class="w-full text-sm min-w-[1250px]">
<thead class="bg-slate-50"><tr>
<th class="text-left px-4 py-4">Karyawan</th><th class="text-right px-3">Gaji Pokok</th><th class="text-right px-3">Tunjangan</th><th class="text-right px-3">Lembur</th><th class="text-center px-3">Absen</th><th class="text-right px-3">Potongan Absen</th><th class="text-right px-3">BPJS Kes. 1%</th><th class="text-right px-3">JHT 2%</th><th class="text-right px-4">Gaji Bersih</th>
</tr></thead><tbody>
@forelse($payroll->items as $item)
<tr class="border-t border-slate-100 align-top">
<td class="px-4 py-4"><div class="font-semibold">{{ $item->employee_name }}</div><div class="text-xs text-slate-500">{{ $item->employee_code }} · {{ $item->department_name }}</div><div class="text-xs text-slate-500 mt-1">{{ $item->present_days }}/{{ $item->scheduled_workdays }} hari hadir</div></td>
<td class="text-right px-3 py-4">Rp{{ number_format($item->monthly_salary,0,',','.') }}</td><td class="text-right px-3 py-4">Rp{{ number_format($item->position_allowance,0,',','.') }}</td>
<td class="text-right px-3 py-4">Rp{{ number_format($item->overtime_amount,0,',','.') }}</td>
<td class="text-center px-3 py-4">{{ $item->absence_days }}</td><td class="text-right px-3 py-4 text-rose-700">Rp{{ number_format($item->daily_deduction*$item->absence_days,0,',','.') }}</td>
<td class="text-right px-3 py-4">{{ $item->bpjs_health_active ? 'Rp'.number_format($item->bpjs_health_deduction,0,',','.') : '—' }}</td><td class="text-right px-3 py-4">{{ $item->bpjs_employment_active ? 'Rp'.number_format($item->bpjs_jht_deduction,0,',','.') : '—' }}</td>
<td class="text-right px-4 py-4 font-bold">Rp{{ number_format($item->net_salary,0,',','.') }}</td>
</tr>
@empty <tr><td colspan="9" class="p-10 text-center text-slate-500">Belum ada item payroll.</td></tr> @endforelse
</tbody><tfoot class="bg-slate-50 font-bold"><tr><td colspan="8" class="text-right px-4 py-4">Total gaji bersih</td><td class="text-right px-4">Rp{{ number_format($payroll->items->sum('net_salary'),0,',','.') }}</td></tr></tfoot>
</table></div></div>
@if($payroll->status === 'draft')
<form method="POST" action="{{ route('payroll.finalize',$payroll) }}" onsubmit="return confirm('Finalisasi payroll? Slip gaji akan diterbitkan dan dikirim ke akun karyawan.') " class="mt-5">@csrf @method('PATCH')<button class="rounded-xl bg-emerald-700 px-5 py-3 text-white font-semibold">Finalisasi & Terbitkan Slip Gaji</button></form>
@else
<div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">Difinalisasi pada {{ $payroll->finalized_at?->format('d/m/Y H:i') }}. Slip gaji sudah tersedia pada akun karyawan.</div>
@endif
@endsection
