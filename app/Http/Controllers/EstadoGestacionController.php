<?php

namespace App\Http\Controllers;

use App\Models\EstadoGestacion;
use Illuminate\Http\Request;

class EstadoGestacionController extends Controller
{
    public function index(Request $request)
    {
        $query = EstadoGestacion::query();
        if ($request->cedula) {
            $query->where('cedula', $request->cedula);
        }
        $registros = $query->orderBy('id', 'desc')->paginate(10);
        return view('gestacion.index', compact('registros'));
    }

    public function create()
    {
        return view('gestacion.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'cedula' => 'required',
            'nombre_trabajador' => 'required',
            'nombre_esposa' => 'required'
        ]);

        $datos = $request->all();
        $datos['usuario_id'] = auth()->id();
        $datos['estado'] = 'GESTACIÓN';

        EstadoGestacion::create($datos);

        return redirect()->route('gestacion.index')->with('success', 'Registro guardado');
    }

    public function edit($id)
    {
        $registro = EstadoGestacion::findOrFail($id);
        return view('gestacion.edit', compact('registro'));
    }

    public function update(Request $request, $id)
    {
        $registro = EstadoGestacion::findOrFail($id);
        $registro->update($request->all());
        return redirect()->route('gestacion.index')->with('success', 'Registro actualizado');
    }

    public function inhabilitar($id)
    {
        $registro = EstadoGestacion::findOrFail($id);
        $registro->update(['activo' => false]);
        return back()->with('info', 'Registro archivado');
    }
}