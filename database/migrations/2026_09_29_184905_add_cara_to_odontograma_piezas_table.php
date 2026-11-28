<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agregar la columna solamente si no existe.
        if (!Schema::hasColumn('odontograma_piezas', 'cara')) {
            Schema::table('odontograma_piezas', function (Blueprint $table) {
                $table->string('cara', 20)->after('numero_pieza');
            });
        }

        // Crear primero el nuevo indice compuesto.
        if (!Schema::hasIndex(
            'odontograma_piezas',
            'odontograma_piezas_paciente_pieza_cara_unique'
        )) {
            Schema::table('odontograma_piezas', function (Blueprint $table) {
                $table->unique(
                    ['paciente_id', 'numero_pieza', 'cara'],
                    'odontograma_piezas_paciente_pieza_cara_unique'
                );
            });
        }

        // Eliminar el indice anterior.
        if (Schema::hasIndex(
            'odontograma_piezas',
            'odontograma_piezas_paciente_id_numero_pieza_unique'
        )) {
            Schema::table('odontograma_piezas', function (Blueprint $table) {
                $table->dropUnique(
                    'odontograma_piezas_paciente_id_numero_pieza_unique'
                );
            });
        }
    }

    public function down(): void
    {
        // Restaurar primero el indice original.
        Schema::table('odontograma_piezas', function (Blueprint $table) {
            $table->unique(
                ['paciente_id', 'numero_pieza'],
                'odontograma_piezas_paciente_id_numero_pieza_unique'
            );
        });

        // Eliminar el indice compuesto.
        Schema::table('odontograma_piezas', function (Blueprint $table) {
            $table->dropUnique(
                'odontograma_piezas_paciente_pieza_cara_unique'
            );
        });

        // Eliminar la columna cara.
        Schema::table('odontograma_piezas', function (Blueprint $table) {
            $table->dropColumn('cara');
        });
    }
};
