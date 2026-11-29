<?php

namespace App\Http\Controllers;

use App\Models\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ConsultaController extends Controller
{
    // =========================================
    // LISTAR CONSULTAS
    // =========================================
    public function index(Request $request)
    {
    $datos = $request->validate([
        'paciente_id' => 'sometimes|required|integer|exists:pacientes,id',
    ]);

    $consultas = Consulta::with([
        'paciente',
        'detalles',
        'anuladaPor:id,name'
    ])
        ->when(isset($datos['paciente_id']), function ($query) use ($datos) {
            $query->where('paciente_id', $datos['paciente_id']);
        })
        ->orderBy('fecha_consulta', 'desc')
        ->orderBy('id', 'desc')
        ->get();

    $consultas->each(function ($consulta) {
        $responsable = $consulta->anuladaPor;

        $consulta->unsetRelation('anuladaPor');

        $consulta->setAttribute(
            'usuario_anulacion',
            $responsable ? [
                'id' => $responsable->id,
                'name' => $responsable->name,
            ] : null
        );
    });

    return response()->json($consultas);
}


 // =========================================
    // CREAR CONSULTA
    // =========================================
    public function store(Request $request)
    {
    $datos = $request->validate([
        'paciente_id' => 'required|exists:pacientes,id',
        'fecha_consulta' => 'required|date',
        'motivo_consulta' => 'nullable|string',
        'diagnostico' => 'nullable|string',
        'tratamiento' => 'nullable|string',
        'observaciones' => 'nullable|string',

        'detalles' => 'nullable|array',
        'detalles.*' => 'required|array:numero_diente,cara,codigo',
        'detalles.*.numero_diente' => [
        'nullable',
         'string',
        'regex:/^([1-4][1-8]|[5-8][1-5])$/D',
        ],
        'detalles.*.cara' => 'nullable|string|max:50',
        'detalles.*.codigo' => 'required|string|max:30',
        ], [
    'detalles.*.numero_diente.regex' =>
        'El número ingresado no corresponde a una pieza dental válida.',
        ]);
     $detalles = $datos['detalles'] ?? [];

    unset($datos['detalles']);

    // Evitar consultas completamente vacías
    if (
        empty($detalles) &&
        blank($datos['motivo_consulta'] ?? null) &&
        blank($datos['diagnostico'] ?? null) &&
        blank($datos['tratamiento'] ?? null) &&
        blank($datos['observaciones'] ?? null)
    ) {
        throw ValidationException::withMessages([
            'consulta' => 'Ingresá un tratamiento o una observación antes de guardar.',
        ]);
    }

    // Guardar la consulta y sus detalles juntos
    $consulta = DB::transaction(function () use ($datos, $detalles) {

        $consulta = Consulta::create($datos);

        foreach ($detalles as $detalle) {
            $consulta->detalles()->create($detalle);
        }

        return $consulta;
    });

    return response()->json(
        $consulta->load(['paciente', 'detalles']),
        201
    );
}

    // =========================================
    // MOSTRAR UNA CONSULTA
    // =========================================
    public function show($id)
    {
    $consulta = Consulta::with([
        'paciente',
        'detalles',
        'anuladaPor:id,name'
    ])->findOrFail($id);

    $responsable = $consulta->anuladaPor;

    $consulta->unsetRelation('anuladaPor');

    $consulta->setAttribute(
        'usuario_anulacion',
        $responsable ? [
            'id' => $responsable->id,
            'name' => $responsable->name,
        ] : null
    );

    return response()->json($consulta);
}


    // =========================================
    // ACTUALIZAR CONSULTA
    // =========================================
   
public function update(Request $request, $id)
{
    $datos = $request->validate([
        'paciente_id' => 'required|exists:pacientes,id',
        'fecha_consulta' => 'required|date',
        'motivo_consulta' => 'nullable|string',
        'diagnostico' => 'nullable|string',
        'tratamiento' => 'nullable|string',
        'observaciones' => 'nullable|string',

        'motivo_modificacion' => 'nullable|string|max:1000',

        'detalles' => 'sometimes|array',
        'detalles.*' => 'required|array:numero_diente,cara,codigo',
        'detalles.*.numero_diente' => [
            'nullable',
            'string',
            'regex:/^([1-4][1-8]|[5-8][1-5])$/D',
        ],
        'detalles.*.cara' => 'nullable|string|max:50',
        'detalles.*.codigo' => 'required|string|max:30',

    ], [
        'detalles.*.numero_diente.regex' =>
            'El número ingresado no corresponde a una pieza dental válida.',
    ]);

    $usuarioId = $request->user()->id;

    $motivoModificacion = $datos['motivo_modificacion'] ?? null;

    unset($datos['motivo_modificacion']);

    return DB::transaction(function () use (
        $datos,
        $id,
        $usuarioId,
        $motivoModificacion
    ) {

        $consulta = Consulta::lockForUpdate()->findOrFail($id);

        // Impedir modificaciones de consultas anuladas
        if ($consulta->anulada) {
            return response()->json([
                'mensaje' => 'No se puede modificar una consulta anulada.'
            ], 409);
        }

        // Impedir cambiar el paciente
        if ((int) $datos['paciente_id'] !== (int) $consulta->paciente_id) {
            throw ValidationException::withMessages([
                'paciente_id' => 'No se puede cambiar el paciente de la consulta.',
            ]);
        }

        // Recuperar los tratamientos originales
        $detallesAnteriores = $consulta->detalles()
            ->orderBy('id')
            ->get([
                'numero_diente',
                'cara',
                'codigo'
            ])
            ->toArray();

        // Capturar los datos antes de modificarlos
        $datosAnteriores = [
            'id' => $consulta->id,
            'paciente_id' => $consulta->paciente_id,
            'fecha_consulta' => $consulta->fecha_consulta,
            'motivo_consulta' => $consulta->motivo_consulta,
            'diagnostico' => $consulta->diagnostico,
            'tratamiento' => $consulta->tratamiento,
            'observaciones' => $consulta->observaciones,
            'detalles' => $detallesAnteriores,
        ];

        $actualizarDetalles = array_key_exists('detalles', $datos);

        $detalles = $datos['detalles'] ?? [];

        unset($datos['detalles']);

        // Normalizar los nuevos tratamientos
        $detalles = array_map(function ($detalle) {
            return [
                'numero_diente' => $detalle['numero_diente'] ?? null,
                'cara' => $detalle['cara'] ?? null,
                'codigo' => $detalle['codigo'],
            ];
        }, $detalles);

        $consulta->fill($datos);

        $tieneDetalles = $actualizarDetalles
            ? !empty($detalles)
            : !empty($detallesAnteriores);

        // Evitar consultas completamente vacías
        if (
            !$tieneDetalles &&
            blank($consulta->motivo_consulta) &&
            blank($consulta->diagnostico) &&
            blank($consulta->tratamiento) &&
            blank($consulta->observaciones)
        ) {
            throw ValidationException::withMessages([
                'consulta' => 'Ingresá un tratamiento o una observación antes de guardar.',
            ]);
        }

        // Detectar si realmente existen cambios
        $cambiaronDatos = $consulta->isDirty();

        $cambiaronDetalles = $actualizarDetalles &&
            $detalles !== $detallesAnteriores;

        // Evitar versiones innecesarias
        if (!$cambiaronDatos && !$cambiaronDetalles) {
            return response()->json(
                $consulta->load(['paciente', 'detalles'])
            );
        }

        // Calcular el siguiente número de versión histórica
        $numeroVersion = (
            (int) $consulta->versiones()->max('numero_version')
        ) + 1;

        // Conservar la versión anterior
        $consulta->versiones()->create([
            'usuario_id' => $usuarioId,
            'numero_version' => $numeroVersion,
            'datos_anteriores' => $datosAnteriores,
            'motivo_modificacion' => $motivoModificacion,
            'fecha_modificacion' => now(),
        ]);

        // Guardar los datos actuales
        $consulta->save();

        // Actualizar los tratamientos si cambiaron
        if ($cambiaronDetalles) {

            $consulta->detalles()->delete();

            foreach ($detalles as $detalle) {
                $consulta->detalles()->create($detalle);
            }
        }

        return response()->json(
            $consulta->load(['paciente', 'detalles'])
        );
    });
}

    // =========================================
    // ELIMINAR CONSULTA
    // =========================================
    public function destroy(Request $request, $id)
{
    return DB::transaction(function () use ($request, $id) {

        // Bloquear la consulta durante la operacion
        $consulta = Consulta::lockForUpdate()
            ->findOrFail($id);

        // Impedir una segunda anulacion
        if ($consulta->anulada) {
            return response()->json([
                'mensaje' => 'Esta consulta ya está anulada'
            ], 409);
        }

        // Validar el motivo de anulacion
        $datos = $request->validate([
            'motivo_anulacion' => 'required|string|max:1000',
        ]);

        // Registrar la anulacion
        $consulta->update([
            'anulada' => true,
            'fecha_anulacion' => now(),
            'motivo_anulacion' => $datos['motivo_anulacion'],
            'anulada_por' => $request->user()->id,
        ]);

        return response()->json([
            'mensaje' => 'Consulta anulada correctamente',
            'consulta' => $consulta->fresh()
        ]);
    });
}
// =========================================
// HISTORIAL DE VERSIONES
// =========================================

public function versiones($id)
{
    $consulta = Consulta::findOrFail($id);

    $versiones = $consulta->versiones()
        ->with('usuario:id,name')
        ->orderBy('numero_version', 'desc')
        ->get();

    return response()->json($versiones);
}
}