<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consulta_versiones', function (Blueprint $table) {

            $table->id();

            $table->foreignId('consulta_id')
                ->constrained('consultas')
                ->restrictOnDelete();

            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('numero_version');

            $table->json('datos_anteriores');

            $table->text('motivo_modificacion')
                ->nullable();

            $table->dateTime('fecha_modificacion');

            $table->timestamps();

            $table->unique([
                'consulta_id',
                'numero_version'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consulta_versiones');
    }
};