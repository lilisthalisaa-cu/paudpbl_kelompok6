<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherAttendanceController extends Controller
{
    public function create()
    {
        $today = now()->toDateString();

        $teacher = Teacher::where('user_id', Auth::id())->first();

        $attendance = null;

        if ($teacher !== null) {
            $attendance = TeacherAttendance::where('teacher_id', $teacher->id)
                ->whereDate('date', $today)
                ->first();
        }

        return view('teacher.attendance.create', compact('attendance', 'today'));
    private function resolveTeacher(Request $request): ?Teacher
    {
        $user = $request->user();

        if (!$user) {
            return null;
        }

        return Teacher::where('user_id', $user->id)->first();
    }

    public function index(Request $request)
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();

        if ($teacher === null) {
            $attendances = collect();
            $profileMissing = true;

            return view('teacher.attendance.index', compact('attendances', 'profileMissing'));
        }

        $query = TeacherAttendance::where('teacher_id', $teacher->id);

        if ($request->filled('month')) {
            $timestamp = strtotime((string) $request->input('month'));
            if ($timestamp !== false) {
                $query->whereMonth('date', date('m', $timestamp))
                    ->whereYear('date', date('Y', $timestamp));
            }
        }

        $attendances = $query->latest()->get();
        $profileMissing = false;

        return view('teacher.attendance.index', compact('attendances', 'profileMissing'));
    }

    public function hadir()
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();

        if (!$teacher) {
            return back()->withErrors('Guru tidak ditemukan.');
        }

        $todayAttendance = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        if ($todayAttendance) {
            return back()->withErrors('Anda sudah melakukan presensi hari ini.');
        }

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'date' => now()->toDateString(),
            'status' => 'HADIR',
            'jam_masuk' => now()->format('H:i:s'),
        ]);

        return back()->with('success', 'Berhasil presensi hadir.');
    }

    public function pulang()
    {
        $teacher = Teacher::where('user_id', Auth::id())->first();

        if (!$teacher) {
            return back()->withErrors('Guru tidak ditemukan.');
        }

        $attendance = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        if (!$attendance) {
            return back()->withErrors('Presensi hari ini belum ditemukan.');
        }

        if ($attendance->jam_pulang) {
            return back()->withErrors('Anda sudah melakukan presensi pulang.');
        }

        $attendance->update([
            'jam_pulang' => now()->format('H:i:s'),
        ]);

        return back()->with('success', 'Berhasil presensi pulang.');
    }

    public function izin(Request $request)
    {
        $request->validate([
            'status' => 'required|in:IZIN,CUTI,SAKIT',
            'note' => 'required|string|max:255',
            'surat' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ], [
            'status.required' => 'Status presensi wajib dipilih.',
            'status.in' => 'Status presensi tidak valid.',
            'surat.mimes' => 'File surat hanya boleh PDF, JPG, JPEG, atau PNG.',
            'surat.max' => 'Ukuran surat maksimal 2 MB.',
            'note.required' => 'Keterangan wajib diisi.',
        ]);

        $teacher = Teacher::where('user_id', Auth::id())->first();

        if (!$teacher) {
            return back()->withErrors('Guru tidak ditemukan.');
        }

        $todayAttendance = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        if ($todayAttendance) {
            return back()->withErrors('Presensi hari ini sudah tersedia.');
        $teacher = $this->resolveTeacher($request);

        if (!$teacher) {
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

        if (!$teacher) {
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

        if (!empty($validated['status'])) {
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

        if (!$attendance) {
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

        if (!$attendance->jam_pulang) {
            $attendance->update([
                'jam_pulang' => now()->format('H:i:s'),
            ]);

            return response()->json([
                'success' => true,
                'type' => 'jam_pulang',
                'data' => $attendance,
            ]);
        }

        $surat = null;

        if ($request->hasFile('surat')) {
            $surat = $request->file('surat')->store('surat', 'private');
        }

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'date' => now()->toDateString(),
            'status' => $request->status,
            'note' => $request->note,
            'surat' => $surat,
        ]);

        return back()->with('success', 'Izin berhasil dikirim.');
    }
}