<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\inasistencia as Inasistencia;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InasistenciasController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $anio = trim((string) $request->input('anio', ''));

        $inasistencias = Inasistencia::query()
            ->with('empleado')
            ->where('estado', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('cedula', 'LIKE', "%{$search}%")
                        ->orWhere('codigo_falta', 'LIKE', "%{$search}%")
                        ->orWhere('fecha_registro', 'LIKE', "%{$search}%")
                        ->orWhere('fecha_inicio', 'LIKE', "%{$search}%")
                        ->orWhere('fecha_fin', 'LIKE', "%{$search}%")
                        ->orWhereHas('empleado', function ($empleadoQuery) use ($search) {
                            $empleadoQuery->where('nombre', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_inicio', (int) $anio);
            })
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $inasistencias->withPath(route('inasistencias.index'));

        $base = Inasistencia::query()->where('estado', 1);
        $hoy = Carbon::today();

        $totalRegistros = (clone $base)->count();
        $totalDias = (int) (clone $base)->sum('total_dias');
        $esteMes = (clone $base)
            ->whereYear('fecha_inicio', $hoy->year)
            ->whereMonth('fecha_inicio', $hoy->month)
            ->count();
        $empleadosAfectados = (clone $base)->distinct()->count('cedula');

        $anios = Inasistencia::query()
            ->where('estado', 1)
            ->whereNotNull('fecha_inicio')
            ->selectRaw('YEAR(fecha_inicio) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $empleados = Empleado::query()
            ->where('estado', 1)
            ->orderBy('nombre')
            ->get(['codigo', 'nombre']);

        $editId = session('edit_inasistencia_id') ?? $request->input('editar');
        $editRecord = $editId ? Inasistencia::with('empleado')->find($editId) : null;

        return view('inasistencias.index', compact(
            'inasistencias',
            'empleados',
            'anios',
            'search',
            'anio',
            'totalRegistros',
            'totalDias',
            'esteMes',
            'empleadosAfectados',
            'editRecord'
        ));
    }

    public function create(Request $request)
    {
        return $this->index($request->merge(['nuevo' => 1]));
    }

    public function store(Request $request)
    {
        $validated = $request->validateWithBag(
            'create',
            $this->rules(),
            $this->validationMessages()
        );

        $inasistencia = new Inasistencia($validated);
        $inasistencia->estado = 1;
        $inasistencia->save();

        return redirect()
            ->route('inasistencias.index')
            ->with('success', 'Inasistencia registrada correctamente.');
    }

    public function show($id)
    {
        return redirect()->route('inasistencias.index');
    }

    public function edit(Request $request, $id)
    {
        return $this->index($request->merge(['editar' => $id]));
    }

    public function update(Request $request, $id)
    {
        $inasistencia = Inasistencia::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            $this->rules(),
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_inasistencia_id', $inasistencia->id);
        }

        $inasistencia->update($validator->validated());

        return redirect()
            ->route('inasistencias.index')
            ->with('success', 'Inasistencia actualizada correctamente.');
    }

    public function destroy($id)
    {
        $inasistencia = Inasistencia::findOrFail($id);
        $inasistencia->estado = 0;
        $inasistencia->save();

        return redirect()
            ->route('inasistencias.index')
            ->with('success', 'Inasistencia eliminada correctamente.');
    }

    public function buscarPorCedula($cedula)
    {
        $inasistencias = Inasistencia::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('fecha_fin')
            ->get();

        if ($inasistencias->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $inasistencias->count(),
                'ultima_fecha' => $inasistencias->first()->fecha_fin,
                'detalle_url' => url("/inasistencias/detalle/{$cedula}"),
            ]);
        }

        return response()->json(['status' => 'not_found']);
    }

    public function detalle($cedula)
    {
        $empleado = Empleado::where('codigo', $cedula)->first();
        $inasistencias = Inasistencia::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('inasistencias.detalle', compact('empleado', 'inasistencias'));
    }

    public function buscarFaltasDisciplinarias($cedula)
    {
        return DB::table('faltas_disciplinarias')
            ->where('numero_documento_trabajador', $cedula)
            ->where('clase_falta', 'inasistencia')
            ->select('id', 'descripcion_falta', 'fecha_reporte')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'cedula' => ['required', 'string', 'exists:empleados,codigo'],
            'codigo_falta' => ['required', 'string', 'max:255'],
            'fecha_registro' => ['required', 'date'],
            'fecha_inicio' => ['required', 'date', 'before_or_equal:fecha_fin'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'total_dias' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'cedula.required' => 'Selecciona el empleado.',
            'cedula.exists' => 'El empleado seleccionado no está registrado.',
            'codigo_falta.required' => 'Selecciona la falta disciplinaria.',
            'fecha_registro.required' => 'Selecciona la fecha de registro.',
            'fecha_registro.date' => 'La fecha de registro no es válida.',
            'fecha_inicio.required' => 'Selecciona la fecha de inicio.',
            'fecha_inicio.date' => 'La fecha de inicio no es válida.',
            'fecha_inicio.before_or_equal' => 'La fecha de inicio debe ser anterior o igual a la fecha fin.',
            'fecha_fin.required' => 'Selecciona la fecha fin.',
            'fecha_fin.date' => 'La fecha fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser posterior o igual a la fecha inicio.',
            'total_dias.required' => 'El total de días es obligatorio.',
            'total_dias.integer' => 'El total de días debe ser un número entero.',
            'total_dias.min' => 'El total de días debe ser al menos 1.',
        ];
    }
}
