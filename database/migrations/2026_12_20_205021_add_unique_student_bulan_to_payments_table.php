<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payments', 'tahun_tagihan')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedSmallInteger('tahun_tagihan')->nullable()->after('bulan');
            });

            DB::table('payments')
                ->whereNull('tahun_tagihan')
                ->update([
                    'tahun_tagihan' => DB::raw('COALESCE(YEAR(tanggal_bayar), YEAR(created_at), 2026)'),
                ]);
        }

        $indexes = collect(DB::select('SHOW INDEX FROM `payments`'))->pluck('Key_name')->unique();

        if (! $indexes->contains('payments_student_tahun_bulan_unique')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unique(
                    ['student_id', 'tahun_tagihan', 'bulan'],
                    'payments_student_tahun_bulan_unique'
                );
            });
        }

        if ($indexes->contains('payments_student_bulan_unique')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropUnique('payments_student_bulan_unique');
            });
        }
    }

    public function down(): void
    {
        $indexes = collect(DB::select('SHOW INDEX FROM `payments`'))->pluck('Key_name')->unique();

        if ($indexes->contains('payments_student_tahun_bulan_unique')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropUnique('payments_student_tahun_bulan_unique');
            });
        }

        if (Schema::hasColumn('payments', 'tahun_tagihan')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('tahun_tagihan');
            });
        }
    }
};