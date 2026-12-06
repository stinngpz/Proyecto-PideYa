<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Momento en que el comercio avisa que el pedido está listo; hasta entonces el repartidor no puede recogerlo
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dateTime('fecha_listo')->nullable()->after('fecha_creacion');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', fn (Blueprint $table) => $table->dropColumn('fecha_listo'));
    }
};
