<?php

namespace App\Http\Controllers;

use App\Models\Pregunta;
use App\Models\Cuestionario;
use Illuminate\Http\Request;

class PreguntaController extends Controller
{
    public function create($cuestionarioId)
    {
        $cuestionario = Cuestionario::with('preguntas')->findOrFail($cuestionarioId);
        return view('preguntas.create', compact('cuestionario'));
    }

    public function store(Request $request, $cuestionarioId)
    {
        $request->validate([
            'preguntas' => 'required|array',
            'preguntas.*.texto' => 'required|string',
            'preguntas.*.tipo' => 'required|in:texto,seleccion,multiple',
            'preguntas.*.opciones' => 'nullable|string',
            'preguntas.*.requerida' => 'boolean'
        ]);

        foreach ($request->preguntas as $index => $preguntaData) {
            $opciones = $preguntaData['tipo'] !== 'texto' && !empty($preguntaData['opciones']) 
                ? explode(',', $preguntaData['opciones'])
                : null;

            Pregunta::create([
                'cuestionario_id' => $cuestionarioId,
                'pregunta' => $preguntaData['texto'],
                'tipo' => $preguntaData['tipo'],
                'opciones' => $opciones,
                'requerida' => $preguntaData['requerida'] ?? false,
                'orden' => $index
            ]);
        }

        return redirect()->route('cuestionarios.show', $cuestionarioId)
            ->with('success', 'Preguntas agregadas correctamente.');
    }

    public function edit($id)
    {
        $pregunta = Pregunta::findOrFail($id);
        return view('preguntas.edit', compact('pregunta'));
    }

    public function update(Request $request, $id)
    {
        $pregunta = Pregunta::findOrFail($id);
        
        $request->validate([
            'pregunta' => 'required|string',
            'tipo' => 'required|in:texto,seleccion,multiple',
            'opciones' => 'nullable|string',
            'requerida' => 'boolean'
        ]);

        $opciones = $request->tipo !== 'texto' && !empty($request->opciones) 
            ? explode(',', $request->opciones)
            : null;

        $pregunta->update([
            'pregunta' => $request->pregunta,
            'tipo' => $request->tipo,
            'opciones' => $opciones,
            'requerida' => $request->requerida ?? false
        ]);

        return redirect()->route('cuestionarios.show', $pregunta->cuestionario_id)
            ->with('success', 'Pregunta actualizada correctamente.');
    }

    public function destroy($id)
    {
        $pregunta = Pregunta::findOrFail($id);
        $cuestionarioId = $pregunta->cuestionario_id;
        $pregunta->delete();

        return redirect()->route('cuestionarios.show', $cuestionarioId)
            ->with('success', 'Pregunta eliminada correctamente.');
    }
}