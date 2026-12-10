<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('siat_tipo_documento_identidades')) {
            return;
        }

        Schema::create('siat_tipo_documento_identidades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_creador_id')->nullable()->constrained('usuarios');
            $table->foreignId('usuario_modificador_id')->nullable()->constrained('usuarios');
            $table->foreignId('usuario_eliminador_id')->nullable()->constrained('usuarios');
            $table->string('tipo_clasificador')->nullable()->unique();
            $table->string('descripcion')->nullable();
            $table->string('estado')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siat_tipo_documento_identidades');
    }
};
