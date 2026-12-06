
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE espacios
            MODIFY COLUMN estado ENUM(
                'disponible',
                'reservado',
                'ocupado',
                'mantenimiento',
                'inactivo'
            ) NOT NULL DEFAULT 'disponible'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE espacios
            MODIFY COLUMN estado ENUM(
                'disponible',
                'ocupado',
                'mantenimiento',
                'inactivo'
            ) NOT NULL DEFAULT 'disponible'
        ");
    }
};
