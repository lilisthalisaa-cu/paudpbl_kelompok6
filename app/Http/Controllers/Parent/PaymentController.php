<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $parent = Auth::user();

        if (!$parent) {
            return view(
                'parent.payment.index',
                [
                    'student' => null,
                    'students' => collect(),
                    'payments' => collect(),
                ]
            );
        }

        $students = Student::with('schoolClass')
            ->where('parent_id', $parent->id)
            ->orderBy('name')
            ->get();

        if ($students->isEmpty() && !empty($parent->username)) {
            $students = Student::with('schoolClass')
                ->where('nisn', trim($parent->username))
                ->orderBy('name')
                ->get();
        }

        $requestedId = $request->query('student_id') ?? session('parent_selected_student_id');
        $student = $students->firstWhere('id', (int) $requestedId) ?? $students->first();

        if ($student) {
            session(['parent_selected_student_id' => $student->id]);
        }

        if (!$student) {
            return view(
                'parent.payment.index',
                [
                    'student' => null,
                    'students' => collect(),
                    'payments' => collect(),
                ]
            );
        }

        $payments = Payment::where(
            'student_id',
            $student->id
        )
            ->latest()
            ->get();

        return view(
            'parent.payment.index',
            compact(
                'student',
                'students',
                'payments'
            )
        );
    }
}