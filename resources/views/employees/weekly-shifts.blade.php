@extends('layouts.app')
@section('title', 'Jadwal Mingguan Karyawan')
@section('content')
<div class="max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 p-6">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Jadwal Mingguan — {{ $employee->name }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $employee->department?->name }} · Pilih shift dengan mencentang kartu. Kosong berarti libur.</p>
    </div>
    @if($errors->any())<div class="mb-4 rounded-xl bg-rose-50 text-rose-700 p-3 text-sm">{{ $errors->first() }}</div>@endif
    @php
        $days = [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'];
        $selected = $employee->weeklyShifts->groupBy('day_of_week')->map(fn($rows) => $rows->pluck('work_schedule_id')->map(fn($id)=>(string)$id)->all())->all();
    @endphp
    <form method="POST" action="{{ route('employees.weekly-shifts.update', $employee) }}" class="space-y-4" id="weeklyShiftForm">@csrf @method('PUT')
        @foreach($days as $number => $day)
            @php($chosen = array_map('strval', (array)old("weekly_shifts.$number", $selected[$number] ?? [])))
            <section class="border border-slate-200 rounded-xl p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div><h2 class="font-semibold text-slate-800">{{ $day }}</h2><p class="text-xs text-slate-500">{{ $number <= 5 ? 'Hari kerja default' : 'Akhir pekan — opsional' }}</p></div>
                    <button type="button" class="text-xs font-semibold text-slate-500 hover:text-blue-700 clear-day" data-day="{{ $number }}">Hapus pilihan</button>
                </div>
                @if($schedules->isEmpty())
                    <p class="text-sm text-amber-700">Belum ada shift untuk departemen ini.</p>
                @else
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($schedules as $schedule)
                        <label class="shift-option flex gap-3 items-start border border-slate-200 rounded-xl p-3 cursor-pointer hover:border-blue-300 hover:bg-blue-50/40 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                            <input type="checkbox" name="weekly_shifts[{{ $number }}][]" value="{{ $schedule->id }}" class="weekly-shift-checkbox mt-1 h-4 w-4 rounded border-slate-300 text-blue-700" @checked(in_array((string)$schedule->id, $chosen, true))>
                            <span><span class="block font-semibold text-sm text-slate-800">{{ $schedule->name }}</span><span class="block text-xs text-slate-500 mt-1">{{ substr($schedule->start_time,0,5) }}–{{ substr($schedule->end_time,0,5) }}</span></span>
                        </label>
                    @endforeach
                    </div>
                @endif
                <div class="mt-3 flex items-center gap-2 text-xs">
                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 day-status" data-day-status="{{ $number }}">Libur</span>
                    <span class="text-slate-500 status-detail" data-status-detail="{{ $number }}">Belum ada shift dipilih.</span>
                </div>
            </section>
        @endforeach
        <div class="flex flex-wrap gap-2 pt-2">
            <button class="bg-blue-700 hover:bg-blue-800 text-white rounded-lg px-5 py-3 font-semibold">Simpan Jadwal</button>
            <a href="{{ route('employees.index') }}" class="border rounded-lg px-5 py-3">Batal</a>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const multiAllowed = @json((bool) $employee->can_multishift);
    const inputs = [...document.querySelectorAll('.weekly-shift-checkbox')];
    function updateStatuses() {
        document.querySelectorAll('[data-day-status]').forEach(status => {
            const day = status.dataset.dayStatus;
            const checked = inputs.filter(input => input.name === `weekly_shifts[${day}][]` && input.checked);
            status.textContent = checked.length ? `${checked.length} shift dipilih` : 'Libur';
            status.className = `inline-flex rounded-full px-2.5 py-1 day-status ${checked.length ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600'}`;
            const detail = document.querySelector(`[data-status-detail="${day}"]`);
            detail.textContent = checked.length ? checked.map(input => input.closest('label').querySelector('.font-semibold').textContent.trim()).join(', ') : 'Belum ada shift dipilih.';
        });
    }
    function enforceLimit(changed = null) {
        if (!multiAllowed) {
            const groups = {};
            inputs.forEach(input => (groups[input.name] ||= []).push(input));
            Object.values(groups).forEach(group => {
                if (group.filter(input => input.checked).length > 1 && changed?.checked) {
                    group.forEach(input => { if (input !== changed) input.checked = false; });
                }
                const hasChecked = group.some(input => input.checked);
                group.forEach(input => input.disabled = hasChecked && !input.checked);
            });
        }
        updateStatuses();
    }
    inputs.forEach(input => input.addEventListener('change', () => enforceLimit(input)));
    document.querySelectorAll('.clear-day').forEach(button => button.addEventListener('click', () => {
        inputs.filter(input => input.name === `weekly_shifts[${button.dataset.day}][]`).forEach(input => { input.checked = false; input.disabled = false; });
        updateStatuses();
    }));
    enforceLimit();
});
</script>
@endsection
