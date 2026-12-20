<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Illuminate\Http\Request;

class TeacherAttendanceController extends Controller
{
    private function resolveTeacher(Request $request): ?Teacher
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        return Teacher::where('user_id', $user->id)->first();
    }

    public function index(Request $request)
    {
        $teacher = $this->resolveTeacher($request);

        if (! $teacher) {
            return response()->json([
                'success' => true,
                'role' => 'teacher',
                'profile_missing' => true,
                'message' => 'Profil guru belum ditautkan.',
                'data' => [],
            ]);
        }

        $query = TeacherAttendance::where('teacher_id', $teacher->id);

        if ($request->filled('month')) {
            $timestamp = strtotime((string) $request->input('month'));
            if ($timestamp !== false) {
                $query->whereMonth('date', date('m', $timestamp))
                    ->whereYear('date', date('Y', $timestamp));
            }
        }

        $attendances = $query
            ->orderBy('date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'role' => 'teacher',
            'profile_missing' => false,
            'data' => $attendances,
        ]);
    }

    public function store(Request $request)
    {
        $teacher = $this->resolveTeacher($request);

        if (! $teacher) {
            return response()->json([
                'success' => false,
                'profile_missing' => true,
                'message' => 'Profil guru belum ditautkan.',
            ], 403);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'status' => 'nullable|string|in:HADIR,IZIN,CUTI,SAKIT,hadir,izin,cuti,sakit',
            'note' => 'nullable|string|max:255',
        ]);

        $date = $validated['date'];

        if (! empty($validated['status'])) {
            $existing = TeacherAttendance::where('teacher_id', $teacher->id)
                ->whereDate('date', $date)
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'Presensi hari ini sudah tersedia.',
                ], 409);
            }

            $attendance = TeacherAttendance::create([
                'teacher_id' => $teacher->id,
                'date' => $date,
                'status' => strtoupper($validated['status']),
                'note' => $validated['note'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'type' => 'permission',
                'data' => $attendance,
            ], 201);
        }

        $attendance = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('date', $date)
            ->first();

        if (! $attendance) {
            $attendance = TeacherAttendance::create([
                'teacher_id' => $teacher->id,
                'date' => $date,
                'status' => 'HADIR',
                'jam_masuk' => now()->format('H:i:s'),
            ]);

            return response()->json([
                'success' => true,
                'type' => 'jam_masuk',
                'data' => $attendance,
            ], 201);
        }

        if (! $attendance->jam_pulang) {
            $attendance->update([
                'jam_pulang' => now()->format('H:i:s'),
            ]);

            return response()->json([
                'success' => true,
                'type' => 'jam_pulang',
                'data' => $attendance,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Presensi hari ini sudah selesai',
        ]);
    }
}