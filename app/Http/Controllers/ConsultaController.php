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

    return DB::transaction(function () use ($datos, $id) {

        $consulta = Consulta::lockForUpdate()->findOrFail($id);

        // Impedir modificaciones de consultas anuladas
        if ($consulta->anulada) {
            return response()->json([
                'mensaje' => 'No se puede modificar una consulta anulada.'
            ], 409);
        }

        // Impedir cambiar el paciente de una consulta
        if ((int) $datos['paciente_id'] !== (int) $consulta->paciente_id) {
            throw ValidationException::withMessages([
                'paciente_id' => 'No se puede cambiar el paciente de la consulta.',
            ]);
        }

        $actualizarDetalles = array_key_exists('detalles', $datos);

        $detalles = $datos['detalles'] ?? [];

        unset($datos['detalles']);

        $consulta->fill($datos);

        $tieneDetalles = $actualizarDetalles
            ? !empty($detalles)
            : $consulta->detalles()->exists();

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

        $consulta->save();

        if ($actualizarDetalles) {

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
    $consulta = Consulta::findOrFail($id);

    if ($consulta->anulada) {
        return response()->json([
            'mensaje' => 'Esta consulta ya está anulada'
        ], 409);
    }

    $datos = $request->validate([
        'motivo_anulacion' => 'required|string|max:1000',
    ]);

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
}



}