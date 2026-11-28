<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Categoria;

class CategoriaController extends Controller
{
    public function index()
    {
        return Auth::user()->categorias()->orderBy('nombre')->get();
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'emoji' => 'nullable|string|max:20',
        ]);

        $categoria = Auth::user()->categorias()->create($datos);

        return response()->json([
            'mensaje' => 'Categoría creada correctamente.',
            'categoria' => $categoria,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $categoria = Auth::user()->categorias()->findOrFail($id);

        $datos = $request->validate([
            'nombre' => 'sometimes|required|string|max:100',
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'emoji' => 'sometimes|nullable|string|max:20',
        ]);

        $categoria->update($datos);

        return response()->json([
            'mensaje' => 'Categoría actualizada correctamente.',
            'categoria' => $categoria->fresh(),
        ]);
    }

    public function destroy($id)
    {
        $categoria = Auth::user()->categorias()->findOrFail($id);
        $categoria->delete();

        return response()->json([
            'mensaje' => 'Categoría eliminada correctamente.',
        ]);
    }
}
