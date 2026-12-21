
@extends('layouts.app')

@section('title', 'Dashboard Manajemen')

@section('content')

{{-- =====================================================
     HEADER DASHBOARD
===================================================== --}}

<div class="dashboard-heading">
    <div>
        <div class="dashboard-eyebrow">
            <span></span> WORKSPACE OVERVIEW
        </div>

        <h2 class="dashboard-title">Ringkasan Kehadiran</h2>

        <p class="dashboard-subtitle">
            Pantau aktivitas karyawan dan pengajuan izin perusahaan.
        </p>
    </div>

    <div class="dashboard-date">
        <span class="dashboard-date-icon">▦</span>

        <span>
            <small>HARI INI</small>
            <strong>{{ $today->translatedFormat('l, d F Y') }}</strong>
        </span>

        <i></i>

        <span class="dashboard-updated">
            Update {{ now()->format('H:i') }}
        </span>
    </div>
</div>


{{-- =====================================================
     FILTER KEHADIRAN
===================================================== --}}

<section class="dashboard-filter">

    {{-- HEADER FILTER --}}
    <div class="dashboard-filter-header">

        <div class="dashboard-filter-heading">
            <span class="dashboard-filter-icon">▦</span>

            <div>
                <h3>Filter Kehadiran</h3>
                <p>Pilih periode untuk melihat rekap absensi.</p>
            </div>
        </div>

        <div class="dashboard-filter-period">
            Periode:
            <strong>{{ $periodLabel }}</strong>
        </div>

    </div>


    {{-- FORM FILTER --}}
    <form
        action="{{ route('dashboard') }}"
        method="GET"
        class="dashboard-filter-form"
    >

        {{-- TANGGAL --}}
        <div class="dashboard-filter-group">
            <label for="filter-date">Tanggal</label>

            <input
                type="date"
                name="date"
                id="filter-date"
                value="{{ request('date') }}"
            >
        </div>


        {{-- BULAN --}}
        <div class="dashboard-filter-group">
            <label for="filter-month">Bulan</label>

            <select name="month" id="filter-month">
                <option value="">Semua bulan</option>

                @foreach(range(1, 12) as $month)
                    <option
                        value="{{ $month }}"
                        @selected((string) request('month') === (string) $month)
                    >
                        {{ \Carbon\Carbon::create()->month($month)->translatedFormat('F') }}
                    </option>
                @endforeach
            </select>
        </div>


        {{-- TAHUN --}}
        <div class="dashboard-filter-group">
            <label for="filter-year">Tahun</label>

            <select name="year" id="filter-year">
                <option value="">Semua tahun</option>

                @foreach($availableYears as $year)
                    <option
                        value="{{ $year }}"
                        @selected((string) request('year') === (string) $year)
                    >
                        {{ $year }}
                    </option>
                @endforeach
            </select>
        </div>


        {{-- TOMBOL AKSI --}}
        <div class="dashboard-filter-actions">

            <button
                type="submit"
                class="dashboard-filter-submit"
            >
                <span>⌕</span>
                Terapkan
            </button>

            <a
                href="{{ route('dashboard') }}"
                class="dashboard-filter-reset"
            >
                Reset
            </a>

        </div>

    </form>


    {{-- INFORMASI PERIODE --}}
    <div class="dashboard-filter-footer">
        Menampilkan data periode:
        <strong>{{ $periodLabel }}</strong>
    </div>

</section>


{{-- =====================================================
     STATISTIK DASHBOARD
===================================================== --}}

<div class="dashboard-stat-grid">

    {{-- TOTAL KARYAWAN --}}
    <a href="{{ route('employees.index') }}" class="dashboard-stat-card stat-blue">

        <div class="stat-card-top">
            <span class="stat-card-label">Total Karyawan</span>
            <span class="stat-card-icon">♙</span>
        </div>

        <div class="stat-card-number">
            {{ $stats['employees'] }}
        </div>

        <div class="stat-card-bottom">
            <span>Akun karyawan aktif</span>
            <span class="stat-card-link">Lihat data <b>↗</b></span>
        </div>

        <span class="stat-card-glow"></span>

    </a>


    {{-- TOTAL HADIR --}}
    <a
        href="{{ route('attendance.index', request()->query()) }}"
        class="dashboard-stat-card stat-green"
    >

        <div class="stat-card-top">
            <span class="stat-card-label">Total Hadir</span>
            <span class="stat-card-icon">✓</span>
        </div>

        <div class="stat-card-number">
            {{ $stats['present'] }}
        </div>

        <div class="stat-card-bottom">
            <span>Kehadiran tercatat</span>
            <span class="stat-card-link">Lihat data <b>↗</b></span>
        </div>

        <span class="stat-card-glow"></span>

    </a>


    {{-- TOTAL TERLAMBAT --}}
    <a
        href="{{ route('attendance.index', array_merge(request()->query(), ['status' => 'terlambat'])) }}"
        class="dashboard-stat-card stat-orange"
    >

        <div class="stat-card-top">
            <span class="stat-card-label">Total Terlambat</span>
            <span class="stat-card-icon">◷</span>
        </div>

        <div class="stat-card-number">
            {{ $stats['late'] }}
        </div>

        <div class="stat-card-bottom">
            <span>Keterlambatan periode ini</span>
            <span class="stat-card-link">Lihat data <b>↗</b></span>
        </div>

        <span class="stat-card-glow"></span>

    </a>


    {{-- IZIN DALAM PERIODE --}}
    <a
        href="{{ route('leaves.index', ['active_today' => 1]) }}"
        class="dashboard-stat-card stat-cyan"
    >

        <div class="stat-card-top">
            <span class="stat-card-label">Izin dalam Periode</span>
            <span class="stat-card-icon">▤</span>
        </div>

        <div class="stat-card-number">
            {{ $stats['leave_today'] }}
        </div>

        <div class="stat-card-bottom">
            <span>Izin disetujui dan aktif</span>
            <span class="stat-card-link">Lihat data <b>↗</b></span>
        </div>

        <span class="stat-card-glow"></span>

    </a>


    {{-- MENUNGGU PERSETUJUAN --}}
    <a
        href="{{ route('leaves.index', ['status' => 'menunggu']) }}"
        class="dashboard-stat-card stat-purple"
    >

        <div class="stat-card-top">
            <span class="stat-card-label">Menunggu Persetujuan</span>
            <span class="stat-card-icon">▣</span>
        </div>

        <div class="stat-card-number">
            {{ $stats['pending'] }}
        </div>

        <div class="stat-card-bottom">
            <span>Pengajuan perlu ditinjau</span>
            <span class="stat-card-link">Tinjau <b>↗</b></span>
        </div>

        <span class="stat-card-glow"></span>

    </a>

</div>


{{-- =====================================================
     DATA ABSENSI DAN IZIN
===================================================== --}}

<div class="dashboard-content-grid">

    {{-- DATA ABSENSI --}}
    <section class="dashboard-panel attendance-panel">

        <div class="dashboard-panel-header">

            <div class="dashboard-panel-title-wrap">

                <span class="panel-icon panel-icon-green">◷</span>

                <div>
                    <h3>Data Absensi</h3>
                    <p>
                        Aktivitas check-in dan check-out pada {{ $periodLabel }}.
                    </p>
                </div>

            </div>

            <a
                href="{{ route('attendance.index', request()->query()) }}"
                class="panel-view-link"
            >
                Lihat semua <span>→</span>
            </a>

        </div>


        {{-- TABEL ABSENSI --}}
        <div class="dashboard-table-wrap">

            <table class="dashboard-table">

                <thead>
                    <tr>
                        <th>KARYAWAN</th>
                        <th>DEPARTEMEN</th>
                        <th class="text-center">MASUK</th>
                        <th class="text-center">PULANG</th>
                        <th class="text-center">STATUS</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($recent as $item)

                        <tr>

                            {{-- KARYAWAN --}}
                            <td>
                                <div class="employee-cell">

                                    <span class="employee-avatar">
                                        {{ strtoupper(substr($item->user->name, 0, 1)) }}
                                    </span>

                                    <span class="employee-info">
                                        <strong>
                                            {{ $item->user->name }}
                                        </strong>

                                        <small>
                                            {{ $item->user->email }}
                                        </small>
                                    </span>

                                </div>
                            </td>


                            {{-- DEPARTEMEN --}}
                            <td>
                                <span class="department-text">
                                    {{ $item->user->department?->name ?? '-' }}
                                </span>
                            </td>


                            {{-- JAM MASUK --}}
                            <td class="text-center">
                                <span class="time-value">
                                    {{ $item->check_in_at?->format('H:i') ?? '--:--' }}
                                </span>
                            </td>


                            {{-- JAM PULANG --}}
                            <td class="text-center">
                                <span class="time-value time-muted">
                                    {{ $item->check_out_at?->format('H:i') ?? '--:--' }}
                                </span>
                            </td>


                            {{-- STATUS --}}
                            <td class="text-center">

                                @if($item->status === 'terlambat')

                                    <span class="status-pill status-late">
                                        <i></i> Terlambat
                                    </span>

                                @else

                                    <span class="status-pill status-present">
                                        <i></i> Tepat waktu
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5">

                                <div class="dashboard-empty">
                                    <span class="empty-icon">◷</span>

                                    <strong>Belum ada absensi</strong>

                                    <small>
                                        Belum ada data absensi pada {{ $periodLabel }}.
                                    </small>
                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- FOOTER TABEL --}}
        <div class="panel-footer-note">
            <span class="live-dot"></span>
            Menampilkan catatan absensi pada {{ $periodLabel }}
        </div>

    </section>


    {{-- DAFTAR IZIN --}}
    <section class="dashboard-panel leave-panel">

        <div class="dashboard-panel-header">

            <div class="dashboard-panel-title-wrap">

                <span class="panel-icon panel-icon-cyan">▤</span>

                <div>
                    <h3>Izin dalam Periode</h3>
                    <p>Karyawan dengan izin yang disetujui.</p>
                </div>

            </div>

            <a
                href="{{ route('leaves.index', ['active_today' => 1]) }}"
                class="panel-view-link"
            >
                Lihat <span>→</span>
            </a>

        </div>


        {{-- DAFTAR KARYAWAN IZIN --}}
        <div class="leave-list">

            @forelse($todayLeaves as $leave)

                <div class="leave-list-item">

                    <span class="leave-avatar">
                        {{ strtoupper(substr($leave->user->name, 0, 1)) }}
                    </span>

                    <div class="leave-person">

                        <strong>
                            {{ $leave->user->name }}
                        </strong>

                        <small>
                            {{ $leave->user->department?->name ?? 'Tanpa departemen' }}
                        </small>

                        <small class="leave-date">
                            {{ $leave->start_date->format('d/m/Y') }}
                            –
                            {{ $leave->end_date->format('d/m/Y') }}
                        </small>

                    </div>

                    <span class="leave-type leave-type-{{ strtolower($leave->type) }}">
                        {{ ucfirst($leave->type) }}
                    </span>

                </div>

            @empty

                <div class="dashboard-empty leave-empty">

                    <span class="empty-icon">✓</span>

                    <strong>Tidak ada karyawan izin</strong>

                    <small>
                        Belum ada izin yang berlaku pada periode ini.
                    </small>

                </div>

            @endforelse

        </div>


        {{-- FOOTER IZIN --}}
        <a
            href="{{ route('leaves.index', ['active_today' => 1]) }}"
            class="leave-panel-footer"
        >
            Lihat daftar izin <span>→</span>
        </a>

    </section>

</div>

@endsection
