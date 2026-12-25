<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $students = Student::with('schoolClass')->get();

        return response()->json([
            'data' => $students->map(function ($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'nisn' => $s->nisn,
                    'class' => $s->schoolClass->name ?? '-',
                ];
            }),
        ]);
    }

    public function show(Request $request, $id)
    {
        $rawYear = $request->query('tahun', now()->year);
        $selectedYear = is_numeric($rawYear) ? (int) $rawYear : (int) now()->year;

        $student = Student::with(['schoolClass', 'payments'])->findOrFail($id);

        $months = PaymentService::MONTHS;

        $paymentMap = $student->payments
            ->filter(fn ($p) => (int) ($p->tahun_tagihan ?? 0) === $selectedYear)
            ->keyBy('bulan');

        $data = [];

        foreach ($months as $m) {
            if (isset($paymentMap[$m])) {
                $data[] = $paymentMap[$m];
            } else {
                $data[] = [
                    'bulan' => $m,
                    'tahun_tagihan' => $selectedYear,
                    'jumlah' => 30000,
                    'status' => 'belum',
                ];
            }
        }

        return response()->json([
            'tahun_tagihan' => $selectedYear,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'nisn' => $student->nisn,
                'class' => $student->schoolClass->name ?? '-',
            ],
            'payments' => $data,
        ]);
    }

    public function store(Request $request, PaymentService $paymentService)
    {
        $payment = $paymentService->storeForStudent($request);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ], 201);
    }
}