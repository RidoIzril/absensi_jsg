@extends('layouts.app')
@section('title', isset($employee) ? 'Edit Karyawan' : 'Tambah Karyawan')
@section('content')
<div class="max-w-5xl space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-slate-800">{{ isset($employee) ? 'Edit Data Karyawan' : 'Tambah Karyawan' }}</h2>
            <p class="text-sm text-slate-500 mt-1">Atur data karyawan, gaji, dan jadwal kerja.</p>
        </div>
        <form method="POST" action="{{ isset($employee) ? route('employees.update', $employee) : route('employees.store') }}" id="employeeForm">
            @csrf
            @if(isset($employee)) @method('PUT') @endif
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach([['name','Nama lengkap',$employee->name ?? '','text'],['employee_code','NIK / Kode karyawan',$employee->employee_code ?? '','text'],['email','Email',$employee->email ?? '','email'],['position','Jabatan',$employee->position ?? '','text']] as $field)
                    <label class="text-sm font-medium text-slate-600">
                        {{ $field[1] }}
                        <input type="{{ $field[3] }}" name="{{ $field[0] }}" value="{{ old($field[0], $field[2]) }}" @if($field[0] !== 'position') required @endif class="mt-2 w-full border border-slate-200 rounded-xl px-3 py-3 focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        @error($field[0])<span class="text-xs text-rose-600">{{ $message }}</span>@enderror
                    </label>
                @endforeach
                <label class="text-sm font-medium text-slate-600">
                    Departemen
                    <select name="department_id" id="department_id" required class="mt-2 w-full rounded-xl border border-slate-200 p-3">
                        <option value="">Pilih departemen</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" data-mode="{{ $department->schedule_mode ?? 'single' }}" @selected(old('department_id', $employee->department_id ?? '') == $department->id)>{{ $department->name }} — {{ ($department->schedule_mode ?? 'single') === 'multi' ? 'Multi-shift' : 'Single Shift' }}</option>
                        @endforeach
                    </select>
                    @error('department_id')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium text-slate-600">
                    Gaji bulanan
                    <input type="hidden" name="monthly_salary" id="monthly_salary" value="{{ old('monthly_salary', $employee->monthly_salary ?? 0) }}">
                    <div class="mt-2 flex items-center rounded-xl border border-slate-200 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100">
                        <span class="pl-3 text-sm font-semibold text-slate-500">Rp</span>
                        <input type="text" id="monthly_salary_display" inputmode="numeric" autocomplete="off" value="{{ number_format((float)old('monthly_salary', $employee->monthly_salary ?? 0), 0, ',', '.') }}" placeholder="2.500.000" required class="w-full rounded-xl border-0 px-3 py-3 focus:ring-0">
                    </div>
                    <span class="block text-xs text-slate-500 mt-1">Potongan per hari = gaji bulanan ÷ 25.</span>
                    @error('monthly_salary')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-medium text-slate-600">
                    Tunjangan jabatan
                    <input type="number" min="0" step="1000" name="position_allowance"
                        value="{{ old('position_allowance', $employee->position_allowance ?? 0) }}"
                        class="mt-2 w-full rounded-xl border border-slate-200 p-3">
                    @error('position_allowance')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
                <div class="sm:col-span-2 rounded-xl border border-slate-200 p-4">
                    <div class="mb-3 text-sm font-semibold text-slate-800">Kepesertaan BPJS</div>
                    <div class="flex flex-wrap gap-5 text-sm text-slate-600">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="bpjs_health_active" value="1"
                                @checked(old('bpjs_health_active', $employee->bpjs_health_active ?? false))>
                            BPJS Kesehatan (potongan 1%)
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" name="bpjs_employment_active" value="1"
                                @checked(old('bpjs_employment_active', $employee->bpjs_employment_active ?? false))>
                            BPJS Ketenagakerjaan – JHT (potongan 2%)
                        </label>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Perhitungan pada slip menggunakan gaji pokok saja sebagai dasar.</p>
                </div>
                <label class="sm:col-span-2 flex items-start gap-3 rounded-xl border border-slate-200 p-4" id="multishiftToggle">
                    <input type="checkbox" name="can_multishift" id="can_multishift" value="1" class="mt-1 rounded" @checked(old('can_multishift', $employee->can_multishift ?? false))>
                    <span><span class="block text-sm font-semibold text-slate-800">Karyawan dapat bekerja multishift</span><span class="block text-xs text-slate-500 mt-1">Jika aktif, karyawan boleh memiliki lebih dari satu shift pada tanggal yang sama. Payroll tetap dihitung maksimal satu hari per tanggal.</span></span>
                </label>
            </div>

            <div class="mt-7 border-t border-slate-100 pt-6">
                <h3 class="font-bold text-slate-800">Jadwal Kerja</h3>
                <div id="singleShiftInfo" class="hidden mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    <div class="font-semibold">Single Shift — jadwal otomatis</div>
                    <p class="mt-1">Shift yang tersedia akan diterapkan otomatis dari Senin sampai Jumat. Sabtu, Minggu, dan tanggal merah nasional aktif menjadi hari libur. Tidak perlu mengatur shift per hari.</p>
                    <div id="singleShiftPreview" class="mt-3 grid sm:grid-cols-5 gap-2"></div>
                </div>
                <div id="multiShiftInfo" class="hidden">
                    <p class="text-sm text-slate-500 mt-1">Pilih shift untuk setiap hari. Jadwal berulang setiap minggu sampai HRD mengubahnya.</p>
                    <label class="block text-sm font-medium text-slate-600 mt-4 max-w-xl">
                        Jadwal lama (fallback)
                        <select name="work_schedule_id" id="work_schedule_id" class="mt-2 w-full rounded-xl border border-slate-200 p-3">
                            <option value="">Tidak menggunakan jadwal lama</option>
                            @foreach($schedules as $schedule)
                                <option value="{{ $schedule->id }}" data-department="{{ $schedule->department_id }}" data-name="{{ $schedule->name }}" data-time="{{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }}" @selected(old('work_schedule_id', $employee->work_schedule_id ?? '') == $schedule->id)>{{ $schedule->name }} ({{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }})</option>
                            @endforeach
                        </select>
                        <span class="block text-xs text-slate-500 mt-1">Fallback untuk data karyawan lama yang belum memiliki penugasan mingguan.</span>
                    </label>
                    <div class="grid md:grid-cols-2 gap-4 mt-4">
                        @php($days = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'])
                        @foreach($days as $day => $dayName)
                            @php($selectedIds = array_map('strval', (array)old("weekly_shifts.$day", $weeklyAssignments[$day] ?? [])))
                            <section class="rounded-xl border border-slate-200 p-4">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div><h4 class="font-semibold text-slate-800">{{ $dayName }}</h4><p class="text-xs text-slate-500">{{ $day <= 5 ? 'Hari kerja default' : 'Akhir pekan — opsional' }}</p></div>
                                    <button type="button" class="clear-day text-xs font-semibold text-slate-500 hover:text-blue-700" data-day="{{ $day }}">Hapus pilihan</button>
                                </div>
                                <div class="grid gap-2">
                                    @foreach($schedules as $schedule)
                                        <label class="shift-option flex items-start gap-3 rounded-lg border border-slate-200 p-3 cursor-pointer hover:bg-blue-50 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50" data-department="{{ $schedule->department_id }}">
                                            <input type="checkbox" name="weekly_shifts[{{ $day }}][]" value="{{ $schedule->id }}" class="weekly-shift-checkbox mt-1 rounded text-blue-700" @checked(in_array((string)$schedule->id, $selectedIds, true))>
                                            <span><span class="block text-sm font-semibold text-slate-800">{{ $schedule->name }}</span><span class="block text-xs text-slate-500 mt-1">{{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }}</span></span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-xs day-status" data-day-status="{{ $day }}">Libur</p>
                            </section>
                        @endforeach
                    </div>
                    @error('weekly_shifts')<p class="text-sm text-rose-600 mt-2">{{ $message }}</p>@enderror
                </div>
            </div>
            @if(!isset($employee))
                <label class="block text-sm font-medium text-slate-600 mt-5">Password awal
                    <input name="password" type="password" required minlength="8" autocomplete="new-password" class="mt-2 w-full border border-slate-200 rounded-xl px-3 py-3">
                    @error('password')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror
                </label>
            @endif
            <div class="flex gap-3 mt-7">
                <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white rounded-xl px-5 py-3 font-semibold">Simpan</button>
                <a href="{{ route('employees.index') }}" class="border border-slate-200 rounded-xl px-5 py-3">Batal</a>
            </div>
        </form>
    </div>
    @if(isset($employee))
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><h3 class="font-bold text-slate-800">Pendaftaran Wajah</h3><p class="mt-1 text-xs text-slate-500">Pendaftaran dilakukan HRD dengan persetujuan karyawan.</p>
                    @if(is_array($employee->face_descriptor))<span class="mt-2 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Sudah terdaftar · {{ $employee->face_registered_at?->format('d/m/Y H:i') }}</span>
                    @else<span class="mt-2 inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Belum terdaftar</span>@endif
                </div>
                <a href="{{ route('employees.face.register', $employee) }}" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white">{{ is_array($employee->face_descriptor) ? 'Daftarkan Ulang Wajah' : 'Daftarkan Wajah' }}</a>
            </div>
            @if(is_array($employee->face_descriptor))
                <form method="POST" action="{{ route('employees.face.destroy', $employee) }}" class="mt-3" onsubmit="return confirm('Hapus data biometrik wajah karyawan ini?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Hapus data wajah</button></form>
            @endif
        </div>
    @endif
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const department = document.getElementById('department_id');
    const multiToggle = document.getElementById('can_multishift');
    const salaryDisplay = document.getElementById('monthly_salary_display');
    const salaryHidden = document.getElementById('monthly_salary');
    const digits = value => (value || '').replace(/\D/g, '');
    const format = value => digits(value).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    salaryDisplay.addEventListener('input', () => { salaryDisplay.value = format(salaryDisplay.value); salaryHidden.value = digits(salaryDisplay.value); });
    salaryHidden.value = digits(salaryDisplay.value);
    document.getElementById('employeeForm').addEventListener('submit', () => salaryHidden.value = digits(salaryDisplay.value));

    const dayNames = ['Senin','Selasa','Rabu','Kamis','Jumat'];
    function updateStatuses() {
        document.querySelectorAll('[data-day-status]').forEach(el => {
            const day = el.dataset.dayStatus;
            const count = document.querySelectorAll(`input[name="weekly_shifts[${day}][]"]:checked:not(:disabled)`).length;
            el.textContent = count ? `${count} shift dipilih` : 'Libur';
            el.className = `mt-2 text-xs day-status ${count ? 'text-blue-700' : 'text-slate-500'}`;
        });
    }
    function enforceMultishift(changedInput = null) {
        const allowed = multiToggle.checked;
        const groups = {};
        document.querySelectorAll('.weekly-shift-checkbox').forEach(input => {
            (groups[input.name] ||= []).push(input);
        });

        Object.values(groups).forEach(group => {
            if (!allowed && group.filter(input => input.checked).length > 1) {
                // Ketika opsi multishift dimatikan, pertahankan pilihan yang
                // baru diklik (jika ada), selain itu pertahankan pilihan pertama.
                const keep = changedInput && group.includes(changedInput) && changedInput.checked
                    ? changedInput
                    : group.find(input => input.checked);
                group.forEach(input => { if (input !== keep) input.checked = false; });
            }
            const selected = group.some(input => input.checked);
            group.forEach(input => {
                const label = input.closest('.shift-option');
                const visible = label && !label.hidden;
                input.disabled = !visible || (!allowed && selected && !input.checked);
            });
        });
        updateStatuses();
    }
    function updateMode() {
        const option = department.selectedOptions[0];
        const mode = option?.dataset.mode || 'single';
        const isMulti = mode === 'multi';
        document.getElementById('singleShiftInfo').classList.toggle('hidden', isMulti);
        document.getElementById('multiShiftInfo').classList.toggle('hidden', !isMulti);
        document.getElementById('multishiftToggle').classList.toggle('hidden', !isMulti);

        // Dalam mode Multi-shift, tampilkan kartu pilihan shift yang berasal
        // dari departemen terpilih. Jika departemen belum dipilih, jangan tampilkan.
        document.querySelectorAll('.shift-option').forEach(label => {
            const sameDepartment = String(label.dataset.department) === String(department.value);
            label.hidden = !isMulti || !department.value || !sameDepartment;
            const checkbox = label.querySelector('.weekly-shift-checkbox');
            if (!sameDepartment) {
                checkbox.checked = false;
                checkbox.disabled = true;
            } else {
                checkbox.disabled = !isMulti;
            }
        });

        const legacy = document.getElementById('work_schedule_id');
        [...legacy.options].forEach(o => {
            if (!o.value) return;
            o.hidden = String(o.dataset.department) !== String(department.value);
        });

        if (isMulti) {
            enforceMultishift();
        } else {
            updateStatuses();
        }
    }
    document.querySelectorAll('.clear-day').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll(`input[name="weekly_shifts[${btn.dataset.day}][]"]`).forEach(i => i.checked = false);
        enforceMultishift();
    }));
    document.querySelectorAll('.weekly-shift-checkbox').forEach(input => input.addEventListener('change', () => {
        if (!multiToggle.checked && input.checked) {
            document.querySelectorAll(`input[name="${CSS.escape(input.name)}"]`).forEach(peer => { if (peer !== input) peer.checked = false; });
        }
        enforceMultishift(input);
    }));
    multiToggle.addEventListener('change', () => enforceMultishift());
    department.addEventListener('change', updateMode);
    updateMode();
});
</script>
@endsection
