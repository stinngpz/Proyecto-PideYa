<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Un invitado (sin cuenta) también puede tener carrito; se identifica con un token de su sesión
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carritos', function (Blueprint $table) {
            $table->foreignId('id_cliente')->nullable()->change();
            $table->string('token_invitado', 64)->nullable()->unique()->after('id_cliente');
        });
    }

    public function down(): void
    {
        Schema::table('carritos', function (Blueprint $table) {
            $table->dropUnique(['token_invitado']);
            $table->dropColumn('token_invitado');
            $table->foreignId('id_cliente')->nullable(false)->change();
        });
    }
};
