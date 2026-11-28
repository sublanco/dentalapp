<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->text('motivo_consulta')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('consultas')->whereNull('motivo_consulta')->exists()) {
            throw new \RuntimeException(
                'No se puede revertir la migración: existen consultas sin motivo.'
            );
        }

        Schema::table('consultas', function (Blueprint $table) {
            $table->text('motivo_consulta')->nullable(false)->change();
        });
    }
};
