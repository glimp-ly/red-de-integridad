<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyecto_respaldos', function (Blueprint $table): void {
            $table->id();
            $table->string('cui', 7);
            $table->string('fuente', 32);
            $table->longText('contenido');
            $table->dateTime('obtenido_en');
            $table->unique(['cui', 'fuente']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyecto_respaldos');
    }
};
