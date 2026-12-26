<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class StudentAttendanceController extends Controller
{
    private function teacherClassId()
    {
        return Teacher::where(
            'user_id',
            Auth::id()
        )->value('school_class_id');
    }

    public function create()
    {
        $classId = $this->teacherClassId();

        $students = Student::where(
            'school_class_id',
            $classId
        )->where('is_active', true)
            ->orderBy('name')
            ->get();

        $today = now()->toDateString();

        return view(
            'teacher.student_attendance.create',
            compact('students', 'today')
        );
    }

    public function store(Request $request)
    {
        $classId = $this->teacherClassId();

        $validated = $request->validate([
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
            ],
            'date' => [
                'required',
                'date',
            ],
            'status' => [
                'required',
                'in:HADIR,IZIN,SAKIT,ALPA',
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $student = Student::where(
            'school_class_id',
            $classId
        )->findOrFail($validated['student_id']);

        StudentAttendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'date' => $validated['date'],
            ],
            [
                'status' => $validated['status'],
                'note' => $validated['note'] ?? null,
            ]
        );

        if ($processedCount === 0) {
            return back()->with(
                'error',
                'Daftar siswa berubah. Tidak ada presensi yang disimpan, silakan muat ulang daftar siswa.'
            );
        }

        if (!empty($skippedStudents)) {
            $skippedList = implode(', ', array_unique($skippedStudents));
            return back()->with(
                'warning',
                "Absensi disimpan untuk {$processedCount} siswa aktif. Siswa dilewati (nonaktif/tidak ditemukan): {$skippedList}."
            );
        }

        return back()->with(
            'success',
            'Absensi siswa berhasil disimpan.'
        );
    }

    public function bulkCreate()
    {
        $classId = $this->teacherClassId();

        $students = Student::where(
            'school_class_id',
            $classId
        )->where('is_active', true)
            ->orderBy('name')
            ->get();

        $today = now()->toDateString();

        return view(
            'teacher.student_attendance.bulk_create',
            compact('students', 'today')
        );
    }

    public function bulkStore(Request $request)
    {
        $classId = $this->teacherClassId();

        $request->validate([
            'attendances' => [
                'required',
                'array',
                'min:1',
            ],
        ]);

        $attendancesInput = $request->input('attendances', []);
        $errors = [];

        foreach ($attendancesInput as $studentId => $dates) {
            if (!is_array($dates) || empty($dates)) {
                $errors["attendances.{$studentId}"] = ['Data presensi siswa wajib diisi.'];
                continue;
            }

            $student = Student::where(
                'school_class_id',
                $classId
            )->where('is_active', true)->find($studentId);

            if (!$student) {
                continue;
            }

            foreach ($dates as $date => $attendance) {
                $validator = Validator::make(
                    is_array($attendance) ? $attendance : [],
                    [
                        'status' => ['required', 'in:HADIR,IZIN,SAKIT,ALPA'],
                        'note' => ['nullable', 'string', 'max:255'],
                    ],
                    [
                        'status.required' => 'Status presensi siswa wajib diisi.',
                        'status.in' => 'Status presensi siswa tidak valid.',
                    ]
                );

                if ($validator->fails()) {
                    foreach ($validator->errors()->messages() as $field => $messages) {
                        $errors["attendances.{$studentId}.{$date}.{$field}"] = $messages;
                    }
                }
                if ($validator->fails() && ($attendance['status'] ?? '') === '') {
                    $studentName = $student->name ?? "Siswa #{$studentId}";
                    $errors['attendances_summary'][] = "{$studentName} (tanggal {$date}): status presensi wajib diisi.";
                }
            }
        }

        if (!empty($errors)) {
            $errors['attendances_summary'] = array_values(array_unique($errors['attendances_summary'] ?? []));
            return back()
                ->withInput()
                ->withErrors($errors);
        }

        // BUG-40: Hitung siswa yang benar-benar diproses dan yang dilewati
        $processedCount = 0;
        $skippedStudents = [];

        foreach ($attendancesInput as $studentId => $dates) {
            $student = Student::where(
                'school_class_id',
                $classId
            )->where('is_active', true)->find($studentId);

            if (!$student) {
                $skippedStudent = Student::where('school_class_id', $classId)->find($studentId);
                $skippedStudents[] = $skippedStudent ? $skippedStudent->name : "Siswa #{$studentId}";
                continue;
            }

            $processedCount++;

            foreach ($dates as $date => $attendance) {
                // BUG-38: Pertahankan note lama bila field note tidak dikirim pada bulkStore
                $existingAttendance = StudentAttendance::where('student_id', $student->id)
                    ->whereDate('date', $date)
                    ->orderByDesc('id')
                    ->first();

                $hasNoteKey = is_array($attendance) && array_key_exists('note', $attendance);
                $resolvedNote = $hasNoteKey
                    ? ($attendance['note'] === '' ? null : $attendance['note'])
                    : ($existingAttendance?->note ?? null);

                if ($existingAttendance) {
                    $existingAttendance->update([
                        'status' => $attendance['status'],
                        'note' => $resolvedNote,
                    ]);
                } else {
                    StudentAttendance::create([
                        'student_id' => $student->id,
                        'date' => $date,
                        'status' => $attendance['status'],
                        'note' => $resolvedNote,
                    ]);
                }
            }
        }

        if ($processedCount === 0) {
            return back()->with(
                'error',
                'Daftar siswa berubah. Tidak ada presensi yang disimpan, silakan muat ulang daftar siswa.'
            );
        }

        if (!empty($skippedStudents)) {
            $skippedList = implode(', ', array_unique($skippedStudents));
            return back()->with(
                'warning',
                "Absensi disimpan untuk {$processedCount} siswa aktif. Siswa dilewati (nonaktif/tidak ditemukan): {$skippedList}."
            );
        }

        return back()->with(
            'success',
            'Absensi siswa berhasil disimpan.'
        );
    }

    public function index(Request $request)
    {
        $classId = $this->teacherClassId();

        $query = StudentAttendance::with('student')
            ->whereHas('student', function ($q) use ($classId) {
                $q->where(
                    'school_class_id',
                    $classId
                );
            });

        $date = $request->date
            ?? now()->toDateString();

        $query->whereDate('date', $date);

        $attendances = $query
            ->latest()
            ->get();

        $rekap = [
            'hadir' => $attendances
                ->where('status', 'HADIR')
                ->count(),
            'izin' => $attendances
                ->where('status', 'IZIN')
                ->count(),
            'sakit' => $attendances
                ->where('status', 'SAKIT')
                ->count(),
            'alpa' => $attendances
                ->where('status', 'ALPA')
                ->count(),
        ];

        return view(
            'teacher.student_attendance.index',
            compact(
                'attendances',
                'rekap',
                'date'
            )
        );
    }
}