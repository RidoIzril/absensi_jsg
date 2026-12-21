@extends('layouts.app')
@section('title', 'Slip Gaji')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-2">
                    <img src="{{ asset('images/jsg_logo.png') }}" alt="Logo JSG" class="max-h-full max-w-full object-contain">
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">PT Juwara Solution Global</p>
                    <h2 class="mt-1 text-xl font-bold text-slate-900">Slip Gaji Karyawan</h2>
                    <p class="mt-1 text-sm text-slate-500">Dokumen penghasilan resmi karyawan.</p>
                </div>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                Payroll Final
            </span>
        </div>

        <div class="mt-7 grid gap-4 rounded-xl bg-slate-50 p-5 sm:grid-cols-2">
            <div>
                <p class="text-xs font-medium text-slate-500">Nama karyawan</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $item->employee_name }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">NIK / Kode karyawan</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $item->employee_code ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Departemen</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $item->department_name ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Periode gaji</p>
                <p class="mt-1 font-semibold text-slate-900">{{ \Carbon\Carbon::create($item->run->year, $item->run->month, 1)->translatedFormat('F Y') }}</p>
            </div>
        </div>

        <div class="mt-6 rounded-xl border border-blue-100 bg-blue-50 p-5">
            <p class="text-sm font-medium text-blue-800">Gaji bersih diterima</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-blue-950">Rp {{ number_format((float) $item->net_salary, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-blue-700">Rincian lengkap pendapatan dan potongan tersedia pada dokumen PDF.</p>
        </div>

        <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('employee.payroll.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Kembali ke Riwayat
            </a>
            <a href="{{ route('employee.payroll.preview', $item) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 transition hover:bg-blue-50">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                Preview PDF
            </a>
            <a href="{{ route('employee.payroll.download', $item) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                Unduh PDF
            </a>
        </div>
    </div>
</div>
@endsection
