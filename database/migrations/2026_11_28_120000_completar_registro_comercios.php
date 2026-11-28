<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada tipo pertenece a un grupo: restaurantes eligen especialidades, tiendas eligen su tipo
        Schema::table('tipos_comercio', function (Blueprint $table) {
            $table->enum('grupo', ['restaurante', 'tienda'])->default('tienda')->after('icono');
        });

        // Documentos que el comercio sube desde su panel para que el administrador lo valide
        Schema::table('comercios', function (Blueprint $table) {
            $table->string('documento_rtn', 255)->nullable()->after('banner');
            $table->string('documento_identidad', 255)->nullable()->after('documento_rtn');
            $table->timestamp('terminos_aceptados_at')->nullable()->after('documento_identidad');
        });

        // Lo que vende un restaurante: Hamburguesas, Pizza, Café... (puede tener varias)
        Schema::create('especialidades', function (Blueprint $table) {
            $table->id('id_especialidad');
            $table->string('nombre', 80)->unique();
            $table->timestamps();
        });

        Schema::create('comercio_especialidad', function (Blueprint $table) {
            $table->foreignId('id_comercio')->constrained('comercios', 'id_comercio')->cascadeOnDelete();
            $table->foreignId('id_especialidad')->constrained('especialidades', 'id_especialidad')->restrictOnDelete();
            $table->primary(['id_comercio', 'id_especialidad']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comercio_especialidad');
        Schema::dropIfExists('especialidades');

        Schema::table('comercios', function (Blueprint $table) {
            $table->dropColumn(['documento_rtn', 'documento_identidad', 'terminos_aceptados_at']);
        });

        Schema::table('tipos_comercio', function (Blueprint $table) {
            $table->dropColumn('grupo');
        });
    }
};
