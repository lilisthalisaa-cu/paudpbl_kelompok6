
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('username', '')
            ->update(['username' => null]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE users
                MODIFY username VARCHAR(255) NULL
            ");

            DB::statement("
                ALTER TABLE users
                MODIFY role ENUM('admin', 'teacher', 'parent')
                NOT NULL DEFAULT 'parent'
            ");
        }
    }

    public function down(): void
    {
        // Tidak mengubah data atau index yang sudah ada.
    }
};
