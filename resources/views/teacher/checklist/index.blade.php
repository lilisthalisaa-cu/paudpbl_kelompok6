@extends('teacher.layouts.app')

@section('content')
<div class="checklist-page">

    {{-- HEADER --}}
    <div class="checklist-page-header">
        <div class="checklist-page-icon">📋</div>
        <div>
            <h1>Daftar Checklist Harian</h1>
            <p>Data hasil pengamatan perkembangan anak yang sudah disimpan.</p>
        </div>
    </div>

    {{-- TOMBOL KEMBALI --}}
    <div class="checklist-back-action">
        <a href="{{ route('teacher.checklist.create') }}"
           class="checklist-back-button">
            &larr; Kembali ke Input Checklist
        </a>
    </div>

    {{-- FILTER --}}
    <div class="checklist-filter">
        <form method="GET"
            action="{{ route('teacher.checklist.index') }}"
            class="checklist-filter-form">

            <div class="filter-field">
                <label for="tanggal">Tanggal</label>
                <input type="date"
                    id="tanggal"
                    name="date"
                    value="{{ request('date') }}">
            </div>

            <div class="filter-field">
                <label for="tema">Tema</label>
                <input type="text"
                    id="tema"
                    name="theme"
                    placeholder="Cari tema..."
                    value="{{ request('theme') }}">
            </div>

            <div class="filter-field">
                <label for="siswa">Cari Siswa</label>
                <input type="text"
                    id="siswa"
                    name="student"
                    placeholder="Cari nama siswa..."
                    value="{{ request('student') }}">
            </div>

            <button type="submit" class="btn-search">
                🔍 Cari
            </button>

            <a href="{{ route('teacher.checklist.index') }}"
                class="btn-reset">
                Reset
            </a>

        </form>
    </div>

    {{-- TABEL DAFTAR CHECKLIST --}}
    <div class="checklist-table-card">

        <div class="checklist-table-heading">
            <h2>Daftar Checklist Harian</h2>
            <p>Detail hasil checklist siswa per hari, tema, dan tujuan pembelajaran.</p>
        </div>

        @php
            $sharedNotes = optional($checklists->first())->notes;
            $rowCount = method_exists($checklists, 'count') ? $checklists->count() : 0;
        @endphp

        <div class="checklist-table-wrapper">
            <table class="checklist-result-table">

                <thead>
                    <tr>
                        <th rowspan="2" class="col-no">No</th>
                        <th rowspan="2" class="col-student">Nama Siswa</th>

                        <th colspan="2" class="objective objective-1">
                            1. Anak mengenal doa sebelum bepergian
                        </th>

                        <th colspan="2" class="objective objective-2">
                            2. Anak berhitung sederhana jumlah benda/objek di tempat rekreasi
                        </th>

                        <th colspan="2" class="objective objective-3">
                            3. Anak percaya diri menceritakan pengalaman rekreasinya
                        </th>

                        <th colspan="2" class="objective objective-4">
                            4. Anak mencoba aktivitas seni seperti menggambar atau mewarnai
                        </th>

                        <th rowspan="2" class="col-notes">
                            Keterangan<br>(untuk semua siswa)
                        </th>

                        <th rowspan="2" class="col-action">Aksi</th>
                    </tr>

                    <tr>
                        <th class="objective-1">Konteks Kegiatan</th>
                        <th class="objective-1 col-status">Nilai</th>

                        <th class="objective-2">Konteks Kegiatan</th>
                        <th class="objective-2 col-status">Nilai</th>

                        <th class="objective-3">Konteks Kegiatan</th>
                        <th class="objective-3 col-status">Nilai</th>

                        <th class="objective-4">Konteks Kegiatan</th>
                        <th class="objective-4 col-status">Nilai</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($checklists as $checklist)
                        @php
                            $rowNumber = method_exists($checklists, 'firstItem') && $checklists->firstItem() !== null
                                ? $checklists->firstItem() + $loop->index
                                : $loop->iteration;

                            $checklistId = data_get($checklist, 'checklist_id', data_get($checklist, 'id'));
                            $studentName = data_get($checklist, 'student.name', '-');
                        @endphp
                        <tr>
                            {{-- NOMOR --}}
                            <td class="text-center">
                                {{ $rowNumber }}
                            </td>

                            {{-- NAMA SISWA --}}
                            <td class="student-name" style="min-width: 170px; white-space: normal; word-break: break-word;">
                                {{ $studentName }}
                            </td>

                            {{-- TUJUAN 1 --}}
                            <td style="min-width: 180px; white-space: normal;">
                                {{ data_get($checklist, 'objective1_context', '-') }}
                            </td>
                            <td class="text-center">
                                @php $s1 = data_get($checklist, 'objective1_status'); @endphp
                                @if ($s1 === 'SM')
                                    <span class="status-badge status-sm">SM</span>
                                @elseif ($s1 === 'BM')
                                    <span class="status-badge status-bm">BM</span>
                                @else
                                    -
                                @endif
                            </td>

                            {{-- TUJUAN 2 --}}
                            <td style="min-width: 180px; white-space: normal;">
                                {{ data_get($checklist, 'objective2_context', '-') }}
                            </td>
                            <td class="text-center">
                                @php $s2 = data_get($checklist, 'objective2_status'); @endphp
                                @if ($s2 === 'SM')
                                    <span class="status-badge status-sm">SM</span>
                                @elseif ($s2 === 'BM')
                                    <span class="status-badge status-bm">BM</span>
                                @else
                                    -
                                @endif
                            </td>

                            {{-- TUJUAN 3 --}}
                            <td style="min-width: 180px; white-space: normal;">
                                {{ data_get($checklist, 'objective3_context', '-') }}
                            </td>
                            <td class="text-center">
                                @php $s3 = data_get($checklist, 'objective3_status'); @endphp
                                @if ($s3 === 'SM')
                                    <span class="status-badge status-sm">SM</span>
                                @elseif ($s3 === 'BM')
                                    <span class="status-badge status-bm">BM</span>
                                @else
                                    -
                                @endif
                            </td>

                            {{-- TUJUAN 4 --}}
                            <td style="min-width: 180px; white-space: normal;">
                                {{ data_get($checklist, 'objective4_context', '-') }}
                            </td>
                            <td class="text-center">
                                @php $s4 = data_get($checklist, 'objective4_status'); @endphp
                                @if ($s4 === 'SM')
                                    <span class="status-badge status-sm">SM</span>
                                @elseif ($s4 === 'BM')
                                    <span class="status-badge status-bm">BM</span>
                                @else
                                    -
                                @endif
                            </td>

                            {{-- KETERANGAN --}}
                            @if ($loop->first)
                                <td class="shared-notes" rowspan="{{ $rowCount }}">
                                    {{ $sharedNotes ?: '-' }}
                                </td>
                            @endif

                            {{-- AKSI --}}
                            <td class="col-action">
                                <div class="checklist-actions">
                                    @if ($checklistId)
                                        <a href="{{ route('teacher.checklist.show', $checklistId) }}"
                                           class="btn-action btn-view"
                                           title="Lihat detail">
                                            Lihat
                                        </a>
                                    @else
                                        -
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="empty-data">
                                Belum ada data checklist yang tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- FOOTER DAN PAGINATION --}}
        <div class="checklist-table-footer">
            <span>
                Menampilkan {{ $rowCount }} data checklist
            </span>

            @if (method_exists($checklists, 'links'))
                <div class="checklist-pagination">
                    {{ $checklists->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection