<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\MovimientoNovedades;
use App\Models\NovedadContrato;
use App\Models\Otrosi;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;



class NovedadContratoController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : 'novedades';

        $search = trim((string) $request->input('search', ''));
        $tipoNovedad = trim((string) $request->input('tipo_novedad', ''));
        $anio = trim((string) $request->input('anio', ''));

        $novedades = NovedadContrato::query()
            ->where('activo', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('codigo_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('nombre_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('tipo_novedad', 'LIKE', "%{$search}%");
                });
            })
            ->when($tipoNovedad !== '', function ($query) use ($tipoNovedad) {
                $query->where('tipo_novedad', $tipoNovedad);
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_novedad', (int) $anio);
            })
            ->orderByDesc('fecha_novedad')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'novedades']);

        $novedades->withPath(route('novedades_contrato.index'));

        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        $movimientos = MovimientoNovedades::query()
            ->with(['usuario'])
            ->when($movSearch !== '', function ($query) use ($movSearch) {
                $query->where(function ($query) use ($movSearch) {
                    $query->where('codigo_llamado', 'LIKE', "%{$movSearch}%")
                        ->orWhere('accion', 'LIKE', "%{$movSearch}%")
                        ->orWhereHas('usuario', function ($usuarioQuery) use ($movSearch) {
                            $usuarioQuery->where('name', 'LIKE', "%{$movSearch}%");
                        });
                });
            })
            ->when($movAccion !== '', function ($query) use ($movAccion) {
                $query->where('accion', $movAccion);
            })
            ->when($movAnio !== '' && ctype_digit($movAnio), function ($query) use ($movAnio) {
                $query->whereYear('fecha_hora', (int) $movAnio);
            })
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page_mov')
            ->withQueryString()
            ->appends(['tab' => 'movimientos']);

        $movimientos->withPath(route('novedades_contrato.index'));

        $totalNovedades = NovedadContrato::query()->count();
        $desvinculaciones = NovedadContrato::where('tipo_novedad', 'D')->count();
        $renovaciones = NovedadContrato::where('tipo_novedad', 'R')->count();
        $totalMovimientos = MovimientoNovedades::query()->count();

        $anios = NovedadContrato::query()
            ->whereNotNull('fecha_novedad')
            ->selectRaw('YEAR(fecha_novedad) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $aniosMovimientos = MovimientoNovedades::query()
            ->whereNotNull('fecha_hora')
            ->selectRaw('YEAR(fecha_hora) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $acciones = MovimientoNovedades::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        $tiposNovedad = [
            'D' => 'Desvinculación',
            'R' => 'Renovación',
            'C' => 'Cambio Modalidad',
        ];

        $empleados = Empleado::query()
            ->where('estado', 1)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre']);

        $empleadoPreseleccionado = null;

        if ($request->filled('empleado')) {
            $empleadoPreseleccionado = Empleado::query()
                ->where('codigo', $request->input('empleado'))
                ->first();
        }

        return view('novedades_contrato.index', compact(
            'novedades',
            'movimientos',
            'empleados',
            'anios',
            'aniosMovimientos',
            'acciones',
            'tiposNovedad',
            'search',
            'tipoNovedad',
            'anio',
            'movSearch',
            'movAccion',
            'movAnio',
            'activeTab',
            'totalNovedades',
            'desvinculaciones',
            'renovaciones',
            'totalMovimientos',
            'empleadoPreseleccionado'
        ));
    }

    public function create(Request $request)
    {
        return redirect()->route('novedades_contrato.index', [
            'nuevo' => 1,
        ]);
    }


    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'fecha_reporte' => ['required', 'date'],
                'tipo_novedad' => ['required', 'string'],
                'nombre_trabajador' => ['required', 'string', 'max:255'],
                'codigo_trabajador' => ['required', 'string', 'max:20'],
                'fecha_novedad' => ['required', 'date'],
                'tipo_contrato' => ['nullable', 'string', 'max:100'],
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

        $novedad = NovedadContrato::create($validator->validated());

        MovimientoNovedades::create([
            'llamado_id' => $novedad->id,
            'codigo_llamado' => (string) $novedad->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Creación',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('novedades_contrato.index')
            ->with('success', 'Novedad registrada correctamente.');
    }

    public function edit($id)
    {
        NovedadContrato::findOrFail($id);

        return redirect()->route('novedades_contrato.index', ['editar' => $id]);
    }

    public function update(Request $request, $id)
    {
        $novedad = NovedadContrato::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            [
                'fecha_reporte' => ['required', 'date'],
                'tipo_novedad' => ['required', 'string'],
                'nombre_trabajador' => ['required', 'string', 'max:255'],
                'codigo_trabajador' => ['required', 'string', 'max:20'],
                'fecha_novedad' => ['required', 'date'],
                'tipo_contrato' => ['required', 'string', 'max:100'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_novedad_id', $novedad->id);
        }

        $novedad->update($validator->validated());

        MovimientoNovedades::create([
            'llamado_id' => $novedad->id,
            'codigo_llamado' => (string) $novedad->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Edición',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('novedades_contrato.index')
            ->with('success', 'Novedad actualizada correctamente.');
    }

    public function destroy($id)
    {
        $novedad = NovedadContrato::findOrFail($id);
        $novedadId = $novedad->id;
        $novedad->update(['activo' => false]);

        MovimientoNovedades::create([
            'llamado_id' => $novedadId,
            'codigo_llamado' => (string) $novedadId,
            'usuario_id' => Auth::id(),
            'accion' => 'Anulación',
            'fecha_hora' => Carbon::now(),
        ]);

        return back()->with('success', 'Novedad anulada correctamente.');
    }

    public function imprimir($id)
    {
        $novedad = NovedadContrato::findOrFail($id);
        $pdf = Pdf::loadView('novedades_contrato.pdf', compact('novedad'));
        return $pdf->stream('novedad_contrato_'.$id.'.pdf');
    }

    public function verDetalle($id)
    {
        $novedad = NovedadContrato::findOrFail($id);
        return view('novedades_contrato.detalle', compact('novedad'));
    }

    public function generarPdf($id)
    {
        $novedad = NovedadContrato::findOrFail($id);
        $pdf = PDF::loadView('novedades_contrato.pdf', compact('novedad'));
        return $pdf->stream('novedad_contrato_'.$novedad->id.'.pdf');
    }




        public function verificarCedula()
    {
        return view('novedades_contrato.verificar_cedula');
    }

    public function buscarOtrosSi(Request $request)
        {
            $cedula = $request->input('cedula');

            $empleado = Empleado::where('codigo', $cedula)->first();

            if (!$empleado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empleado no encontrado.'
                ]);
            }

            $revision = \App\Models\RevisionDesempeno::where('cedula', $cedula)
                ->where('estado', 'terminado')
                ->latest()
                ->first();

            if ($revision) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'nombre_trabajador' => $revision->nombre_trabajador,
                        'cedula' => $revision->cedula,
                        'fecha_aprobacion' => $revision->fecha_aprobacion,
                        'estado'=> $revision->estado,
                        'sst_cumple'=> $revision->sst_cumple,
                        'jefe_cumple'=> $revision->jefe_cumple,
                        'gerencia_cumple'=> $revision->gerencia_cumple
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Este empleado no tiene evaluación de desempeño terminada. No puede continuar con la Novedad de Contrato.'
                ]);
            }
        }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'fecha_reporte.required' => 'Selecciona la fecha de reporte.',
            'fecha_reporte.date' => 'La fecha de reporte no es válida.',
            'tipo_novedad.required' => 'Selecciona el tipo de novedad.',
            'nombre_trabajador.required' => 'Ingresa el nombre del trabajador.',
            'nombre_trabajador.max' => 'El nombre del trabajador no puede superar los 255 caracteres.',
            'codigo_trabajador.required' => 'Ingresa el código del trabajador.',
            'codigo_trabajador.max' => 'El código del trabajador no puede superar los 20 caracteres.',
            'fecha_novedad.required' => 'Selecciona la fecha de novedad.',
            'fecha_novedad.date' => 'La fecha de novedad no es válida.',
            'tipo_contrato.required' => 'Ingresa el tipo de contrato.',
            'tipo_contrato.max' => 'El tipo de contrato no puede superar los 100 caracteres.',
        ];
    }
}

