<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class ParentProfileController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        $query = Student::with('schoolClass')
            ->where('parent_id', $user->id);

        if ($request->filled('student_id')) {
            $query->where('id', (int) $request->input('student_id'));
        }

        if ($request->filled('nisn')) {
            $query->where('nisn', (string) $request->input('nisn'));
        }

        $student = $query->orderBy('id')->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan atau tidak terkait dengan akun ini.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }
}