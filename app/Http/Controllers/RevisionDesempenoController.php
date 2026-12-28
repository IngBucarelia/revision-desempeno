<?php

namespace App\Http\Controllers;

use App\Mail\RevisionesPendientesMail;
use App\Models\RevisionDesempeno;
use App\Models\FaltaDisciplinaria;
use App\Models\LlamadoAtencion;

use Illuminate\Http\Request;
use App\Models\Empleado;
use App\Models\MovimientoLlamado;
use App\Models\MovimientoRevision;
use App\Models\User;
use App\Support\DisciplinaryWorkflow;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use setasign\Fpdi\Fpdi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class RevisionDesempenoController extends Controller
{
    
    
    public function index(Request $request)
    {
        $user = Auth::user();
        $roleId = (int) ($user->role_id ?? 0);
        $userId = (int) ($user->id ?? 0);
        $canEditContractDates = in_array($roleId, [1, 2, 12], true);

        $allowedRoles = [1, 2, 3, 4, 5, 7, 9, 10, 11, 12, 13];
        abort_unless(in_array($roleId, $allowedRoles, true), 403);

        $activeTab = $request->input('tab') === 'movimientos' ? 'movimientos' : 'revisiones';

        $canSeeAll = in_array($roleId, [1, 12], true);
        $canSeeTerminadas = in_array($roleId, [1, 2, 7, 9, 12], true);

        $stageAccess = [
            'gh' => in_array($roleId, [1, 2, 9, 12], true),
            'sst' => in_array($roleId, [1, 3, 9, 11, 12, 13], true),
            'jefe' => in_array($roleId, [1, 2, 4, 9, 10, 12, 13], true),
            'gerencia' => in_array($roleId, [1, 5, 9, 12], true),
            'terminado' => $canSeeTerminadas,
        ];

        $allowedStages = array_keys(array_filter($stageAccess));

        $scope = RevisionDesempeno::query()
            ->with(['empleado.otrosisActivos', 'otrosisActivos'])
            ->where('status', '!=', 0);

        if (! $canSeeAll) {
            $scope->where(function ($query) use ($roleId, $userId) {
                if ($roleId === 2) {
                    $query->where(function ($gh) use ($userId) {
                        $gh->where('asignado_gh', $userId);
                        $this->applyEtapaCondition($gh, RevisionDesempeno::ESTADO_GH);
                    })->orWhere('elaborado_por', $userId)
                    ->orWhere(function ($jefe) use ($userId) {
                        $jefe->where('jefe', $userId);
                        $this->applyEtapaCondition($jefe, RevisionDesempeno::ESTADO_JEFE);
                    })->orWhere(function ($terminadas) {
                        $terminadas->where('estado', RevisionDesempeno::ESTADO_TERMINADO)
                            ->orWhereIn('gerencia_cumple', ['Si', 'si', 'No', 'no']);
                    });
                } elseif ($roleId === 7) {
                    $query->where('elaborado_por', $userId);
                } elseif (in_array($roleId, [3, 11, 13], true)) {
                    $query->where(function ($sst) use ($userId) {
                        $sst->where('asignado_sst', $userId);
                        $this->applyEtapaCondition($sst, RevisionDesempeno::ESTADO_SST);
                    });

                    if ($roleId === 13) {
                        $query->orWhere(function ($jefe) use ($userId) {
                            $jefe->where('jefe', $userId);
                            $this->applyEtapaCondition($jefe, RevisionDesempeno::ESTADO_JEFE);
                        });
                    }
                } elseif (in_array($roleId, [4, 10], true)) {
                    $query->where('jefe', $userId);
                    $this->applyEtapaCondition($query, RevisionDesempeno::ESTADO_JEFE);
                } elseif ($roleId === 5) {
                    $this->applyEtapaCondition($query, RevisionDesempeno::ESTADO_GERENCIA);
                }
            });
        }

        $search = trim((string) $request->input('search', ''));
        $etapa = trim((string) $request->input('etapa', ''));
        $cumple = trim((string) $request->input('cumple', ''));
        $fechaInicio = trim((string) $request->input('fecha_inicio', ''));
        $fechaFin = trim((string) $request->input('fecha_fin', ''));

        if (! in_array($etapa, $allowedStages, true)) {
            $etapa = '';
        }

        $vista = trim((string) $request->input('vista', 'pendientes'));
        if (! in_array($vista, ['pendientes', 'terminadas', 'todas'], true)) {
            $vista = 'pendientes';
        }
        if (! $canSeeTerminadas && $vista === 'terminadas') {
            $vista = 'pendientes';
        }
        if (in_array($cumple, ['si', 'no'], true)) {
            $vista = 'todas';
        }

        $counts = [];
        foreach (['gh', 'sst', 'jefe', 'gerencia'] as $stage) {
            if (empty($stageAccess[$stage])) {
                continue;
            }

            $countQuery = clone $scope;
            $this->applyEtapaCondition($countQuery, $stage);
            $counts[$stage] = $countQuery->count();
        }

        if ($canSeeTerminadas) {
            $countQuery = clone $scope;
            $this->applyEtapaCondition($countQuery, 'terminado');
            $counts['terminado'] = $countQuery->count();
        }

        $query = clone $scope;

        if ($vista === 'pendientes') {
            $this->applyPendienteCondition($query);
        } elseif ($vista === 'terminadas') {
            $this->applyEtapaCondition($query, RevisionDesempeno::ESTADO_TERMINADO);
        }

        if ($etapa !== '') {
            $this->applyEtapaCondition($query, $etapa);
        }

        if ($cumple === 'si') {
            $query->whereIn('gerencia_cumple', ['Si', 'si']);
        } elseif ($cumple === 'no') {
            $query->whereIn('gerencia_cumple', ['No', 'no']);
        } elseif ($cumple === 'pendiente') {
            $query->where(function ($pendiente) {
                $pendiente->whereNull('gerencia_cumple')
                    ->orWhereNotIn('gerencia_cumple', ['Si', 'si', 'No', 'no']);
            });
        }

        if ($search !== '') {
            $query->where(function ($subquery) use ($search) {
                $subquery->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('cedula', 'LIKE', "%{$search}%")
                    ->orWhere('nombre_trabajador', 'LIKE', "%{$search}%")
                    ->orWhere('cargo', 'LIKE', "%{$search}%");
            });
        }

        if ($fechaInicio !== '') {
            $query->whereDate('fecha_solicitud', '>=', $fechaInicio);
        }

        if ($fechaFin !== '') {
            $query->whereDate('fecha_solicitud', '<=', $fechaFin);
        }

        $revisiones = $query
            ->orderByRaw("CASE WHEN estado = 'terminado' OR gerencia_cumple IN ('Si', 'si', 'No', 'no') THEN 1 ELSE 0 END")
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->appends(['tab' => 'revisiones']);

        $revisiones->withPath(route('revision_desempeno.index'));

        $responsableIds = $revisiones->getCollection()
            ->flatMap(fn ($revision) => [
                $revision->asignado_gh,
                $revision->jefe,
                $revision->asignado_sst,
                $revision->asignado_gerencia,
            ])
            ->filter()
            ->unique()
            ->values();

        $responsables = $responsableIds->isEmpty()
            ? collect()
            : User::query()->whereIn('id', $responsableIds)->pluck('name', 'id');

        $hayFiltros = $search !== ''
            || $etapa !== ''
            || $cumple !== ''
            || $fechaInicio !== ''
            || $fechaFin !== ''
            || $vista !== 'pendientes';

        $canCreate = in_array($roleId, [1, 2, 7, 12], true);
        $puedeAsignarSst = in_array($roleId, [1, 2, 4, 7, 10, 12, 13], true);

        $empleadosGestionHumana = $canCreate
            ? User::query()
                ->where(function ($query) {
                    $query->where('role_id', 2)
                        ->orWhere('email', 'nromero@bucarelia.com.co');
                })
                ->orderBy('name')
                ->get()
            : collect();

        $jefesResponsables = $canCreate
            ? User::query()->whereIn('role_id', [4, 5, 7, 10, 11, 13, 2, 1])->orderBy('name')->get()
            : collect();

        $empleadosSst = $puedeAsignarSst
            ? User::query()->whereIn('role_id', [3, 11, 13])->orderBy('name')->get()
            : collect();

        $payloads = $revisiones->getCollection()->mapWithKeys(
            fn ($revision) => [$revision->id => $this->revisionPayload($revision, $responsables, $canCreate)]
        );

        $autoOpenStage = (string) old('_modal_stage', '');
        $autoOpenId = old('_revision_id');
        $autoOpenRecord = null;
        $autoOpenOld = null;

        $puedeEditarAuto = match ($autoOpenStage) {
            'gh' => in_array($roleId, [1, 2, 12], true),
            'jefe' => in_array($roleId, [1, 2, 4, 10, 12, 13], true),
            'sst' => in_array($roleId, [1, 3, 11, 12, 13], true),
            'gerencia' => in_array($roleId, [1, 5, 12], true),
            default => false,
        };

        if ($puedeEditarAuto && $autoOpenId) {
            $revisionPendiente = RevisionDesempeno::query()
                ->with(['empleado.otrosisActivos', 'otrosisActivos'])
                ->find($autoOpenId);

            if ($revisionPendiente && $revisionPendiente->etapaPendiente($autoOpenStage)) {
                $autoOpenRecord = array_merge(
                    $this->revisionPayload($revisionPendiente, $responsables, $canCreate),
                    ['can_edit' => true]
                );
                $autoOpenOld = old();
            } else {
                $autoOpenStage = '';
            }
        } else {
            $autoOpenStage = '';
        }

        $autoOpenOtrosiId = (int) (
            old('revision_desempeno_id')
            ?: $request->input('generar_otrosi')
        );
        $autoOpenOtrosiRecord = null;

        if ($canCreate && $autoOpenOtrosiId) {
            $revisionParaOtrosi = RevisionDesempeno::query()
                ->with(['empleado.otrosisActivos', 'otrosisActivos'])
                ->where('status', '!=', 0)
                ->find($autoOpenOtrosiId);

            if (
                $revisionParaOtrosi
                && $revisionParaOtrosi->puedeGenerarOtrosi()
                && ! $revisionParaOtrosi->otroSiActivo()
            ) {
                $autoOpenOtrosiRecord = $this->revisionPayload(
                    $revisionParaOtrosi,
                    $responsables,
                    true
                );
            }
        }

        // Movimientos de revisión (pestaña propia dentro de la bandeja).
        $canMovements = in_array($roleId, [1, 2, 12], true);
        $movSearch = trim((string) $request->input('mov_search', ''));
        $movAccion = trim((string) $request->input('mov_accion', ''));
        $movAnio = trim((string) $request->input('mov_anio', ''));

        if ($canMovements) {
            $movimientos = MovimientoRevision::query()
                ->with('usuario')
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

            $movimientos->withPath(route('revision_desempeno.index'));

            $movAcciones = MovimientoRevision::query()
                ->select('accion')
                ->distinct()
                ->orderBy('accion')
                ->pluck('accion');

            $movAnios = MovimientoRevision::query()
                ->whereNotNull('fecha_hora')
                ->selectRaw('YEAR(fecha_hora) as anio')
                ->distinct()
                ->orderByDesc('anio')
                ->pluck('anio');

            $totalMovimientos = MovimientoRevision::query()->count();
        } else {
            $movimientos = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 12, 1, [
                'path' => route('revision_desempeno.index'),
            ]);
            $movAcciones = collect();
            $movAnios = collect();
            $totalMovimientos = 0;
        }

        return view('revision_desempeno.index', compact(
            'revisiones',
            'counts',
            'responsables',
            'payloads',
            'stageAccess',
            'allowedStages',
            'canSeeAll',
            'canSeeTerminadas',
            'canEditContractDates',
            'canCreate',
            'canMovements',
            'search',
            'etapa',
            'vista',
            'cumple',
            'fechaInicio',
            'fechaFin',
            'hayFiltros',
            'empleadosGestionHumana',
            'jefesResponsables',
            'empleadosSst',
            'autoOpenStage',
            'autoOpenRecord',
            'autoOpenOld',
            'autoOpenOtrosiRecord',
            'activeTab',
            'movimientos',
            'movAcciones',
            'movAnios',
            'movSearch',
            'movAccion',
            'movAnio',
            'totalMovimientos'
        ));
    }

    /**
     * Datos normalizados de una revisión para los modales de ver y editar.
     */
    private function revisionPayload(
        RevisionDesempeno $revision,
        $responsables = null,
        bool $canCreateOtrosi = false
    ): array
    {
        $formatearFecha = function ($valor, string $formato = 'Y-m-d') {
            if (empty($valor)) {
                return null;
            }

            try {
                return Carbon::parse($valor)->format($formato);
            } catch (\Throwable $e) {
                return null;
            }
        };

        $etapa = $revision->etapaActual();
        $responsableId = match ($etapa) {
            RevisionDesempeno::ESTADO_GH => $revision->asignado_gh,
            RevisionDesempeno::ESTADO_JEFE => $revision->jefe,
            RevisionDesempeno::ESTADO_SST => $revision->asignado_sst,
            RevisionDesempeno::ESTADO_GERENCIA => $revision->asignado_gerencia,
            default => null,
        };

        $responsable = $responsableId
            ? ($responsables[$responsableId] ?? 'Usuario #' . $responsableId)
            : 'Sin asignar';

        $parts = preg_split('/\s+/', trim((string) $revision->nombre_trabajador)) ?: [];
        $initials = collect($parts)
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'R';

        $cedula = (string) $revision->cedula;
        $empleado = $revision->relationLoaded('empleado')
            ? $revision->empleado
            : $revision->empleado()->first();
        $otrosi = $revision->otroSiActivo();
        $fechaTerminacion = $empleado?->fechaTerminacionVigente() ?: $revision->fecha_vencimiento;
        $gestacion = \App\Models\EstadoGestacion::query()
            ->where('cedula', $cedula)
            ->where('activo', true)
            ->where('caso', '!=', 'NACIO')
            ->latest('id')
            ->first();

        $links = [
            'faltas' => $revision->faltas_disciplinarias
                ? route('faltas_disciplinarias.index', ['tab' => 'faltas', 'search' => $cedula])
                : null,
            'llamados' => $revision->llamados_atencion
                ? route('llamados_atencion.index', ['search' => $cedula])
                : null,
            'sanciones' => $revision->sanciones
                ? route('faltas_disciplinarias.index', ['tab' => 'faltas', 'search' => $cedula])
                : null,
            'inasistencias' => $revision->inasistencias
                ? route('inasistencias.index', ['search' => $cedula])
                : null,
            'suspenciones' => $revision->suspenciones
                ? route('suspensiones.index', ['search' => $cedula])
                : null,
            'print' => route('revision.imprimir', $revision->id),
        ];

        $otrosiVinculado = $otrosi
            ? [
                'id' => $otrosi->id,
                'empleado_nombre' => $empleado?->nombre ?? $revision->nombre_trabajador,
                'codigo_trabajador' => $otrosi->codigo_trabajador ?: $cedula,
                'initials' => $initials,
                'periodo' => $otrosi->periodo,
                'numero_prorrogas' => $otrosi->numero_prorrogas,
                'fecha_renovacion' => $formatearFecha($otrosi->fecha_renovacion),
                'created_at' => $formatearFecha($otrosi->created_at, 'Y-m-d H:i:s'),
                'view_url' => route('otrosis.show', $otrosi->id),
                'pdf_url' => route('otrosis.imprimir', $otrosi->id),
            ]
            : null;

        $etapaClass = match ($etapa) {
            RevisionDesempeno::ESTADO_GH => 'table-pill--sky',
            RevisionDesempeno::ESTADO_SST => 'table-pill--amber',
            RevisionDesempeno::ESTADO_JEFE => 'table-pill--teal',
            RevisionDesempeno::ESTADO_GERENCIA => 'table-pill--rose',
            RevisionDesempeno::ESTADO_TERMINADO => 'table-pill--emerald',
            default => 'table-pill--slate',
        };

        return [
            'id' => $revision->id,
            'initials' => $initials,
            'cedula' => $revision->cedula,
            'nombre_trabajador' => $revision->nombre_trabajador,
            'cargo' => $revision->cargo,
            'fecha_solicitud' => $formatearFecha($revision->fecha_solicitud),
            'fecha_ingreso' => $formatearFecha($empleado?->fecha_ingreso ?: $revision->fecha_ingreso),
            'fecha_terminacion' => $formatearFecha($fechaTerminacion),
            'prorrogas' => $revision->prorrogas,
            'fecha_vencimiento' => $formatearFecha($fechaTerminacion),
            'etapa' => $etapa,
            'etapa_label' => $revision->etapaEtiqueta(),
            'etapa_class' => $etapaClass,
            'responsable' => $responsable,
            'responsable_gh' => $revision->asignado_gh
                ? ($responsables[$revision->asignado_gh] ?? 'Usuario #' . $revision->asignado_gh)
                : 'Sin asignar',
            'jefe_responsable' => $revision->jefe
                ? ($responsables[$revision->jefe] ?? 'Usuario #' . $revision->jefe)
                : 'Sin asignar',
            'responsable_sst' => $revision->asignado_sst
                ? ($responsables[$revision->asignado_sst] ?? 'Usuario #' . $revision->asignado_sst)
                : 'Sin asignar',
            'responsable_gerencia' => $revision->asignado_gerencia
                ? ($responsables[$revision->asignado_gerencia] ?? 'Usuario #' . $revision->asignado_gerencia)
                : 'Sin asignar',
            'gestacion' => $gestacion ? [
                'nombre_esposa' => $gestacion->nombre_esposa,
                'fecha_documento' => $formatearFecha($gestacion->fecha_documento),
            ] : null,
            'asignado_gh' => $revision->asignado_gh,
            'jefe' => $revision->jefe,
            'asignado_sst' => $revision->asignado_sst,
            'asignado_gerencia' => $revision->asignado_gerencia,
            'faltas_disciplinarias' => $revision->faltas_disciplinarias,
            'llamados_atencion' => $revision->llamados_atencion,
            'sanciones' => $revision->sanciones,
            'inasistencias' => $revision->inasistencias,
            'suspenciones' => $revision->suspenciones,
            'gh_cumple' => $revision->gh_cumple,
            'observaciones_gh' => $revision->observaciones_gh,
            'gh_diligenciado_por' => $revision->gh_diligenciado_por,
            'gh_fecha' => $formatearFecha($revision->gh_fecha),
            'gh_firma' => $revision->gh_firma,
            'gh_firma_url' => $revision->gh_firma ? asset($revision->gh_firma) : null,
            'jefe_inmediato' => $revision->jefe_inmediato,
            'labor_actual' => $revision->labor_actual,
            'labores_desempenadas' => $revision->labores_desempenadas,
            'jefe_diligenciado_por' => $revision->jefe_diligenciado_por,
            'jefe_fecha' => $formatearFecha($revision->jefe_fecha),
            'jefe_firma' => $revision->jefe_firma,
            'jefe_firma_url' => $revision->jefe_firma ? asset($revision->jefe_firma) : null,
            'calidad_labor' => $revision->calidad_labor,
            'cumplimiento' => $revision->cumplimiento,
            'productividad' => $revision->productividad,
            'relaciones' => $revision->relaciones,
            'otras' => $revision->otras,
            'jefe_cumple' => $revision->jefe_cumple,
            'cumplimiento_sgsst' => $revision->cumplimiento_sgsst,
            'habitos_comportamientos' => $revision->habitos_comportamientos,
            'sst_diligenciado_por' => $revision->sst_diligenciado_por,
            'sst_fecha' => $formatearFecha($revision->sst_fecha),
            'sst_firma' => $revision->sst_firma,
            'sst_firma_url' => $revision->sst_firma ? asset($revision->sst_firma) : null,
            'sst_cumple' => $revision->sst_cumple,
            'mensaje_gerencia' => $revision->mensaje_gerencia,
            'fecha_gerencia' => $formatearFecha($revision->fecha_gerencia),
            'gerencia_cumple' => $revision->gerencia_cumple,
            'gerencia_cumple_normalizado' => $revision->gerenciaCumpleNormalizado(),
            'gerencia_cumple_label' => $revision->gerenciaCumpleEtiqueta(),
            'observaciones_gerencia' => $revision->observaciones_gerencia,
            'autorizado_por' => $revision->autorizado_por,
            'firma_autorizado' => $revision->firma_autorizado,
            'firma_autorizado_url' => $revision->firma_autorizado ? asset($revision->firma_autorizado) : null,
            'fecha_aprobacion' => $formatearFecha($revision->fecha_aprobacion),
            'created_at' => $formatearFecha($revision->created_at, 'Y-m-d H:i:s'),
            'updated_at' => $formatearFecha($revision->updated_at, 'Y-m-d H:i:s'),
            'otrosi' => $otrosiVinculado,
            'return_url' => route('revision_desempeno.devolver_etapa', $revision->id),
            'otrosi_defaults' => [
                'revision_desempeno_id' => $revision->id,
                'empleado_id' => $empleado?->id,
                'empleado_nombre' => $empleado?->nombre ?? $revision->nombre_trabajador,
                'empleado_documento' => $empleado?->codigo ?? $revision->cedula,
                'periodo' => 'Tres (03) meses',
                'fecha_renovacion' => $formatearFecha(
                    $fechaTerminacion ?: $revision->fecha_vencimiento
                ),
                'numero_prorrogas' => max(1, ((int) $revision->prorrogas) + 1),
            ],
            'can_generate_otrosi' => $canCreateOtrosi
                && $revision->puedeGenerarOtrosi()
                && ! $otrosi
                && (bool) $empleado,
            'can_correct_responsables' => $this->puedeCorregirResponsables($revision),
            'editable_responsables' => [
                'gh' => in_array((int) (Auth::user()?->role_id ?? 0), [1, 12], true)
                    && !$revision->etapaCompletada(RevisionDesempeno::ESTADO_GH),
                'jefe' => !$revision->etapaCompletada(RevisionDesempeno::ESTADO_JEFE),
                'sst' => !$revision->etapaCompletada(RevisionDesempeno::ESTADO_SST),
            ],
            'correct_responsables_url' => route('revision_desempeno.update.responsables', $revision->id),
            'links' => $links,
            'can_edit' => false,
        ];
    }

    private function applyPendienteCondition($query): void
    {
        $query->whereRaw(
            "LOWER(TRIM(COALESCE(estado, ''))) <> ?",
            [RevisionDesempeno::ESTADO_TERMINADO]
        )->where(function ($cumple) {
            $cumple->whereNull('gerencia_cumple')
                ->orWhereNotIn('gerencia_cumple', ['Si', 'si', 'Sí', 'sí', 'No', 'no']);
        });
    }

    private function applyEtapaCondition($query, string $etapa): void
    {
        if ($etapa !== RevisionDesempeno::ESTADO_TERMINADO) {
            $this->applyPendienteCondition($query);
        }

        switch ($etapa) {
            case RevisionDesempeno::ESTADO_GH:
                $this->applyEtapaIncompleta($query, 'gh');
                break;

            case RevisionDesempeno::ESTADO_JEFE:
                $query->where(function ($jefe) {
                    $this->applyEtapaIncompleta($jefe, 'jefe');
                    $jefe->orWhereNull('asignado_sst');
                });
                break;

            case RevisionDesempeno::ESTADO_SST:
                $query->whereNotNull('asignado_sst');
                $this->applyEtapaIncompleta($query, 'sst');
                break;

            case RevisionDesempeno::ESTADO_GERENCIA:
                $this->applyEtapaCompletada($query, 'gh');
                $this->applyEtapaCompletada($query, 'jefe');
                $query->whereNotNull('asignado_sst');
                $this->applyEtapaCompletada($query, 'sst');
                break;

            case RevisionDesempeno::ESTADO_TERMINADO:
                $query->where(function ($terminado) {
                    $terminado->whereRaw(
                        "LOWER(TRIM(COALESCE(estado, ''))) = ?",
                        [RevisionDesempeno::ESTADO_TERMINADO]
                    )->orWhereIn('gerencia_cumple', ['Si', 'si', 'Sí', 'sí', 'No', 'no']);
                });
                break;
        }
    }

    private function applyEtapaIncompleta($query, string $prefijo): void
    {
        $query->whereNull($prefijo . '_fecha')
            ->whereNull($prefijo . '_firma');
    }

    private function applyEtapaCompletada($query, string $prefijo): void
    {
        $query->where(function ($completada) use ($prefijo) {
            $completada->whereNotNull($prefijo . '_fecha')
                ->orWhereNotNull($prefijo . '_firma');
        });
    }

    public function devolverEtapa(Request $request, RevisionDesempeno $revision)
    {
        $this->autorizarAdministracion(true);

        $validated = $request->validate([
            'etapa' => 'required|in:gh,jefe,sst,gerencia',
        ]);

        $orden = [
            RevisionDesempeno::ESTADO_GH,
            RevisionDesempeno::ESTADO_JEFE,
            RevisionDesempeno::ESTADO_SST,
            RevisionDesempeno::ESTADO_GERENCIA,
            RevisionDesempeno::ESTADO_TERMINADO,
        ];
        $actual = $revision->etapaActual();
        $destino = $validated['etapa'];
        $indiceActual = array_search($actual, $orden, true);
        $indiceDestino = array_search($destino, $orden, true);

        abort_unless(
            $indiceActual !== false && $indiceDestino !== false && $indiceDestino < $indiceActual,
            422,
            'Solo se puede devolver la revisión a una etapa anterior.'
        );

        $datos = [
            'estado' => $destino,
            'fecha_gerencia' => null,
            'gerencia_cumple' => 0,
            'autorizado_por' => null,
            'firma_autorizado' => null,
            'fecha_aprobacion' => null,
            'aprobado_por' => null,
        ];

        if ($indiceDestino <= array_search(RevisionDesempeno::ESTADO_GH, $orden, true)) {
            $datos['gh_diligenciado_por'] = null;
            $datos['gh_firma'] = null;
            $datos['gh_fecha'] = null;
        }

        if ($indiceDestino <= array_search(RevisionDesempeno::ESTADO_JEFE, $orden, true)) {
            $datos['jefe_diligenciado_por'] = null;
            $datos['jefe_firma'] = null;
            $datos['jefe_fecha'] = null;
        }

        if ($indiceDestino <= array_search(RevisionDesempeno::ESTADO_SST, $orden, true)) {
            $datos['sst_diligenciado_por'] = null;
            $datos['sst_firma'] = null;
            $datos['sst_fecha'] = null;
        }

        $etiquetas = [
            RevisionDesempeno::ESTADO_GH => 'Gestión Humana',
            RevisionDesempeno::ESTADO_JEFE => 'Jefatura',
            RevisionDesempeno::ESTADO_SST => 'SST',
            RevisionDesempeno::ESTADO_GERENCIA => 'Gerencia',
            RevisionDesempeno::ESTADO_TERMINADO => 'Terminada',
        ];

        DB::transaction(function () use ($revision, $datos, $actual, $destino, $etiquetas) {
            $revision->update($datos);

            MovimientoRevision::create([
                'llamado_id' => $revision->id,
                'codigo_llamado' => $revision->id,
                'usuario_id' => Auth::id(),
                'accion' => sprintf(
                    'Devolvió de %s a %s',
                    $etiquetas[$actual] ?? $actual,
                    $etiquetas[$destino] ?? $destino
                ),
                'fecha_hora' => Carbon::now(),
            ]);
        });

        return redirect()
            ->route('revision_desempeno.index', ['etapa' => $destino, 'vista' => 'pendientes'])
            ->with(
                'success',
                'La revisión fue devuelta a ' . ($etiquetas[$destino] ?? $destino) . '.'
            );
    }

    public function updateResponsables(
        Request $request,
        RevisionDesempeno $revision
    ) {
        abort_unless($this->puedeCorregirResponsables($revision), 403);

        $validated = $request->validateWithBag('assignment_correction', [
            '_correction_revision_id' => ['required', 'integer', 'in:' . $revision->id],
            'asignado_gh' => ['nullable', 'integer', 'exists:users,id'],
            'jefe_responsable' => ['nullable', 'integer', 'exists:users,id'],
            'asignado_sst' => ['nullable', 'integer', 'exists:users,id'],
            'motivo_cambio' => ['required', 'string', 'max:500'],
        ], [
            'jefe_responsable.exists' => 'El jefe seleccionado no existe.',
            'motivo_cambio.required' => 'Explica por qué se corrigen los responsables.',
        ]);

        $cambios = array_filter([
            'asignado_gh' => $validated['asignado_gh'] ?? null,
            'jefe' => $validated['jefe_responsable'] ?? null,
            'asignado_sst' => $validated['asignado_sst'] ?? null,
        ], static fn ($value) => $value !== null);

        if (
            (int) (Auth::user()?->role_id ?? 0) === 7
            && array_key_exists('asignado_gh', $cambios)
        ) {
            return redirect()
                ->back()
                ->withErrors(
                    ['asignado_gh' => 'Tu rol solo puede corregir Jefe y SST.'],
                    'assignment_correction'
                )
                ->withInput();
        }

        if ($cambios === []) {
            return redirect()
                ->back()
                ->withErrors(
                    ['responsables' => 'Selecciona al menos un responsable para corregir.'],
                    'assignment_correction'
                )
                ->withInput();
        }

        DB::transaction(function () use ($revision, $validated, $cambios): void {
            $locked = RevisionDesempeno::query()
                ->lockForUpdate()
                ->findOrFail($revision->id);

            abort_unless($this->puedeCorregirResponsables($locked), 403);

            $etapas = [
                'asignado_gh' => [RevisionDesempeno::ESTADO_GH, 'GH'],
                'jefe' => [RevisionDesempeno::ESTADO_JEFE, 'Jefe'],
                'asignado_sst' => [RevisionDesempeno::ESTADO_SST, 'SST'],
            ];
            $descripciones = [];
            $usuarios = User::query()
                ->whereIn('id', array_values($cambios))
                ->get()
                ->keyBy('id');

            foreach ($cambios as $campo => $usuarioId) {
                [$etapa, $etiqueta] = $etapas[$campo];

                if ($locked->etapaCompletada($etapa)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'responsables' => "{$etiqueta} ya diligenció su evaluación; su responsable no puede modificarse.",
                    ])->errorBag('assignment_correction');
                }

                $usuario = $usuarios->get((int) $usuarioId);
                $roleIds = $campo === 'asignado_gh'
                    ? [2]
                    : ($campo === 'asignado_sst' ? [3, 11, 13] : [4, 5, 7, 10, 11, 13, 2, 1]);

                if (! $usuario || !in_array((int) $usuario->role_id, $roleIds, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        $campo => "El usuario seleccionado no corresponde al responsable de {$etiqueta}.",
                    ])->errorBag('assignment_correction');
                }

                if ((int) $locked->{$campo} !== (int) $usuarioId) {
                    $anterior = User::query()->find($locked->{$campo})?->name ?? 'sin asignar';
                    $descripciones[] = "{$etiqueta}: {$anterior} -> {$usuario->name}";
                    $locked->{$campo} = (int) $usuarioId;
                }
            }

            if ($descripciones === []) {
                return;
            }

            $locked->save();

            MovimientoRevision::create([
                'llamado_id' => $locked->id,
                'codigo_llamado' => $locked->id,
                'usuario_id' => Auth::id(),
                'accion' => mb_substr(
                    sprintf(
                        'Corrigió responsables: %s. Motivo: %s',
                        implode('; ', $descripciones),
                        trim((string) $validated['motivo_cambio'])
                    ),
                    0,
                    255
                ),
                'fecha_hora' => now(),
            ]);
        });

        return redirect()
            ->back()
            ->with('success', 'Los responsables fueron corregidos correctamente.');
    }

    private function puedeCorregirResponsables(RevisionDesempeno $revision): bool
    {
        $user = Auth::user();
        $roleId = (int) ($user?->role_id ?? 0);
        $userId = (int) ($user?->id ?? 0);

        if ($revision->status == 0 || $revision->etapaCompletada(RevisionDesempeno::ESTADO_GERENCIA)) {
            return false;
        }

        if (in_array($roleId, [1, 12], true)) {
            return !$revision->etapaCompletada(RevisionDesempeno::ESTADO_GH)
                || !$revision->etapaCompletada(RevisionDesempeno::ESTADO_JEFE)
                || !$revision->etapaCompletada(RevisionDesempeno::ESTADO_SST);
        }

        return $roleId === 7
            && (int) $revision->elaborado_por === $userId
            && (
                !$revision->etapaCompletada(RevisionDesempeno::ESTADO_JEFE)
                || !$revision->etapaCompletada(RevisionDesempeno::ESTADO_SST)
            );
    }

    /**
     * Valida que el usuario pueda gestionar la etapa actual de la revisión.
     */
    private function autorizarGestionEtapa(RevisionDesempeno $revision, string $etapa): void
    {
        $user = Auth::user();
        $roleId = (int) ($user->role_id ?? 0);
        $userId = (int) ($user->id ?? 0);
        $canManageAll = in_array($roleId, [1, 12], true);

        $rolesPermitidos = match ($etapa) {
            RevisionDesempeno::ESTADO_GH => [1, 2, 12],
            RevisionDesempeno::ESTADO_JEFE => [1, 2, 4, 10, 12, 13],
            RevisionDesempeno::ESTADO_SST => [1, 3, 11, 12, 13],
            RevisionDesempeno::ESTADO_GERENCIA => [1, 5, 12],
            default => [],
        };

        abort_unless(in_array($roleId, $rolesPermitidos, true), 403);

        if (! $canManageAll && $etapa !== RevisionDesempeno::ESTADO_GERENCIA) {
            $asignado = match ($etapa) {
                RevisionDesempeno::ESTADO_GH => $revision->asignado_gh,
                RevisionDesempeno::ESTADO_JEFE => $revision->jefe,
                RevisionDesempeno::ESTADO_SST => $revision->asignado_sst,
                default => null,
            };

            abort_unless((int) $asignado === $userId, 403);
        }

        abort_unless($revision->etapaPendiente($etapa), 403);
    }

    private function autorizarAdministracion(bool $soloAdmin = false): void
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        $rolesPermitidos = $soloAdmin ? [1] : [1, 12];

        abort_unless(in_array($roleId, $rolesPermitidos, true), 403);
    }

    public function updateContractDate(Request $request, RevisionDesempeno $revision)
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);
        abort_unless(in_array($roleId, [1, 2, 12], true), 403);

        $validated = $request->validate([
            'field' => ['required', 'in:fecha_ingreso,fecha_terminacion'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $empleado = Empleado::where('codigo', $revision->cedula)->firstOrFail();
        $fecha = $validated['date'];

        DB::transaction(function () use ($validated, $fecha, $empleado, $revision) {
            if ($validated['field'] === 'fecha_ingreso') {
                $empleado->fecha_ingreso = $fecha;
                $revision->fecha_ingreso = $fecha;
                $revision->save();
            } else {
                $empleado->fecha_terminacion = $fecha;
                $empleado->fecha_terminacion_manual = $fecha;
                $revision->fecha_vencimiento = $fecha;
                $revision->save();
            }

            $empleado->save();
        });

        $fechaTerminacion = $empleado->fechaTerminacionVigente()?->toDateString();

        return response()->json([
            'fecha_ingreso' => $empleado->fecha_ingreso,
            'fecha_terminacion' => $fechaTerminacion,
            'fecha_vencimiento' => $fechaTerminacion,
        ]);
    }

    private function autorizarCreacion(): void
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);

        abort_unless(in_array($roleId, [1, 2, 7, 12], true), 403);
    }

    private function autorizarReportes(): void
    {
        $roleId = (int) (Auth::user()->role_id ?? 0);

        abort_unless(in_array($roleId, [1, 2, 12], true), 403);
    }

    public function create()
    {
        $this->autorizarCreacion();

        $empleados = Empleado::all();

        $empleadosGestionHumana = User::where(function ($query) {
            $query->where('role_id', 2)
                ->orWhere('email', 'nromero@bucarelia.com.co');
        })->get();
        $jefe = User::whereIn('role_id', [4,5,7,10,11,13,2,1])->get();
        $empleadosSst = User::whereIn('role_id', [3, 11, 13])->orderBy('name')->get();


        return view('revision_desempeno.create', [
            'empleados' => $empleados,
            'empleadosGestionHumana' => $empleadosGestionHumana,
            'jefe' => $jefe,
            'empleadosSst' => $empleadosSst,
        ]);
    }


    public function store(Request $request)
    {
        $this->autorizarCreacion();

        $validated = $request->validate([
            'cedula' => 'required|string|exists:empleados,codigo',
            'fecha_ingreso' => 'nullable|date',
            'fecha_terminacion' => 'nullable|date',
            'asignado_gh' => 'required|integer|exists:users,id',
            'jefe' => 'required|integer|exists:users,id',
            'asignado_sst' => 'required|integer|exists:users,id',
        ], [
            'asignado_sst.required' => 'Selecciona el responsable de SST.',
        ]);

        $data = $request->all();
        $data['estado'] = RevisionDesempeno::ESTADO_GH;
        $empleado = Empleado::query()
            ->where('codigo', $validated['cedula'])
            ->firstOrFail();
        $currentYear = (int) now()->year;

        if (
            $empleado->fecha_ingreso
            && Carbon::parse($empleado->fecha_ingreso)->year !== $currentYear
            && !empty($validated['fecha_ingreso'])
        ) {
            $empleado->fecha_ingreso = $validated['fecha_ingreso'];
        }

        if (
            $empleado->fecha_terminacion
            && Carbon::parse($empleado->fecha_terminacion)->year !== $currentYear
            && !empty($validated['fecha_terminacion'])
        ) {
            $empleado->fecha_terminacion = $validated['fecha_terminacion'];
        }

        if ($empleado->fecha_terminacion && $empleado->fecha_ingreso) {
            $fechaIngreso = Carbon::parse($empleado->fecha_ingreso);
            $fechaTerminacion = Carbon::parse($empleado->fecha_terminacion);

            if ($fechaTerminacion->lt($fechaIngreso)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fecha_terminacion' => 'La fecha de terminación no puede ser anterior a la fecha de ingreso.',
                ]);
            }
        }

        if ($empleado->isDirty()) {
            $empleado->save();
        }

        $data['fecha_ingreso'] = $empleado->fecha_ingreso;

        $revision = RevisionDesempeno::create($data);

        MovimientoRevision::create([
            'llamado_id' => $revision->id,
            'codigo_llamado' => $revision->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Creación',
            'fecha_hora' => Carbon::now(),
        ]);
        //return redirect()->route('revision_desempeno.edit.gh', $revision->id);
        return redirect()->route('revision_desempeno.index', ['etapa' => 'gh']);

    }

    public function update(Request $request, $id)
{
    $this->autorizarAdministracion();

    $registro = RevisionDesempeno::findOrFail($id);

    $data = $request->except([
        '_token',
        '_method',
        'gh_firma',
        'sst_firma',
        'jefe_firma',
        'gh_firma_actual',
        'sst_firma_actual',
        'jefe_firma_actual',
    ]);

    if (array_key_exists('estado', $data)) {
        $data['estado'] = RevisionDesempeno::normalizarEstado($data['estado']);
    }

    if (array_key_exists('gerencia_cumple', $data)) {
        $data['gerencia_cumple'] = RevisionDesempeno::normalizarGerenciaCumple($data['gerencia_cumple']);
    }

    // Cargar datos al modelo
    $registro->fill($data);

    /*
    |--------------------------------------------------------------------------
    | MANEJO DE FIRMAS
    |--------------------------------------------------------------------------
    */

    foreach (['gh','sst','jefe'] as $rol) {

        $campo = $rol.'_firma';
        $actual = $rol.'_firma_actual';

        if ($request->hasFile($campo)) {

            $nombre = uniqid().'_'.$campo.'.'.$request->$campo->extension();

            $request->$campo->move(public_path('storage/firmas'), $nombre);

            $registro->$campo = 'storage/firmas/'.$nombre;

        } elseif ($request->filled($actual)) {

            $registro->$campo = $request->$actual;

        }

    }

    $registro->save();

    return back()->with('success', 'Registro actualizado correctamente');
}

    public function destroy($id)
{
    $this->autorizarAdministracion(true);

    $registro = RevisionDesempeno::findOrFail($id);

    // Cambiar estado a inactivo (eliminación lógica)
    $registro->status = 0;
    $registro->save();

    // Registrar movimiento DEL MISMO REGISTRO
    MovimientoRevision::create([
        'llamado_id'     => $registro->id,
        'codigo_llamado' => $registro->codigo ?? $registro->id,
        'usuario_id'     => Auth::id(),
        'accion'         => 'Eliminación',
        'fecha_hora'     => Carbon::now(),
    ]);

    return redirect()
        ->route('revision_desempeno.index')
        ->with('success', 'Registro eliminado correctamente.');
}
// ***************************************** Zona de ediciones por estado *************************************
public function detalleRevision($id)
    {
        $registro = RevisionDesempeno::findOrFail($id);
        $empleadosGestionHumana = Empleado::where('rol', 'sst')->get();
        $jefe_inmediato = Empleado::where('rol', 'jefe_inmediato')->get();
        return view('revision_desempeno.detalle', compact('registro', 'empleadosGestionHumana', 'jefe_inmediato'));
    }    

public function editGH($id)
{
    $revision = RevisionDesempeno::findOrFail($id);
    $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_GH);

    $empleadosGestionHumana = User::whereIn('role_id', [11, 13])->get();
    $usuario = auth()->user();

    // BUSCAR REGISTRO DE GESTACIÓN ACTIVO
    // Buscamos por la cédula del trabajador y que el caso no haya finalizado (ej. que no sea 'NACIO' o que esté activo)
    $esposaEmbarazada = \App\Models\EstadoGestacion::where('cedula', $revision->cedula)
                        ->where('activo', true)
                        ->where('caso', '!=', 'NACIO') 
                        ->first();

    return view('revision_desempeno.edit_gh', compact(
        'revision',
        'empleadosGestionHumana',
        'usuario',
        'esposaEmbarazada' // Pasamos la variable a la vista
    ));
}


   
   public function updateGH(Request $request, $id)
{
    Log::info('===== INICIO updateGH =====');
    Log::info('ID recibido:', ['id' => $id]);
    Log::info('Request recibido:', $request->all());

    $revision = RevisionDesempeno::findOrFail($id);
    $usuario  = auth()->user();

    $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_GH);

    Log::info('Registro encontrado (Pre-update):', $revision->toArray());

    try {

        $validatedData = $request->validate([
            'faltas_disciplinarias' => 'nullable|integer',
            'llamados_atencion'     => 'nullable|integer',
            'sanciones'             => 'nullable|integer',
            'inasistencias'         => 'nullable|integer',
            'suspenciones'          => 'nullable|integer',
            'gh_cumple'             => 'nullable|in:0,1',
            'observaciones_gh'      => 'nullable|string|max:1000',
            'gh_diligenciado_por'   => 'required|string|max:255',
            'gh_firma'              => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'gh_firma_actual'       => 'nullable|string',
            'gh_fecha'              => 'required|date',
            'estado'                => 'nullable|string',      
        ]);

        Log::info('Validación OK');

        // ================= FIRMA =================
        $firmaPath = $revision->gh_firma;

        // CASO 1: EL USUARIO SUBE UNA FIRMA
        if ($request->hasFile('gh_firma')) {

            Log::info('Nueva firma subida');

            // eliminar firma anterior de la revisión
            if ($revision->gh_firma && file_exists(public_path($revision->gh_firma))) {
                unlink(public_path($revision->gh_firma));
            }

            // eliminar firma anterior del usuario (si existía)
            if ($usuario->firma && file_exists(public_path($usuario->firma))) {
                unlink(public_path($usuario->firma));
            }

            $file = $request->file('gh_firma');
            $filename = time() . '_' . $file->getClientOriginalName();
            $firmaPath = 'storage/firmas/' . $filename;

            if (!file_exists(public_path('storage/firmas'))) {
                mkdir(public_path('storage/firmas'), 0755, true);
            }

            $file->move(public_path('storage/firmas'), $filename);

            // GUARDAR EN USUARIO
            $usuario->firma = $firmaPath;
            $usuario->save();

            Log::info('Firma guardada en usuario y revisión', ['firma' => $firmaPath]);
        }

        // CASO 2: NO SUBIÓ FIRMA PERO EL USUARIO YA TIENE
        elseif (!$revision->gh_firma && $usuario->firma) {

            Log::info('Usando firma existente del usuario');
            $firmaPath = $usuario->firma;
        }

        // CASO 3: MANTENER FIRMA ACTUAL DE LA REVISIÓN
        elseif ($request->has('gh_firma_actual')) {

            Log::info('Manteniendo firma actual de la revisión');
            $firmaPath = $request->gh_firma_actual;
        }

        // CASO 4: NO HAY FIRMA
        else {
            $firmaPath = null;
        }

        $validatedData['gh_firma'] = $firmaPath;
        unset($validatedData['estado']);

        // ================= ACTUALIZAR REVISIÓN =================
        $revision->fill($validatedData);
        $revision->estado = $revision->etapaActual();
        $revision->save();

        Log::info('Revisión actualizada correctamente');

        MovimientoRevision::create([
            'llamado_id'    => $revision->id,
            'codigo_llamado'=> $revision->id,
            'usuario_id'    => auth()->id(),
            'accion'        => 'Editó GH',
            'fecha_hora'    => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.index', ['etapa' => 'gh'])
            ->with('success', 'Revisión actualizada correctamente');

    } catch (\Illuminate\Validation\ValidationException $e) {

        throw $e;

    } catch (\Throwable $e) {

        Log::error('ERROR updateGH', [
            'mensaje' => $e->getMessage(),
            'linea'   => $e->getLine(),
            'archivo' => $e->getFile(),
        ]);

        return back()
            ->withInput()
            ->with('error', 'Error al guardar la revisión');
    }
}

    public function editSST($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_SST);

        $empleados = User::whereIn('role_id', [10, 11, 12, 4, 5,13])->get();
        return view('revision_desempeno.editSST', compact('revision', 'empleados'));
    }
    public function updateSST(Request $request, $id)
{
    $revision = RevisionDesempeno::findOrFail($id);
    $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_SST);

    $validatedData = $request->validate([
        'cumplimiento_sgsst' => 'nullable|string',
        'habitos_comportamientos' => 'nullable|string',
        'sst_diligenciado_por' => 'required|string',

        // FIRMA
        'sst_firma' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'sst_firma_actual' => 'nullable|string',

        'sst_fecha' => 'required|date',
        'sst_cumple' => 'nullable|string',
        'asignado_gerencia' => 'nullable|string',
        'estado' => 'nullable|string',
        'mensaje_gerencia' => 'nullable|string',
    ]);

    try {

        /* ============================
           MANEJO CORRECTO FIRMA SST
           ============================ */

        if ($request->hasFile('sst_firma')) {

            if ($revision->sst_firma && file_exists(public_path($revision->sst_firma))) {
                unlink(public_path($revision->sst_firma));
            }

            $file = $request->file('sst_firma');
            $filename = time() . '_' . $file->getClientOriginalName();

            $dir = public_path('storage/firmas');
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $filename);

            $validatedData['sst_firma'] = 'storage/firmas/' . $filename;

        } elseif ($revision->sst_firma) {

            // Mantener firma existente
            $validatedData['sst_firma'] = $revision->sst_firma;

        } elseif (auth()->user()->firma) {

            // Copiar firma del usuario
            $validatedData['sst_firma'] = auth()->user()->firma;

        } else {

            $validatedData['sst_firma'] = null;
        }

        /* ============================ */

        unset($validatedData['estado']);

        if (empty($validatedData['asignado_gerencia'])) {
            $validatedData['asignado_gerencia'] = User::where('role_id', 5)->value('id');
        }

        $revision->fill($validatedData);
        $revision->estado = $revision->etapaActual();
        $revision->save();

        MovimientoRevision::create([
            'llamado_id' => $revision->id,
            'codigo_llamado' => $revision->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Edito SST',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.index', ['etapa' => 'sst'])
            ->with('success', 'Sección SST actualizada correctamente');

    } catch (\Exception $e) {

        Log::error('Error al actualizar SST: ' . $e->getMessage());

        return back()
            ->with('error', 'Error al guardar: ' . $e->getMessage())
            ->withInput();
    }
}


    
    public function editJefe($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_JEFE);

        $empleados = User::whereIn('role_id', [3, 11, 13])->get();
        $jefe_inmediato = Empleado::where('rol', 'jefe_inmediato')->get();
        return view('revision_desempeno.editjefe', compact('revision', 'empleados', 'jefe_inmediato'));
    }

    public function updateJefe(Request $request, $id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_JEFE);

        $validatedData = $request->validate([
            'labor_actual' => 'nullable|string',
            'labores_desempenadas' => 'nullable|string',
            'calidad_labor' => 'nullable|string',
            'cumplimiento' => 'nullable|string',
            'productividad' => 'nullable|string',
            'relaciones' => 'nullable|string',
            'otras' => 'nullable|string',
            'jefe_inmediato' => 'nullable|string',
            'jefe_diligenciado_por' => 'required|string',

            // FIRMA
            'jefe_firma' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'jefe_firma_actual' => 'nullable|string',

            'jefe_fecha' => 'required|date',
            'jefe_cumple' => 'nullable|string',
            'asignado_sst' => 'required|integer|exists:users,id',
            'estado' => 'nullable|string',
            'revisado_por' => 'nullable|string'
        ]);

        try {

            /* ============================
            MANEJO CORRECTO DE LA FIRMA
            ============================ */

            if ($request->hasFile('jefe_firma')) {

                // Eliminar firma anterior SOLO si existe
                if ($revision->jefe_firma && file_exists(public_path($revision->jefe_firma))) {
                    unlink(public_path($revision->jefe_firma));
                }

                $file = $request->file('jefe_firma');
                $filename = time() . '_' . $file->getClientOriginalName();

                $dir = public_path('storage/firmas');
                if (!file_exists($dir)) {
                    mkdir($dir, 0755, true);
                }

                $file->move($dir, $filename);

                $validatedData['jefe_firma'] = 'storage/firmas/' . $filename;

            } elseif ($revision->jefe_firma) {

                // Mantener firma ya guardada
                $validatedData['jefe_firma'] = $revision->jefe_firma;

            } elseif (auth()->user()->firma) {

                // COPIAR firma del usuario si no hay firma en la revisión
                $validatedData['jefe_firma'] = auth()->user()->firma;

            } else {

                $validatedData['jefe_firma'] = null;
            }

            /* ============================ */

            unset($validatedData['estado']);

            $revision->fill($validatedData);
            $revision->estado = $revision->etapaActual();
            $revision->save();

            MovimientoRevision::create([
                'llamado_id' => $revision->id,
                'codigo_llamado' => $revision->id,
                'usuario_id' => Auth::id(),
                'accion' => 'Edito Jefe',
                'fecha_hora' => Carbon::now(),
            ]);

            return redirect()
                ->route('revision_desempeno.index', ['etapa' => 'jefe'])
                ->with('success', 'Evaluación de Jefatura actualizada correctamente');

        } catch (\Exception $e) {

            Log::error('Error al actualizar evaluación de jefatura: ' . $e->getMessage());

            return back()
                ->with('error', 'Error al guardar: ' . $e->getMessage())
                ->withInput();
        }
    }


    public function editGerencia($id)
    {
        $revision = RevisionDesempeno::findOrFail($id);
        $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_GERENCIA);

        $empleados = Empleado::all();
        return view('revision_desempeno.editGerencia', compact('revision', 'empleados'));
    }

    public function detalle($id)
    {
        $registro = RevisionDesempeno::findOrFail($id);
        $empleados = Empleado::all();
        $registro->elaborado_nombre = optional(\App\Models\Empleado::find($registro->elaborado_por))->nombre;
        $registro->revisado_nombre = optional(\App\Models\Empleado::find($registro->revisado_por))->nombre;
        $registro->aprobado_nombre = optional(\App\Models\Empleado::find($registro->aprobado_por))->nombre;

        return view('revision_desempeno.detalle', compact('registro', 'empleados'));
    }

    public function updateGerencia(Request $request, $id)
{
    $revision = RevisionDesempeno::findOrFail($id);
    $this->autorizarGestionEtapa($revision, RevisionDesempeno::ESTADO_GERENCIA);

    $validatedData = $request->validate([
        'fecha_gerencia' => 'required|date',
        'gerencia_cumple' => 'required|in:Si,No,si,no',
        'observaciones_gerencia' => 'nullable|string',
        'autorizado_por' => 'required|string',

        // FIRMA
        'firma_autorizado' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'firma_autorizado_actual' => 'nullable|string',

        'elaborado_por' => 'nullable|string',
        'revisado_por' => 'nullable|string',
        'aprobado_por' => 'nullable|string',
        'fecha_aprobacion' => 'nullable|date',
        'estado' => 'nullable|string',
    ]);

    try {

        /* ============================
           MANEJO FIRMA GERENCIA
           ============================ */

        if ($request->hasFile('firma_autorizado')) {

            if ($revision->firma_autorizado && file_exists(public_path($revision->firma_autorizado))) {
                unlink(public_path($revision->firma_autorizado));
            }

            $file = $request->file('firma_autorizado');
            $filename = time() . '_' . $file->getClientOriginalName();

            $dir = public_path('storage/firmas');
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $filename);

            $validatedData['firma_autorizado'] = 'storage/firmas/' . $filename;

        } elseif ($revision->firma_autorizado) {

            // Mantener firma existente
            $validatedData['firma_autorizado'] = $revision->firma_autorizado;

        } elseif (auth()->user()->firma) {

            // Copiar firma del usuario
            $validatedData['firma_autorizado'] = auth()->user()->firma;

        } else {

            $validatedData['firma_autorizado'] = null;
        }

        /* ============================ */

        $validatedData['gerencia_cumple'] = RevisionDesempeno::normalizarGerenciaCumple($validatedData['gerencia_cumple']);
        $validatedData['estado'] = RevisionDesempeno::ESTADO_TERMINADO;

        $revision->update($validatedData);

        MovimientoRevision::create([
            'llamado_id' => $revision->id,
            'codigo_llamado' => $revision->id,
            'usuario_id' => Auth::id(),
            'accion' => 'Reviso Gerencia',
            'fecha_hora' => Carbon::now(),
        ]);

        return redirect()
            ->route('revision_desempeno.index', ['etapa' => 'gerencia'])
            ->with('success', 'Revisión de desempeño finalizada correctamente.');

    } catch (\Exception $e) {

        Log::error('Error al actualizar gerencia: ' . $e->getMessage());

        return back()
            ->with('error', 'Error al guardar: ' . $e->getMessage())
            ->withInput();
    }
}


   public function edit($id)
    {
        $this->autorizarAdministracion();

        $registro = RevisionDesempeno::findOrFail($id);

        $empleados = Empleado::all();

        $empleadosGestionHumana = User::where(function ($query) {
            $query->where('role_id', 2)
                ->orWhere('email', 'nromero@bucarelia.com.co');
        })->get();

        $jefe = User::whereIn('role_id', [4,5,7,10,11,13])->get();
        $sst = User::where('role_id', 13)->get();

        return view('revision_desempeno.edit', [
            'registro' => $registro,
            'empleados' => $empleados,
            'empleadosGestionHumana' => $empleadosGestionHumana,
            'jefe' => $jefe,
            'sst' => $sst
        ]);
    }

    public function buscarFaltas($cedula)
    {
        $faltas = FaltaDisciplinaria::query()
            ->where('numero_documento_trabajador', $cedula)
            ->where('estado', '!=', 0)
            ->get();

        if ($faltas->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $faltas->count(),
                'detalle_url' => route('faltas_disciplinarias.index', ['tab' => 'faltas', 'search' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function verFaltas($cedula)
    {
        return redirect()->route('faltas_disciplinarias.index', ['tab' => 'faltas', 'search' => $cedula]);
    }

    public function verSanciones($cedula)
    {
        return redirect()->route('faltas_disciplinarias.index', array_filter([
            'tab' => 'faltas',
            'search' => $cedula,
            'resultado_final' => DisciplinaryWorkflow::enabled() ? 'sanction' : null,
        ]));
    }

    public function verSuspenciones($cedula)
    {
        return redirect()->route('suspensiones.index', ['search' => $cedula]);
    }

    public function verInasistencias($cedula)
    {
        return redirect()->route('inasistencias.index', ['search' => $cedula]);
    }

    public function buscarLlamados($cedula)
    {
        $llamados = LlamadoAtencion::where('documento', $cedula)
            ->where('estado', '!=', 0)
            ->get();

        if ($llamados->count() > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $llamados->count(),
                'detalle_url' => route('llamados_atencion.index', ['search' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function verLlamados($cedula)
    {
        return redirect()->route('llamados_atencion.index', ['search' => $cedula]);
    }

    public function buscarInasistencias($cedula)
    {
        $inasistencias = DB::table('suspensiones')
            ->where('cedula', $cedula)
            ->count();

        if ($inasistencias > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $inasistencias,
                'detalle_url' => route('inasistencias.index', ['search' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function buscarSuspenciones($cedula)
    {
        $suspensiones = DB::table('suspensiones')
            ->where('cedula', $cedula)
            ->count();

        if ($suspensiones > 0) {
            return response()->json([
                'status' => 'found',
                'total' => $suspensiones,
                'detalle_url' => route('suspensiones.index', ['search' => $cedula])
            ]);
        } else {
            return response()->json(['status' => 'not_found']);
        }
    }

    public function contarSanciones($cedula)
    {
        try {
            // Validación básica
            if (!is_numeric($cedula)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cédula debe ser numérica'
                ], 400);
            }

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
            } else {
                $query->where('sancion', 1);
            }

            $totalSanciones = $query->count();

            return response()->json([
                'status' => $totalSanciones > 0 ? 'found' : 'not_found',
                'total' => $totalSanciones,
                'detalle_url' => $totalSanciones > 0
                    ? route('faltas_disciplinarias.index', array_filter([
                        'tab' => 'faltas',
                        'search' => $cedula,
                        'resultado_final' => DisciplinaryWorkflow::enabled() ? 'sanction' : null,
                    ]))
                    : null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ], 500);
        }
    }

        public function generarPDF($id)
        {
            $registro = RevisionDesempeno::findOrFail($id);

            // 1. Generar PDF desde la vista con DomPDF (sin guardar en disco)
            $dompdf = Pdf::loadView('revision_desempeno.pdf_revision', compact('registro'))->setPaper('letter', 'portrait');
            $mainPdfContent = $dompdf->output(); // Contenido en memoria

            // 2. Fusionar con FPDI
            $finalPdf = new Fpdi();

            // Cargar PDF generado en memoria
            $mainPdfStream = fopen('php://memory', 'rb+');
            fwrite($mainPdfStream, $mainPdfContent);
            rewind($mainPdfStream);

            $mainPages = $finalPdf->setSourceFile($mainPdfStream);
            for ($i = 1; $i <= $mainPages; $i++) {
                $tplIdx = $finalPdf->importPage($i);
                $finalPdf->AddPage();
                $finalPdf->useTemplate($tplIdx);
            }

            // 3. Agregar la evidencia si existe
            if ($registro->pdf_evidencia && file_exists(public_path($registro->pdf_evidencia))) {
                $evidenciaPath = public_path($registro->pdf_evidencia);
                $eviPages = $finalPdf->setSourceFile($evidenciaPath);
                for ($i = 1; $i <= $eviPages; $i++) {
                    $tplIdx = $finalPdf->importPage($i);
                    $finalPdf->AddPage();
                    $finalPdf->useTemplate($tplIdx);
                }
            }

            // 4. Descargar directamente sin guardar en el servidor
            return response($finalPdf->Output('I', "Falta_{$registro->codigo}.pdf")) // 'I' = inline en navegador, 'D' = descarga
                ->header('Content-Type', 'application/pdf');
        }

        public function generarOtrosi($id)
        {
            $this->autorizarCreacion();

            $revision = RevisionDesempeno::query()
                ->with(['empleado.otrosisActivos', 'otrosisActivos'])
                ->where('status', '!=', 0)
                ->findOrFail($id);

            abort_unless($revision->puedeGenerarOtrosi(), 403);

            if ($otrosi = $revision->otroSiActivo()) {
                return redirect()->route('otrosis.show', $otrosi->id);
            }

            return redirect()->route('revision_desempeno.index', [
                'vista' => 'terminadas',
                'cumple' => 'si',
                'generar_otrosi' => $revision->id,
            ]);
        }

        // nenviar mail con recordatorio de revision desempeño 

        public function enviarRecordatorios()
        {
            $roleId = (int) (Auth::user()->role_id ?? 0);
            abort_unless(in_array($roleId, [1, 2], true), 403);

            $revisiones = RevisionDesempeno::where('status', '!=', 0)->get();

            $usuarios = [];

            foreach ($revisiones as $revision) {
                if ($revision->etapaActual() === RevisionDesempeno::ESTADO_TERMINADO) {
                    continue;
                }

                $usuarioId = $revision->responsableActual();

                if (! $usuarioId && $revision->etapaActual() === RevisionDesempeno::ESTADO_GERENCIA) {
                    $usuarioId = User::where('role_id', 5)->value('id');
                }

                if (! $usuarioId) {
                    continue;
                }

                $usuarios[$usuarioId][] = $revision;
            }

            // 📧 Envío de correos
            foreach ($usuarios as $usuarioId => $revsPendientes) {

                $usuario = User::find($usuarioId);

                if ($usuario && $usuario->email) {
                    try {
                        Mail::to($usuario->email)
                            ->send(new RevisionesPendientesMail(
                                $usuario,
                                collect($revsPendientes)->count()
                            ));
                    } catch (\Throwable $e) {
                        return back()->with(
                            'error',
                            'No se pudieron enviar los recordatorios. Verifique la configuración de correo del sistema.'
                        );
                    }

                }
            }

            return back()->with(
                'success',
                'Correos de recordatorio enviados correctamente.'
            );
        }


        // revision desempeño filtrado por fechas y exportar multiple pdf 

        public function reporte(Request $request)
        {
        $this->autorizarReportes();

        $search = trim((string) $request->input('search', ''));
        $etapa = trim((string) $request->input('etapa', ''));
        $anio = trim((string) $request->input('anio', ''));
        $fechaInicio = trim((string) $request->input('fecha_inicio', ''));
        $fechaFin = trim((string) $request->input('fecha_fin', ''));

        $query = RevisionDesempeno::where('status', '!=', 0);

        if ($search !== '') {
            $query->where(function ($subquery) use ($search) {
                $subquery->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('cedula', 'LIKE', "%{$search}%")
                    ->orWhere('nombre_trabajador', 'LIKE', "%{$search}%")
                    ->orWhere('cargo', 'LIKE', "%{$search}%");
            });
        }

        if (in_array($etapa, RevisionDesempeno::ESTADOS, true)) {
            $this->applyEtapaCondition($query, $etapa);
        }

        if ($fechaInicio !== '' && $fechaFin !== '') {
            $query->whereBetween('fecha_solicitud', [$fechaInicio, $fechaFin]);
        } elseif ($fechaInicio !== '') {
            $query->whereDate('fecha_solicitud', '>=', $fechaInicio);
        } elseif ($fechaFin !== '') {
            $query->whereDate('fecha_solicitud', '<=', $fechaFin);
        }

        if ($anio !== '' && ctype_digit($anio)) {
            $query->whereYear('fecha_solicitud', (int) $anio);
        }

        $registros = $query
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $totalRevisiones = RevisionDesempeno::where('status', '!=', 0)->count();

        $revisionesTerminadas = RevisionDesempeno::where('status', '!=', 0)
            ->where(function ($terminado) {
                $terminado->where('estado', RevisionDesempeno::ESTADO_TERMINADO)
                    ->orWhereIn('gerencia_cumple', ['Si', 'si', 'No', 'no']);
            })
            ->count();

        $revisionesPendientes = max(0, $totalRevisiones - $revisionesTerminadas);

        $anios = RevisionDesempeno::where('status', '!=', 0)
            ->whereNotNull('fecha_solicitud')
            ->selectRaw('YEAR(fecha_solicitud) as anio')
            ->distinct()
            ->orderByDesc('anio')
            ->pluck('anio');

        $currentPage = $registros->currentPage();
        $lastPage = $registros->lastPage();
        $pageStart = max(1, $currentPage - 2);
        $pageEnd = min($lastPage, $currentPage + 2);

        return view(
            'revision_desempeno.reporte',
            compact(
                'registros',
                'totalRevisiones',
                'revisionesTerminadas',
                'revisionesPendientes',
                'search',
                'etapa',
                'anio',
                'fechaInicio',
                'fechaFin',
                'anios',
                'currentPage',
                'lastPage',
                'pageStart',
                'pageEnd'
            )
        );

        }

        public function generarPdfSeleccion(Request $request)
        {

        $this->autorizarReportes();

        $ids = $request->ids;

        if(!$ids){

            return back()->with('error','No seleccionaste registros');

            }

        $registros = \App\Models\RevisionDesempeno::whereIn('id',$ids)->get();

        $pdf = Pdf::loadView(
            'revision_desempeno.pdf_multiple',
            compact('registros')
            );

        return $pdf->stream('revisiones.pdf');

        }

        public function pdfRango(Request $request)
    {

        $this->autorizarReportes();

        $fechaInicio = $request->fecha_inicio;
        $fechaFin = $request->fecha_fin;
        $estado = $request->estado;

        $query = \App\Models\RevisionDesempeno::where('status', '!=', 0);

        $query->whereBetween('fecha_solicitud', [$fechaInicio, $fechaFin]);

        if (in_array($estado, RevisionDesempeno::ESTADOS, true)) {
            $this->applyEtapaCondition($query, $estado);
        }

        $registros = $query->orderBy('fecha_solicitud')->get();

        if($registros->isEmpty()){
            return back()->with('error','No hay registros en ese rango');
        }

        $pdf = Pdf::loadView(
            'revision_desempeno.pdf_multiple',
            compact('registros')
        );

        $pdf->setPaper('letter');

        return $pdf->stream('revisiones_desempeno.pdf');
    }


}
