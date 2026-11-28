<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consulta_detalles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('consulta_id')
                ->constrained('consultas')
                ->restrictOnDelete();

            $table->string('numero_diente', 10)->nullable();
            $table->string('cara', 50)->nullable();
            $table->string('codigo', 30);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consulta_detalles');
    }
};
