
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        DB::statement("
            UPDATE students
            SET parent_id = (
                SELECT users.id
                FROM users
                WHERE users.username = students.nisn
                AND users.role = 'parent'
                LIMIT 1
            )
            WHERE EXISTS (
                SELECT 1
                FROM users
                WHERE users.username = students.nisn
                AND users.role = 'parent'
            )
        ");

        Schema::table('students', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        DB::statement("
            UPDATE students
            SET parent_id = (
                SELECT parent_accounts.id
                FROM parent_accounts
                WHERE parent_accounts.nisn = students.nisn
                LIMIT 1
            )
            WHERE EXISTS (
                SELECT 1
                FROM parent_accounts
                WHERE parent_accounts.nisn = students.nisn
            )
        ");

        Schema::table('students', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('parent_accounts')
                ->cascadeOnDelete();
        });
    }
};
