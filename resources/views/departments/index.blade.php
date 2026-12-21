@extends('layouts.app')

@section('title', 'Departemen')

@section('content')
<style>
    .department-card {
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .department-card[open] {
        border-color: #bfdbfe;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .045);
    }

    .department-card > summary {
        list-style: none;
    }

    .department-card > summary::-webkit-details-marker {
        display: none;
    }

    .department-card[open] .department-chevron {
        transform: rotate(180deg);
    }

    .department-chevron {
        transition: transform .2s ease;
    }
</style>

<div class="mb-6">
    <div class="mb-2 flex items-center gap-2 text-xs text-slate-400">
        <span>Workspace</span>
        <span>/</span>
        <span>Departemen</span>
    </div>
    <h2 class="text-xl font-bold text-slate-800">Manajemen Departemen</h2>
    <p class="mt-1 text-sm text-slate-500">Kelola informasi departemen dan mode jadwal kerja.</p>
</div>

@if(session('success'))
    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-3">

    {{-- Form tambah departemen --}}
    <section class="h-fit rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="mb-5 flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 5v14M5 12h14"></path>
                </svg>
            </div>
            <div>
                <h3 class="font-bold text-slate-800">Tambah Departemen</h3>
                <p class="text-xs text-slate-500">Buat departemen baru</p>
            </div>
        </div>

        <form method="POST" action="{{ route('departments.store') }}" class="space-y-4">
            @csrf

            <label class="block text-sm font-medium text-slate-600">
                Nama
                <input
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="mt-2 w-full rounded-xl border border-slate-200 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    placeholder="Contoh: Human Resources"
                >
            </label>

            <label class="block text-sm font-medium text-slate-600">
                Kode
                <input
                    name="code"
                    value="{{ old('code') }}"
                    required
                    class="mt-2 w-full rounded-xl border border-slate-200 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    placeholder="Contoh: HRD"
                >
            </label>

            <label class="block text-sm font-medium text-slate-600">
                Deskripsi
                <textarea
                    name="description"
                    rows="3"
                    class="mt-2 w-full rounded-xl border border-slate-200 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    placeholder="Keterangan departemen (opsional)"
                >{{ old('description') }}</textarea>
            </label>

            <label class="block text-sm font-medium text-slate-600">
                Mode jadwal
                <select
                    name="schedule_mode"
                    class="mt-2 w-full rounded-xl border border-slate-200 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                >
                    <option value="single">Single Shift — otomatis Senin–Jumat</option>
                    <option value="multi">Multi-shift — HRD atur jadwal mingguan</option>
                </select>
            </label>

            <button type="submit"
                    class="w-full rounded-xl bg-blue-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200">
                Simpan Departemen
            </button>
        </form>
    </section>


    {{-- Daftar departemen --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-slate-800">Daftar Departemen</h3>
                <p class="mt-1 text-xs text-slate-500">{{ $departments->total() }} departemen terdaftar</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="expandAllDepartments"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Buka semua
                </button>
                <button type="button" id="collapseAllDepartments"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Tutup semua
                </button>
            </div>
        </div>

        <div class="space-y-3" id="departmentList">
            @forelse($departments as $department)
                <details class="department-card overflow-hidden rounded-xl border border-slate-200"
                         data-department-card>
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 p-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600">
                                {{ mb_strtoupper(mb_substr($department->name ?: 'D', 0, 1)) }}
                            </div>

                            <div class="min-w-0">
                                <h4 class="truncate font-bold text-slate-800">{{ $department->name }}</h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $department->code }}
                                    <span class="mx-1">·</span>
                                    {{ $department->users_count }} karyawan
                                    <span class="mx-1">·</span>
                                    {{ $department->workSchedules->count() }} shift
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <span class="rounded-full px-3 py-1.5 text-xs font-semibold
                                {{ $department->schedule_mode === 'multi'
                                    ? 'bg-indigo-50 text-indigo-700'
                                    : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $department->schedule_mode === 'multi' ? 'Multi-shift' : 'Single Shift' }}
                            </span>

                            <span class="department-chevron flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24"
                                     fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="m6 9 6 6 6-6"></path>
                                </svg>
                            </span>
                        </div>
                    </summary>

                    <div class="border-t border-slate-100 bg-slate-50/60 p-4">
                        <form method="POST" action="{{ route('departments.update', $department) }}" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div class="grid gap-3 md:grid-cols-2">
                                <label class="block text-sm font-medium text-slate-600">
                                    Nama
                                    <input
                                        name="name"
                                        value="{{ $department->name }}"
                                        required
                                        class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >
                                </label>

                                <label class="block text-sm font-medium text-slate-600">
                                    Kode
                                    <input
                                        name="code"
                                        value="{{ $department->code }}"
                                        required
                                        class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    >
                                </label>
                            </div>

                            <label class="block text-sm font-medium text-slate-600">
                                Deskripsi
                                <textarea
                                    name="description"
                                    rows="3"
                                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                >{{ $department->description }}</textarea>
                            </label>

                            <label class="block text-sm font-medium text-slate-600">
                                Mode jadwal
                                <select
                                    name="schedule_mode"
                                    class="mt-2 w-full rounded-xl border border-slate-200 bg-white p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                >
                                    <option value="single" @selected($department->schedule_mode === 'single')>
                                        Single Shift — otomatis Senin–Jumat
                                    </option>
                                    <option value="multi" @selected($department->schedule_mode === 'multi')>
                                        Multi-shift — HRD atur jadwal mingguan
                                    </option>
                                </select>
                            </label>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center">
                    <p class="font-semibold text-slate-700">Belum ada departemen</p>
                    <p class="mt-1 text-sm text-slate-500">Gunakan formulir di sebelah kiri untuk menambahkan departemen.</p>
                </div>
            @endforelse
        </div>

        @if($departments->hasPages())
            <div class="mt-5 border-t border-slate-100 pt-4">
                {{ $departments->links() }}
            </div>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const cards = Array.from(document.querySelectorAll('[data-department-card]'));
    const expandButton = document.getElementById('expandAllDepartments');
    const collapseButton = document.getElementById('collapseAllDepartments');

    expandButton?.addEventListener('click', function () {
        cards.forEach(card => card.open = true);
    });

    collapseButton?.addEventListener('click', function () {
        cards.forEach(card => card.open = false);
    });
});
</script>
@endsection
