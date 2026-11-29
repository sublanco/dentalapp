<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\HistoriaClinicaController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\OdontogramaPiezaController;
use App\Http\Controllers\TurnoController;

// Inicio de sesión público
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas
Route::middleware('auth:sanctum')->group(function () {

    // Autenticación
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Pacientes activos
    Route::get('/pacientes', [PacienteController::class, 'index']);
    Route::post('/pacientes', [PacienteController::class, 'store']);

    // Pacientes archivados
    Route::get('/pacientes-archivados', [PacienteController::class, 'archivados']);
    Route::patch('/pacientes/{id}/reactivar', [PacienteController::class, 'reactivar']);

    // Ficha, edición y archivado
    Route::get('/pacientes/{id}', [PacienteController::class, 'show']);
    Route::put('/pacientes/{id}', [PacienteController::class, 'update']);
    Route::delete('/pacientes/{id}', [PacienteController::class, 'destroy']);

    // Historias clínicas
    Route::apiResource('historias-clinicas', HistoriaClinicaController::class);

    // Consultas
    Route::apiResource('consultas', ConsultaController::class);

    // Odontograma
    Route::get('/pacientes/{pacienteId}/odontograma', [OdontogramaPiezaController::class, 'index']);
    Route::post('/pacientes/{pacienteId}/odontograma', [OdontogramaPiezaController::class, 'store']);
    Route::delete('/odontograma-piezas/{id}', [OdontogramaPiezaController::class, 'destroy']);

    // Agenda de turnos
    Route::get('/turnos', [TurnoController::class, 'index']);
    Route::post('/turnos', [TurnoController::class, 'store']);
    Route::put('/turnos/{id}', [TurnoController::class, 'update']);
    Route::delete('/turnos/{id}', [TurnoController::class, 'destroy']);
    Route::get('/consultas/{id}/versiones', [ConsultaController::class, 'versiones']);

});
