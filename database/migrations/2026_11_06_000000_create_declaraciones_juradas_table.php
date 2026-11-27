<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declaraciones_juradas', function (Blueprint $table) {
            $table->string('codigo_ddjj')->primary();
            $table->string('apellido_paterno');
            $table->string('apellido_materno')->nullable();
            $table->string('nombres');
            $table->string('entidad');
            $table->string('cargo');
            $table->date('fecha_elaboracion')->nullable();
            $table->date('fecha_presentacion');
            $table->date('fecha_inicio_cargo')->nullable();
            $table->date('fecha_cese_cargo')->nullable();
            $table->date('fuente_actualizada_al');
            $table->index(['entidad', 'fecha_presentacion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declaraciones_juradas');
    }
};
