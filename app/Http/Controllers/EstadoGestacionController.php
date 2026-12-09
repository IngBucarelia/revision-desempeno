<?php

namespace App\Http\Controllers;

use App\Models\EstadoGestacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class EstadoGestacionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $caso = trim((string) $request->input('caso', ''));
        $anio = trim((string) $request->input('anio', ''));
        $activo = trim((string) $request->input('activo', ''));

        $registros = EstadoGestacion::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('cedula', 'LIKE', "%{$search}%")
                        ->orWhere('nombre_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('nombre_esposa', 'LIKE', "%{$search}%")
                        ->orWhere('caso', 'LIKE', "%{$search}%");
                });
            })
            ->when($caso !== '', function ($query) use ($caso) {
                $query->where('caso', $caso);
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_documento', (int) $anio);
            })
            ->when($activo !== '', function ($query) use ($activo) {
                $query->where('activo', $activo === '1' ? 1 : 0);
            })
            ->orderByDesc('fecha_documento')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString();

        $registros->withPath(route('gestacion.index'));

        $totalGestaciones = EstadoGestacion::query()->count();
        $activas = EstadoGestacion::query()->where('activo', 1)->count();
        $enGestacion = EstadoGestacion::query()->where('caso', 'EN PROCESO')->count();
        $nacidos = EstadoGestacion::query()->where('caso', 'NACIO')->count();

        $anios = EstadoGestacion::query()
            ->whereNotNull('fecha_documento')
            ->selectRaw('YEAR(fecha_documento) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $casos = EstadoGestacion::query()
            ->select('caso')
            ->distinct()
            ->orderBy('caso')
            ->pluck('caso');

        $editId = session('edit_gestion_id') ?? $request->input('editar');
        $editRecord = $editId ? EstadoGestacion::find($editId) : null;

        return view('gestacion.index', compact(
            'registros',
            'anios',
            'casos',
            'search',
            'caso',
            'anio',
            'activo',
            'totalGestaciones',
            'activas',
            'enGestacion',
            'nacidos',
            'editRecord'
        ));
    }

    public function create(Request $request)
    {
        return redirect()->route('gestacion.index', [
            'nuevo' => 1,
            'cedula' => $request->input('cedula'),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'cedula' => ['required', 'string', 'max:20'],
                'nombre_trabajador' => ['required', 'string', 'max:255'],
                'nombre_esposa' => ['required', 'string', 'max:255'],
                'fecha_documento' => ['nullable', 'date'],
                'caso' => ['required', 'string', 'max:50'],
                'fecha_nacimiento' => ['nullable', 'date'],
                'activo' => ['boolean'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'create')
                ->withInput()
                ->with('nuevo', 1);
        }

        $datos = $validator->validated();
        $datos['usuario_id'] = Auth::id();
        $datos['activo'] = $request->boolean('activo', true);

        EstadoGestacion::create($datos);

        return redirect()
            ->route('gestacion.index')
            ->with('success', 'Registro de gestación guardado correctamente.');
    }

    public function edit($id)
    {
        EstadoGestacion::findOrFail($id);

        return redirect()->route('gestacion.index', ['editar' => $id]);
    }

    public function update(Request $request, $id)
    {
        $registro = EstadoGestacion::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            [
                'cedula' => ['required', 'string', 'max:20'],
                'nombre_trabajador' => ['required', 'string', 'max:255'],
                'nombre_esposa' => ['required', 'string', 'max:255'],
                'fecha_documento' => ['nullable', 'date'],
                'caso' => ['required', 'string', 'max:50'],
                'fecha_nacimiento' => ['nullable', 'date'],
                'activo' => ['boolean'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_gestion_id', $registro->id);
        }

        $datos = $validator->validated();
        $datos['activo'] = $request->boolean('activo', true);

        $registro->update($datos);

        return redirect()
            ->route('gestacion.index')
            ->with('success', 'Registro de gestación actualizado correctamente.');
    }

    public function inhabilitar($id)
    {
        $registro = EstadoGestacion::findOrFail($id);
        $registro->update(['activo' => false]);

        return back()->with('info', 'Registro archivado correctamente.');
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'cedula.required' => 'Ingresa la cédula del trabajador.',
            'cedula.max' => 'La cédula no puede superar los 20 caracteres.',
            'nombre_trabajador.required' => 'Ingresa el nombre del trabajador.',
            'nombre_trabajador.max' => 'El nombre del trabajador no puede superar los 255 caracteres.',
            'nombre_esposa.required' => 'Ingresa el nombre de la esposa/gestante.',
            'nombre_esposa.max' => 'El nombre de la esposa no puede superar los 255 caracteres.',
            'fecha_documento.date' => 'La fecha del documento no es válida.',
            'caso.required' => 'Selecciona el caso/estado.',
            'caso.max' => 'El caso no puede superar los 50 caracteres.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
        ];
    }
}
