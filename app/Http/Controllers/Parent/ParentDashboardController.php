<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\ActivityStudent;
use App\Models\DevelopmentNote;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParentDashboardController extends Controller
{
    public function __construct()
    {
        Carbon::setLocale('id');
    }

    private function resolveParentStudents($parent)
    {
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

        return $students;
    }

    private function getData(?Request $request = null)
    {
        $parent = Auth::user();

        if (!$parent) {
            return [
                'parent' => null,
                'students' => collect(),
                'student' => null,
            ];
        }

        $students = $this->resolveParentStudents($parent);
        $requestedId = $request?->query('student_id') ?? session('parent_selected_student_id');

        $student = $students->firstWhere('id', (int) $requestedId) ?? $students->first();

        if ($student) {
            session(['parent_selected_student_id' => $student->id]);
        }

        return compact(
            'parent',
            'students',
            'student'
        );
    }

    public function index(Request $request)
    {
        $data = $this->getData($request);

        return view(
            'parent.dashboard.index',
            $data
        );
    }

    public function student(Request $request)
    {
        $data = $this->getData($request);

        return view(
            'parent.student.index',
            $data
        );
    }

    public function attendance(Request $request)
    {
        $data = $this->getData($request);

        $student = $data['student'];
        $students = $data['students'];
        $parent = $data['parent'];

        $month = $request->month
            ?? now()->format('Y-m');

        if (!$student) {
            $attendances = collect();

            return view(
                'parent.attendance.index',
                compact(
                    'student',
                    'students',
                    'attendances',
                    'month',
                    'parent'
                )
            );
        }

        $date = Carbon::parse($month);

        $attendances = StudentAttendance::where(
            'student_id',
            $student->id
        )
            ->whereRaw(
                'DATE(date) BETWEEN ? AND ?',
                [
                    $date->copy()->startOfMonth()->toDateString(),
                    $date->copy()->endOfMonth()->toDateString(),
                ]
            )
            ->orderBy('date', 'desc')
            ->get();

        return view(
            'parent.attendance.index',
            compact(
                'student',
                'students',
                'attendances',
                'month',
                'parent'
            )
        );
    }

    public function development(Request $request)
    {
        $data = $this->getData($request);

        $student = $data['student'];
        $students = $data['students'];
        $parent = $data['parent'];

        $month = $request->month
            ?? now()->format('Y-m');

        if (!$student) {
            $developments = collect();
            $chartDevelopments = collect();

            return view(
                'parent.development.index',
                compact(
                    'student',
                    'students',
                    'developments',
                    'chartDevelopments',
                    'month',
                    'parent'
                )
            );
        }

        [$year, $monthOnly] = explode('-', $month);

        $chartDevelopments = DevelopmentNote::where(
            'student_id',
            $student->id
        )
            ->where(
                'year',
                (int) $year
            )
            ->orderBy('month', 'asc')
            ->get();

        $developments = DevelopmentNote::where(
            'student_id',
            $student->id
        )
            ->where(
                'month',
                (int) $monthOnly
            )
            ->where(
                'year',
                (int) $year
            )
            ->orderBy('month', 'desc')
            ->get();

        return view(
            'parent.development.index',
            compact(
                'student',
                'students',
                'developments',
                'chartDevelopments',
                'month',
                'parent'
            )
        );
    }

    public function activity(Request $request)
    {
        $data = $this->getData($request);

        $student = $data['student'];
        $students = $data['students'];
        $parent = $data['parent'];

        if (!$student) {
            $activities = collect();

            return view(
                'parent.activity.index',
                compact(
                    'student',
                    'students',
                    'activities',
                    'parent'
                )
            );
        }

        $query = ActivityStudent::with('activity')
            ->where(
                'student_id',
                $student->id
            );

        if ($request->date) {
            $query->whereHas(
                'activity',
                function ($q) use ($request) {
                    $q->whereDate(
                        'date',
                        $request->date
                    );
                }
            );
        }

        $activities = $query
            ->latest()
            ->get();

        return view(
            'parent.activity.index',
            compact(
                'student',
                'students',
                'activities',
                'parent'
            )
        );
    }

    public function payment(Request $request)
    {
        $data = $this->getData($request);

        return view(
            'parent.payment.index',
            $data
        );
    }
}