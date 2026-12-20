<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function storeForStudent(Request $request): Payment
    {
        $data = Validator::make($request->all(), [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'bulan' => ['required', 'string', Rule::in(self::MONTHS)],
            'jumlah' => ['required', 'numeric', 'gt:0'],
        ], [
            'bulan.in' => 'Bulan pembayaran tidak valid (gunakan Januari–Desember).',
            'jumlah.gt' => 'Nominal pembayaran harus lebih dari 0.',
        ])->validate();

        $exists = Payment::where('student_id', $data['student_id'])
            ->where('bulan', $data['bulan'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'bulan' => ["Pembayaran SPP bulan {$data['bulan']} untuk siswa ini sudah tercatat."],
            ]);
        }

        try {
            return Payment::create([
                'student_id' => $data['student_id'],
                'bulan' => $data['bulan'],
                'jumlah' => $data['jumlah'],
                'status' => 'lunas',
                'tanggal_bayar' => now(),
            ]);
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = $e->errorInfo[1] ?? null;

            if ($sqlState === '23000' || $driverCode === 1062) {
                throw ValidationException::withMessages([
                    'bulan' => ["Pembayaran SPP bulan {$data['bulan']} untuk siswa ini sudah tercatat."],
                ]);
            }

            throw $e;
        }
    }
}