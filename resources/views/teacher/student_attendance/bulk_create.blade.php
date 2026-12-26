
<style>
.status-select.is-invalid, select.is-invalid {
  border: 2px solid #dc2626 !important;
  background-color: #fef2f2 !important;
  color: #991b1b !important;
  box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.18);
}
</style>
@extends('teacher.layouts.app')

@section('title', 'Absensi Siswa Bulanan')

@section('content')

<div class="card">

  <div class="card-head top-head">

    <div>

      <h2 class="card-title">
        Presensi Siswa 
      </h2>

      <div class="muted">
        Input presensi siswa selama 1 bulan.
      </div>

    </div>

  </div>

      @if(session('success'))
    <div class="auth-error">
      {{ session('success') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:16px;padding:12px 16px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
      <strong>Periksa kembali isian presensi:</strong>
      <ul style="margin:6px 0 0 18px;">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- FILTER BULAN --}}
  <form method="GET">

    <div class="field">

      <label class="label">
        Pilih Bulan
      </label>

      <input
        type="month"
        name="month"
        class="input"
        value="{{ request('month', now()->format('Y-m')) }}"
        onchange="this.form.submit()">

    </div>

  </form>


  @php

    $selectedMonth =
      request('month', now()->format('Y-m'));

    $days = [];

    $start =
      \Carbon\Carbon::parse($selectedMonth)
      ->startOfMonth();

    $end =
      \Carbon\Carbon::parse($selectedMonth)
      ->endOfMonth();

    while ($start <= $end) {

      if ($start->dayOfWeek != 0) {

        $days[] = $start->copy();

      }

      $start->addDay();
    }

  @endphp


  {{-- FORM SIMPAN ABSENSI --}}
  <form method="POST"
        action="{{ route('teacher.student_attendance.bulk_store') }}">

    @csrf

    <input
      type="hidden"
      name="month"
      value="{{ $selectedMonth }}">

    <div class="attendance-month-wrapper">

      <table class="attendance-month-table">

        <thead>

          <tr data-active="{{ ($student->is_active ?? true) ? '1' : '0' }}">

            <th class="sticky-name">
              Nama Siswa
            </th>

            @foreach($days as $day)

              @php
                $dayClass =
                  'day-' .
                  str_replace('-', '_', $day->format('Y-m-d'));
              @endphp

              <th>

                <div class="day-name">
                  {{ $day->translatedFormat('D') }}
                </div>

                <div class="day-date">
                  {{ $day->format('d') }}
                </div>

                <button
                  type="button"
                  class="btn-h-all"
                  onclick="setAllDay('{{ $dayClass }}')">

                  H

                </button>

              </th>

            @endforeach

          </tr>

        </thead>

        <tbody>

          @foreach($students as $student)

            <tr data-active="{{ ($student->is_active ?? true) ? '1' : '0' }}">

              <td class="sticky-name student-name">
                {{ $student->name }}
              </td>

              @foreach($days as $day)

                @php

                  $dayClass =
                    'day-' .
                    str_replace('-', '_', $day->format('Y-m-d'));

                  $savedAttendance =
                    \App\Models\StudentAttendance::where(
                      'student_id',
                      $student->id
                    )

                    ->whereDate(
                      'date',
                      $day->format('Y-m-d')
                    )

                    ->first();

                @endphp

                <td>

                  <select
                      name="attendances[{{ $student->id }}][{{ $day->format('Y-m-d') }}][status]"
                      class="status-select attendance-select {{ $dayClass }} @error("attendances." . $student->id . "." . $day->format("Y-m-d") . ".status") is-invalid @enderror">

                    <option
                      value=""
                      {{ !$savedAttendance ? 'selected' : '' }}>
                      -
                    </option>

                    <option
                      value="HADIR"
                      {{ old("attendances." . $student->id . "." . $day->format("Y-m-d") . ".status", optional($savedAttendance)->status) === 'HADIR' ? 'selected' : '' }}>
                      H
                    </option>

                    <option
                      value="IZIN"
                      {{ old("attendances." . $student->id . "." . $day->format("Y-m-d") . ".status", optional($savedAttendance)->status) === 'IZIN' ? 'selected' : '' }}>
                      I
                    </option>

                    <option
                      value="SAKIT"
                      {{ old("attendances." . $student->id . "." . $day->format("Y-m-d") . ".status", optional($savedAttendance)->status) === 'SAKIT' ? 'selected' : '' }}>
                      S
                    </option>

                    <option
                      value="ALPA"
                      {{ old("attendances." . $student->id . "." . $day->format("Y-m-d") . ".status", optional($savedAttendance)->status) === 'ALPA' ? 'selected' : '' }}>
                      A
                    </option>

                  </select>

                </td>

              @endforeach

            </tr>

          @endforeach

        </tbody>

      </table>

    </div>

    <div style="margin-top:20px;">

      <button
        type="submit"
        class="btn-orange">

        Simpan

      </button>

    </div>

  </form>

</div>

<script>

  function setAllDay(dayClass)
  {
    const selects =
      document.querySelectorAll('.' + dayClass);

    selects.forEach(function(select) {

      select.value = 'HADIR';

    });
  }

</script>

@endsection