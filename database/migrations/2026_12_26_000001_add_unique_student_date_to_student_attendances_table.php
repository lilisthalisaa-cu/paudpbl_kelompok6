<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan duplikat lama jika ada (pertahankan ID terbaru) sebelum pasang unique index
        $dupes = DB::table('student_attendances')
            ->select('student_id', 'date', DB::raw('MAX(id) as keep_id'))
            ->groupBy('student_id', 'date')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($dupes as $dupe) {
            DB::table('student_attendances')
                ->where('student_id', $dupe->student_id)
                ->where('date', $dupe->date)
                ->where('id', '<', $dupe->keep_id)
                ->delete();
        }

        Schema::table('student_attendances', function (Blueprint $table) {
            $table->unique(['student_id', 'date'], 'student_attendances_student_id_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropUnique('student_attendances_student_id_date_unique');
        });
    }
};
