<?php

namespace App\Http\Controllers;

use App\Services\ValidadorTarea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TareaController extends Controller
{
    public function index()
    {
        return Auth::user()->tareas()
            ->with('categoria')
            ->orderBy('fecha_inicio')
            ->orderBy('hora_inicio')
            ->get();
    }

    public function show($id)
    {
        return Auth::user()->tareas()
            ->with('categoria')
            ->findOrFail($id);
    }

    public function store(Request $request, ValidadorTarea $validador)
    {
        $datos = $this->validarDatos($request, $validador, false);

        $tarea = Auth::user()->tareas()->create($datos);

        return response()->json([
            'mensaje' => 'Tarea creada correctamente.',
            'tarea' => $tarea->load('categoria'),
        ], 201);
    }

    public function update(Request $request, $id, ValidadorTarea $validador)
    {
        $tarea = Auth::user()->tareas()->findOrFail($id);
        $datos = $this->validarDatos($request, $validador, true);

        $tarea->update($datos);

        return response()->json([
            'mensaje' => 'Tarea actualizada correctamente.',
            'tarea' => $tarea->fresh()->load('categoria'),
        ]);
    }

    public function destroy($id)
    {
        $tarea = Auth::user()->tareas()->findOrFail($id);
        $tarea->delete();

        return response()->json([
            'mensaje' => 'Tarea eliminada correctamente.',
        ]);
    }

    private function validarDatos(
        Request $request,
        ValidadorTarea $validador,
        bool $parcial
    ): array {
        $datos = $request->validate([
            'nombre' => ($parcial ? 'sometimes|required' : 'required') . '|string|max:150',
            'descripcion' => 'sometimes|nullable|string|max:500',
            'fecha_inicio' => ($parcial ? 'sometimes|required' : 'required') . '|date',
            'fecha_fin' => ($parcial ? 'sometimes|required' : 'required') . '|date|after_or_equal:fecha_inicio',
            'estado' => [
                $parcial ? 'sometimes' : 'required',
                Rule::in(['pendiente', 'en_progreso', 'completada']),
            ],
            'categoria_id' => [
                'nullable',
                Rule::exists('categorias', 'id')
                    ->where(fn ($query) => $query->where('user_id', Auth::id())),
            ],
            'hora_inicio' => 'sometimes|nullable|date_format:H:i',
            'hora_fin' => ['sometimes', 'nullable', 'date_format:H:i'],
            'duracion_minutos' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        if (isset($datos['nombre']) && !$validador->nombreValido($datos['nombre'])) {
            throw ValidationException::withMessages(['nombre' => 'El nombre no puede estar vacío.']);
        }

        if (isset($datos['estado']) && !$validador->estadoValido($datos['estado'])) {
            throw ValidationException::withMessages(['estado' => 'El estado de la tarea no es válido.']);
        }

        if (
            isset($datos['fecha_inicio'], $datos['fecha_fin'])
            && !$validador->fechasValidas($datos['fecha_inicio'], $datos['fecha_fin'])
        ) {
            throw ValidationException::withMessages(['fecha_fin' => 'La fecha final no puede ser anterior a la fecha inicial.']);
        }

        if (
            isset($datos['duracion_minutos'])
            && !$validador->duracionValida((int) $datos['duracion_minutos'])
        ) {
            throw ValidationException::withMessages(['duracion_minutos' => 'La duración debe ser mayor que cero.']);
        }

        return $datos;
    }
}
