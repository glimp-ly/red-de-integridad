<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('observatorios')) {
            Schema::create('observatorios', function (Blueprint $table) {
                $table->id();
                $table->enum('tipo', [
                    'estadisticas',
                    'fiscalizacion',
                    'legal',
                    'instituciones',
                    'denuncias',
                    'sociedad-civil',
                    'regional',
                ]);
                $table->string('titulo');
                $table->text('descripcion');
                $table->string('url', 500);
                $table->string('imagen');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('observatorios');
    }
};
