<?php

namespace App\Http\Controllers;

use App\Models\Turno;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TurnoController extends Controller
{
    // Mensajes de validación en español
    private function mensajes(): array
    {
        return [
            'fecha.required' => 'Seleccioná una fecha.',
            'fecha.date_format' => 'La fecha no es válida.',
            'hora.required' => 'Ingresá la hora del turno.',
            'hora.date_format' => 'La hora ingresada no es válida.',
            'hora.unique' => 'Ese horario ya está ocupado. Por favor, elegí otro horario.',
            'paciente.required' => 'Ingresá el nombre del paciente.',
            'paciente.string' => 'El nombre del paciente debe ser un texto.',
            'paciente.max' => 'El nombre del paciente es demasiado largo.',
            'motivo.string' => 'El motivo debe ser un texto.',
            'motivo.max' => 'El motivo no puede superar los 255 caracteres.',
        ];
    }

    // Consultar los turnos de un día
    public function index(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
        ], $this->mensajes());

        $turnos = Turno::where('fecha', $request->fecha)
            ->orderBy('hora')
            ->get();

        return response()->json($turnos);
    }

    // Guardar un nuevo turno
    public function store(Request $request)
    {
        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
            'hora' => [
                'required',
                'date_format:H:i',
                Rule::unique('turnos', 'hora')
                    ->where('fecha', $request->fecha),
            ],
            'paciente' => 'required|string|max:150',
            'motivo' => 'nullable|string|max:255',
        ], $this->mensajes());

        $turno = Turno::create($datos);

        return response()->json($turno, 201);
    }

    // Modificar un turno existente
    public function update(Request $request, $id)
    {
        $turno = Turno::findOrFail($id);

        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d',
            'hora' => [
                'required',
                'date_format:H:i',
                Rule::unique('turnos', 'hora')
                    ->where('fecha', $request->fecha)
                    ->ignore($turno->id),
            ],
            'paciente' => 'required|string|max:150',
            'motivo' => 'nullable|string|max:255',
        ], $this->mensajes());

        $turno->update($datos);

        return response()->json($turno);
    }

    // Borrar un turno
    public function destroy($id)
    {
        $turno = Turno::findOrFail($id);

        $turno->delete();

        return response()->json([
            'mensaje' => 'Turno eliminado correctamente',
        ]);
    }
}
