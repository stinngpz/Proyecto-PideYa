<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Repartidores que tocaron "Aceptar" en un pedido de su zona; al cerrar la ventana gana el más cercano
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postulaciones_pedido', function (Blueprint $table) {
            $table->id('id_postulacion');
            $table->foreignId('id_pedido')->constrained('pedidos', 'id_pedido')->cascadeOnDelete();
            $table->foreignId('id_repartidor')->constrained('repartidores', 'id_repartidor')->cascadeOnDelete();
            $table->decimal('distancia_km', 8, 2);
            $table->enum('estado', ['postulado', 'ganador', 'descartado'])->default('postulado');
            $table->dateTime('postulado_en');
            $table->timestamps();

            $table->unique(['id_pedido', 'id_repartidor']);
            $table->index(['id_pedido', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postulaciones_pedido');
    }
};
