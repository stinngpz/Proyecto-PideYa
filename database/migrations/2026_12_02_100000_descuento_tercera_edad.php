<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Descuento de la Ley del Adulto Mayor: 25 % (60 a 79 años) y 35 % (80 o más) en restaurantes y cafeterías
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->char('dni', 13)->nullable()->unique()->after('telefono');
            $table->date('fecha_nacimiento')->nullable()->after('dni');
            $table->string('foto_dni', 255)->nullable()->after('fecha_nacimiento');
            $table->enum('tercera_edad_estado', ['ninguno', 'pendiente', 'aprobado', 'rechazado'])->default('ninguno')->after('foto_dni');
            $table->string('tercera_edad_motivo', 255)->nullable()->after('tercera_edad_estado');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->decimal('descuento_tercera_edad', 10, 2)->default(0)->after('descuento');
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->decimal('descuento_tercera_edad', 10, 2)->default(0)->after('descuento');
        });
    }

    public function down(): void
    {
        Schema::table('facturas', fn (Blueprint $table) => $table->dropColumn('descuento_tercera_edad'));
        Schema::table('pedidos', fn (Blueprint $table) => $table->dropColumn('descuento_tercera_edad'));
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['dni']);
            $table->dropColumn(['dni', 'fecha_nacimiento', 'foto_dni', 'tercera_edad_estado', 'tercera_edad_motivo']);
        });
    }
};
