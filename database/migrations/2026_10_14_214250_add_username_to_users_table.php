<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom username sudah dibuat pada migration awal.
    }

    public function down(): void
    {
        // Tidak menghapus username karena didefinisikan pada migration awal.
    }
};