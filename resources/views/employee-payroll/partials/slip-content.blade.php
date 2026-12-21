@php
    $period = \Carbon\Carbon::create($item->run->year, $item->run->month, 1);
    $absenceDeduction = (float) $item->daily_deduction * (int) $item->absence_days;
    $totalIncome = (float) $item->monthly_salary + (float) $item->position_allowance + (float) $item->overtime_amount;
    $totalDeductions = $absenceDeduction + (float) $item->bpjs_health_deduction + (float) $item->bpjs_jht_deduction;
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
    <div class="bg-gradient-to-r from-slate-950 via-blue-950 to-blue-800 px-6 py-7 text-white sm:px-9">
        <div class="flex flex-wrap items-center justify-between gap-5">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white p-2 shadow-sm">
                    <img src="{{ asset('images/jsg_logo.png') }}" alt="Logo JSG" class="max-h-full max-w-full object-contain">
                </div>
                <div>
                    <div class="text-xl font-extrabold tracking-wide">PT JUWARA SOLUTION GLOBAL</div>
                    <div class="mt-1 text-xs font-medium tracking-widest text-blue-100">PEOPLE & WORKFORCE</div>
                </div>
            </div>
            <div class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-right">
                <div class="text-[10px] font-semibold uppercase tracking-widest text-blue-100">Dokumen</div>
                <div class="mt-1 text-sm font-bold">PAYSLIP / SLIP GAJI</div>
            </div>
        </div>
    </div>

    <div class="px-6 py-7 sm:px-9">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-200 pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-700">Rincian penghasilan</p>
                <h2 class="mt-1 text-2xl font-extrabold text-slate-900">Slip Gaji Karyawan</h2>
                <p class="mt-1 text-sm text-slate-500">Periode {{ $period->translatedFormat('F Y') }}</p>
            </div>
            <div class="rounded-xl bg-blue-50 px-4 py-3 text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Tanggal terbit</div>
                <div class="mt-1 text-sm font-bold text-slate-800">{{ $item->run->finalized_at?->translatedFormat('d F Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">Nama karyawan</div>
                <div class="mt-1 font-bold text-slate-900">{{ $item->employee_name }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-xs font-medium text-slate-500">NIK / Kode karyawan</div>
                <div class="mt-1 font-bold text-slate-900">{{ $item->employee_code ?: '—' }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
                <div class="text-xs font-medium text-slate-500">Departemen</div>
                <div class="mt-1 font-bold text-slate-900">{{ $item->department_name ?: '—' }}</div>
            </div>
        </div>

        <div class="mt-8 grid gap-7 lg:grid-cols-2">
            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-emerald-800">Pendapatan</h3>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Penerimaan</span>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 text-sm"><span class="text-slate-600">Gaji pokok</span><strong class="text-slate-900">{{ $rupiah($item->monthly_salary) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-4 text-sm"><span class="text-slate-600">Tunjangan jabatan</span><strong class="text-slate-900">{{ $rupiah($item->position_allowance) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 px-4 py-4 text-sm"><span class="text-slate-600">Lembur</span><strong class="text-slate-900">{{ $rupiah($item->overtime_amount) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 border-t border-emerald-100 bg-emerald-50 px-4 py-4 text-sm"><strong class="text-emerald-900">Total pendapatan</strong><strong class="text-emerald-900">{{ $rupiah($totalIncome) }}</strong></div>
                </div>
            </section>

            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-rose-800">Potongan</h3>
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">Pengurangan</span>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 text-sm"><span class="text-slate-600">Ketidakhadiran <span class="text-xs text-slate-400">({{ $item->absence_days }} hari)</span></span><strong class="text-rose-700">{{ $rupiah($absenceDeduction) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-4 text-sm"><span class="text-slate-600">BPJS Kesehatan (1%)</span><strong class="text-rose-700">{{ $rupiah($item->bpjs_health_deduction) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 px-4 py-4 text-sm"><span class="text-slate-600">BPJS Ketenagakerjaan – JHT (2%)</span><strong class="text-rose-700">{{ $rupiah($item->bpjs_jht_deduction) }}</strong></div>
                    <div class="flex items-center justify-between gap-3 border-t border-rose-100 bg-rose-50 px-4 py-4 text-sm"><strong class="text-rose-900">Total potongan</strong><strong class="text-rose-900">{{ $rupiah($totalDeductions) }}</strong></div>
                </div>
            </section>
        </div>

        <div class="mt-8 rounded-2xl bg-gradient-to-r from-blue-950 to-blue-800 p-5 text-white sm:flex sm:items-center sm:justify-between sm:px-7">
            <div>
                <div class="text-xs font-bold uppercase tracking-[.16em] text-blue-200">Gaji bersih diterima</div>
                <div class="mt-1 text-sm text-blue-100">Total pendapatan dikurangi total potongan</div>
            </div>
            <div class="mt-3 text-2xl font-extrabold sm:mt-0 sm:text-3xl">{{ $rupiah($item->net_salary) }}</div>
        </div>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 text-slate-500">
            <p>BPJS dihitung dari gaji pokok saja sesuai konfigurasi payroll. Potongan ketidakhadiran dihitung dari gaji pokok ÷ 25 × jumlah hari tidak hadir terjadwal.</p>
            <p class="mt-2 font-semibold text-slate-600">Dokumen ini diterbitkan secara elektronik oleh HRD PT Juwara Solution Global.</p>
        </div>
    </div>
</section>
