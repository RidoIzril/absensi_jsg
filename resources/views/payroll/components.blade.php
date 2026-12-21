@extends('layouts.app')

@section('title', 'Komponen Payroll')

@section('content')
@php
    $period = \Carbon\Carbon::create($payroll->year, $payroll->month, 1);
    $isFinalized = $payroll->status === 'finalized';
@endphp

<style>
    .component-search:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
    }

    .employee-card {
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .employee-card[open] {
        border-color: #bfdbfe;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .045);
    }

    .employee-card > summary {
        list-style: none;
    }

    .employee-card > summary::-webkit-details-marker {
        display: none;
    }

    .employee-card[open] .employee-chevron {
        transform: rotate(180deg);
    }

    .employee-chevron {
        transition: transform .2s ease;
    }

    .employee-card[hidden] {
        display: none !important;
    }
</style>

<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <div class="mb-2 flex items-center gap-2 text-xs text-slate-400">
            <span>Workspace</span>
            <span>/</span>
            <span>Komponen Payroll</span>
        </div>

        <h2 class="text-xl font-bold text-slate-800">Komponen Payroll</h2>
        <p class="mt-1 text-sm text-slate-500">
            Periode {{ $period->translatedFormat('F Y') }} · Atur komponen setiap karyawan sebelum finalisasi.
        </p>
    </div>

    <a href="{{ route('payroll.show', $payroll) }}"
       class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
        Kembali ke Detail
    </a>
</div>

@if(session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <p class="font-semibold">Periksa kembali input komponen payroll.</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($isFinalized)
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Payroll sudah difinalisasi. Seluruh komponen terkunci dan tidak dapat diubah.
    </div>
@endif

<div class="mb-5 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm leading-6 text-blue-900">
    <strong>Petunjuk:</strong>
    Tunjangan dan lembur disimpan khusus untuk periode payroll ini. Status BPJS dapat disesuaikan
    untuk periode ini. Perhitungan BPJS menggunakan gaji pokok saja.
</div>

<form method="POST" action="{{ route('payroll.components.update', $payroll) }}" id="payrollComponentsForm">
    @csrf
    @method('PATCH')

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex w-full min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-1.5 transition focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 lg:max-w-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-4-4"></path>
                </svg>
                <input
                    type="search"
                    id="employeeSearch"
                    class="min-w-0 w-full border-0 bg-transparent py-2.5 text-sm text-slate-700 outline-none ring-0 placeholder:text-slate-400 focus:border-0 focus:outline-none focus:ring-0"
                    placeholder="Cari nama karyawan, NIK, atau departemen..."
                    autocomplete="off"
                    aria-label="Cari karyawan"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="expandAllEmployees"
                        class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Buka semua
                </button>
                <button type="button" id="collapseAllEmployees"
                        class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Tutup semua
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span id="employeeSearchResult">
                Menampilkan {{ $payroll->items->count() }} dari {{ $payroll->items->count() }} karyawan
            </span>
            <span>Klik kartu karyawan untuk membuka atau menutup komponennya.</span>
        </div>
    </div>

    <div id="employeeCards" class="space-y-3">
        @forelse($payroll->items as $item)
            @php
                $searchText = mb_strtolower(
                    ($item->employee_name ?? '') . ' ' .
                    ($item->employee_code ?? '') . ' ' .
                    ($item->department_name ?? '')
                );
            @endphp

            <details
                class="employee-card overflow-hidden rounded-2xl border border-slate-200 bg-white"
                data-employee-card
                data-search="{{ $searchText }}"
            >
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">
                            {{ mb_strtoupper(mb_substr($item->employee_name ?: 'K', 0, 1)) }}
                        </div>

                        <div class="min-w-0">
                            <h3 class="truncate font-bold text-slate-800">{{ $item->employee_name }}</h3>
                            <p class="mt-1 truncate text-xs text-slate-500">
                                {{ $item->employee_code ?: 'Tanpa NIK' }}
                                <span class="mx-1">·</span>
                                {{ $item->department_name ?: 'Tanpa departemen' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <p class="text-[11px] text-slate-400">Gaji pokok</p>
                            <p class="text-sm font-semibold text-slate-700">
                                Rp{{ number_format((float) $item->monthly_salary, 0, ',', '.') }}
                            </p>
                        </div>
                        <span class="employee-chevron flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m6 9 6 6 6-6"></path>
                            </svg>
                        </span>
                    </div>
                </summary>

                <div class="border-t border-slate-100 px-4 pb-5 pt-4 sm:px-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-medium text-slate-600">
                            Tunjangan jabatan (Rp)
                            <div class="mt-2 flex items-center overflow-hidden rounded-xl border border-slate-200 bg-white focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100">
                                <span class="border-r border-slate-200 bg-slate-50 px-3 py-3 text-sm font-semibold text-slate-500">Rp.</span>
                                <input
                                    type="hidden"
                                    name="items[{{ $item->id }}][position_allowance]"
                                    id="position_allowance_{{ $item->id }}"
                                    value="{{ old('items.'.$item->id.'.position_allowance', (int) $item->position_allowance) }}"
                                    @disabled($isFinalized)
                                >
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-rupiah-display="position_allowance_{{ $item->id }}"
                                    value="{{ number_format((float) old('items.'.$item->id.'.position_allowance', $item->position_allowance), 0, ',', '.') }}"
                                    placeholder="0"
                                    @disabled($isFinalized)
                                    class="w-full min-w-0 border-0 bg-transparent p-3 text-sm text-slate-800 outline-none focus:ring-0 disabled:bg-slate-100"
                                >
                            </div>
                        </label>

                        <label class="block text-sm font-medium text-slate-600">
                            Lembur periode ini (Rp)
                            <div class="mt-2 flex items-center overflow-hidden rounded-xl border border-slate-200 bg-white focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100">
                                <span class="border-r border-slate-200 bg-slate-50 px-3 py-3 text-sm font-semibold text-slate-500">Rp.</span>
                                <input
                                    type="hidden"
                                    name="items[{{ $item->id }}][overtime_amount]"
                                    id="overtime_amount_{{ $item->id }}"
                                    value="{{ old('items.'.$item->id.'.overtime_amount', (int) $item->overtime_amount) }}"
                                    @disabled($isFinalized)
                                >
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    data-rupiah-display="overtime_amount_{{ $item->id }}"
                                    value="{{ number_format((float) old('items.'.$item->id.'.overtime_amount', $item->overtime_amount), 0, ',', '.') }}"
                                    placeholder="0"
                                    @disabled($isFinalized)
                                    class="w-full min-w-0 border-0 bg-transparent p-3 text-sm text-slate-800 outline-none focus:ring-0 disabled:bg-slate-100"
                                >
                            </div>
                        </label>
                    </div>

                    <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">
                            Kepesertaan BPJS untuk periode ini
                        </p>

                        <div class="flex flex-wrap gap-x-6 gap-y-3 text-sm text-slate-700">
                            <label class="inline-flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    name="items[{{ $item->id }}][bpjs_health_active]"
                                    value="1"
                                    @checked(old('items.'.$item->id.'.bpjs_health_active', $item->bpjs_health_active))
                                    @disabled($isFinalized)
                                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                BPJS Kesehatan (1%)
                            </label>

                            <label class="inline-flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    name="items[{{ $item->id }}][bpjs_employment_active]"
                                    value="1"
                                    @checked(old('items.'.$item->id.'.bpjs_employment_active', $item->bpjs_employment_active))
                                    @disabled($isFinalized)
                                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                BPJS JHT (2%)
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-500">
                        <span>Hari kerja: <strong class="text-slate-700">{{ $item->scheduled_workdays }}</strong></span>
                        <span>Hadir: <strong class="text-emerald-700">{{ $item->present_days }}</strong></span>
                        <span>Tidak hadir: <strong class="text-rose-700">{{ $item->absence_days }}</strong></span>
                    </div>
                </div>
            </details>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada data karyawan pada draft payroll ini.
            </div>
        @endforelse
    </div>

    <div id="employeeNoResults" class="mt-3 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
        <p class="font-semibold text-slate-700">Karyawan tidak ditemukan</p>
        <p class="mt-1 text-sm text-slate-500">Coba gunakan nama, NIK, atau departemen yang berbeda.</p>
    </div>

    @if(!$isFinalized && $payroll->items->isNotEmpty())
        <div class="sticky bottom-3 z-10 mt-5 flex justify-end">
            <button
                type="submit"
                class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200"
            >
                Simpan Semua Komponen
            </button>
        </div>
    @endif
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('employeeSearch');
    const cards = Array.from(document.querySelectorAll('[data-employee-card]'));
    const resultText = document.getElementById('employeeSearchResult');
    const noResults = document.getElementById('employeeNoResults');
    const expandButton = document.getElementById('expandAllEmployees');
    const collapseButton = document.getElementById('collapseAllEmployees');

    function filterEmployees() {
        const keyword = (searchInput.value || '').trim().toLocaleLowerCase('id');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const searchableText = (card.dataset.search || '').toLocaleLowerCase('id');
            const matched = searchableText.includes(keyword);

            card.hidden = !matched;

            if (matched) {
                visibleCount++;
            }
        });

        resultText.textContent = `Menampilkan ${visibleCount} dari ${cards.length} karyawan`;
        noResults.classList.toggle('hidden', visibleCount !== 0);
    }

    searchInput?.addEventListener('input', filterEmployees);

    // Tampilan nominal menggunakan pemisah ribuan, sedangkan nilai form
    // yang dikirim ke server tetap berupa angka murni.
    function digitsOnly(value) {
        return (value || '').replace(/\\D/g, '');
    }

    function formatThousands(value) {
        const digits = digitsOnly(value);
        return digits.replace(/\\B(?=(\\d{3})+(?!\\d))/g, '.');
    }

    document.querySelectorAll('[data-rupiah-display]').forEach(function (displayInput) {
        const hiddenId = displayInput.dataset.rupiahDisplay;
        const hiddenInput = document.getElementById(hiddenId);

        if (!hiddenInput) return;

        displayInput.value = formatThousands(displayInput.value);

        displayInput.addEventListener('input', function () {
            const rawValue = digitsOnly(displayInput.value);
            displayInput.value = formatThousands(rawValue);
            hiddenInput.value = rawValue || '0';
        });

        displayInput.addEventListener('blur', function () {
            displayInput.value = formatThousands(displayInput.value);
        });
    });

    document.getElementById('payrollComponentsForm')?.addEventListener('submit', function () {
        document.querySelectorAll('[data-rupiah-display]').forEach(function (displayInput) {
            const hiddenInput = document.getElementById(displayInput.dataset.rupiahDisplay);
            if (hiddenInput) hiddenInput.value = digitsOnly(displayInput.value) || '0';
        });
    });

    expandButton?.addEventListener('click', function () {
        cards.forEach(function (card) {
            if (!card.hidden) card.open = true;
        });
    });

    collapseButton?.addEventListener('click', function () {
        cards.forEach(function (card) {
            card.open = false;
        });
    });
});
</script>
@endsection
