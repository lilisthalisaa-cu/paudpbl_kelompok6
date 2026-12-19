<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('teacher_attendances', 'check_in')) {
                $table->renameColumn('check_in', 'jam_masuk');
            }

            if (Schema::hasColumn('teacher_attendances', 'check_out')) {
                $table->renameColumn('check_out', 'jam_pulang');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('teacher_attendances', 'jam_masuk')) {
                $table->renameColumn('jam_masuk', 'check_in');
            }

            if (Schema::hasColumn('teacher_attendances', 'jam_pulang')) {
                $table->renameColumn('jam_pulang', 'check_out');
            }
        });
    }
};
