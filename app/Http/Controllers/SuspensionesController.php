<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Suspension;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SuspensionesController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $anio = trim((string) $request->input('anio', ''));

        $suspensiones = Suspension::query()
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

        $suspensiones->withPath(route('suspensiones.index'));

        $base = Suspension::query()->where('estado', 1);
        $hoy = Carbon::today();

        $totalRegistros = (clone $base)->count();
        $totalDias = (int) (clone $base)->sum('total_dias');
        $esteMes = (clone $base)
            ->whereYear('fecha_inicio', $hoy->year)
            ->whereMonth('fecha_inicio', $hoy->month)
            ->count();
        $empleadosAfectados = (clone $base)->distinct()->count('cedula');

        $anios = Suspension::query()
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

        $editId = session('edit_suspension_id') ?? $request->input('editar');
        $editRecord = $editId ? Suspension::with('empleado')->find($editId) : null;

        return view('suspensiones.index', compact(
            'suspensiones',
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

        $suspension = new Suspension($validated);
        $suspension->estado = 1;
        $suspension->save();

        return redirect()
            ->route('suspensiones.index')
            ->with('success', 'Suspensión registrada correctamente.');
    }

    public function show($id)
    {
        return redirect()->route('suspensiones.index');
    }

    public function edit(Request $request, $id)
    {
        return $this->index($request->merge(['editar' => $id]));
    }

    public function update(Request $request, $id)
    {
        $suspension = Suspension::findOrFail($id);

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
                ->with('edit_suspension_id', $suspension->id);
        }

        $suspension->update($validator->validated());

        return redirect()
            ->route('suspensiones.index')
            ->with('success', 'Suspensión actualizada correctamente.');
    }

    public function destroy($id)
    {
        $suspension = Suspension::findOrFail($id);
        $suspension->estado = 0;
        $suspension->save();

        return redirect()
            ->route('suspensiones.index')
            ->with('success', 'Suspensión eliminada correctamente.');
    }

    public function buscarPorCedula($cedula)
    {
        $suspensiones = Suspension::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('fecha_fin')
            ->get();

        if ($suspensiones->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $suspensiones->count(),
                'ultima_fecha' => $suspensiones->first()->fecha_fin,
                'detalle_url' => url("/suspensiones/detalle/{$cedula}"),
            ]);
        }

        return response()->json(['status' => 'not_found']);
    }

    public function detalle($cedula)
    {
        $empleado = Empleado::where('codigo', $cedula)->first();
        $suspensiones = Suspension::where('cedula', $cedula)
            ->where('estado', 1)
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('suspensiones.detalle', compact('empleado', 'suspensiones'));
    }

    public function buscarFaltasDisciplinarias($cedula)
    {
        return DB::table('faltas_disciplinarias')
            ->where('numero_documento_trabajador', $cedula)
            ->where('clase_falta', 'inasistencia')
            ->select('id', 'descripcion_falta', 'fecha_reporte')
            ->get();
    }

    public function buscarFaltasDisciplinariasSuspenciones($cedula)
    {
        $query = DB::table('faltas_disciplinarias')
            ->where('numero_documento_trabajador', $cedula)
            ->where('estado', '!=', 0);

        if (DisciplinaryWorkflow::enabled()) {
            $query->where(function ($resultQuery) {
                $resultQuery
                    ->where(function ($newQuery) {
                        $newQuery
                            ->where('workflow_version', 2)
                            ->where('estado', 6)
                            ->whereIn('resultado_final', ['sanction', 'suspension']);
                    })
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery
                            ->where(function ($versionQuery) {
                                $versionQuery
                                    ->whereNull('workflow_version')
                                    ->orWhere('workflow_version', 1);
                            })
                            ->where('sancion', 1);
                    });
            });
        } else {
            $query->where('sancion', 1);
        }

        return $query
            ->select('id', 'descripcion_falta', 'fecha_reporte')
            ->get();
    }

    public function buscar(Request $request)
    {
        $termino = $request->q;

        return Suspension::where('cedula', 'LIKE', "%{$termino}%")
            ->orWhere('codigo_falta', 'LIKE', "%{$termino}%")
            ->orWhere('fecha_inicio', 'LIKE', "%{$termino}%")
            ->orWhere('fecha_fin', 'LIKE', "%{$termino}%")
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
