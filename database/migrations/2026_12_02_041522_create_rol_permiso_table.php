<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol_permiso', function (Blueprint $table) {
            $table->comment('Relación entre roles y permisos del sistema');

            $table->id()->comment('ID único de la asignación');

            $table->foreignId('rol_id')
                ->constrained('roles')
                ->restrictOnDelete()
                ->comment('Rol al que se asigna el permiso');

            $table->foreignId('permiso_id')
                ->constrained('permisos')
                ->restrictOnDelete()
                ->comment('Permiso asignado al rol');

            $table->unsignedBigInteger('usuario_asignador_id')->nullable()
                ->comment('Usuario que realizó la asignación');

            $table->timestamps();
            $table->softDeletes();

            $table->index('rol_id');
            $table->index('permiso_id');
            $table->index('usuario_asignador_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permiso');
    }
};
