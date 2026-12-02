<?php

namespace App\Http\Controllers;

use App\Models\Cuestionario;
use App\Models\FaltaDisciplinaria;
use App\Models\Pregunta;
use Illuminate\Http\Request;

class CuestionarioController extends Controller
{
    public function create($faltaId)
    {
        $falta = FaltaDisciplinaria::findOrFail($faltaId);
        return view('cuestionarios.create', compact('falta'));
    }

    public function store(Request $request, $faltaId)
    {
        $request->validate([
            'titulo' => 'required|string|max:255',
            'descripcion' => 'nullable|string'
        ]);

        $cuestionario = Cuestionario::create([
            'falta_disciplinaria_id' => $faltaId,
            'titulo' => $request->titulo,
            'descripcion' => $request->descripcion
        ]);

        return redirect()->route('preguntas.create', $cuestionario->id)
            ->with('success', 'Cuestionario creado. Ahora agrega las preguntas.');
    }

    public function show($id)
    {
        $cuestionario = Cuestionario::with(['preguntas', 'faltaDisciplinaria'])->findOrFail($id);
        return view('cuestionarios.show', compact('cuestionario'));
    }

    public function responder($id)
    {
        $cuestionario = Cuestionario::with(['preguntas', 'faltaDisciplinaria'])->findOrFail($id);
        return view('cuestionarios.responder', compact('cuestionario'));
    }

    public function destroy($id)
    {
        $cuestionario = Cuestionario::findOrFail($id);
        $faltaId = $cuestionario->falta_disciplinaria_id;
        $cuestionario->delete();

        return redirect()->route('faltas_disciplinarias.show', $faltaId)
            ->with('success', 'Cuestionario eliminado correctamente.');
    }
}