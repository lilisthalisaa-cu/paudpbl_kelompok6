<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link
        rel="stylesheet"
        href="{{ public_path('css/teacher-pdf.css') }}"
    >
    <title>Checklist Harian</title>
</head>

<body>
@php
    $firstChecklist = $checklists->first();
    $dateCarbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date ?? optional($firstChecklist)->date ?? now());
    $classModel = $class ?? optional($firstChecklist)->schoolClass;
    $className = $className ?? optional($classModel)->name ?? '-';
    $academicYear = $academicYear ?? ($dateCarbon->month >= 7
        ? $dateCarbon->year . '/' . ($dateCarbon->year + 1)
        : ($dateCarbon->year - 1) . '/' . $dateCarbon->year);
    $teacherModel = $teacher ?? optional($firstChecklist)->teacher;
    $homeroomName = optional($teacherModel)->name
        ?? optional(optional($teacherModel)->user)->name
        ?? auth()->user()->name
        ?? 'RETNO PUJIASTUTI O, S.Psi';
@endphp

    {{-- =====================================================
         DATA SISWA
         ===================================================== --}}

    @php
        $students = $checklists
            ->filter(function ($item) {
                return $item->student;
            })
            ->groupBy('student_id');

        /*
         * Satu baris mewakili satu tujuan pembelajaran.
         * Data dikelompokkan berdasarkan observation + context.
         */
        $rows = $checklists->groupBy(function ($item) {
            $objective = $item->learning_objective ?: ($item->observation ?: '-');
            return $objective . '||' . ($item->context ?? '-');
        });

        /*
         * Maksimal 10 siswa dalam satu halaman.
         */
        $studentChunks = $students->values()->chunk(10);
    @endphp


    {{-- =====================================================
         HEADER HALAMAN
         ===================================================== --}}

    <div class="pdf-header">
        <table class="pdf-header-table">
            <tr>
                {{-- LOGO --}}
                <td class="pdf-logo-cell">
                    @php
                        $logoPath = public_path('images/LogoPaud.jpeg');
                    @endphp

                    @if (file_exists($logoPath))
                        <img
                            src="data:image/jpeg;base64,{{ base64_encode(file_get_contents($logoPath)) }}"
                            class="pdf-logo"
                        >
                    @endif
                </td>

                {{-- JUDUL --}}
                <td class="pdf-title-cell">
                    <div>CEKLIST HARIAN</div>
                    <div>KB ROUDLOTUL ILMI</div>
                    <div>{{ $academicYear }}</div>
                </td>

                {{-- TANGGAL --}}
                <td class="pdf-date-cell">
                    Singojuruh,
                    {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}
                </td>
            </tr>
        </table>
    </div>


    {{-- =====================================================
         JIKA TIDAK ADA DATA
         ===================================================== --}}

    @if ($students->isEmpty())

        <table class="pdf-theme-table">
            <tr>
                <td>
                    TEMA :
                    {{ strtoupper($checklists->first()->theme ?? 'KEGIATAN HARIAN') }}
                </td>
            </tr>
        </table>

        <table class="pdf-checklist-table">
            <tr>
                <td
                    colspan="4"
                    style="text-align:center;padding:20px;"
                >
                    Belum ada data checklist harian.
                </td>
            </tr>
        </table>

    @else

        {{-- =================================================
             LOOP HALAMAN
             ================================================= --}}

        @foreach ($studentChunks as $chunkIndex => $studentChunk)

            {{-- PAGE BREAK UNTUK HALAMAN BERIKUTNYA --}}
            @if ($chunkIndex > 0)
                <div class="pdf-page-break"></div>

                <div class="pdf-page-header">
                    <div>CEKLIST HARIAN</div>
                    <div>KB ROUDLOTUL ILMI</div>
                    <div>{{ $academicYear }}</div>
                </div>
            @endif

            {{-- TEMA --}}
            <table class="pdf-theme-table">
                <tr>
                    <td>
                        TEMA :
                        {{ strtoupper($checklists->first()->theme ?? 'KEGIATAN HARIAN') }}
                    </td>
                </tr>
            </table>

            {{-- TABEL CHECKLIST --}}
            <table class="pdf-checklist-table">
                <thead>
                    {{-- BARIS HEADER PERTAMA --}}
                    <tr>
                        <th rowspan="2" class="pdf-col-no">No</th>
                        <th rowspan="2" class="pdf-col-tujuan">Tujuan Pembelajaran</th>
                        <th
                            colspan="{{ 2 + count($studentChunk) }}"
                            class="pdf-hasil-header"
                        >
                            Hasil Pengamatan
                        </th>
                    </tr>

                    {{-- BARIS HEADER KEDUA --}}
                    <tr>
                        <th class="pdf-col-konteks">Konteks</th>

                        @foreach ($studentChunk as $student)
                            <th class="pdf-student-col">
                                {{ $student->first()->student->name ?? '-' }}
                            </th>
                        @endforeach

                        <th class="pdf-keterangan-col">Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($rows as $rowIndex => $rowGroup)
                        @php
                            $firstRow = $rowGroup->first();

                            $notes = $rowGroup
                                ->filter(function ($item) {
                                    return !empty($item->notes);
                                })
                                ->map(function ($item) {
                                    return $item->notes;
                                })
                                ->unique()
                                ->values();
                        @endphp

                        <tr>
                            {{-- NO --}}
                            <td class="pdf-number">{{ $loop->iteration }}</td>

                            {{-- TUJUAN PEMBELAJARAN --}}
                            <td class="pdf-objective">{{ $firstRow->learning_objective ?: ($firstRow->observation ?: '-') }}</td>

                            {{-- KONTEKS --}}
                            <td class="pdf-context">{{ $firstRow->context ?? '-' }}</td>

                            {{-- STATUS SETIAP SISWA --}}
                            @foreach ($studentChunk as $student)
                                @php
                                    $studentChecklist = $rowGroup
                                        ->where('student_id', $student->first()->student_id)
                                        ->first();
                                @endphp

                                <td class="pdf-status">
                                    @if ($studentChecklist)
                                        @if ($studentChecklist->status === 'SM')
                                            <span class="pdf-status-sm">SM</span>
                                        @else
                                            <span class="pdf-status-bm">BM</span>
                                        @endif
                                    @endif
                                </td>
                            @endforeach

                            {{-- KETERANGAN --}}
                            <td class="pdf-keterangan">
                                @if ($notes->isNotEmpty())
                                    @foreach ($notes as $note)
                                        <div>{{ $note }}</div>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- TANDA TANGAN --}}
            @if ($loop->last)
                <table class="pdf-signature">
                    <tr>
                        <td class="pdf-signature-left">
                            Mengetahui,<br>
                            Kepala KB Roudlotul Ilmi
                        </td>
                        <td></td>
                        <td class="pdf-signature-right">
                            Wali {{ $className }}
                        </td>
                    </tr>

                    <tr class="pdf-signature-space">
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>

                    <tr>
                        <td class="pdf-signature-left">
                            <strong>WIDYAWATI, S.Pd</strong>
                        </td>
                        <td></td>
                        <td class="pdf-signature-right">
                            <strong>{{ $homeroomName }}</strong>
                        </td>
                    </tr>
                </table>
            @endif

        @endforeach

    @endif

</body>

</html>
