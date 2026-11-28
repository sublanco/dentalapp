<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class EntornoPruebasTest extends TestCase
{
    public function test_entorno_de_pruebas_aislado(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            'sqlite',
            config('database.default')
        );

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $this->assertSame(
            'sqlite',
            DB::connection()->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        $this->assertNotEmpty(DB::select('SELECT 1'));
    }
}
