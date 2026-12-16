<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\MovimientoOtrosi;
use App\Models\Otrosi;
use App\Models\Prorroga;
use App\Models\RevisionDesempeno;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use setasign\Fpdi\Fpdi;

class OtrosiController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : 'otrosi';

        $search = trim((string) $request->input('search', ''));
        $anio = trim((string) $request->input('anio', ''));

        $otrosis = Otrosi::query()
            ->with(['empleado', 'revisionDesempeno'])
            ->where('activo', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('codigo_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('periodo', 'LIKE', "%{$search}%")
                        ->orWhereHas('empleado', function ($empleadoQuery) use ($search) {
                            $empleadoQuery->where('nombre', 'LIKE', "%{$search}%")
                                ->orWhere('codigo', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_renovacion', (int) $anio);
            })
            ->orderByDesc('fecha_renovacion')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'otrosi']);

        $otrosis->withPath(route('otrosis.index'));

        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        $movimientos = MovimientoOtrosi::query()
            ->with(['usuario', 'otrosi.empleado'])
            ->when($movSearch !== '', function ($query) use ($movSearch) {
                $query->where(function ($query) use ($movSearch) {
                    $query->where('codigo_otrosi', 'LIKE', "%{$movSearch}%")
                        ->orWhere('accion', 'LIKE', "%{$movSearch}%")
                        ->orWhereHas('usuario', function ($usuarioQuery) use ($movSearch) {
                            $usuarioQuery->where('name', 'LIKE', "%{$movSearch}%");
                        })
                        ->orWhereHas('otrosi.empleado', function ($empleadoQuery) use ($movSearch) {
                            $empleadoQuery->where('nombre', 'LIKE', "%{$movSearch}%")
                                ->orWhere('codigo', 'LIKE', "%{$movSearch}%");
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

        $movimientos->withPath(route('otrosis.index'));

        $totalOtrosis = Otrosi::query()->count();
        $renovacionesMes = Otrosi::query()
            ->whereYear('fecha_renovacion', now()->year)
            ->whereMonth('fecha_renovacion', now()->month)
            ->count();
        $empleadosConOtrosi = Otrosi::query()->distinct()->count('empleado_id');
        $totalMovimientos = MovimientoOtrosi::query()->count();

        $anios = Otrosi::query()
            ->whereNotNull('fecha_renovacion')
            ->selectRaw('YEAR(fecha_renovacion) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $aniosMovimientos = MovimientoOtrosi::query()
            ->whereNotNull('fecha_hora')
            ->selectRaw('YEAR(fecha_hora) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $acciones = MovimientoOtrosi::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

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

        $editId = session('edit_otrosi_id') ?? $request->input('editar');
        $editRecord = $editId ? Otrosi::with('empleado')->find($editId) : null;

        return view('otrosis.index', compact(
            'otrosis',
            'movimientos',
            'empleados',
            'anios',
            'aniosMovimientos',
            'acciones',
            'search',
            'anio',
            'movSearch',
            'movAccion',
            'movAnio',
            'activeTab',
            'totalOtrosis',
            'renovacionesMes',
            'empleadosConOtrosi',
            'totalMovimientos',
            'empleadoPreseleccionado',
            'editRecord'
        ));
    }

    public function create(Empleado $empleado)
    {
        $totalProrrogas = Prorroga::query()
            ->where('cedula', $empleado->codigo)
            ->count();

        return redirect()->route('otrosis.index', [
            'nuevo' => 1,
            'empleado' => $empleado->codigo,
            'prorrogas' => $totalProrrogas + 1,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validateWithBag(
            'create',
            [
                'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
                'revision_desempeno_id' => ['nullable', 'integer', 'exists:revision_desempenos,id'],
                'periodo' => ['required', 'string', 'max:255'],
                'fecha_renovacion' => ['required', 'date'],
                'numero_prorrogas' => ['required', 'integer', 'min:1'],
            ],
            $this->validationMessages()
        );

        $empleado = Empleado::findOrFail($validated['empleado_id']);
        $revision = null;

        if (! empty($validated['revision_desempeno_id'])) {
            abort_unless(in_array((int) (Auth::user()->role_id ?? 0), [1, 2, 12], true), 403);

            $revision = RevisionDesempeno::query()
                ->with(['empleado', 'otrosisActivos'])
                ->where('status', '!=', 0)
                ->find($validated['revision_desempeno_id']);

            if (! $revision) {
                return redirect()
                    ->back()
                    ->withErrors(
                        ['revision_desempeno_id' => 'La revisión seleccionada no está disponible.'],
                        'create'
                    )
                    ->withInput();
            }

            if (! $revision->puedeGenerarOtrosi()) {
                return redirect()
                    ->back()
                    ->withErrors(
                        ['revision_desempeno_id' => 'Solo se puede generar un otro sí desde una revisión terminada que sí cumpla.'],
                        'create'
                    )
                    ->withInput();
            }

            if ($revision->otroSiActivo()) {
                return redirect()
                    ->back()
                    ->withErrors(
                        ['revision_desempeno_id' => 'Esta revisión ya tiene un otro sí activo vinculado.'],
                        'create'
                    )
                    ->withInput();
            }

            if ((string) $empleado->codigo !== (string) $revision->cedula) {
                return redirect()
                    ->back()
                    ->withErrors(
                        ['empleado_id' => 'El empleado seleccionado no coincide con la revisión de desempeño.'],
                        'create'
                    )
                    ->withInput();
            }
        }

        $otrosi = Otrosi::create([
            'empleado_id' => $empleado->id,
            'revision_desempeno_id' => $revision?->id,
            'codigo_trabajador' => $empleado->codigo,
            'fecha_renovacion' => $validated['fecha_renovacion'],
            'periodo' => $validated['periodo'],
            'numero_prorrogas' => $validated['numero_prorrogas'],
        ]);

        $this->registrarMovimiento($otrosi, 'Creación');

        if ($revision) {
            return redirect()
                ->route('revision_desempeno.index', [
                    'vista' => 'terminadas',
                    'cumple' => 'si',
                    'search' => $revision->id,
                ])
                ->with('success', "Otro sí #{$otrosi->id} generado y vinculado a la revisión #{$revision->id}.");
        }

        return redirect()
            ->route('otrosis.index')
            ->with('success', 'Otrosí creado correctamente.');
    }

    public function show($id)
    {
        $otrosi = Otrosi::with('empleado')->findOrFail($id);

        return view('otrosis.show', compact('otrosi'));
    }

    public function edit($id)
    {
        Otrosi::findOrFail($id);

        return redirect()->route('otrosis.index', ['editar' => $id]);
    }

    public function update(Request $request, $id)
    {
        $otrosi = Otrosi::findOrFail($id);

        $validator = Validator::make(
            $request->all(),
            [
                'periodo' => ['required', 'string', 'max:255'],
                'fecha_renovacion' => ['required', 'date'],
                'numero_prorrogas' => ['required', 'integer', 'min:1'],
            ],
            $this->validationMessages()
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_otrosi_id', $otrosi->id);
        }

        $otrosi->update($validator->validated());

        $this->registrarMovimiento($otrosi, 'Actualización');

        return redirect()
            ->route('otrosis.index')
            ->with('success', 'Otrosí actualizado correctamente.');
    }

    public function destroy($id)
    {
        $otrosi = Otrosi::findOrFail($id);
        $otrosi->update(['activo' => false]);

        $this->registrarMovimiento($otrosi, 'Anulación');

        return redirect()
            ->route('otrosis.index')
            ->with('success', 'Otrosí anulado correctamente.');
    }

    public function verificar($cedula)
    {
        $otrosi = Otrosi::whereHas('empleado', function ($query) use ($cedula) {
            $query->where('codigo', $cedula);
        })->latest()->first();

        if ($otrosi) {
            return response()->json([
                'existe' => true,
                'fecha' => $otrosi->created_at->format('d/m/Y'),
            ]);
        }

        return response()->json(['existe' => false]);
    }

    public function generarPDF($id)
    {
        $proceso = Otrosi::findOrFail($id);

        // 1. Generar PDF desde la vista con DomPDF (contenido en memoria)
        $dompdf = Pdf::loadView('otrosis.pdf_otrosis', compact('proceso'))->setPaper('letter', 'portrait');
        $mainPdfContent = $dompdf->output();

        // 2. Guardar temporalmente el PDF generado
        $tempPath = storage_path('app/temp_otrosi.pdf');
        file_put_contents($tempPath, $mainPdfContent);

        // 3. Cargar con FPDI desde archivo
        $finalPdf = new Fpdi();
        $pageCount = $finalPdf->setSourceFile($tempPath);

        for ($i = 1; $i <= $pageCount; $i++) {
            $tplIdx = $finalPdf->importPage($i);
            $finalPdf->AddPage();
            $finalPdf->useTemplate($tplIdx);
        }

        // 4. Eliminar archivo temporal (opcional)
        unlink($tempPath);

        // 5. Descargar directamente
        return response($finalPdf->Output('I', "Otrosi_{$proceso->id}.pdf"))
            ->header('Content-Type', 'application/pdf');
    }

    public function verMovimientos(Request $request)
    {
        return redirect()->route('otrosis.index', ['tab' => 'movimientos']);
    }

    private function registrarMovimiento(Otrosi $otrosi, string $accion): void
    {
        MovimientoOtrosi::create([
            'otrosi_id' => $otrosi->id,
            'codigo_otrosi' => (string) $otrosi->id,
            'usuario_id' => Auth::id(),
            'accion' => $accion,
            'fecha_hora' => Carbon::now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'empleado_id.required' => 'Selecciona el empleado.',
            'empleado_id.integer' => 'El empleado seleccionado no es válido.',
            'empleado_id.exists' => 'El empleado seleccionado no está registrado.',
            'periodo.required' => 'Escribe el periodo de renovación.',
            'periodo.max' => 'El periodo no puede superar los 255 caracteres.',
            'revision_desempeno_id.integer' => 'La revisión seleccionada no es válida.',
            'revision_desempeno_id.exists' => 'La revisión seleccionada no existe.',
            'fecha_renovacion.required' => 'Selecciona la fecha de renovación.',
            'fecha_renovacion.date' => 'La fecha de renovación no es válida.',
            'numero_prorrogas.required' => 'Indica el número de prórrogas.',
            'numero_prorrogas.integer' => 'El número de prórrogas debe ser un número entero.',
            'numero_prorrogas.min' => 'El número de prórrogas debe ser al menos 1.',
        ];
    }
}
