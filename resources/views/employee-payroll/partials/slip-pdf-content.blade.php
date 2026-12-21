@php
    $period = \Carbon\Carbon::create($item->run->year, $item->run->month, 1);
    $absenceDeduction = (float) $item->daily_deduction * (int) $item->absence_days;
    $totalIncome = (float) $item->monthly_salary + (float) $item->position_allowance + (float) $item->overtime_amount;
    $totalDeductions = $absenceDeduction + (float) $item->bpjs_health_deduction + (float) $item->bpjs_jht_deduction;
    $logoPath = public_path('images/jsg_logo.png');
    $logoData = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
    $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<div class="header">
    <table class="brand-table"><tr>
        <td style="width:76px"><img class="logo" src="{{ $logoData }}" alt="Logo JSG"></td>
        <td><div class="brand-name">PT JUWARA SOLUTION GLOBAL</div><div class="brand-sub">PEOPLE &amp; WORKFORCE</div></td>
        <td class="doc-label">PAYSLIP<br>SLIP GAJI KARYAWAN</td>
    </tr></table>
</div>

<div class="title-row">
    <div class="title">Slip Gaji Karyawan</div>
    <div class="muted">Periode {{ $period->translatedFormat('F Y') }}</div>
</div>

<table class="meta">
    <tr>
        <td><div class="meta-label">Nama karyawan</div><div class="meta-value">{{ $item->employee_name }}</div></td>
        <td><div class="meta-label">NIK / Kode karyawan</div><div class="meta-value">{{ $item->employee_code ?: '—' }}</div></td>
    </tr>
    <tr>
        <td><div class="meta-label">Departemen</div><div class="meta-value">{{ $item->department_name ?: '—' }}</div></td>
        <td><div class="meta-label">Tanggal terbit</div><div class="meta-value">{{ $item->run->finalized_at?->translatedFormat('d F Y') ?? '—' }}</div></td>
    </tr>
</table>

<table class="columns"><tr>
    <td>
        <div class="section-title income-title">PENDAPATAN</div>
        <table class="detail">
            <tr><td>Gaji pokok</td><td class="amount">{{ $rupiah($item->monthly_salary) }}</td></tr>
            <tr><td>Tunjangan jabatan</td><td class="amount">{{ $rupiah($item->position_allowance) }}</td></tr>
            <tr><td>Lembur</td><td class="amount">{{ $rupiah($item->overtime_amount) }}</td></tr>
            <tr class="sub-total"><td>Total pendapatan</td><td class="amount">{{ $rupiah($totalIncome) }}</td></tr>
        </table>
    </td>
    <td>
        <div class="section-title deduction-title">POTONGAN</div>
        <table class="detail">
            <tr><td>Ketidakhadiran ({{ $item->absence_days }} hari)</td><td class="amount">{{ $rupiah($absenceDeduction) }}</td></tr>
            <tr><td>BPJS Kesehatan (1%)</td><td class="amount">{{ $rupiah($item->bpjs_health_deduction) }}</td></tr>
            <tr><td>BPJS Ketenagakerjaan – JHT (2%)</td><td class="amount">{{ $rupiah($item->bpjs_jht_deduction) }}</td></tr>
            <tr class="deduction-total"><td>Total potongan</td><td class="amount">{{ $rupiah($totalDeductions) }}</td></tr>
        </table>
    </td>
</tr></table>

<table class="net"><tr>
    <td><div class="net-label">GAJI BERSIH DITERIMA</div><div style="font-size:8px;color:#cbd5e1;margin-top:4px">Pendapatan dikurangi potongan</div></td>
    <td class="net-amount">{{ $rupiah($item->net_salary) }}</td>
</tr></table>

<div class="foot">BPJS dihitung dari gaji pokok saja sesuai konfigurasi payroll. Potongan ketidakhadiran dihitung dari gaji pokok ÷ 25 × jumlah hari tidak hadir terjadwal.</div>
<div class="signature">Dokumen diterbitkan secara elektronik oleh HRD PT Juwara Solution Global.</div>
