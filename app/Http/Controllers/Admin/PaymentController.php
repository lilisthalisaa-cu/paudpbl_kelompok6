<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private const VALID_MONTHS = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    public function index(Request $request)
    {
        $students = Student::with('schoolClass')
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        return view('admin.payments.index', compact('students'));
    }

    public function show(Request $request, $id)
    {
        $selectedYear = (int) $request->query('tahun', now()->year);
        $student = Student::with(['schoolClass', 'payments'])->findOrFail($id);

        $currentYear = (int) now()->year;
        $defaultYears = range($currentYear - 1, $currentYear + 2);

        $availableYears = $student->payments
            ->pluck('tahun_tagihan')
            ->filter()
            ->merge($defaultYears)
            ->push($selectedYear)
            ->unique()
            ->sort()
            ->values();

        $paymentMap = $student->payments
            ->where('tahun_tagihan', $selectedYear)
            ->keyBy('bulan');

        $data = [];

        foreach (self::VALID_MONTHS as $month) {
            if (isset($paymentMap[$month])) {
                $data[] = $paymentMap[$month];
            } else {
                $data[] = (object) [
                    'bulan' => $month,
                    'tahun_tagihan' => $selectedYear,
                    'jumlah' => 30000,
                    'status' => 'belum',
                ];
            }
        }

        return view('admin.payments.show', [
            'student' => $student,
            'payments' => $data,
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'string', Rule::in(self::VALID_MONTHS)],
            'tahun_tagihan' => ['nullable', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000000'],
            'tanggal_bayar' => ['nullable', 'date'],
        ], [
            'student_id.required' => 'Siswa wajib dipilih.',
            'student_id.exists' => 'Data siswa tidak ditemukan.',
            'bulan.required' => 'Bulan pembayaran wajib dipilih.',
            'bulan.in' => 'Bulan pembayaran tidak valid.',
            'jumlah.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah.integer' => 'Nominal pembayaran harus berupa bilangan bulat.',
            'jumlah.min' => 'Nominal pembayaran minimal Rp1.',
            'tanggal_bayar.date' => 'Tanggal bayar tidak valid.',
        ]);

        $studentId = (int) $data['student_id'];
        $bulan = $data['bulan'];
        $jumlah = (int) $data['jumlah'];
        $tanggalBayar = $data['tanggal_bayar'] ?? now()->toDateString();
        $tahunTagihan = (int) ($data['tahun_tagihan'] ?? Carbon::parse($tanggalBayar)->year);

        $table = (new Payment())->getTable();

        $existing = DB::transaction(function () use (
            $table,
            $studentId,
            $bulan,
            $tahunTagihan,
            $jumlah,
            $tanggalBayar
        ) {
            $query = Payment::query()
                ->where('student_id', $studentId)
                ->where('tahun_tagihan', $tahunTagihan)
                ->where('bulan', $bulan);

            if (Schema::hasColumn($table, 'status')) {
                $query->whereIn('status', ['lunas', 'paid', 'LUNAS', 'PAID']);
            }

            $duplicate = $query->lockForUpdate()->first();

            if ($duplicate) {
                return $duplicate;
            }

            $payload = [
                'student_id' => $studentId,
                'bulan' => $bulan,
                'tahun_tagihan' => $tahunTagihan,
                'jumlah' => $jumlah,
                'tanggal_bayar' => $tanggalBayar,
            ];

            if (Schema::hasColumn($table, 'status')) {
                $payload['status'] = 'lunas';
            }

            Payment::create($payload);

            return null;
        });

        if ($existing) {
            return redirect()
                ->route('admin.payment.show', ['id' => $studentId, 'tahun' => $tahunTagihan])
                ->withInput()
                ->withErrors([
                    'bulan' => "Pembayaran SPP untuk {$bulan} {$tahunTagihan} sudah tercatat lunas.",
                ]);
        }

        return redirect()
            ->route('admin.payment.show', ['id' => $studentId, 'tahun' => $tahunTagihan])
            ->with('success', 'Pembayaran berhasil dicatat');
    }

    public function destroy($id)
    {
        Payment::destroy($id);

        return back()->with('success', 'Data berhasil dihapus');
    }
}