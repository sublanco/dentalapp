<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EstructuraBaseDatosTest extends TestCase
{
    public function test_migraciones_en_base_temporal(): void
    {
        // Verificar el aislamiento
        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            'sqlite',
            DB::connection()->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        // Ejecutar las migraciones
        $this->artisan('migrate', [
            '--force' => true,
        ])->assertExitCode(0);

        // Verificar las tablas
        $this->assertTrue(Schema::hasTable('pacientes'));
        $this->assertTrue(Schema::hasTable('consultas'));
        $this->assertTrue(Schema::hasTable('consulta_detalles'));

        // Verificar los campos
        $this->assertTrue(
            Schema::hasColumns('consulta_detalles', [
                'id',
                'consulta_id',
                'numero_diente',
                'cara',
                'codigo',
            ])
        );
    }
}
