<?php

namespace App\Http\Controllers;

use App\Models\Respuesta;
use App\Models\Pregunta;
use App\Models\FaltaDisciplinaria;
use Illuminate\Http\Request;

class RespuestaController extends Controller
{
   public function store(Request $request, $cuestionarioId)
    {
        $cuestionario = \App\Models\Cuestionario::with('faltaDisciplinaria')->findOrFail($cuestionarioId);

        foreach ($request->respuestas as $preguntaId => $respuesta) {
            \App\Models\Respuesta::create([
                'cuestionario_id'        => $cuestionario->id,
                'pregunta_id'            => $preguntaId,
                'falta_disciplinaria_id' => $cuestionario->falta_disciplinaria_id,
                'respuesta'              => is_array($respuesta) ? implode(',', $respuesta) : $respuesta,
            ]);
        }

        return redirect()->route('cuestionarios.respuestas', $cuestionario->id)
                        ->with('success', 'Respuestas guardadas correctamente.');
    }


    public function show($cuestionarioId)
    {
        $cuestionario = \App\Models\Cuestionario::with('faltaDisciplinaria')->findOrFail($cuestionarioId);

        // Cargar preguntas con respuestas filtradas por la falta
        $cuestionario->load(['preguntas.respuestas' => function($query) use ($cuestionario) {
            $query->where('falta_disciplinaria_id', $cuestionario->falta_disciplinaria_id);
        }]);

        return view('cuestionarios.respuestas', compact('cuestionario'));
    }

}