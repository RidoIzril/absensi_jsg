@extends('layouts.app')
@section('title','Slip Gaji Saya')
@section('content')
<div class="mb-6"><h1 class="text-xl font-bold text-slate-800">Riwayat Slip Gaji</h1><p class="text-sm text-slate-500 mt-1">Slip gaji yang telah diterbitkan oleh HRD.</p></div>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
<table class="w-full text-sm"><thead class="bg-slate-50"><tr><th class="px-5 py-4 text-left">Periode</th><th class="px-5 py-4 text-right">Gaji Bersih</th><th class="px-5 py-4 text-left">Tanggal Terbit</th><th class="px-5 py-4 text-right">Aksi</th></tr></thead><tbody>
@forelse($items as $item)<tr class="border-t border-slate-100"><td class="px-5 py-4 font-semibold">{{ \Carbon\Carbon::create($item->run->year,$item->run->month,1)->translatedFormat('F Y') }}</td><td class="px-5 py-4 text-right font-bold">Rp{{ number_format($item->net_salary,0,',','.') }}</td><td class="px-5 py-4">{{ $item->run->finalized_at?->format('d/m/Y') }}</td><td class="px-5 py-4 text-right"><a class="font-semibold text-blue-700" href="{{ route('employee.payroll.slip',$item) }}">Lihat</a><span class="mx-2 text-slate-300">|</span><a class="font-semibold text-blue-700" href="{{ route('employee.payroll.download',$item) }}">PDF</a></td></tr>
@empty<tr><td colspan="4" class="p-10 text-center text-slate-500">Belum ada slip gaji yang diterbitkan.</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $items->links() }}</div>
@endsection
