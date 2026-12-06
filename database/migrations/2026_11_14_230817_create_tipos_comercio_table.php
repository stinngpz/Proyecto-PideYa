<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_comercio', function (Blueprint $table) {
            $table->id('id_tipo_comercio');
            $table->string('nombre', 80);
            $table->string('icono',120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipos_comercio');
    }
};
