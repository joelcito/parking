<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('facturas', function (Blueprint $table): void {
            $table->dropUnique('facturas_numero_unique');
            $table->index('numero');
        });

        DB::table('facturas')->whereNotNull('numero_fiscal')->whereNotNull('cuf')
            ->whereColumn('numero', 'cuf')->update(['numero' => DB::raw('numero_fiscal')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('facturas')->whereNotNull('cuf')->whereNotNull('numero_fiscal')
            ->whereColumn('numero', 'numero_fiscal')->update(['numero' => DB::raw('cuf')]);

        Schema::table('facturas', function (Blueprint $table): void {
            $table->dropIndex('facturas_numero_index');
            $table->unique('numero');
        });
    }
};
