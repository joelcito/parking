<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        // Agregar claves foráneas de auditoría a todas las tablas de negocio
        // Estos campos son nullable y usan nullOnDelete para no romper el historial
        
        Schema::table('roles', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('autos', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('pisos', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('espacios', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('asignaciones_espacios', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('tarifarios', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('recepciones', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->foreign('usuario_creador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_modificador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->foreign('usuario_eliminador_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete();

            $table->index('usuario_creador_id');
            $table->index('usuario_modificador_id');
            $table->index('usuario_eliminador_id');
        });
    }

    public function down(): void
    {
       
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('facturas_usuario_creador_id_index');
            $table->dropIndex('facturas_usuario_modificador_id_index');
            $table->dropIndex('facturas_usuario_eliminador_id_index');
        });

        Schema::table('recepciones', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('recepciones_usuario_creador_id_index');
            $table->dropIndex('recepciones_usuario_modificador_id_index');
            $table->dropIndex('recepciones_usuario_eliminador_id_index');
        });

        Schema::table('tarifarios', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('tarifarios_usuario_creador_id_index');
            $table->dropIndex('tarifarios_usuario_modificador_id_index');
            $table->dropIndex('tarifarios_usuario_eliminador_id_index');
        });

        Schema::table('asignaciones_espacios', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('asignaciones_espacios_usuario_creador_id_index');
            $table->dropIndex('asignaciones_espacios_usuario_modificador_id_index');
            $table->dropIndex('asignaciones_espacios_usuario_eliminador_id_index');
        });

        Schema::table('espacios', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('espacios_usuario_creador_id_index');
            $table->dropIndex('espacios_usuario_modificador_id_index');
            $table->dropIndex('espacios_usuario_eliminador_id_index');
        });

        Schema::table('pisos', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('pisos_usuario_creador_id_index');
            $table->dropIndex('pisos_usuario_modificador_id_index');
            $table->dropIndex('pisos_usuario_eliminador_id_index');
        });

        Schema::table('autos', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('autos_usuario_creador_id_index');
            $table->dropIndex('autos_usuario_modificador_id_index');
            $table->dropIndex('autos_usuario_eliminador_id_index');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('usuarios_usuario_creador_id_index');
            $table->dropIndex('usuarios_usuario_modificador_id_index');
            $table->dropIndex('usuarios_usuario_eliminador_id_index');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['usuario_creador_id']);
            $table->dropForeign(['usuario_modificador_id']);
            $table->dropForeign(['usuario_eliminador_id']);
            $table->dropIndex('roles_usuario_creador_id_index');
            $table->dropIndex('roles_usuario_modificador_id_index');
            $table->dropIndex('roles_usuario_eliminador_id_index');
        });
    }
};
