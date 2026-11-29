<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Paciente;
use Illuminate\Support\Facades\DB;
use App\Models\ConsultaVersion;


class ConsultaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Verificar el aislamiento de la base de datos
        $this->assertTrue(app()->environment('testing'));

        $this->assertSame(
            'sqlite',
            DB::connection()->getDriverName()
        );

        $this->assertSame(
            ':memory:',
            DB::connection()->getDatabaseName()
        );

        $this->artisan('migrate', [
            '--force' => true,
        ])->assertExitCode(0);
    }
         public function test_crear_consulta_con_tres_tratamientos(): void
    {
        // ARRANGE: preparar los datos de prueba
        $usuario = User::factory()->create();
     $this->actingAs($usuario, 'web');
         $paciente = Paciente::create([
            'nombre' => 'Juan',
            'apellido' => 'Prueba',
            'dni' => '99999999',
            'fecha_nacimiento' =>'1985-05-15',
            'telefono'=>'0000000000',
           'email'=> 'juan@example.test',
            'obra_social'=> 'Mutual de prueba',
            'numero_afiliado' => '001234567/01',
            'observaciones' => 'Paciente ficticio',
        ]);
        // ACT: enviar la consulta a la API
        $respuesta = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Consulta de prueba V2.0',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
                [
                    'numero_diente' => '36',
                    'cara' => 'D',
                    'codigo' => '02.01',
                ],
            ],
        ]);

        // ASSERT: comprobar los resultados

        $respuesta->assertStatus(201);

        $respuesta->assertJsonCount(3, 'detalles');

        $consultaId = $respuesta->json('id');

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 3);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $paciente->id,
            'observaciones' => 'Consulta de prueba V2.0',
        ]);

        foreach ([
            ['16', 'O', '02.01'],
            ['24', 'M', '02.02'],
            ['36', 'D', '02.01'],
        ] as $detalle) {
            $this->assertDatabaseHas('consulta_detalles', [
                'consulta_id'=> $consultaId,
                'numero_diente'=> $detalle[0],
                'cara' => $detalle[1],
                'codigo' => $detalle[2],
            ]);
        }
     }
     public function test_crear_consulta_solo_con_observaciones(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Ana',
            'apellido' => 'Prueba',
            'dni' => '99999998',
            'fecha_nacimiento' => '1980-06-10',
            'telefono' => '0000000000',
            'email' => 'ana@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234568/01',
            'observaciones' => 'Paciente ficticio',
        ]);

        // ACT

        $respuesta = $this->postJson('/api/consultas', [
            'paciente_id'=> $paciente->id,
            'fecha_consulta'=> '2026-11-28',
            'observaciones'=> 'Control general sin tratamiento.',
            'detalles'=> [],
        ]);

        // ASSERT

        $respuesta->assertStatus(201);

        $respuesta->assertJsonCount(0, 'detalles');

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 0);

        $this->assertDatabaseHas('consultas', [
            'paciente_id' => $paciente->id,
            'observaciones' => 'Control general sin tratamiento.',
            'motivo_consulta' => null,
        ]);
    }

    public function test_rechazar_consulta_vacia(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Pedro',
            'apellido' => 'Prueba',
            'dni' => '99999997',
            'fecha_nacimiento' => '1975-03-20',
            'telefono' => '0000000000',
            'email' => 'pedro@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234569/01',
        ]);

        // ACT

        $respuesta = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => '',
            'detalles' => [],
        ]);

        // ASSERT

        $respuesta->assertStatus(422);

        $respuesta->assertJsonValidationErrors([
            'consulta',
        ]);

        $this->assertDatabaseCount('consultas', 0);

        $this->assertDatabaseCount('consulta_detalles', 0);
    }

    public function test_rechazar_tratamiento_sin_codigo(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Laura',
            'apellido' => 'Prueba',
            'dni' => '99999996',
            'fecha_nacimiento' => '1988-04-15',
            'telefono' => '0000000000',
            'email' => 'laura@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234570/01',
        ]);

        // ACT

        $respuesta = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Prueba de codigo obligatorio.',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '',
                ],
            ],
        ]);

        // ASSERT

        $respuesta->assertStatus(422);

        $respuesta->assertJsonValidationErrors([
            'detalles.1.codigo',
        ]);

        $this->assertDatabaseCount('consultas', 0);

        $this->assertDatabaseCount('consulta_detalles', 0);
    }

    public function test_recuperar_consulta_y_sus_detalles(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Carlos',
            'apellido' => 'Prueba',
            'dni' => '99999995',
            'fecha_nacimiento' => '1978-08-12',
            'telefono' => '0000000000',
            'email' => 'carlos@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234571/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Control y restauracion.',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        // ACT

        $respuesta = $this->getJson(
            "/api/consultas/{$consultaId}"
        );

        // ASSERT

        $respuesta->assertStatus(200);

        $respuesta->assertJsonPath(
            'id',
            $consultaId
        );

        $respuesta->assertJsonPath(
            'paciente_id',
            $paciente->id
        );

        $respuesta->assertJsonPath(
            'fecha_consulta',
            '2026-11-28'
        );

        $respuesta->assertJsonPath(
            'observaciones',
            'Control y restauracion.'
        );

        $respuesta->assertJsonCount(2, 'detalles');

        $respuesta->assertJsonFragment([
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);

        $respuesta->assertJsonFragment([
            'numero_diente' => '24',
            'cara' => 'M',
            'codigo' => '02.02',
        ]);

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 2);
    }


    public function test_modificar_tratamientos_de_consulta(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Elena',
            'apellido' => 'Prueba',
            'dni' => '99999994',
            'fecha_nacimiento' => '1982-09-15',
            'telefono' => '0000000000',
            'email' => 'elena@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234572/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Control inicial',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        // ACT

        $respuesta = $this->putJson(
            "/api/consultas/{$consultaId}",
            [
                'paciente_id' => $paciente->id,
                'fecha_consulta' => '2026-11-28',
                'observaciones' => 'Tratamiento corregido',
                'detalles' => [
                    [
                        'numero_diente' => '24',
                        'cara' => 'M',
                        'codigo' => '02.02',
                    ],
                ],
            ]
        );

        // ASSERT

        $respuesta->assertStatus(200);

        $respuesta->assertJsonPath('id', $consultaId);

        $respuesta->assertJsonCount(1, 'detalles');

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 1);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $paciente->id,
            'observaciones' => 'Tratamiento corregido',
        ]);

        $this->assertDatabaseHas('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '24',
            'cara' => 'M',
            'codigo' => '02.02',
        ]);

        $this->assertDatabaseMissing('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);
    }

    public function test_impedir_cambiar_paciente_de_consulta(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $pacienteA = Paciente::create([
            'nombre' => 'Paciente',
            'apellido' => 'Prueba A',
            'dni' => '99999993',
            'fecha_nacimiento' => '1985-05-15',
            'telefono' => '0000000000',
            'email' => 'pacientea@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234573/01',
        ]);

        $pacienteB = Paciente::create([
            'nombre' => 'Paciente',
            'apellido' => 'Prueba B',
            'dni' => '99999992',
            'fecha_nacimiento' => '1990-06-20',
            'telefono' => '0000000000',
            'email' => 'pacienteb@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234574/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $pacienteA->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Consulta original',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        // ACT

        $respuesta = $this->putJson(
            "/api/consultas/{$consultaId}",
            [
                'paciente_id' => $pacienteB->id,
                'fecha_consulta' => '2026-11-28',
                'observaciones' => 'Cambio no permitido',
                'detalles' => [
                    [
                        'numero_diente' => '24',
                        'cara' => 'M',
                        'codigo' => '02.02',
                    ],
                ],
            ]
        );

        // ASSERT

        $respuesta->assertStatus(422);

        $respuesta->assertJsonValidationErrors([
            'paciente_id',
        ]);

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 1);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $pacienteA->id,
            'observaciones' => 'Consulta original',
        ]);

        $this->assertDatabaseMissing('consultas', [
            'id' => $consultaId,
            'paciente_id' => $pacienteB->id,
        ]);

        $this->assertDatabaseHas('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);
    }

    public function test_anular_consulta_conservando_datos(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Sofia',
            'apellido' => 'Prueba',
            'dni' => '99999991',
            'fecha_nacimiento' => '1986-07-15',
            'telefono' => '0000000000',
            'email' => 'sofia@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234575/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Consulta original',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        // ACT

        $respuesta = $this->deleteJson(
            "/api/consultas/{$consultaId}",
            [
                'motivo_anulacion' => 'Error de carga',
            ]
        );

        // ASSERT

        $respuesta->assertSuccessful();

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 2);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $paciente->id,
            'anulada' => true,
            'motivo_anulacion' => 'Error de carga',
            'anulada_por' => $usuario->id,
            'observaciones' => 'Consulta original',
        ]);

        $consulta = \App\Models\Consulta::findOrFail(
            $consultaId
        );

        $this->assertNotNull(
            $consulta->fecha_anulacion
        );

        $this->assertDatabaseHas('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);

        $this->assertDatabaseHas('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '24',
            'cara' => 'M',
            'codigo' => '02.02',
        ]);
    }

    public function test_impedir_modificar_consulta_anulada(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Lucia',
            'apellido' => 'Prueba',
            'dni' => '99999990',
            'fecha_nacimiento' => '1989-03-12',
            'telefono' => '0000000000',
            'email' => 'lucia@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234576/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Consulta original',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        $anulacion = $this->deleteJson(
            "/api/consultas/{$consultaId}",
            [
                'motivo_anulacion' => 'Error de carga',
            ]
        );

        $anulacion->assertSuccessful();

        // ACT

        $respuesta = $this->putJson(
            "/api/consultas/{$consultaId}",
            [
                'paciente_id' => $paciente->id,
                'fecha_consulta' => '2026-11-28',
                'observaciones' => 'Modificacion no permitida',
                'detalles' => [
                    [
                        'numero_diente' => '24',
                        'cara' => 'M',
                        'codigo' => '02.02',
                    ],
                ],
            ]
        );

        // ASSERT

        $respuesta->assertStatus(409);

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 1);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $paciente->id,
            'anulada' => true,
            'motivo_anulacion' => 'Error de carga',
            'anulada_por' => $usuario->id,
            'observaciones' => 'Consulta original',
        ]);

        $this->assertDatabaseHas('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);

        $this->assertDatabaseMissing('consulta_detalles', [
            'consulta_id' => $consultaId,
            'numero_diente' => '24',
            'cara' => 'M',
            'codigo' => '02.02',
        ]);
    }

    public function test_archivar_y_recuperar_paciente_con_historial(): void
    {
        // ARRANGE

        $usuario = User::factory()->create();

        $this->actingAs($usuario, 'web');

        $paciente = Paciente::create([
            'nombre' => 'Marta',
            'apellido' => 'Prueba',
            'dni' => '99999989',
            'fecha_nacimiento' => '1984-04-20',
            'telefono' => '0000000000',
            'email' => 'marta@example.test',
            'obra_social' => 'Mutual de prueba',
            'numero_afiliado' => '001234577/01',
        ]);

        $creacion = $this->postJson('/api/consultas', [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Historial que debe conservarse',
            'detalles' => [
                [
                    'numero_diente' => '16',
                    'cara' => 'O',
                    'codigo' => '02.01',
                ],
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
            ],
        ]);

        $creacion->assertStatus(201);

        $consultaId = $creacion->json('id');

        // ACT 1: archivar paciente

        $archivado = $this->deleteJson(
            "/api/pacientes/{$paciente->id}"
        );

        $archivado->assertSuccessful();

        // ASSERT 1: verificar que no se eliminen los datos

        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'archivado' => true,
        ]);

        $this->assertDatabaseHas('consultas', [
            'id' => $consultaId,
            'paciente_id' => $paciente->id,
            'observaciones' => 'Historial que debe conservarse',
        ]);

        $this->assertDatabaseCount('consulta_detalles', 2);

        // ACT 2: recuperar paciente

        $recuperado = $this->patchJson(
            "/api/pacientes/{$paciente->id}/reactivar"
        );

        $recuperado->assertSuccessful();

        // ASSERT 2: verificar la recuperacion

        $this->assertDatabaseHas('pacientes', [
            'id' => $paciente->id,
            'archivado' => false,
            'numero_afiliado' => '001234577/01',
        ]);

        $this->assertDatabaseCount('pacientes', 1);

        $this->assertDatabaseCount('consultas', 1);

        $this->assertDatabaseCount('consulta_detalles', 2);

        // Verificar que el historial siga disponible

        $historial = $this->getJson(
            "/api/consultas/{$consultaId}"
        );

        $historial->assertStatus(200);

        $historial->assertJsonPath(
            'paciente_id',
            $paciente->id
        );

        $historial->assertJsonPath(
            'observaciones',
            'Historial que debe conservarse'
        );

        $historial->assertJsonCount(2, 'detalles');

        $historial->assertJsonFragment([
            'numero_diente' => '16',
            'cara' => 'O',
            'codigo' => '02.01',
        ]);

        $historial->assertJsonFragment([
            'numero_diente' => '24',
            'cara' => 'M',
            'codigo' => '02.02',
        ]);
    }

public function test_filtra_consultas_por_paciente(): void
{
    $usuario = User::factory()->create();

    $this->actingAs($usuario, 'web');

    $paciente1 = Paciente::create([
        'nombre' => 'Juan',
        'apellido' => 'Prueba',
        'dni' => '99999991',
        'fecha_nacimiento' => '1985-05-15',
        'telefono' => '0000000000',
        'email' => 'juan@example.test',
        'obra_social' => 'Mutual de prueba',
        'numero_afiliado' => '001001',
    ]);

    $paciente2 = Paciente::create([
        'nombre' => 'Ana',
        'apellido' => 'Prueba',
        'dni' => '99999992',
        'fecha_nacimiento' => '1990-06-20',
        'telefono' => '0000000000',
        'email' => 'ana@example.test',
        'obra_social' => 'Mutual de prueba',
        'numero_afiliado' => '001002',
    ]);

    $this->postJson('/api/consultas', [
        'paciente_id' => $paciente1->id,
        'fecha_consulta' => '2026-11-28',
        'observaciones' => 'Consulta de Juan',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ])->assertCreated();

    $this->postJson('/api/consultas', [
        'paciente_id' => $paciente2->id,
        'fecha_consulta' => '2026-11-28',
        'observaciones' => 'Consulta de Ana',
    ])->assertCreated();

    $respuesta = $this->getJson(
        '/api/consultas?paciente_id=' . $paciente1->id
    );

    $respuesta->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.paciente_id', $paciente1->id)
        ->assertJsonPath('0.observaciones', 'Consulta de Juan')
        ->assertJsonPath('0.detalles.0.codigo', '02.01')
        ->assertJsonMissing([
            'paciente_id' => $paciente2->id,
        ]);

    $this->assertDatabaseCount('consultas', 2);
}
private function prepararPacientePruebaDental(): Paciente
{
    $usuario = User::factory()->create();

    $this->actingAs($usuario, 'web');

    return Paciente::create([
        'nombre' => 'Paciente',
        'apellido' => 'Prueba Dental',
        'dni' => '99999980',
        'fecha_nacimiento' => '1985-05-15',
        'telefono' => '0000000000',
        'email' => 'dental@example.test',
        'obra_social' => 'Mutual de prueba',
        'numero_afiliado' => '001234580/01',
    ]);
}
// CP-12: Denticion permanente
public function test_aceptar_diente_permanente(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => '18',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $respuesta->assertCreated();

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $respuesta->json('id'),
        'numero_diente' => '18',
        'codigo' => '02.01',
    ]);
}

// CP-13: Denticion temporal
public function test_aceptar_diente_temporal(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => '55',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $respuesta->assertCreated();

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $respuesta->json('id'),
        'numero_diente' => '55',
        'codigo' => '02.01',
    ]);
}

// CP-14: Prestacion sin pieza dental
public function test_aceptar_prestacion_sin_diente(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => null,
                'cara' => null,
                'codigo' => '01.01',
            ],
        ],
    ]);

    $respuesta->assertCreated();

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $respuesta->json('id'),
        'numero_diente' => null,
        'cara' => null,
        'codigo' => '01.01',
    ]);
}
public function test_rechazar_diente_19(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => '19',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $respuesta->assertStatus(422);

    $respuesta->assertJsonValidationErrors([
        'detalles.0.numero_diente',
    ]);

    $this->assertSame(
    'El número ingresado no corresponde a una pieza dental válida.',
    $respuesta->json('errors')['detalles.0.numero_diente'][0]
);

    $this->assertDatabaseCount('consultas', 0);
    $this->assertDatabaseCount('consulta_detalles', 0);
}
public function test_rechazar_modificacion_con_diente_invalido(): void
{
    // ARRANGE: preparar una consulta válida

    $paciente = $this->prepararPacientePruebaDental();

    $creacion = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $creacion->assertCreated();

    $consultaId = $creacion->json('id');

    // ACT: intentar una modificación incorrecta

    $respuesta = $this->putJson(
        "/api/consultas/{$consultaId}",
        [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-28',
            'observaciones' => 'Modificacion incorrecta',
            'detalles' => [
                [
                    'numero_diente' => '99',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
            ],
        ]
    );

    // ASSERT: CP-18 - Rechazar la modificación

    $respuesta->assertStatus(422);

    $respuesta->assertJsonValidationErrors([
        'detalles.0.numero_diente',
    ]);

    // ASSERT: CP-19 - Conservar los datos originales

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'paciente_id' => $paciente->id,
        'observaciones' => 'Consulta original',
    ]);

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '16',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);

    $this->assertDatabaseMissing('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '99',
    ]);
}
// CP-16: Rechazar el diente 99
public function test_rechazar_diente_99(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => '99',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $respuesta->assertStatus(422);

    $respuesta->assertJsonValidationErrors([
        'detalles.0.numero_diente',
    ]);

    $this->assertDatabaseCount('consultas', 0);
    $this->assertDatabaseCount('consulta_detalles', 0);
}

// CP-17: Rechazar letras en el número de diente
public function test_rechazar_letras_en_numero_diente(): void
{
    $paciente = $this->prepararPacientePruebaDental();

    $respuesta = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-28',
        'detalles' => [
            [
                'numero_diente' => 'ABC',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $respuesta->assertStatus(422);

    $respuesta->assertJsonValidationErrors([
        'detalles.0.numero_diente',
    ]);

    $this->assertDatabaseCount('consultas', 0);
    $this->assertDatabaseCount('consulta_detalles', 0);
}

// CP20 a CP24: Conservar version anterior
public function test_conservar_version_anterior_de_consulta(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $usuarioId = auth('web')->id();

    $creacion = $this->postJson('/api/consultas', [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ]);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // Al crear una consulta no debe existir historial
    $this->assertDatabaseCount('consulta_versiones', 0);

    // Fijar la fecha y hora para comprobar el registro
    $this->freezeTime();

    // ACT

    $respuesta = $this->putJson(
        "/api/consultas/{$consultaId}",
        [
            'paciente_id' => $paciente->id,
            'fecha_consulta' => '2026-11-29',
            'observaciones' => 'Consulta modificada',
            'detalles' => [
                [
                    'numero_diente' => '24',
                    'cara' => 'M',
                    'codigo' => '02.02',
                ],
            ],
        ]
    );

    // ASSERT

    $respuesta->assertStatus(200);

    $this->assertDatabaseCount('consulta_versiones', 1);

    $version = ConsultaVersion::where(
        'consulta_id',
        $consultaId
    )->firstOrFail();

    // CP20: Datos originales
    $this->assertEquals(
        'Consulta original',
        $version->datos_anteriores['observaciones']
    );

    $this->assertEquals(
        $paciente->id,
        $version->datos_anteriores['paciente_id']
    );

    // CP21: Tratamientos anteriores
    $this->assertCount(
        1,
        $version->datos_anteriores['detalles']
    );

    $this->assertEquals(
        '16',
        $version->datos_anteriores['detalles'][0]['numero_diente']
    );

    $this->assertEquals(
        'O',
        $version->datos_anteriores['detalles'][0]['cara']
    );

    $this->assertEquals(
        '02.01',
        $version->datos_anteriores['detalles'][0]['codigo']
    );

    // CP22: Usuario responsable
    $this->assertEquals(
        $usuarioId,
        $version->usuario_id
    );

    // CP23: Fecha y hora
    $this->assertEquals(
        now()->toDateTimeString(),
        $version->fecha_modificacion->toDateTimeString()
    );

    // CP24: Motivo opcional
    $this->assertNull(
        $version->motivo_modificacion
    );

    // Verificar numero de version
    $this->assertEquals(
        1,
        $version->numero_version
    );

    // Verificar los datos actuales
    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Consulta modificada',
    ]);

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '24',
        'cara' => 'M',
        'codigo' => '02.02',
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}

// CP25: Numerar versiones consecutivamente
public function test_numerar_versiones_consecutivamente(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // ACT: Primera modificacion

    $datos['observaciones'] = 'Primera modificacion';
    $datos['detalles'][0]['numero_diente'] = '24';

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    // ACT: Segunda modificacion

    $datos['observaciones'] = 'Segunda modificacion';
    $datos['detalles'][0]['numero_diente'] = '36';

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    // ASSERT

    $this->assertDatabaseCount('consulta_versiones', 2);

    $versiones = ConsultaVersion::where(
        'consulta_id',
        $consultaId
    )
        ->orderBy('numero_version')
        ->get();

    // Verificar numeracion consecutiva

    $this->assertEquals(
        [1, 2],
        $versiones->pluck('numero_version')->all()
    );

    // Verificar primera version

    $this->assertEquals(
        'Consulta original',
        $versiones[0]->datos_anteriores['observaciones']
    );

    $this->assertEquals(
        '16',
        $versiones[0]->datos_anteriores['detalles'][0]['numero_diente']
    );

    // Verificar segunda version

    $this->assertEquals(
        'Primera modificacion',
        $versiones[1]->datos_anteriores['observaciones']
    );

    $this->assertEquals(
        '24',
        $versiones[1]->datos_anteriores['detalles'][0]['numero_diente']
    );

    // Verificar consulta vigente

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Segunda modificacion',
    ]);

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '36',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}

// CP26: Guardar consulta sin cambios
public function test_no_generar_version_sin_cambios(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Control inicial',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    $detalleId = $creacion->json('detalles.0.id');

    $this->assertNotNull($detalleId);

    $this->assertDatabaseCount('consulta_versiones', 0);

    // ACT: Enviar exactamente los mismos datos

    $respuesta = $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    );

    // ASSERT

    $respuesta->assertStatus(200);

    // No debe generarse ninguna version

    $this->assertDatabaseCount('consulta_versiones', 0);

    // La consulta debe permanecer intacta

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Control inicial',
    ]);

    // El tratamiento no debe eliminarse ni recrearse

    $this->assertDatabaseCount('consulta_detalles', 1);

    $this->assertDatabaseHas('consulta_detalles', [
        'id' => $detalleId,
        'consulta_id' => $consultaId,
        'numero_diente' => '16',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);
}

// CP27: No generar version ante datos invalidos
public function test_no_generar_version_con_datos_invalidos(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Control inicial',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    $this->assertDatabaseCount('consulta_versiones', 0);

    // ACT: Intentar una modificacion invalida

    $datos['observaciones'] = 'Observacion modificada';
    $datos['detalles'][0]['numero_diente'] = '99';

    $respuesta = $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    );

    // ASSERT

    $respuesta->assertStatus(422);

    $respuesta->assertJsonValidationErrors([
        'detalles.0.numero_diente',
    ]);

    // No debe generarse ninguna version

    $this->assertDatabaseCount('consulta_versiones', 0);

    // Conservar la consulta original

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Control inicial',
    ]);

    // Conservar el tratamiento original

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '16',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);

    // Verificar que no se guardaron los datos invalidos

    $this->assertDatabaseMissing('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '99',
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}

// CP28: No generar version de una consulta anulada
public function test_no_generar_version_de_consulta_anulada(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $usuarioId = auth('web')->id();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Control inicial',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // Anular la consulta

    $this->deleteJson(
        "/api/consultas/{$consultaId}",
        [
            'motivo_anulacion' => 'Consulta cargada por error',
        ]
    )->assertStatus(200);

    $this->assertDatabaseCount('consulta_versiones', 0);

    // ACT: Intentar modificar la consulta anulada

    $datos['observaciones'] = 'Observacion modificada';

    $datos['detalles'][0]['numero_diente'] = '24';

    $respuesta = $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    );

    // ASSERT

    $respuesta->assertStatus(409);

    $respuesta->assertJsonPath(
        'mensaje',
        'No se puede modificar una consulta anulada.'
    );

    // No debe generarse ninguna version

    $this->assertDatabaseCount('consulta_versiones', 0);

    // Conservar los datos y la anulacion

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Control inicial',
        'anulada' => true,
        'motivo_anulacion' => 'Consulta cargada por error',
        'anulada_por' => $usuarioId,
    ]);

    // Conservar el tratamiento original

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '16',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);

    // Verificar que no se guardaron los cambios

    $this->assertDatabaseMissing('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '24',
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}

// CP29 y CP30: Recuperar versiones anteriores ordenadas
public function test_recuperar_versiones_ordenadas(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $usuarioId = auth('web')->id();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    // Crear consulta original

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // Primera modificacion

    $datos['observaciones'] = 'Primera modificacion';

    $datos['detalles'][0] = [
        'numero_diente' => '24',
        'cara' => 'M',
        'codigo' => '02.02',
    ];

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    // Segunda modificacion

    $datos['observaciones'] = 'Segunda modificacion';

    $datos['detalles'][0] = [
        'numero_diente' => '36',
        'cara' => 'V',
        'codigo' => '02.03',
    ];

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    // ACT

    $respuesta = $this->getJson(
        "/api/consultas/{$consultaId}/versiones"
    );

    // ASSERT

    $respuesta->assertStatus(200);

    $respuesta->assertJsonCount(2);

    // Verificar orden descendente

    $respuesta->assertJsonPath('0.numero_version', 2);

    $respuesta->assertJsonPath('1.numero_version', 1);

    // Verificar observaciones anteriores

    $respuesta->assertJsonPath(
        '0.datos_anteriores.observaciones',
        'Primera modificacion'
    );

    $respuesta->assertJsonPath(
        '1.datos_anteriores.observaciones',
        'Consulta original'
    );

    // Verificar tratamientos anteriores

    $respuesta->assertJsonPath(
        '0.datos_anteriores.detalles.0.numero_diente',
        '24'
    );

    $respuesta->assertJsonPath(
        '1.datos_anteriores.detalles.0.numero_diente',
        '16'
    );

    // Verificar usuario responsable

    $respuesta->assertJsonPath(
        '0.usuario.id',
        $usuarioId
    );

    $respuesta->assertJsonPath(
        '1.usuario.id',
        $usuarioId
    );

    // Verificar que la consulta vigente se conserva

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Segunda modificacion',
    ]);

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '36',
        'cara' => 'V',
        'codigo' => '02.03',
    ]);

    $this->assertDatabaseCount('consulta_versiones', 2);
}
// CP31: Recuperar historial de una consulta sin modificaciones
public function test_recuperar_consulta_sin_versiones(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Control inicial',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // ACT

    $respuesta = $this->getJson(
        "/api/consultas/{$consultaId}/versiones"
    );

    // ASSERT

    $respuesta->assertStatus(200);

    $respuesta->assertExactJson([]);

    $this->assertDatabaseCount('consulta_versiones', 0);

    // Verificar que la consulta original se conserva

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Control inicial',
    ]);

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '16',
        'cara' => 'O',
        'codigo' => '02.01',
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}


// CP32: Impedir acceso a versiones sin autenticacion
public function test_impedir_acceso_a_versiones_sin_autenticacion(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    // Crear una consulta

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // Modificar para generar una version

    $datos['observaciones'] = 'Consulta modificada';

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    $this->assertDatabaseCount('consulta_versiones', 1);

    // Cerrar la sesion del usuario

    auth('web')->logout();

    $this->app['auth']->forgetGuards();

    $this->assertGuest('web');

    // ACT

    $respuesta = $this->getJson(
        "/api/consultas/{$consultaId}/versiones"
    );

    // ASSERT

    $respuesta->assertStatus(401);

    // Verificar que no se devuelve informacion clinica

    $respuesta->assertJsonMissingPath('0.datos_anteriores');

    $respuesta->assertDontSee('Consulta original');

    // Verificar que los datos permanecen almacenados

    $this->assertDatabaseCount('consulta_versiones', 1);

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Consulta modificada',
    ]);
}

// CP33: Consultar versiones de una consulta inexistente
public function test_recuperar_versiones_de_consulta_inexistente(): void
{
    // ARRANGE

    $this->prepararPacientePruebaDental();

    $consultaId = 999999;

    // Verificar que la consulta no existe

    $this->assertDatabaseMissing('consultas', [
        'id' => $consultaId,
    ]);

    // ACT

    $respuesta = $this->getJson(
        "/api/consultas/{$consultaId}/versiones"
    );

    // ASSERT

    $respuesta->assertStatus(404);

    // Verificar que no se devuelve un historial

    $respuesta->assertJsonMissingPath('0.datos_anteriores');

    // Verificar que no se generan registros

    $this->assertDatabaseCount('consultas', 0);

    $this->assertDatabaseCount('consulta_detalles', 0);

    $this->assertDatabaseCount('consulta_versiones', 0);
}

// CP34: Recuperar versiones de una consulta anulada
public function test_recuperar_versiones_de_consulta_anulada(): void
{
    // ARRANGE

    $paciente = $this->prepararPacientePruebaDental();

    $usuarioId = auth('web')->id();

    $datos = [
        'paciente_id' => $paciente->id,
        'fecha_consulta' => '2026-11-29',
        'observaciones' => 'Consulta original',
        'detalles' => [
            [
                'numero_diente' => '16',
                'cara' => 'O',
                'codigo' => '02.01',
            ],
        ],
    ];

    // Crear consulta original

    $creacion = $this->postJson('/api/consultas', $datos);

    $creacion->assertStatus(201);

    $consultaId = $creacion->json('id');

    // Modificar la consulta

    $datos['observaciones'] = 'Consulta modificada';

    $datos['detalles'][0] = [
        'numero_diente' => '24',
        'cara' => 'M',
        'codigo' => '02.02',
    ];

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(200);

    $this->assertDatabaseCount('consulta_versiones', 1);

    // Anular la consulta

    $this->deleteJson(
        "/api/consultas/{$consultaId}",
        [
            'motivo_anulacion' => 'Consulta cargada por error',
        ]
    )->assertStatus(200);

    // ACT: Recuperar el historial

    $respuesta = $this->getJson(
        "/api/consultas/{$consultaId}/versiones"
    );

    // ASSERT

    $respuesta->assertStatus(200);

    $respuesta->assertJsonCount(1);

    $respuesta->assertJsonPath('0.numero_version', 1);

    $respuesta->assertJsonPath(
        '0.datos_anteriores.observaciones',
        'Consulta original'
    );

    $respuesta->assertJsonPath(
        '0.datos_anteriores.detalles.0.numero_diente',
        '16'
    );

    $respuesta->assertJsonPath(
        '0.usuario.id',
        $usuarioId
    );

    // Verificar que se conserva la consulta anulada

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Consulta modificada',
        'anulada' => true,
        'motivo_anulacion' => 'Consulta cargada por error',
        'anulada_por' => $usuarioId,
    ]);

    // Verificar que se conserva el tratamiento

    $this->assertDatabaseHas('consulta_detalles', [
        'consulta_id' => $consultaId,
        'numero_diente' => '24',
        'cara' => 'M',
        'codigo' => '02.02',
    ]);

    // Intentar modificar nuevamente la consulta anulada

    $datos['observaciones'] = 'Modificacion no permitida';

    $this->putJson(
        "/api/consultas/{$consultaId}",
        $datos
    )->assertStatus(409);

    // Verificar que no se generan nuevas versiones

    $this->assertDatabaseCount('consulta_versiones', 1);

    $this->assertDatabaseHas('consultas', [
        'id' => $consultaId,
        'observaciones' => 'Consulta modificada',
        'anulada' => true,
    ]);

    $this->assertDatabaseCount('consultas', 1);

    $this->assertDatabaseCount('consulta_detalles', 1);
}


}
