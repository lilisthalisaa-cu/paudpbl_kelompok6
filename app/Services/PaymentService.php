<?php

namespace App\Services;

use App\Models\Payment;
use Carbon\Carbon;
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
            'tahun_tagihan' => ['nullable', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000000'],
            'tanggal_bayar' => ['nullable', 'date'],
        ], [
            'bulan.in' => 'Bulan pembayaran tidak valid (gunakan Januari-Desember).',
            'jumlah.integer' => 'Nominal pembayaran harus berupa bilangan bulat.',
            'jumlah.min' => 'Nominal pembayaran minimal Rp1.',
        ])->validate();

        $tanggalBayar = ! empty($data['tanggal_bayar'])
            ? Carbon::parse($data['tanggal_bayar'])
            : now();
        $tahunTagihan = (int) ($data['tahun_tagihan'] ?? $tanggalBayar->year);
        $jumlah = (int) $data['jumlah'];

        $exists = Payment::where('student_id', $data['student_id'])
            ->where('tahun_tagihan', $tahunTagihan)
            ->where('bulan', $data['bulan'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'bulan' => ["Pembayaran SPP bulan {$data['bulan']} {$tahunTagihan} untuk siswa ini sudah tercatat."],
            ]);
        }

        try {
            $payment = Payment::create([
                'student_id' => $data['student_id'],
                'bulan' => $data['bulan'],
                'tahun_tagihan' => $tahunTagihan,
                'jumlah' => $jumlah,
                'status' => 'lunas',
                'tanggal_bayar' => $tanggalBayar->toDateString(),
            ]);

            $payment->refresh();

            if ((int) $payment->jumlah < 1 || $payment->status !== 'lunas') {
                throw new \RuntimeException('Nilai pembayaran tersimpan tidak sesuai dengan status lunas.');
            }

            return $payment;
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = $e->errorInfo[1] ?? null;

            if ($sqlState === '23000' || $driverCode === 1062) {
                throw ValidationException::withMessages([
                    'bulan' => ["Pembayaran SPP bulan {$data['bulan']} {$tahunTagihan} untuk siswa ini sudah tercatat."],
                ]);
            }

            throw $e;
        }
    }
}