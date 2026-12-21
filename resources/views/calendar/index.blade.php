
@extends('layouts.app')

@section('title', 'Kalender Kehadiran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/calendar.css') }}">
@endpush

@section('content')

@php
    $labels = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'cuti' => 'Cuti',
        'libur' => 'Libur',
        'alpha' => 'Belum Absen',
    ];

    $colors = [
        'hadir' => 'hadir',
        'terlambat' => 'terlambat',
        'izin' => 'izin',
        'sakit' => 'sakit',
        'cuti' => 'cuti',
        'libur' => 'libur',
        'alpha' => 'alpha',
    ];

    $prevMonth = $start->copy()->subMonth()->format('Y-m');
    $nextMonth = $start->copy()->addMonth()->format('Y-m');

    $isFirstAccountMonth = $minMonth && $start->format('Y-m') <= $minMonth;
@endphp

<div class="calendar-page">

    {{-- HEADER --}}
    <section class="calendar-profile">

        <div class="calendar-profile-info">
            <span class="calendar-eyebrow">
                Ringkasan kehadiran bulanan
            </span>

            <h2>
                {{ $selectedEmployee?->name ?? 'Kalender Kehadiran' }}
            </h2>

            <p>
                {{ $selectedEmployee?->department?->name ?? '' }}
            </p>

            @if($accountStart)
                <small>
                    Riwayat dihitung sejak
                    {{ $accountStart->translatedFormat('d F Y') }}
                </small>
            @endif
        </div>

        <form method="GET" class="calendar-filter">

            <input
                type="month"
                name="month"
                value="{{ $month }}"
                @if($minMonth) min="{{ $minMonth }}" @endif
            >

            <button type="submit">
                Tampilkan
            </button>

        </form>

    </section>


    {{-- KALENDER --}}
    <section class="calendar-container">

        {{-- NAVIGASI BULAN --}}
        <div class="calendar-navigation">

            @if(!$isFirstAccountMonth)
                <a href="{{ route('calendar.index', array_merge(request()->except('month'), ['month' => $prevMonth])) }}"
                   class="calendar-nav-button">
                    <span>←</span>
                    <span class="nav-text">Bulan lalu</span>
                </a>
            @else
                <span class="calendar-nav-button disabled">
                    <span>←</span>
                    <span class="nav-text">Bulan lalu</span>
                </span>
            @endif

            <h3>
                {{ $start->translatedFormat('F Y') }}
            </h3>

            <a href="{{ route('calendar.index', array_merge(request()->except('month'), ['month' => $nextMonth])) }}"
               class="calendar-nav-button">
                <span class="nav-text">Bulan depan</span>
                <span>→</span>
            </a>

        </div>


        {{-- GRID KALENDER --}}
        <div class="calendar-scroll">

            <div class="calendar-grid">

                {{-- NAMA HARI --}}
                @foreach(['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $dayName)

                    <div class="calendar-weekday">
                        {{ $dayName }}
                    </div>

                @endforeach


                {{-- TANGGAL --}}
                @foreach($days as $day)

                    @php
                        $holiday = $day['holiday'] ?? null;

                        $isHoliday = $holiday && !$day['before_account'];

                        $isAttendance = !empty($day['attendance']);
                        $isLeave = !empty($day['leave']);

                        $holidayLabel = null;

                        if ($isHoliday) {
                            if ($holiday->type === 'nasional') {
                                $holidayLabel = 'Nasional';
                            } elseif ($holiday->type === 'cuti_bersama') {
                                $holidayLabel = 'Cuti Bersama';
                            } else {
                                $holidayLabel = 'Perusahaan';
                            }
                        }

                        $status = $day['status'];
                    @endphp

                    <div class="calendar-day
                        {{ !$day['in_month'] ? 'outside-month' : '' }}
                        {{ $day['before_account'] ? 'before-account' : '' }}
                        {{ $isHoliday ? 'holiday-day' : '' }}
                        {{ $day['date']->isToday() ? 'today' : '' }}
                    ">

                        {{-- NOMOR TANGGAL --}}
                        <div class="calendar-day-header">

                            <span class="calendar-date">
                                {{ $day['date']->day }}
                            </span>

                            @if($day['date']->isToday())
                                <span class="today-label">
                                    Hari ini
                                </span>
                            @endif

                        </div>


                        {{-- INFORMASI HARI LIBUR --}}
                        @if($isHoliday)

                            <div class="holiday-information">

                                <span class="holiday-type
                                    {{ $holiday->type === 'cuti_bersama'
                                        ? 'collective'
                                        : ($holiday->type === 'nasional'
                                            ? 'national'
                                            : 'company') }}">
                                    {{ $holidayLabel }}
                                </span>

                                <p class="holiday-name"
                                   title="{{ $holiday->name }}">
                                    {{ $holiday->name }}
                                </p>

                            </div>

                        @endif


                        {{-- STATUS KEHADIRAN --}}
                        @if($status && (!$isHoliday || $isAttendance || $isLeave))

                            <div class="calendar-status-wrapper">

                                <span class="calendar-status status-{{ $colors[$status] ?? 'libur' }}">
                                    {{ $labels[$status] ?? ucfirst($status) }}
                                </span>

                            </div>

                        @endif


                        {{-- JAM ABSENSI --}}
                        @if($day['attendance'])

                            <div class="calendar-attendance-time">
                                <span>
                                    {{ $day['attendance']->check_in_at?->format('H:i') ?? '--:--' }}
                                </span>

                                <span>–</span>

                                <span>
                                    {{ $day['attendance']->check_out_at?->format('H:i') ?? '--:--' }}
                                </span>
                            </div>

                        @elseif($day['leave'])

                            <div class="calendar-leave-info">
                                Pengajuan disetujui
                            </div>

                        @endif

                    </div>

                @endforeach

            </div>

        </div>


        {{-- LEGENDA --}}
        <div class="calendar-legend">

            @foreach($labels as $key => $label)

                <div class="legend-item">
                    <span class="legend-dot status-{{ $colors[$key] }}"></span>
                    <span>{{ $label }}</span>
                </div>

            @endforeach

            <div class="legend-item">
                <span class="legend-dot status-national"></span>
                <span>Libur Nasional</span>
            </div>

            <div class="legend-item">
                <span class="legend-dot status-collective"></span>
                <span>Cuti Bersama</span>
            </div>

        </div>

    </section>

</div>

@endsection
