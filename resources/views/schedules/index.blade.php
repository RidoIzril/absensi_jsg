@extends('layouts.app')

@section('title', 'Jadwal & Shift Kerja')

@section('content')
<div class="mb-6">
    <div class="mb-2 flex items-center gap-2 text-xs text-slate-400">
        <span>Workspace</span>
        <span>/</span>
        <span>Jadwal & Shift Kerja</span>
    </div>

    <h2 class="text-xl font-bold text-slate-800">Jadwal & Shift Kerja</h2>
    <p class="mt-1 text-sm text-slate-500">
        Setiap departemen dapat memiliki satu atau beberapa jadwal/shift. Karyawan mengikuti shift
        yang dipilihkan HRD pada data karyawan.
    </p>
</div>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h3 class="font-semibold text-slate-800">Pengaturan jadwal departemen</h3>
        <p class="mt-1 text-xs text-slate-500">Buka departemen untuk mengelola shift, mengubah jadwal, atau menambahkan shift baru.</p>
    </div>

    <div class="flex items-center gap-2">
        <button
            type="button"
            id="openAllDepartments"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
        >
            Buka semua
        </button>
        <button
            type="button"
            id="closeAllDepartments"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
        >
            Tutup semua
        </button>
    </div>
</div>

<div class="space-y-4" id="departmentAccordion">
    @forelse($departments as $department)
        <details class="department-accordion overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" open>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 transition hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                            <path d="M8 8h8M8 12h8M8 16h4"></path>
                        </svg>
                    </span>

                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-slate-800">{{ $department->name }}</span>
                        <span class="mt-1 block text-xs text-slate-400">
                            {{ $department->code }} <span class="px-1">·</span> {{ $department->workSchedules->count() }} jadwal/shift
                        </span>
                    </span>
                </div>

                <span class="flex shrink-0 items-center gap-2 text-xs font-semibold text-slate-500">
                    <span class="department-toggle-label">Tutup</span>
                    <svg class="department-chevron h-4 w-4 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m6 9 6 6 6-6"></path>
                    </svg>
                </span>
            </summary>

            <div class="border-t border-slate-100 p-5">
                @if($department->workSchedules->isNotEmpty())
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-semibold text-slate-700">Daftar shift</h4>
                            <p class="mt-1 text-xs text-slate-400">Klik salah satu shift untuk membuka atau menutup formulir edit.</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="open-shifts rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">Buka shift</button>
                            <button type="button" class="close-shifts rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-100">Tutup shift</button>
                        </div>
                    </div>
                @else
                    <div class="mb-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-5 text-center">
                        <p class="text-sm font-medium text-slate-600">Belum ada jadwal kerja</p>
                        <p class="mt-1 text-xs text-slate-400">Tambahkan shift pertama untuk departemen ini.</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                    @foreach($department->workSchedules as $schedule)
                        <details class="shift-accordion overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-slate-50/70 px-4 py-3 transition hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $schedule->name }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">
                                        {{ substr($schedule->start_time, 0, 5) }} – {{ substr($schedule->end_time, 0, 5) }}
                                        <span class="px-1">·</span>
                                        Toleransi {{ $schedule->late_tolerance_minutes }} menit
                                    </span>
                                </span>
                                <span class="flex shrink-0 items-center gap-2 text-xs font-semibold text-blue-700">
                                    Edit shift
                                    <svg class="shift-chevron h-4 w-4 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="m6 9 6 6 6-6"></path>
                                    </svg>
                                </span>
                            </summary>

                            <div class="border-t border-slate-100 p-4">
                                <form method="POST" action="{{ route('schedules.update', $schedule) }}">
                                    @csrf
                                    @method('PUT')

                                    <div class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-400">
                                        Form perubahan shift
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <label class="block text-xs font-medium text-slate-600">
                                            Nama shift
                                            <input
                                                name="name"
                                                value="{{ $schedule->name }}"
                                                required
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                                            >
                                        </label>

                                        <label class="block text-xs font-medium text-slate-600">
                                            Toleransi terlambat (menit)
                                            <input
                                                type="number"
                                                name="late_tolerance_minutes"
                                                min="0"
                                                max="180"
                                                value="{{ $schedule->late_tolerance_minutes }}"
                                                required
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                                            >
                                        </label>

                                        <label class="block text-xs font-medium text-slate-600">
                                            Jam masuk
                                            <input
                                                type="time"
                                                name="start_time"
                                                value="{{ substr($schedule->start_time, 0, 5) }}"
                                                required
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                                            >
                                        </label>

                                        <label class="block text-xs font-medium text-slate-600">
                                            Jam pulang
                                            <input
                                                type="time"
                                                name="end_time"
                                                value="{{ substr($schedule->end_time, 0, 5) }}"
                                                required
                                                class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                                            >
                                        </label>
                                    </div>

                                    <div class="mt-4">
                                        <p class="mb-2 text-xs font-semibold text-slate-600">Hari kerja</p>
                                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                                            @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $n => $day)
                                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                                                    <input
                                                        type="checkbox"
                                                        name="work_days[]"
                                                        value="{{ $n }}"
                                                        @checked(in_array($n, $schedule->work_days ?? []))
                                                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                                    >
                                                    {{ $day }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-800"
                                        >
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('schedules.destroy', $schedule) }}"
                                    class="mt-3 border-t border-slate-100 pt-3"
                                    onsubmit="return confirm('Hapus jadwal ini?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 transition hover:text-rose-800">
                                        Hapus jadwal
                                    </button>
                                </form>
                            </div>
                        </details>
                    @endforeach

                    <details class="add-shift-accordion overflow-hidden rounded-xl border border-dashed border-blue-300 bg-blue-50/40">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 text-sm font-semibold text-blue-800 transition hover:bg-blue-50 [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white text-lg text-blue-700 shadow-sm">+</span>
                                Tambah jadwal / shift
                            </span>
                            <svg class="add-chevron h-4 w-4 transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m6 9 6 6 6-6"></path>
                            </svg>
                        </summary>

                        <div class="border-t border-blue-100 p-4">
                            <form method="POST" action="{{ route('schedules.store', $department) }}">
                                @csrf

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label class="block text-xs font-medium text-slate-600 sm:col-span-2">
                                        Nama shift
                                        <input
                                            name="name"
                                            placeholder="Contoh: Shift Pagi"
                                            required
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                                        >
                                    </label>

                                    <label class="block text-xs font-medium text-slate-600">
                                        Jam masuk
                                        <input
                                            type="time"
                                            name="start_time"
                                            value="08:00"
                                            required
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                                        >
                                    </label>

                                    <label class="block text-xs font-medium text-slate-600">
                                        Jam pulang
                                        <input
                                            type="time"
                                            name="end_time"
                                            value="17:00"
                                            required
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                                        >
                                    </label>

                                    <label class="block text-xs font-medium text-slate-600 sm:col-span-2">
                                        Toleransi terlambat (menit)
                                        <input
                                            type="number"
                                            name="late_tolerance_minutes"
                                            min="0"
                                            max="180"
                                            value="10"
                                            required
                                            class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"
                                        >
                                    </label>
                                </div>

                                <div class="mt-4">
                                    <p class="mb-2 text-xs font-semibold text-slate-600">Hari kerja</p>
                                    <div class="flex flex-wrap gap-x-4 gap-y-2">
                                        @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $n => $day)
                                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                                                <input
                                                    type="checkbox"
                                                    name="work_days[]"
                                                    value="{{ $n }}"
                                                    @checked($n <= 5)
                                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                                >
                                                {{ $day }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    class="mt-4 inline-flex items-center rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-800"
                                >
                                    Tambah Shift
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </details>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
            <p class="font-semibold text-slate-700">Belum ada departemen</p>
            <p class="mt-1 text-sm text-slate-500">Buat departemen terlebih dahulu sebelum menambahkan jadwal kerja.</p>
        </div>
    @endforelse
</div>

<style>
    .department-accordion > summary,
    .shift-accordion > summary,
    .add-shift-accordion > summary {
        list-style: none;
    }

    .department-accordion > summary::-webkit-details-marker,
    .shift-accordion > summary::-webkit-details-marker,
    .add-shift-accordion > summary::-webkit-details-marker {
        display: none;
    }

    .department-accordion[open] > summary .department-chevron,
    .shift-accordion[open] > summary .shift-chevron,
    .add-shift-accordion[open] > summary .add-chevron {
        transform: rotate(180deg);
    }

    .department-accordion:not([open]) .department-toggle-label {
        font-size: 0;
    }

    .department-accordion:not([open]) .department-toggle-label::after {
        content: "Buka";
        font-size: 12px;
    }

    .shift-accordion > summary:focus-visible,
    .add-shift-accordion > summary:focus-visible,
    .department-accordion > summary:focus-visible {
        outline: 2px solid #60a5fa;
        outline-offset: -2px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.department-accordion').forEach(function (department) {
            const openButton = department.querySelector('.open-shifts');
            const closeButton = department.querySelector('.close-shifts');

            if (openButton) {
                openButton.addEventListener('click', function () {
                    department.querySelectorAll('.shift-accordion, .add-shift-accordion').forEach(function (item) {
                        item.open = true;
                    });
                });
            }

            if (closeButton) {
                closeButton.addEventListener('click', function () {
                    department.querySelectorAll('.shift-accordion, .add-shift-accordion').forEach(function (item) {
                        item.open = false;
                    });
                });
            }
        });

        const openAll = document.getElementById('openAllDepartments');
        const closeAll = document.getElementById('closeAllDepartments');

        if (openAll) {
            openAll.addEventListener('click', function () {
                document.querySelectorAll('.department-accordion').forEach(function (item) {
                    item.open = true;
                });
            });
        }

        if (closeAll) {
            closeAll.addEventListener('click', function () {
                document.querySelectorAll('.department-accordion').forEach(function (item) {
                    item.open = false;
                });
            });
        }
    });
</script>
@endsection
