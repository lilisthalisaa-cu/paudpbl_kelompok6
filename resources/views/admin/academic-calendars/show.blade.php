@extends('admin.layouts.app')

@section('title', 'Detail Kalender Akademik')

@section('content')
@php
    $today = now()->startOfDay();
    $start = \Carbon\Carbon::parse($academicCalendar->start_date)->startOfDay();
    $end = $academicCalendar->end_date
        ? \Carbon\Carbon::parse($academicCalendar->end_date)->startOfDay()
        : $start;

    if ($start->gt($today)) {
        $status = 'Akan Datang';
        $statusClass = 'status-upcoming';
    } elseif ($end->lt($today)) {
        $status = 'Selesai';
        $statusClass = 'status-finished';
    } else {
        $status = 'Berlangsung';
        $statusClass = 'status-ongoing';
    }

    $categoryClasses = [
        'Kegiatan Sekolah' => 'category-school',
        'Kegiatan Siswa' => 'category-student',
        'Pertemuan' => 'category-meeting',
        'Hari Libur' => 'category-holiday',
    ];

    $categoryClass = $categoryClasses[$academicCalendar->category] ?? '';
@endphp

<div class="academic-index-page">
    <div class="academic-index-heading">
        <div>
            <h1>Detail Kalender Akademik</h1>
            <p>Informasi lengkap agenda kalender akademik yang tersimpan.</p>
        </div>

        <div class="academic-index-toolbar">
            <a href="{{ route('admin.academic-calendars.index') }}"
               class="academic-add-button">
                Kembali ke Daftar
            </a>

            <a href="{{ route('admin.academic-calendars.edit', $academicCalendar) }}"
               class="academic-add-button">
                Edit Agenda
            </a>
        </div>
    </div>

    <div class="academic-table-card" style="padding: 24px;">
        <table class="table table-bordered" style="width: 100%; border-collapse: collapse;">
            <tbody>
                <tr>
                    <th style="width: 220px; text-align: left; padding: 10px;">Nama Kegiatan</th>
                    <td style="padding: 10px;">{{ $academicCalendar->title }}</td>
                </tr>
                <tr>
                    <th style="text-align: left; padding: 10px;">Kategori</th>
                    <td style="padding: 10px;">
                        <span class="academic-category {{ $categoryClass }}">
                            {{ $academicCalendar->category }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <th style="text-align: left; padding: 10px;">Tanggal Mulai</th>
                    <td style="padding: 10px;">{{ $start->format('d M Y') }}</td>
                </tr>
                <tr>
                    <th style="text-align: left; padding: 10px;">Tanggal Selesai</th>
                    <td style="padding: 10px;">
                        {{ $academicCalendar->end_date ? $end->format('d M Y') : '—' }}
                    </td>
                </tr>
                <tr>
                    <th style="text-align: left; padding: 10px;">Status</th>
                    <td style="padding: 10px;">
                        <span class="academic-status {{ $statusClass }}">
                            {{ $status }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <th style="text-align: left; padding: 10px;">Deskripsi</th>
                    <td style="padding: 10px;">
                        {{ $academicCalendar->description ?: '—' }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
            <form action="{{ route('admin.academic-calendars.destroy', $academicCalendar) }}"
                  method="POST"
                  onsubmit="return confirm('Yakin ingin menghapus kegiatan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="academic-action delete">Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection