<?php

namespace App\Http\Controllers;

use App\Models\ClaseFalta;
use App\Models\LlamadoAtencion;
use App\Models\TipoFalta;
use Illuminate\Http\Request;
use App\Models\FaltaDisciplinaria;
use App\Models\Empleado;
use Illuminate\Support\Facades\Log;
use App\Models\MovimientoProceso;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use App\Mail\CustomEmail;



use Illuminate\Support\Facades\Mail;
use App\Mail\FaltaDisciplinariaCreada;
use App\Models\Descargo;
use App\Services\DisciplinaryWorkflowService;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FaltaDisciplinariaController extends Controller {

    public function index(Request $request)
    {
        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : 'faltas';

        $search = trim((string) $request->input('search', ''));
        $claseFalta = trim((string) $request->input('clase_falta', ''));
        $estado = trim((string) $request->input('estado', ''));
        $resultadoFinal = DisciplinaryWorkflow::enabled()
            ? trim((string) $request->input('resultado_final', ''))
            : '';
        $anio = trim((string) $request->input('anio', ''));
        $fechaInicio = trim((string) $request->input('fecha_inicio', ''));
        $fechaFin = trim((string) $request->input('fecha_fin', ''));

        $baseQuery = FaltaDisciplinaria::query()
            ->when($estado !== '' && is_numeric($estado), function ($query) use ($estado) {
                $query->where('estado', (int) $estado);
            }, function ($query) {
                $query->where('estado', '!=', 0);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subquery) use ($search) {
                    $subquery->where('nombre_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('numero_documento_trabajador', 'LIKE', "%{$search}%")
                        ->orWhere('codigo', 'LIKE', "%{$search}%")
                        ->orWhere('labor', 'LIKE', "%{$search}%")
                        ->orWhere('clase_falta', 'LIKE', "%{$search}%")
                        ->orWhere('descripcion_falta', 'LIKE', "%{$search}%");
                });
            })
            ->when($claseFalta !== '', function ($query) use ($claseFalta) {
                $query->where('clase_falta', $claseFalta);
            })
            ->when(
                $resultadoFinal !== ''
                    && array_key_exists($resultadoFinal, DisciplinaryWorkflow::decisionDefinitions()),
                function ($query) use ($resultadoFinal) {
                    if ($resultadoFinal === 'sanction') {
                        $query->where(function ($resultQuery) {
                            $resultQuery
                                ->where(function ($newQuery) {
                                    $newQuery
                                        ->where('workflow_version', 2)
                                        ->where('estado', 6)
                                        ->where('resultado_final', 'sanction');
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

                        return;
                    }

                    $query->where('resultado_final', $resultadoFinal);
                }
            )
            ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
                $query->whereYear('fecha_falta', (int) $anio);
            })
            ->when($fechaInicio !== '', function ($query) use ($fechaInicio) {
                $query->whereDate('fecha_falta', '>=', $fechaInicio);
            })
            ->when($fechaFin !== '', function ($query) use ($fechaFin) {
                $query->whereDate('fecha_falta', '<=', $fechaFin);
            });

        $totalFaltasFiltradas = (clone $baseQuery)->count();

        $faltas = (clone $baseQuery)
            ->selectRaw('numero_documento_trabajador, MAX(fecha_falta) as ultima_fecha, MAX(id) as ultimo_id, COUNT(*) as total_faltas')
            ->groupBy('numero_documento_trabajador')
            ->orderByDesc('ultima_fecha')
            ->orderByDesc('ultimo_id')
            ->paginate(12, ['*'], 'page')
            ->withQueryString()
            ->appends(['tab' => 'faltas']);

        $faltas->withPath(route('faltas_disciplinarias.index'));

        $documentosPagina = $faltas->pluck('numero_documento_trabajador')->filter()->values()->all();

        $relations = ['descargoDetalles', 'cuestionarios'];
        if (DisciplinaryWorkflow::enabled()) {
            $relations[] = 'documentos';
        }

        $faltasPorTrabajador = empty($documentosPagina)
            ? collect()
            : (clone $baseQuery)
                ->with($relations)
                ->whereIn('numero_documento_trabajador', $documentosPagina)
                ->orderByDesc('fecha_falta')
                ->orderByDesc('id')
                ->get()
                ->groupBy('numero_documento_trabajador');

        $llamadosPorTrabajador = empty($documentosPagina)
            ? collect()
            : LlamadoAtencion::query()
                ->whereIn('documento', $documentosPagina)
                ->where('estado', '!=', 0)
                ->orderByDesc('fecha_notificacion')
                ->orderByDesc('id')
                ->get()
                ->groupBy('documento');

        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        $movimientos = MovimientoProceso::query()
            ->with(['proceso', 'usuario'])
            ->when($movSearch !== '', function ($query) use ($movSearch) {
                $query->where(function ($subquery) use ($movSearch) {
                    $subquery->where('codigo_proceso', 'LIKE', "%{$movSearch}%")
                        ->orWhere('accion', 'LIKE', "%{$movSearch}%")
                        ->orWhereHas('usuario', function ($usuarioQuery) use ($movSearch) {
                            $usuarioQuery->where('name', 'LIKE', "%{$movSearch}%");
                        })
                        ->orWhereHas('proceso', function ($procesoQuery) use ($movSearch) {
                            $procesoQuery->where('nombre_trabajador', 'LIKE', "%{$movSearch}%")
                                ->orWhere('numero_documento_trabajador', 'LIKE', "%{$movSearch}%");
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

        $movimientos->withPath(route('faltas_disciplinarias.index'));

        $totalFaltas = FaltaDisciplinaria::query()->where('estado', '!=', 0)->count();
        $porGestionar = FaltaDisciplinaria::query()->where('estado', 1)->count();
        $enDescargos = FaltaDisciplinaria::query()->where('estado', 2)->count();
        $pendientesDecision = FaltaDisciplinaria::query()->whereIn('estado', [3, 4, 5])->count();
        $finalizadas = FaltaDisciplinaria::query()->where('estado', 6)->count();
        $totalMovimientos = MovimientoProceso::query()->count();

        $tiposFalta = TipoFalta::query()->orderBy('nombre')->pluck('nombre');
        $clasesFalta = ClaseFalta::query()->orderBy('nombre')->pluck('nombre');

        $anios = FaltaDisciplinaria::query()
            ->whereNotNull('fecha_falta')
            ->selectRaw('YEAR(fecha_falta) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $estados = DisciplinaryWorkflow::stateLabels();
        $decisionDefinitions = DisciplinaryWorkflow::decisionDefinitions();
        $workflowEnabled = DisciplinaryWorkflow::enabled();
        $bulkFinalizationCandidates = DisciplinaryWorkflow::roleCan(
            (int) (Auth::user()->role_id ?? 0),
            'manage'
        )
            ? FaltaDisciplinaria::query()
                ->whereIn('estado', [1, 2, 3, 4, 5])
                ->orderByDesc('fecha_falta')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'codigo',
                    'numero_documento_trabajador',
                    'nombre_trabajador',
                    'labor',
                    'clase_falta',
                    'fecha_falta',
                    'estado',
                ])
                ->map(fn (FaltaDisciplinaria $falta) => [
                    'id' => $falta->id,
                    'codigo' => $falta->codigo ?: $falta->id,
                    'documento' => $falta->numero_documento_trabajador,
                    'nombre' => $falta->nombre_trabajador,
                    'labor' => $falta->labor,
                    'clase' => $falta->clase_falta,
                    'fecha' => $falta->fecha_falta
                        ? Carbon::parse($falta->fecha_falta)->format('d/m/Y')
                        : '—',
                    'estado' => (int) $falta->estado,
                    'estado_label' => $estados[(int) $falta->estado] ?? 'Desconocido',
                ])
                ->all()
            : [];

        $acciones = MovimientoProceso::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        $editId = session('edit_falta_id') ?? $request->input('editar');
        $editRecord = $editId ? FaltaDisciplinaria::find($editId) : null;

        $manageId = session('manage_falta_id') ?? $request->input('gestionar');
        $manageRecord = $manageId
            ? FaltaDisciplinaria::with($relations)->find($manageId)
            : null;

        return view('faltas_disciplinarias.index', compact(
            'faltas',
            'faltasPorTrabajador',
            'llamadosPorTrabajador',
            'totalFaltasFiltradas',
            'movimientos',
            'tiposFalta',
            'clasesFalta',
            'anios',
            'estados',
            'acciones',
            'search',
            'claseFalta',
            'estado',
            'resultadoFinal',
            'anio',
            'fechaInicio',
            'fechaFin',
            'movSearch',
            'movAccion',
            'movAnio',
            'activeTab',
            'totalFaltas',
            'porGestionar',
            'enDescargos',
            'pendientesDecision',
            'finalizadas',
            'totalMovimientos',
            'editRecord',
            'manageRecord',
            'decisionDefinitions',
            'bulkFinalizationCandidates',
            'workflowEnabled'
        ));
    }

    public function finalizeMassively(
        Request $request,
        DisciplinaryWorkflowService $workflow
    ) {
        $validated = $request->validateWithBag('bulk_finalization', [
            'faltas' => ['required', 'array', 'min:1', 'max:1000'],
            'faltas.*' => ['required', 'integer', 'distinct'],
            'decision_final' => [
                'required',
                'string',
                Rule::in(DisciplinaryWorkflow::decisionKeys()),
            ],
            'fecha_decision_final' => ['required', 'date'],
            'motivo_cierre_masivo' => ['required', 'string', 'max:3000'],
        ], [
            'faltas.required' => 'Selecciona al menos una falta.',
            'faltas.min' => 'Selecciona al menos una falta.',
            'faltas.max' => 'Solo puedes finalizar hasta 1000 faltas por operación.',
            'faltas.*.integer' => 'La selección contiene una falta no válida.',
            'faltas.*.distinct' => 'No repitas faltas en la selección.',
            'decision_final.required' => 'Selecciona la decisión final.',
            'fecha_decision_final.required' => 'Selecciona la fecha de decisión final.',
            'motivo_cierre_masivo.required' => 'Indica el motivo del cierre masivo.',
        ]);

        try {
            $total = $workflow->finalizeHistorically(
                Auth::user(),
                $validated['faltas'],
                $validated
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->back()
                ->withErrors($exception->errors(), 'bulk_finalization')
                ->withInput();
        }

        return redirect()
            ->route('faltas_disciplinarias.index', ['estado' => 6])
            ->with('success', "{$total} faltas fueron pasadas a Decisión final.");
    }

    public function enDescargos(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 2]);
    }

    public function descargosPresentados(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 3]);
    }

    public function gestionados(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 6]);
    }

    public function pordesicion(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 3]);
    }

    public function primeraDesicion(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 4]);
    }

    public function yadecidido(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 6]);
    }

    public function apelacion(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 5]);
    }

    public function descargos(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index', ['estado' => 2]);
    }

    public function yaRevisados(Request $request)
    {
        return redirect()->route('faltas_disciplinarias.index');
    }

    public function create()
    {
        return redirect()->route('faltas_disciplinarias.index', ['nuevo' => 1]);
    }

    public function edit($id)
    {
        FaltaDisciplinaria::findOrFail($id);

        return redirect()->route('faltas_disciplinarias.index', ['editar' => $id]);
    }

    public function gestionarFase1($id)
    {
        $falta = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.fase1', compact('falta'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'codigo' => ['nullable', 'string', 'max:50'],
                'numero_documento_trabajador' => ['required', 'string', 'max:50', 'exists:empleados,codigo'],
                'nombre_trabajador' => ['nullable', 'string', 'max:255'],
                'labor' => ['nullable', 'string', 'max:255'],
                'fecha_reporte' => ['required', 'date'],
                'hora_reporte' => ['nullable', 'string', 'max:20'],
                'fecha_falta' => ['required', 'date'],
                'hora_falta' => ['nullable', 'string', 'max:20'],
                'tipo_falta' => ['required', 'string', 'max:100'],
                'clase_falta' => ['required', 'string', 'max:100'],
                'cantidad' => ['nullable', 'integer', 'min:0'],
                'descripcion_falta' => ['required', 'string'],
                'nombre_testigo' => ['nullable', 'string', 'max:255'],
                'cargo_testigo' => ['nullable', 'string', 'max:255'],
                'evidencias_adicionales' => ['nullable', 'string'],
                'comentarios_adicionales' => ['nullable', 'string'],
                'pdf_evidencia' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
                'firma_empleado' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            ],
            [
                'numero_documento_trabajador.required' => 'Ingresa el número de documento del trabajador.',
                'numero_documento_trabajador.exists' => 'El número de documento no está registrado en empleados.',
                'fecha_reporte.required' => 'Selecciona la fecha de reporte.',
                'fecha_falta.required' => 'Selecciona la fecha de la falta.',
                'tipo_falta.required' => 'Selecciona el tipo de falta.',
                'clase_falta.required' => 'Selecciona la clase de falta.',
                'descripcion_falta.required' => 'Ingresa la descripción de la falta.',
                'pdf_evidencia.mimes' => 'La evidencia debe ser un archivo PDF.',
                'pdf_evidencia.max' => 'El PDF de evidencia no puede superar los 10 MB.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('faltas_disciplinarias.index', ['nuevo' => 1])
                ->withErrors($validator, 'create')
                ->withInput();
        }

        $empleado = Empleado::where('codigo', $request->numero_documento_trabajador)->first();
        if (!$empleado) {
            return redirect()
                ->route('faltas_disciplinarias.index', ['nuevo' => 1])
                ->withErrors(['numero_documento_trabajador' => 'El número de documento no está registrado en empleados.'], 'create')
                ->withInput();
        }

        $data = $validator->validated();
        unset($data['firma_empleado'], $data['pdf_evidencia']);

        $data['codigo'] = trim((string) ($data['codigo'] ?? '')) ?: ($empleado->numero_contrato ?: '0');
        $data['nombre_trabajador'] = trim((string) ($data['nombre_trabajador'] ?? '')) ?: $empleado->nombre;
        $data['labor'] = trim((string) ($data['labor'] ?? '')) ?: ($empleado->labor ?: 'Sin labor');
        $data['cantidad'] = (int) ($data['cantidad'] ?? 0);
        $data['usuario_id'] = Auth::id();
        $data['estado'] = 1;

        if (DisciplinaryWorkflow::enabled()) {
            $data['workflow_version'] = DisciplinaryWorkflow::version();
        }

        if ($request->hasFile('pdf_evidencia')) {
            if (!file_exists(public_path('storage/pdfs_faltas'))) {
                mkdir(public_path('storage/pdfs_faltas'), 0755, true);
            }
            $pdf = $request->file('pdf_evidencia');
            $pdfName = time() . '_' . $pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_faltas'), $pdfName);
            $data['pdf_evidencia'] = 'storage/pdfs_faltas/' . $pdfName;
        }

        if (Schema::hasColumn('faltas_disciplinarias', 'firma_empleado')) {
            if ($request->hasFile('firma_empleado')) {
                if (!file_exists(public_path('storage/firmas'))) {
                    mkdir(public_path('storage/firmas'), 0755, true);
                }
                $file = $request->file('firma_empleado');
                $filename = 'firma_emp_' . time() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('storage/firmas'), $filename);
                $data['firma_empleado'] = 'storage/firmas/' . $filename;
            } elseif (!empty(Auth::user()?->firma)) {
                $data['firma_empleado'] = Auth::user()->firma;
            }
        }

        $falta = FaltaDisciplinaria::create($data);

        try {
            Mail::to('nromero@bucarelia.com.co')->send(new FaltaDisciplinariaCreada($falta));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo al registrar falta disciplinaria: ' . $e->getMessage());
        }

        MovimientoProceso::create([
            'proceso_id' => $falta->id,
            'codigo_proceso' => $falta->codigo ?? (string) $falta->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Creación',
            'fecha_hora' => now(),
        ]);

        $redirect = DisciplinaryWorkflow::enabled()
            ? redirect()->route('faltas_disciplinarias.proceso.citation', $falta->getKey())
            : redirect()->route('faltas_disciplinarias.index');

        return $redirect->with('success', 'Falta disciplinaria registrada correctamente.');
    }

    

 
    public function show($id) {
        return view('faltas_disciplinarias.show', ['falta' => FaltaDisciplinaria::findOrFail($id)]);
    }


    



    public function update(Request $request, $id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);

        // Compatibilidad con edición completa desde modal o actualización rápida
        if ($request->has('descripcion_falta') || $request->has('tipo_falta')) {
            $validator = Validator::make(
                $request->all(),
                [
                    'codigo' => ['nullable', 'string', 'max:50'],
                    'numero_documento_trabajador' => ['required', 'string', 'max:50', 'exists:empleados,codigo'],
                    'nombre_trabajador' => ['required', 'string', 'max:255'],
                    'labor' => ['required', 'string', 'max:255'],
                    'fecha_reporte' => ['required', 'date'],
                    'hora_reporte' => ['nullable', 'string', 'max:20'],
                    'fecha_falta' => ['required', 'date'],
                    'hora_falta' => ['nullable', 'string', 'max:20'],
                    'tipo_falta' => ['required', 'string', 'max:100'],
                    'clase_falta' => ['required', 'string', 'max:100'],
                    'cantidad' => ['nullable', 'integer', 'min:0'],
                    'descripcion_falta' => ['required', 'string'],
                    'nombre_testigo' => ['nullable', 'string', 'max:255'],
                    'cargo_testigo' => ['nullable', 'string', 'max:255'],
                    'evidencias_adicionales' => ['nullable', 'string'],
                    'comentarios_adicionales' => ['nullable', 'string'],
                    'pdf_evidencia' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
                ],
                [
                    'numero_documento_trabajador.required' => 'Ingresa el número de documento del trabajador.',
                    'numero_documento_trabajador.exists' => 'El número de documento no está registrado en empleados.',
                    'nombre_trabajador.required' => 'Ingresa el nombre del trabajador.',
                    'labor.required' => 'Ingresa la labor.',
                    'fecha_reporte.required' => 'Selecciona la fecha de reporte.',
                    'fecha_falta.required' => 'Selecciona la fecha de la falta.',
                    'tipo_falta.required' => 'Selecciona el tipo de falta.',
                    'clase_falta.required' => 'Selecciona la clase de falta.',
                    'descripcion_falta.required' => 'Ingresa la descripción de la falta.',
                ]
            );

            if ($validator->fails()) {
                return redirect()
                    ->route('faltas_disciplinarias.index', ['editar' => $proceso->id])
                    ->withErrors($validator, 'edit')
                    ->withInput()
                    ->with('edit_falta_id', $proceso->id);
            }

            $data = $validator->validated();
            unset($data['pdf_evidencia']);

            $data['codigo'] = trim((string) ($data['codigo'] ?? '')) ?: ($proceso->codigo ?: '0');
            $data['cantidad'] = (int) ($data['cantidad'] ?? 0);

            if ($request->hasFile('pdf_evidencia')) {
                if (!file_exists(public_path('storage/pdfs_faltas'))) {
                    mkdir(public_path('storage/pdfs_faltas'), 0755, true);
                }
                if ($proceso->pdf_evidencia && file_exists(public_path($proceso->pdf_evidencia))) {
                    @unlink(public_path($proceso->pdf_evidencia));
                }
                $pdf = $request->file('pdf_evidencia');
                $pdfName = time() . '_' . $pdf->getClientOriginalName();
                $pdf->move(public_path('storage/pdfs_faltas'), $pdfName);
                $data['pdf_evidencia'] = 'storage/pdfs_faltas/' . $pdfName;
            }

            $proceso->update($data);

            MovimientoProceso::create([
                'proceso_id' => $proceso->id,
                'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
                'usuario_id' => Auth::id(),
                'accion' => 'Edición',
                'fecha_hora' => Carbon::now(),
            ]);

            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Falta disciplinaria actualizada correctamente.');
        }

        $data = $request->only([
            'comentarios_gestion_humana',
            'compromiso',
            'descargo',
            'llamado_atencion',
            'sancion',
            'terminacion_contrato',
            'pdf_evidencia',
            'estado',
        ]);

        $proceso->update($data);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Primera Decision',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()->route('faltas_disciplinarias.index')->with('success', 'Proceso actualizado correctamente.');
    }

    public function fase1(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'comentarios_gestion_humana' => 'required|string|max:1000',
            'estado' => 'required|in:2,3,4',
            'fecha_citacion' => 'required_if:estado,2|nullable|date',
            'hora_citacion' => 'required_if:estado,2|nullable|date_format:H:i',
        ]);

        if ($validator->fails()) {
            if ($request->boolean('from_modal')) {
                return redirect()
                    ->route('faltas_disciplinarias.index', ['gestionar' => $id])
                    ->withErrors($validator, 'manage')
                    ->withInput()
                    ->with('manage_falta_id', (int) $id);
            }

            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $falta = FaltaDisciplinaria::findOrFail($id);

        $falta->comentarios_gestion_humana = $validated['comentarios_gestion_humana'];
        $falta->estado = $validated['estado'];

        if ($validated['estado'] == '2' && isset($validated['fecha_citacion'])) {
            $falta->fecha_citacion = $validated['fecha_citacion'];
            $falta->hora_citacion = $validated['hora_citacion'];
        }

        $falta->save();

        MovimientoProceso::create([
            'proceso_id' => $falta->id,
            'codigo_proceso' => $falta->codigo ?? (string) $falta->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Primera Decision',
            'fecha_hora' => Carbon::now(),
        ]);

        if ($request->boolean('from_modal')) {
            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Etapa inicial gestionada correctamente.')
                ->with('aviso_falta_id', $falta->id);
        }

        return redirect()->route('faltas_disciplinarias.aviso', ['id' => $falta->id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
    }

    public function Updatefase2(Request $request, $id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'comentarios_gestion_humana' => 'nullable|string|max:3000',
            'comentarios_descargos' => 'required|string|max:3000',
            'pdf_descargo' => 'nullable|file|mimes:pdf|max:20480',
        ]);

        if ($validator->fails()) {
            if ($request->boolean('from_modal')) {
                return redirect()
                    ->route('faltas_disciplinarias.index', ['gestionar' => $id])
                    ->withErrors($validator, 'manage')
                    ->withInput()
                    ->with('manage_falta_id', (int) $id);
            }

            return back()->withErrors($validator)->withInput();
        }

        if ($request->filled('comentarios_gestion_humana')) {
            $proceso->comentarios_gestion_humana = $request->comentarios_gestion_humana;
        }
        $proceso->comentarios_descargos = $request->comentarios_descargos;
        $proceso->estado = 3;

        if ($request->hasFile('pdf_descargo')) {
            if (!file_exists(public_path('storage/pdfs_faltas'))) {
                mkdir(public_path('storage/pdfs_faltas'), 0755, true);
            }
            $pdf = $request->file('pdf_descargo');
            $pdfName = time() . '_' . $pdf->getClientOriginalName();
            $pdf->move(public_path('storage/pdfs_faltas'), $pdfName);
            $proceso->pdf_descargo = 'storage/pdfs_faltas/' . $pdfName;
        }

        $proceso->save();

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Descargos Presentados (Fase 2)',
            'fecha_hora' => now(),
        ]);

        if ($request->boolean('from_modal')) {
            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Descargos registrados correctamente. El proceso pasó a Por tomar decisión.');
        }

        return redirect()->route('faltas_disciplinarias.formulario_descargos', [
            'id' => $proceso->id,
            'numero_documento_trabajador' => $proceso->numero_documento_trabajador,
            'nombre_trabajador' => $proceso->nombre_trabajador,
            'fecha_actual' => now()->format('d-m-Y'),
            'hora_actual' => now()->format('h:i A'),
        ]);
    }

    public function updateFin(Request $request)
    {
        $id = $request->faltas_disciplinaria;
        $proceso = FaltaDisciplinaria::findOrFail($id);

        $data = [
            'comentarios_gestion_humana' => $request->input('comentarios_gestion_humana', $proceso->comentarios_gestion_humana),
            'compromiso' => $request->boolean('compromiso') ? 1 : 0,
            'descargo' => $request->boolean('descargo') ? 1 : $proceso->descargo,
            'llamado_atencion' => $request->boolean('llamado_atencion') ? 1 : 0,
            'sancion' => $request->boolean('sancion') ? 1 : 0,
            'suspencion' => $request->boolean('cerrar_sin_sancion') ? 5 : ($request->input('suspencion') == 5 ? 5 : ($request->boolean('suspencion') ? 1 : 0)),
            'terminacion_contrato' => $request->boolean('terminacion_contrato') ? 1 : 0,
            'estado' => 4,
        ];

        $proceso->update($data);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Primera Decision',
            'fecha_hora' => Carbon::now(),
        ]);

        if ($request->boolean('from_modal')) {
            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Decisión disciplinaria registrada correctamente.')
                ->with('aviso_falta_id', $proceso->id);
        }

        return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
    }

    public function apelar(Request $request)
    {
        $id = $request->faltas_disciplinaria;
        $proceso = FaltaDisciplinaria::findOrFail($id);

        $proceso->update([
            'apelo' => $request->input('apelo', 0),
            'comentario_apelacion' => $request->input('comentario_apelacion'),
            'estado' => 5,
        ]);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
            'usuario_id' => Auth::id(),
            'accion' => 'movimiento apelacion',
            'fecha_hora' => Carbon::now(),
        ]);

        if ($request->boolean('from_modal')) {
            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Apelación registrada correctamente.')
                ->with('aviso_falta_id', $proceso->id);
        }

        return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
    }

    public function respuestaapelar(Request $request)
    {
        $id = $request->faltas_disciplinaria;
        $proceso = FaltaDisciplinaria::findOrFail($id);

        $proceso->update([
            'respondio_apelacion' => $request->input('respondio_apelacion', 0),
            'respuesta_apelacion' => $request->input('respuesta_apelacion'),
            'estado' => 6,
        ]);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo ?? (string) $proceso->id,
            'usuario_id' => Auth::id(),
            'accion' => 'movimiento apelacion',
            'fecha_hora' => Carbon::now(),
        ]);

        if ($request->boolean('from_modal')) {
            return redirect()
                ->route('faltas_disciplinarias.index')
                ->with('success', 'Respuesta a apelación registrada. El proceso pasó a Decisión final.')
                ->with('aviso_falta_id', $proceso->id);
        }

        return redirect()->route('faltas_disciplinarias.aviso', ['id' => $id])->with('success', 'El proceso se ha gestionado con éxito. Ahora puedes enviar el aviso.');
    }


    public function destroy($id)
        {
            // Obtener la falta
            $falta = FaltaDisciplinaria::findOrFail($id);

            // Guardar en el historial de movimientos
            MovimientoProceso::create([
                'proceso_id' => $falta->id,
                'usuario_id' => Auth::id(),
                'codigo_proceso' => $falta->codigo,
                'accion' => 'Desactivación',
                'fecha_hora' => Carbon::now()
            ]);

            // Desactivar la falta en lugar de eliminar
            $falta->estado = 0;
            $falta->save();

            return redirect()->route('faltas_disciplinarias.index')
                            ->with('success', 'Falta disciplinaria desactivada correctamente.');
        }



    public function buscar()
    {
        return view('faltas_disciplinarias.buscar'); // Vista del formulario de búsqueda
    }

    public function buscarproceso(Request $request)
    {   
        $request->validate([
            'documento' => 'required|numeric'
        ]);

        $documento = $request->input('documento');
        $procesos = FaltaDisciplinaria::where('numero_documento_trabajador', $documento)
                    ->where('estado', '!=', 0)
                    ->get();


        return view('faltas_disciplinarias.listado', compact('procesos', 'documento'));
    }

    public function detalle($id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.detalle', compact('proceso'));
    }
    public function Fase2($id)
    {
        $proceso = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.fase2', compact('proceso'));
    }
     public function Fase0($id)
    {
        $falta = FaltaDisciplinaria::findOrFail($id);
        return view('faltas_disciplinarias.fase1', compact('falta'));
    }
     // En tu controlador FaltaDisciplinariaController

// En tu controlador FaltaDisciplinariaController

public function Tomardesicion($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.tomardesicion', compact('proceso'));
}

public function Desicionuno($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.primera_desicion', compact('proceso'));
}

public function enapelacion($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.enapelacion', compact('proceso'));
}

public function desicionfinal($id)
{
    // Usa el nuevo nombre de la relación: 'descargoDetalles'
    $proceso = FaltaDisciplinaria::with('descargoDetalles')->findOrFail($id);
    
    // Si quieres depurar de nuevo, hazlo con el nuevo nombre:
    // dd($proceso->descargoDetalles); 
    
    return view('faltas_disciplinarias.desicionfinal', compact('proceso'));
}

public function generarPDF(Request $request, $id)
{
    $proceso = FaltaDisciplinaria::findOrFail($id);

    // Generar PDF principal con DomPDF
    $dompdf = Pdf::loadView(
        'faltas_disciplinarias.pdf_falta',
        compact('proceso')
    )->setPaper('letter', 'portrait');

    $mainPdfContent = $dompdf->output();

    // Crear archivo temporal
    $tempPdf = storage_path(
        'app/temp_falta_' . $proceso->id . '_' . time() . '.pdf'
    );

    file_put_contents($tempPdf, $mainPdfContent);

    $finalPdf = new \setasign\Fpdi\Fpdi();

    // ==========================
    // PDF PRINCIPAL
    // ==========================
    $mainPages = $finalPdf->setSourceFile($tempPdf);

    for ($i = 1; $i <= $mainPages; $i++) {

        $template = $finalPdf->importPage($i);

        $size = $finalPdf->getTemplateSize($template);

        $finalPdf->AddPage(
            $size['orientation'],
            [$size['width'], $size['height']]
        );

        $finalPdf->useTemplate($template);
    }

    // ==========================
    // PDF EVIDENCIA (OPCIONAL)
    // ==========================
    if (
        !empty($proceso->pdf_evidencia) &&
        file_exists(public_path($proceso->pdf_evidencia))
    ) {

        try {

            $evidenciaPath = public_path($proceso->pdf_evidencia);

            $evidenciaPages = $finalPdf->setSourceFile($evidenciaPath);

            for ($i = 1; $i <= $evidenciaPages; $i++) {

                $template = $finalPdf->importPage($i);

                $size = $finalPdf->getTemplateSize($template);

                $finalPdf->AddPage(
                    $size['orientation'],
                    [$size['width'], $size['height']]
                );

                $finalPdf->useTemplate($template);
            }

        } catch (\Throwable $e) {

            Log::error('Error al anexar PDF de evidencia', [
                'proceso_id' => $proceso->id,
                'archivo' => $proceso->pdf_evidencia,
                'error' => $e->getMessage()
            ]);

            // Continúa sin anexar la evidencia
        }
    }

    // Generar PDF final
    $pdfOutput = $finalPdf->Output('S');

    // Eliminar temporal
    if (file_exists($tempPdf)) {
        unlink($tempPdf);
    }

    $disposition = $request->boolean('download') ? 'attachment' : 'inline';

    return response($pdfOutput)
        ->header('Content-Type', 'application/pdf')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT')
        ->header(
            'Content-Disposition',
            $disposition . '; filename="Falta_' . $proceso->codigo . '.pdf"'
        );
}

        // envio de noticiaciones por whatsapp 

        public function showForm()
            {
                return view('faltas_disciplinarias.aviso');
            }

            public function sendMessage(Request $request)
            {
                $request->validate([
                    'phone' => 'required|string|min:10',
                    'message' => 'required|string'
                ]);

                $phone = $this->cleanPhoneNumber($request->phone);
                $message = urlencode($request->message);
                
                $whatsappUrl = "https://wa.me/{$phone}?text={$message}";

                return redirect()->away($whatsappUrl);
            }

            private function cleanPhoneNumber($phone)
            {
                // Elimina todo excepto números
                $cleaned = preg_replace('/[^0-9]/', '', $phone);
                
                // Si no tiene código de país, asumimos Venezuela (+58)
                if (strlen($cleaned) === 10 && substr($cleaned, 0, 1) === '4') {
                    $cleaned = '58' . $cleaned;
                }
                
                return $cleaned;
            }

    public function sendEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'message' => 'required|string|max:3000',
            'subject' => 'sometimes|string|max:100'
        ]);

        try {
            Mail::to($validated['email'])
                ->send(new CustomEmail([
                    'email' => $validated['email'],
                    'message' => $validated['message'],
                    'subject' => $validated['subject'] ?? 'Mensaje de ' . config('app.name')
                ]));
        return redirect()->route('faltas_disciplinarias.index') // Cambia esto
               ->with('success', 'Correo de Aviso enviado exitosamente al Correo del Empleado!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error al enviar: ' . $e->getMessage());
        }
    }

public function mostrarFormularioDescargos($id)
{
    $proceso = FaltaDisciplinaria::with([
        'cuestionarios.preguntas.respuestas' => function ($query) use ($id) {
            $query->where('falta_disciplinaria_id', $id);
        }
    ])->findOrFail($id);

    return view('faltas_disciplinarias.formulario_descargos', [
        'proceso' => $proceso,
        'fecha_actual' => request('fecha_actual', now()->format('d-m-Y')),
        'hora_actual' => request('hora_actual', now()->format('h:i A'))
    ]);
}


    

    public function guardarDescargos(Request $request, $id)
{
    // 1. Reglas de validación
    $reglasValidacion = [
        'direccion' => 'required|string|max:255',
        'labor' => 'required|string|max:255',
        'comentarios' => 'required|string|max:5000',
        'telefono' => 'required|string|max:20',
        'firma_implicado' => 'required|string|max:255',

        // ❌ Ya no obligatorio si usas múltiples testigos
        // 'firma_responsable' => 'required|string|max:255',

        'respuestas' => 'required|array',
        'respuestas.*' => 'required|string|max:1000',

        // ✅ NUEVO
        'testigos' => 'nullable|array',
        'testigos.*.nombre' => 'nullable|string|max:255',
        'testigos.*.cargo' => 'nullable|string|max:255',
    ];

    // 2. Validar
    $datosValidados = $request->validate($reglasValidacion);

    /*
    |--------------------------------------------------------------------------
    | LIMPIAR TESTIGOS VACÍOS (IMPORTANTE)
    |--------------------------------------------------------------------------
    */
    $testigos = collect($request->testigos ?? [])
        ->filter(function ($t) {
            return !empty($t['nombre']) || !empty($t['cargo']);
        })
        ->values()
        ->toArray();

    // 3. Preparar datos
    $datosDescargo = [
        'direccion_trabajador' => $datosValidados['direccion'],
        'labor' => $datosValidados['labor'],
        'comentarios' => $datosValidados['comentarios'],
        'telefono_trabajador' => $datosValidados['telefono'],
        'firma_implicado' => $datosValidados['firma_implicado'],
        'respuestas' => $datosValidados['respuestas'],

        // ✅ NUEVO
        'testigos' => $testigos
    ];

    try {
        DB::beginTransaction();

        // 4. Guardar
        $descargo = Descargo::updateOrCreate(
            ['falta_disciplinaria_id' => $id],
            $datosDescargo
        );

        // 5. Estado
        FaltaDisciplinaria::where('id', $id)->update(['estado' => 3]);

        // 6. Movimiento
        $proceso = FaltaDisciplinaria::find($id);

        MovimientoProceso::create([
            'proceso_id' => $proceso->id,
            'codigo_proceso' => $proceso->codigo,
            'usuario_id' => Auth::id(),
            'accion' => 'Descargos registrados',
            'fecha_hora' => now(),
            'comentarios' => 'Se completó el formulario de descargos'
        ]);

        DB::commit();

        return $this->generarPdfDescargosConDatos($id, $descargo);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error al guardar descargos: ' . $e->getMessage());

        return back()
            ->withInput()
            ->with('error', 'Ocurrió un error al guardar los descargos.');
    }
}


    public function generarPdfDescargosConDatos($id, $descargo)
        {
            $proceso = FaltaDisciplinaria::with([
                'cuestionarios.preguntas' => function ($q) {
                    $q->with('respuestas');
                }
            ])->findOrFail($id);

            $pdf = PDF::loadView('faltas_disciplinarias.pdf_descargos', [
                'proceso' => $proceso,
                'descargo' => $descargo,
                'fecha_actual' => now()->format('d-m-Y'),
                'hora_actual' => now()->format('h:i A')
            ])->setPaper('letter', 'portrait');

            return $pdf->download('acta-descargos-' . $proceso->codigo . '.pdf');
        }



      // En tu FaltaDisciplinariaController, agrega este nuevo método
        public function showAviso($id)
        {
            $falta = FaltaDisciplinaria::findOrFail($id);
            $empleado = Empleado::where('codigo', $falta->numero_documento_trabajador)->first();

            return view('faltas_disciplinarias.aviso', [
                'numero_documento' => $falta->numero_documento_trabajador,
                'email' => $empleado->correo ?? null,
                'falta' => $falta,
                'empleado' => $empleado
            ]);
        }

        // En tu controlador FaltaDisciplinariaController
        public function verDescargos($id)
            {
                $falta = FaltaDisciplinaria::with(['descargoDetalles', 'cuestionarios.preguntas'])->findOrFail($id);

                if ($falta->descargoDetalles) {
                    $descargo = $falta->descargoDetalles;
                    
                    // Obtener todas las preguntas con sus textos
                    $preguntasConTexto = [];
                    
                    foreach ($falta->cuestionarios as $cuestionario) {
                        foreach ($cuestionario->preguntas as $pregunta) {
                            $preguntasConTexto[$pregunta->id] = $pregunta->pregunta;
                        }
                    }

                    return view('faltas_disciplinarias.ver_descargos', compact('descargo', 'preguntasConTexto', 'falta'));
                }

                return back()->with('error', 'No se encontraron descargos para este proceso.');
            }


// ++++++++++++ GENERACION DE REPORTE *************************************//

   public function reporte(Request $request)
{
    $search = trim((string) $request->input('search', ''));
    $estado = trim((string) $request->input('estado', ''));
    $resultadoFinal = DisciplinaryWorkflow::enabled()
        ? trim((string) $request->input('resultado_final', ''))
        : '';
    $anio = trim((string) $request->input('anio', ''));
    $fechaInicio = trim((string) $request->input('fecha_inicio', ''));
    $fechaFin = trim((string) $request->input('fecha_fin', ''));

    $estados = DisciplinaryWorkflow::stateLabels();
    $decisionDefinitions = DisciplinaryWorkflow::decisionDefinitions();
    $workflowEnabled = DisciplinaryWorkflow::enabled();

    $baseQuery = FaltaDisciplinaria::query()
        ->when($estado !== '' && is_numeric($estado), function ($query) use ($estado) {
            $query->where('estado', (int) $estado);
        }, function ($query) {
            $query->where('estado', '!=', 0);
        })
        ->when(
            $resultadoFinal !== ''
                && array_key_exists($resultadoFinal, $decisionDefinitions),
            function ($query) use ($resultadoFinal) {
                if ($resultadoFinal === 'sanction') {
                    $query->where(function ($resultQuery) {
                        $resultQuery
                            ->where(function ($newQuery) {
                                $newQuery
                                    ->where('workflow_version', 2)
                                    ->where('estado', 6)
                                    ->where('resultado_final', 'sanction');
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

                    return;
                }

                $query->where('resultado_final', $resultadoFinal);
            }
        )
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($subquery) use ($search) {
                $subquery->where('nombre_trabajador', 'LIKE', "%{$search}%")
                    ->orWhere('numero_documento_trabajador', 'LIKE', "%{$search}%")
                    ->orWhere('codigo', 'LIKE', "%{$search}%")
                    ->orWhere('clase_falta', 'LIKE', "%{$search}%")
                    ->orWhere('tipo_falta', 'LIKE', "%{$search}%");
            });
        })
        ->when($anio !== '' && ctype_digit($anio), function ($query) use ($anio) {
            $query->whereYear('fecha_falta', (int) $anio);
        })
        ->when($fechaInicio !== '', function ($query) use ($fechaInicio) {
            $query->whereDate('fecha_falta', '>=', $fechaInicio);
        })
        ->when($fechaFin !== '', function ($query) use ($fechaFin) {
            $query->whereDate('fecha_falta', '<=', $fechaFin);
        });

    $registros = (clone $baseQuery)
        ->orderByDesc('fecha_falta')
        ->orderByDesc('id')
        ->paginate(10);

    $totalFaltas = FaltaDisciplinaria::query()->where('estado', '!=', 0)->count();
    $faltasEnProceso = FaltaDisciplinaria::query()->whereIn('estado', [1, 2, 3, 4, 5])->count();
    $faltasFinalizadas = FaltaDisciplinaria::query()->where('estado', 6)->count();

    $anios = FaltaDisciplinaria::query()
        ->whereNotNull('fecha_falta')
        ->selectRaw('YEAR(fecha_falta) as anio')
        ->distinct()
        ->orderByDesc('anio')
        ->pluck('anio');

    $currentPage = $registros->currentPage();
    $lastPage = max($registros->lastPage(), 1);
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $pageStart + 4);
    $pageStart = max(1, $pageEnd - 4);

    return view(
        'faltas_disciplinarias.reporte',
        compact(
            'registros',
            'search',
            'estado',
            'resultadoFinal',
            'anio',
            'fechaInicio',
            'fechaFin',
            'estados',
            'decisionDefinitions',
            'workflowEnabled',
            'anios',
            'totalFaltas',
            'faltasEnProceso',
            'faltasFinalizadas',
            'currentPage',
            'lastPage',
            'pageStart',
            'pageEnd'
        )
    );
}

       public function generarPdfSeleccion(Request $request)
{
    $ids = $request->ids;

    if(!$ids){
        return back()->with('error', 'No seleccionaste registros');
    }

    $registros = \App\Models\FaltaDisciplinaria::whereIn('id', $ids)->get();

    // Asegúrate de crear esta vista en resources/views/faltas_disciplinarias/pdf_multiple.blade.php
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'faltas_disciplinarias.pdf_multiple', 
        compact('registros')
    );

    return $pdf->stream('reporte_faltas_disciplinarias.pdf');
}


} 