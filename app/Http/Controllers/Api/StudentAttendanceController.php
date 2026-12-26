<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use Illuminate\Http\Request;

class StudentAttendanceController extends Controller
{
    private function resolveTeacherClassId(Request $request): ?int
    {
        $user = $request->user();

        if (!$user || strtolower(trim((string) $user->role)) !== 'teacher') {
            return null;
        }

        $teacher = Teacher::where('user_id', $user->id)->first();

        return $teacher?->school_class_id ? (int) $teacher->school_class_id : null;
    }

    private function authorizeRole(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $role = strtolower(trim((string) $user->role));

        if (!in_array($role, ['admin', 'teacher'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden.',
            ], 403);
        }

        return null;
    }

    public function index(Request $request)
    {
        if ($response = $this->authorizeRole($request)) {
            return $response;
        }

        $user = $request->user();
        $role = strtolower(trim((string) $user->role));
        $studentId = $request->query('student_id');

        $query = StudentAttendance::query();

        if ($role === 'teacher') {
            $teacherClassId = $this->resolveTeacherClassId($request);

            if ($teacherClassId === null) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                ]);
            }

            $allowedStudentIds = Student::where('school_class_id', $teacherClassId)
                ->pluck('id');

            $query->whereIn('student_id', $allowedStudentIds);
        }

        if ($studentId) {
            $query->where('student_id', (int) $studentId);
        }

        return response()->json([
            'success' => true,
            'data' => $query
                ->orderBy('date', 'desc')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        if ($response = $this->authorizeRole($request)) {
            return $response;
        }

        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'date' => 'required|date',
            'status' => 'required|string|in:HADIR,IZIN,SAKIT,ALPA',
            'note' => 'nullable|string',
        ]);

        $user = $request->user();
        $role = strtolower(trim((string) $user->role));
        $student = Student::find((int) $validated['student_id']);

        if ($role === 'teacher') {
            $teacherClassId = $this->resolveTeacherClassId($request);

            if (
                $teacherClassId === null
                || !$student
                || (int) $student->school_class_id !== $teacherClassId
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden: siswa di luar kelas guru.',
                ], 403);
            }
        }

        // BUG-36: Tolak presensi baru untuk siswa nonaktif
        if (!$student || !(bool) $student->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa nonaktif tidak dapat dicatat presensinya.',
            ], 422);
        }

        // BUG-37 & BUG-38: Satu baris per (student_id, date) dan jaga note bila tidak dikirim
        $existing = StudentAttendance::where('student_id', (int) $validated['student_id'])
            ->whereDate('date', $validated['date'])
            ->orderByDesc('id')
            ->first();

        $note = array_key_exists('note', $validated)
            ? $validated['note']
            : ($existing?->note ?? null);

        if ($existing) {
            $existing->status = strtoupper(trim((string) $validated['status']));
            $existing->note = $note;
            $existing->save();
            $attendance = $existing->fresh();
        } else {
            $attendance = StudentAttendance::create([
                'student_id' => (int) $validated['student_id'],
                'date' => $validated['date'],
                'status' => $validated['status'],
                'note' => $note,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Presensi siswa berhasil disimpan',
            'data' => $attendance,
        ], 201);
    }
}