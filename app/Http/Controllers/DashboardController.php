<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\EstadoGestacion;
use App\Models\FaltaDisciplinaria;
use App\Models\inasistencia;
use App\Models\LlamadoAtencion;
use App\Models\Otrosi;
use App\Models\Prorroga;
use App\Models\RevisionDesempeno;
use App\Models\Suspension;
use App\Support\DisciplinaryWorkflow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $roleId = (int) ($user->role_id ?? 0);
        $userId = (int) ($user->id ?? 0);
        $roleName = $user->role->nombre ?? 'Usuario';

        Carbon::setLocale('es');
        $hoy = Carbon::today();
        $inicioMes = $hoy->copy()->startOfMonth();
        $finMes = $hoy->copy()->endOfMonth();
        $limite30Dias = $hoy->copy()->addDays(30);
        $fechaHoy = ucfirst(Carbon::now()->locale('es')->translatedFormat('l, j \d\e F'));

        $saludo = match (true) {
            now()->hour < 12 => 'Buenos días',
            now()->hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $canRevision = in_array($roleId, [1, 2, 3, 4, 5, 7, 9, 10, 11, 12, 13], true);
        $canFaltas = DisciplinaryWorkflow::roleCan($roleId, 'view');
        $canManageFaltas = DisciplinaryWorkflow::roleCan($roleId, 'manage');
        $canLlamados = in_array($roleId, [1, 2, 7, 9, 10, 11, 12, 13], true);
        $canPersonal = in_array($roleId, [1, 2, 12], true);
        $canGestacion = in_array($roleId, [1, 12], true);
        $isFullAdmin = in_array($roleId, [1, 12], true);

        $viewMode = match (true) {
            $isFullAdmin => 'admin',
            $roleId === 2 => 'gh',
            $roleId === 5 => 'gerencia',
            in_array($roleId, [3, 11, 13], true) => 'sst',
            in_array($roleId, [4, 10], true) => 'jefe',
            default => 'gestor',
        };

        $data = [
            'user' => $user,
            'roleId' => $roleId,
            'roleName' => $roleName,
            'viewMode' => $viewMode,
            'fechaHoy' => $fechaHoy,
            'saludo' => $saludo,
            'canRevision' => $canRevision,
            'canFaltas' => $canFaltas,
            'canManageFaltas' => $canManageFaltas,
            'canLlamados' => $canLlamados,
            'canPersonal' => $canPersonal,
            'canGestacion' => $canGestacion,
            'heroSubtitle' => '',
            'heroCta' => null,
            'heroQuickLinks' => [],
            'heroRing' => null,
            'mainPanel' => null,
            'priorityTitle' => 'Prioridades de hoy',
            'prioritySub' => 'Vencimientos y acciones urgentes',
            'priorities' => [],
            'bottomCards' => [],
            'gestorCards' => [],
        ];

        $revColumns = [
            'id', 'estado', 'status', 'cedula', 'nombre_trabajador', 'cargo',
            'fecha_vencimiento', 'asignado_gh', 'gh_firma', 'gh_fecha',
            'jefe', 'jefe_firma', 'jefe_fecha',
            'asignado_sst', 'sst_firma', 'sst_fecha',
            'asignado_gerencia', 'fecha_gerencia', 'gerencia_cumple',
            'created_at', 'updated_at',
        ];

        switch ($viewMode) {
            case 'admin':
                $revisiones = RevisionDesempeno::query()
                    ->with('otrosisActivos:id,revision_desempeno_id,activo')
                    ->where('status', '!=', 0)
                    ->get($revColumns);

                $etapas = ['gh' => 0, 'jefe' => 0, 'sst' => 0, 'gerencia' => 0, 'terminado' => 0];
                $cerradasMes = 0;
                $listosOtrosi = 0;
                $porVencerRev = 0;

                foreach ($revisiones as $rev) {
                    $etapa = $rev->etapaActual();
                    $etapas[$etapa] = ($etapas[$etapa] ?? 0) + 1;

                    if ($etapa === RevisionDesempeno::ESTADO_TERMINADO) {
                        $fechaCierre = $rev->fecha_gerencia ? Carbon::parse($rev->fecha_gerencia) : $rev->updated_at;
                        if ($fechaCierre && $fechaCierre->betweenIncluded($inicioMes, $finMes)) {
                            $cerradasMes++;
                        }
                        if ($rev->puedeGenerarOtrosi() && $rev->otrosisActivos->isEmpty()) {
                            $listosOtrosi++;
                        }
                    } elseif ($rev->fecha_vencimiento) {
                        $venc = Carbon::parse($rev->fecha_vencimiento);
                        if ($venc->betweenIncluded($hoy, $hoy->copy()->addDays(15))) {
                            $porVencerRev++;
                        }
                    }
                }

                $abiertas = $etapas['gh'] + $etapas['jefe'] + $etapas['sst'] + $etapas['gerencia'];
                $totalBaseMes = max(0, $cerradasMes + $abiertas);
                $pctMes = $totalBaseMes > 0 ? (int) round(($cerradasMes / $totalBaseMes) * 100) : 0;

                $data['heroSubtitle'] = 'Resumen ejecutivo de los módulos habilitados para tu cuenta. Todo organizado por prioridad y sin ruido.';
                $data['heroCta'] = ['label' => 'Nueva Revisión', 'url' => route('revision_desempeno.create')];
                $data['heroQuickLinks'] = [
                    ['label' => '+ Falta', 'url' => route('faltas_disciplinarias.create')],
                    ['label' => '+ Llamado', 'url' => route('llamados_atencion.create')],
                    ['label' => 'Reportes PDF', 'url' => route('revision_desempeno.reporte')],
                ];
                $data['heroRing'] = [
                    'pct' => $pctMes,
                    'eyebrow' => 'Avance del mes',
                    'main' => $abiertas === 1 ? '1 abierta' : "{$abiertas} abiertas",
                    'sub' => "{$cerradasMes} cerradas este mes" . ($porVencerRev > 0 ? " · {$porVencerRev} vencen en ≤15d" : ''),
                    'aria' => "Avance mensual de revisiones: {$pctMes} por ciento. {$cerradasMes} cerradas este mes y {$abiertas} abiertas.",
                ];

                $data['mainPanel'] = [
                    'type' => 'pipeline',
                    'title' => 'Flujo de Revisión de Desempeño',
                    'sub' => 'Haz clic en una etapa para abrir la bandeja filtrada.',
                    'allUrl' => route('revision_desempeno.index'),
                    'allLabel' => 'Ver todas',
                    'stages' => [
                        ['label' => 'GH', 'count' => $etapas['gh'], 'color' => '#278342', 'url' => route('revision_desempeno.index', ['etapa' => 'gh']), 'highlight' => false],
                        ['label' => 'Jefatura', 'count' => $etapas['jefe'], 'color' => '#1e6b35', 'url' => route('revision_desempeno.index', ['etapa' => 'jefe']), 'highlight' => false],
                        ['label' => 'SST', 'count' => $etapas['sst'], 'color' => '#0ea5e9', 'url' => route('revision_desempeno.index', ['etapa' => 'sst']), 'highlight' => false],
                        ['label' => 'Gerencia', 'count' => $etapas['gerencia'], 'color' => '#14b8a6', 'url' => route('revision_desempeno.index', ['etapa' => 'gerencia']), 'highlight' => false],
                        ['label' => 'Cerradas', 'count' => $cerradasMes, 'color' => '#175229', 'url' => route('revision_desempeno.index', ['vista' => 'terminadas']), 'highlight' => true],
                    ],
                    'banner' => $listosOtrosi > 0 ? [
                        'count' => $listosOtrosi,
                        'text' => $listosOtrosi === 1
                            ? 'Revisión terminada en "Sí cumple" lista para generar Otrosí.'
                            : 'Revisiones terminadas en "Sí cumple" listas para generar Otrosí.',
                        'url' => route('revision_desempeno.index', ['vista' => 'terminadas', 'cumple' => 'si']),
                        'btn' => 'Gestionar',
                    ] : null,
                ];

                $data['priorityTitle'] = 'Prioridades de hoy';
                $data['prioritySub'] = 'Vencimientos y acciones urgentes';
                $data['priorities'] = $this->buildAdminOrGhPriorities($hoy, $inicioMes, $limite30Dias, true, $userId);

                $data['bottomCards'] = [
                    $this->buildDisciplinaryCard(),
                    $this->buildContractsCard($hoy, $inicioMes, $finMes, $limite30Dias),
                    $this->buildWellnessCard(),
                ];
                break;

            case 'gh':
                $revisiones = RevisionDesempeno::query()
                    ->with('otrosisActivos:id,revision_desempeno_id,activo')
                    ->where('status', '!=', 0)
                    ->where(function ($q) use ($userId) {
                        $q->where('asignado_gh', $userId)
                            ->orWhere('jefe', $userId)
                            ->orWhere('estado', RevisionDesempeno::ESTADO_TERMINADO)
                            ->orWhereIn('gerencia_cumple', ['Si', 'si', 'Sí', 'sí', 'No', 'no']);
                    })
                    ->get($revColumns);

                $ghMias = 0;
                $jefeMias = 0;
                $cerradasMes = 0;
                $procesadasGhMes = 0;
                $listosOtrosi = 0;
                $ghPendientes = collect();

                foreach ($revisiones as $rev) {
                    $etapa = $rev->etapaActual();

                    if (
                        $rev->asignado_gh == $userId
                        && $rev->etapaPendiente(RevisionDesempeno::ESTADO_GH)
                    ) {
                        $ghMias++;
                        $ghPendientes->push($rev);
                    }

                    if (
                        $rev->jefe == $userId
                        && $rev->etapaPendiente(RevisionDesempeno::ESTADO_JEFE)
                    ) {
                        $jefeMias++;
                    }

                    if ($rev->asignado_gh == $userId && $rev->gh_fecha) {
                        $fGh = Carbon::parse($rev->gh_fecha);
                        if ($fGh->betweenIncluded($inicioMes, $finMes)) {
                            $procesadasGhMes++;
                        }
                    }

                    if ($etapa === RevisionDesempeno::ESTADO_TERMINADO) {
                        $fechaCierre = $rev->fecha_gerencia ? Carbon::parse($rev->fecha_gerencia) : $rev->updated_at;
                        if ($fechaCierre && $fechaCierre->betweenIncluded($inicioMes, $finMes)) {
                            $cerradasMes++;
                        }
                        if ($rev->puedeGenerarOtrosi() && $rev->otrosisActivos->isEmpty()) {
                            $listosOtrosi++;
                        }
                    }
                }

                $baseGh = $procesadasGhMes + $ghMias;
                $pctGh = $baseGh > 0 ? (int) round(($procesadasGhMes / $baseGh) * 100) : 100;

                $data['heroSubtitle'] = 'Tu avance operativo en revisiones de etapa GH y seguimiento disciplinario permitido para tu perfil.';
                $data['heroCta'] = ['label' => 'Nueva Revisión', 'url' => route('revision_desempeno.create')];
                $data['heroQuickLinks'] = [
                    ['label' => 'Bandeja GH', 'url' => route('revision_desempeno.index', ['etapa' => 'gh'])],
                    ['label' => '+ Falta', 'url' => route('faltas_disciplinarias.create')],
                    ['label' => '+ Llamado', 'url' => route('llamados_atencion.create')],
                ];
                $data['heroRing'] = [
                    'pct' => $pctGh,
                    'eyebrow' => 'Bandeja GH al día',
                    'main' => $ghMias === 1 ? '1 pendiente' : "{$ghMias} pendientes",
                    'sub' => "{$procesadasGhMes} procesadas este mes en tu etapa",
                    'aria' => "Bandeja de Gestión Humana: {$pctGh} por ciento. {$ghMias} pendientes y {$procesadasGhMes} procesadas este mes.",
                ];

                $data['mainPanel'] = [
                    'type' => 'pipeline',
                    'title' => 'Estado de tus revisiones',
                    'sub' => 'Enfoque directo en lo visible para tu rol de Gestión Humana.',
                    'allUrl' => route('revision_desempeno.index'),
                    'allLabel' => 'Ver bandeja',
                    'stages' => [
                        ['label' => 'En GH (tuyas)', 'count' => $ghMias, 'color' => '#175229', 'url' => route('revision_desempeno.index', ['etapa' => 'gh']), 'highlight' => true],
                        ['label' => 'Jefatura (tuyas)', 'count' => $jefeMias, 'color' => '#278342', 'url' => route('revision_desempeno.index', ['etapa' => 'jefe']), 'highlight' => false],
                        ['label' => 'Listas Otrosí', 'count' => $listosOtrosi, 'color' => '#14b8a6', 'url' => route('revision_desempeno.index', ['vista' => 'terminadas', 'cumple' => 'si']), 'highlight' => false],
                        ['label' => 'Cerradas (mes)', 'count' => $cerradasMes, 'color' => '#0ea5e9', 'url' => route('revision_desempeno.index', ['vista' => 'terminadas']), 'highlight' => false],
                    ],
                    'banner' => $listosOtrosi > 0 ? [
                        'count' => $listosOtrosi,
                        'text' => $listosOtrosi === 1
                            ? 'Revisión aprobada lista para emitir Otrosí.'
                            : 'Revisiones aprobadas listas para emitir Otrosí.',
                        'url' => route('revision_desempeno.index', ['vista' => 'terminadas', 'cumple' => 'si']),
                        'btn' => 'Generar',
                    ] : null,
                ];

                $data['priorityTitle'] = 'Para gestionar hoy';
                $data['prioritySub'] = 'Solo módulos con permiso de GH';
                $data['priorities'] = $this->buildAdminOrGhPriorities($hoy, $inicioMes, $limite30Dias, false, $userId, $ghPendientes);

                $data['bottomCards'] = [
                    $this->buildDisciplinaryCard(),
                    $this->buildContractsCard($hoy, $inicioMes, $finMes, $limite30Dias, true),
                ];
                break;

            case 'sst':
            case 'jefe':
                $isSst = $viewMode === 'sst';
                $includeJefeToo = $roleId === 13;

                $revisiones = RevisionDesempeno::query()
                    ->where('status', '!=', 0)
                    ->where(function ($q) use ($userId, $isSst, $includeJefeToo) {
                        if ($isSst) {
                            $q->where('asignado_sst', $userId);
                            if ($includeJefeToo) {
                                $q->orWhere('jefe', $userId);
                            }
                        } else {
                            $q->where('jefe', $userId);
                        }
                    })
                    ->get($revColumns);

                $months = $this->initLastSixMonths($hoy);
                $pendientesList = collect();
                $completadasRecientes = 0;
                $completadasMes = 0;
                $masDe5Dias = 0;

                foreach ($revisiones as $rev) {
                    $esMiPendiente = (
                        $isSst
                        && (int) $rev->asignado_sst === $userId
                        && $rev->etapaPendiente(RevisionDesempeno::ESTADO_SST)
                    ) || (
                        (!$isSst || $includeJefeToo)
                        && (int) $rev->jefe === $userId
                        && $rev->etapaPendiente(RevisionDesempeno::ESTADO_JEFE)
                    );

                    if ($esMiPendiente) {
                        $pendientesList->push($rev);
                        if ($rev->updated_at && Carbon::parse($rev->updated_at)->diffInDays($hoy) >= 5) {
                            $masDe5Dias++;
                        }
                        continue;
                    }

                    $fechaHecho = null;
                    if ($isSst && (int) $rev->asignado_sst === $userId && $rev->sst_fecha) {
                        $fechaHecho = Carbon::parse($rev->sst_fecha);
                    } elseif ((!$isSst || $includeJefeToo) && (int) $rev->jefe === $userId && $rev->jefe_fecha) {
                        $fechaHecho = Carbon::parse($rev->jefe_fecha);
                    }

                    if ($fechaHecho) {
                        $completadasRecientes++;
                        if ($fechaHecho->betweenIncluded($inicioMes, $finMes)) {
                            $completadasMes++;
                        }
                        $key = $fechaHecho->format('Y-m');
                        if (isset($months[$key])) {
                            $months[$key]['value']++;
                        }
                    }
                }

                $pendientesCount = $pendientesList->count();
                $denom = $completadasRecientes + $pendientesCount;
                $pct = $denom > 0 ? (int) round(($completadasRecientes / $denom) * 100) : 100;

                $stageFilter = $isSst ? 'sst' : 'jefe';
                $ctaUrl = route('revision_desempeno.index', ['etapa' => $stageFilter]);

                $data['heroSubtitle'] = $isSst
                    ? 'Vista enfocada únicamente en tus validaciones SG-SST y reportes permitidos.'
                    : 'Aquí solo aparecen las evaluaciones asignadas a tu firma y tus accesos de reporte.';
                $data['heroCta'] = [
                    'label' => $isSst ? 'Abrir bandeja SST' : 'Evaluar pendientes',
                    'url' => $ctaUrl,
                ];
                $quickLinks = [];
                if ($canFaltas) {
                    $quickLinks[] = ['label' => '+ Reportar Falta', 'url' => route('faltas_disciplinarias.create')];
                }
                if ($canLlamados) {
                    $quickLinks[] = ['label' => '+ Llamado', 'url' => route('llamados_atencion.create')];
                }
                $data['heroQuickLinks'] = $quickLinks;
                $data['heroRing'] = [
                    'pct' => $pct,
                    'eyebrow' => $isSst ? 'Validaciones al día' : 'Avance de tu equipo',
                    'main' => $pendientesCount === 1 ? '1 pendiente' : "{$pendientesCount} pendientes",
                    'sub' => "{$completadasRecientes} completadas",
                    'aria' => "Progreso de revisiones asignadas: {$pct} por ciento. {$pendientesCount} pendientes y {$completadasRecientes} completadas.",
                ];

                $data['mainPanel'] = [
                    'type' => 'sparkline',
                    'title' => $isSst ? 'Tus validaciones SG-SST' : 'Tu actividad de evaluaciones',
                    'sub' => 'Solo registros asignados a tu usuario (últimos 6 meses). Sin datos de otras áreas.',
                    'bars' => array_values($months),
                    'pills' => [
                        ['label' => 'Por atender', 'value' => $pendientesCount, 'tone' => 'emerald'],
                        ['label' => 'Completadas (mes)', 'value' => $completadasMes, 'tone' => 'sky'],
                        ['label' => '≥ 5 días en espera', 'value' => $masDe5Dias, 'tone' => $masDe5Dias > 0 ? 'amber' : 'teal'],
                    ],
                ];

                $data['priorityTitle'] = $isSst ? 'Revisiones en tu bandeja' : 'Esperando tu evaluación';
                $data['prioritySub'] = $isSst ? 'Pendientes de concepto SG-SST y hábitos' : 'Colaboradores asignados a tu jefatura';
                $data['priorities'] = $pendientesList
                    ->sortBy(fn ($rev) => $rev->fecha_vencimiento ?? $rev->created_at)
                    ->take(4)
                    ->map(function (RevisionDesempeno $rev) use ($hoy, $isSst, $userId) {
                        $etapa = (
                            $isSst
                            && (int) $rev->asignado_sst === $userId
                            && $rev->etapaPendiente(RevisionDesempeno::ESTADO_SST)
                        ) ? RevisionDesempeno::ESTADO_SST
                            : RevisionDesempeno::ESTADO_JEFE;
                        $dias = $rev->updated_at ? (int) Carbon::parse($rev->updated_at)->diffInDays($hoy) : 0;
                        $tag = $rev->fecha_vencimiento
                            ? 'Vence ' . Carbon::parse($rev->fecha_vencimiento)->format('d/m')
                            : ($dias === 0 ? 'Hoy' : "{$dias} d");
                        $tone = $dias >= 5 ? 'amber' : ($dias === 0 ? 'sky' : 'emerald');
                        $etapaUrl = route('revision_desempeno.index', ['etapa' => $etapa, 'search' => $rev->cedula]);

                        return [
                            'dot' => $tone,
                            'tag' => $tag,
                            'pill' => $tone,
                            'title' => ($rev->nombre_trabajador ?: "Revisión #{$rev->id}"),
                            'meta' => ($rev->cargo ?: "Cédula {$rev->cedula}") . " · Etapa " . ($etapa === 'sst' ? 'SST' : 'Jefatura'),
                            'btn' => $etapa === 'sst' ? 'Validar' : 'Evaluar',
                            'btnAria' => ($etapa === 'sst' ? 'Validar' : 'Evaluar') . ' revisión de ' . ($rev->nombre_trabajador ?: $rev->id),
                            'url' => $etapaUrl,
                        ];
                    })
                    ->values()
                    ->all();

                $actionCards = [];
                if ($canFaltas) {
                    $actionCards[] = [
                        'type' => 'action',
                        'icon' => 'alert',
                        'title' => $isSst ? 'Reportar falta en SST' : 'Reportar falta disciplinaria',
                        'desc' => 'Registra una novedad laboral de forma directa. No verás procesos de otros responsables.',
                        'url' => route('faltas_disciplinarias.create'),
                        'cta' => 'Abrir formulario',
                    ];
                }
                if ($canLlamados) {
                    $actionCards[] = [
                        'type' => 'action',
                        'icon' => 'bell',
                        'title' => $isSst ? 'Llamado preventivo' : 'Llamado de atención',
                        'desc' => 'Emite un llamado o recordatorio documentado para un colaborador.',
                        'url' => route('llamados_atencion.create'),
                        'cta' => 'Crear llamado',
                    ];
                }
                $data['bottomCards'] = $actionCards;
                break;

            case 'gerencia':
                $revisiones = RevisionDesempeno::query()
                    ->where('status', '!=', 0)
                    ->get($revColumns);

                $pendientesGerencia = collect();
                $cerradasMes = 0;
                $siCumple = 0;
                $noCumple = 0;
                $diasSum = 0;
                $diasCount = 0;

                foreach ($revisiones as $rev) {
                    $etapa = $rev->etapaActual();

                    if ($etapa === RevisionDesempeno::ESTADO_GERENCIA) {
                        $pendientesGerencia->push($rev);
                        continue;
                    }

                    if ($etapa === RevisionDesempeno::ESTADO_TERMINADO) {
                        $fechaCierre = $rev->fecha_gerencia ? Carbon::parse($rev->fecha_gerencia) : null;
                        if ($fechaCierre && $fechaCierre->betweenIncluded($inicioMes, $finMes)) {
                            $cerradasMes++;
                            $norm = $rev->gerenciaCumpleNormalizado();
                            if ($norm === 'si') {
                                $siCumple++;
                            } elseif ($norm === 'no') {
                                $noCumple++;
                            }
                            if ($rev->created_at) {
                                $diasSum += max(0, Carbon::parse($rev->created_at)->diffInDays($fechaCierre));
                                $diasCount++;
                            }
                        }
                    }
                }

                $pendCount = $pendientesGerencia->count();
                $totalDecisiones = $siCumple + $noCumple;
                $approvalPct = $totalDecisiones > 0 ? (int) round(($siCumple / $totalDecisiones) * 100) : 0;
                $baseGer = $cerradasMes + $pendCount;
                $pctGer = $baseGer > 0 ? (int) round(($cerradasMes / $baseGer) * 100) : 100;
                $avgDays = $diasCount > 0 ? number_format($diasSum / $diasCount, 1, ',', '.') . ' d' : '—';

                $data['heroSubtitle'] = 'Vista ejecutiva limpia: revisiones listas para tu decisión final e indicadores de aprobación.';
                $data['heroCta'] = ['label' => 'Revisar pendientes', 'url' => route('revision_desempeno.index', ['etapa' => 'gerencia'])];
                $data['heroRing'] = [
                    'pct' => $pctGer,
                    'eyebrow' => 'Decisiones del mes',
                    'main' => $pendCount === 1 ? '1 por aprobar' : "{$pendCount} por aprobar",
                    'sub' => "{$cerradasMes} decisiones cerradas este mes",
                    'aria' => "Decisiones de Gerencia: {$pctGer} por ciento. {$pendCount} por aprobar y {$cerradasMes} cerradas este mes.",
                ];

                $data['mainPanel'] = [
                    'type' => 'executive',
                    'title' => 'Resultado de evaluaciones cerradas',
                    'sub' => 'Proporción de decisiones finales de Gerencia en el mes actual.',
                    'approvalPct' => $approvalPct,
                    'siCumple' => $siCumple,
                    'noCumple' => $noCumple,
                    'avgDays' => $avgDays,
                ];

                $data['priorityTitle'] = 'Listas para tu aprobación';
                $data['prioritySub'] = 'GH, Jefe y SST ya completaron estas revisiones';
                $data['priorities'] = $pendientesGerencia
                    ->sortBy(fn ($rev) => $rev->fecha_vencimiento ?? $rev->created_at)
                    ->take(4)
                    ->map(function (RevisionDesempeno $rev) use ($hoy) {
                        $diasRest = $rev->fecha_vencimiento ? (int) $hoy->diffInDays(Carbon::parse($rev->fecha_vencimiento), false) : null;
                        $tone = ($diasRest !== null && $diasRest <= 10) ? 'amber' : 'emerald';
                        $tag = $diasRest !== null
                            ? ($diasRest < 0 ? 'Vencida' : "{$diasRest} d")
                            : 'Pendiente';

                        return [
                            'dot' => $tone,
                            'tag' => $tag,
                            'pill' => $tone,
                            'title' => $rev->nombre_trabajador ?: "Revisión #{$rev->id}",
                            'meta' => ($rev->cargo ?: "Cédula {$rev->cedula}") . ' · Lista para concepto Sí / No cumple',
                            'btn' => 'Decidir',
                            'btnAria' => 'Decidir revisión de ' . ($rev->nombre_trabajador ?: $rev->id),
                            'url' => route('revision_desempeno.index', ['etapa' => 'gerencia', 'search' => $rev->cedula]),
                        ];
                    })
                    ->values()
                    ->all();
                break;

            default: // gestor (sin cifras globales ni listados sensibles)
                $data['heroSubtitle'] = 'Accede en un clic a los formularios habilitados para tu rol, sin visualizar datos sensibles ni listados ajenos.';
                $gestorCards = [];

                if ($canFaltas) {
                    $gestorCards[] = [
                        'icon' => 'alert',
                        'badge' => 'Registro directo',
                        'pill' => 'amber',
                        'title' => 'Reportar Falta Disciplinaria',
                        'desc' => 'Registra los hechos, fecha y evidencia para que Gestión Humana inicie el seguimiento correspondiente.',
                        'url' => route('faltas_disciplinarias.create'),
                        'cta' => 'Abrir formulario',
                    ];
                }

                if ($canLlamados) {
                    $gestorCards[] = [
                        'icon' => 'bell',
                        'badge' => 'Registro directo',
                        'pill' => 'sky',
                        'title' => 'Crear Llamado de Atención',
                        'desc' => 'Emite un llamado o recordatorio documentado asociado al trabajador y la labor realizada.',
                        'url' => route('llamados_atencion.create'),
                        'cta' => 'Crear llamado',
                    ];
                }

                if ($canRevision) {
                    $gestorCards[] = [
                        'icon' => 'clipboard',
                        'badge' => 'Consulta',
                        'pill' => 'emerald',
                        'title' => 'Revisión de Desempeño',
                        'desc' => 'Accede a las revisiones habilitadas para tu perfil.',
                        'url' => route('revision_desempeno.index'),
                        'cta' => 'Abrir módulo',
                    ];
                }

                $gestorCards[] = [
                    'icon' => 'user',
                    'badge' => 'Personal',
                    'pill' => 'teal',
                    'title' => 'Mi perfil laboral',
                    'desc' => 'Consulta tu información registrada en el sistema.',
                    'url' => route('empleado.perfil'),
                    'cta' => 'Ver mi perfil',
                ];

                $data['gestorCards'] = $gestorCards;
                $data['heroCta'] = [
                    'label' => $gestorCards[0]['cta'] ?? 'Mi perfil',
                    'url' => $gestorCards[0]['url'] ?? route('empleado.perfil'),
                ];
                break;
        }

        return view('dashboard', $data);
    }

    private function buildAdminOrGhPriorities(
        Carbon $hoy,
        Carbon $inicioMes,
        Carbon $limite30Dias,
        bool $isAdmin,
        int $userId,
        ?Collection $ghPendientes = null
    ): array {
        $items = [];

        if (!$isAdmin && $ghPendientes && $ghPendientes->isNotEmpty()) {
            $rev = $ghPendientes->sortBy(fn ($r) => $r->fecha_vencimiento ?? $r->created_at)->first();
            $items[] = [
                'dot' => 'emerald',
                'tag' => 'GH',
                'pill' => 'emerald',
                'title' => 'Revisión · ' . ($rev->nombre_trabajador ?: "#{$rev->id}"),
                'meta' => $rev->fecha_vencimiento
                    ? 'Vence contrato el ' . Carbon::parse($rev->fecha_vencimiento)->format('d/m/Y')
                    : 'Pendiente de diligenciamiento GH',
                'btn' => 'Diligenciar',
                'btnAria' => 'Diligenciar revisión de ' . ($rev->nombre_trabajador ?: $rev->id),
                'url' => route('revision_desempeno.index', ['etapa' => 'gh', 'search' => $rev->cedula]),
            ];
        }

        // Apelación más próxima a vencer
        $apelacion = FaltaDisciplinaria::query()
            ->where('estado', 5)
            ->orderByRaw('CASE WHEN fecha_limite_apelacion IS NULL THEN 1 ELSE 0 END, fecha_limite_apelacion ASC')
            ->first(['id', 'codigo', 'nombre_trabajador', 'fecha_limite_apelacion']);

        if ($apelacion) {
            $tag = $apelacion->fecha_limite_apelacion
                ? 'Vence ' . Carbon::parse($apelacion->fecha_limite_apelacion)->format('d/m')
                : 'Apelación';
            $items[] = [
                'dot' => 'rose',
                'tag' => $tag,
                'pill' => 'rose',
                'title' => 'Falta ' . ($apelacion->codigo ?: "#{$apelacion->id}") . ' · ' . $apelacion->nombre_trabajador,
                'meta' => 'Proceso disciplinario en revisión de apelación',
                'btn' => 'Revisar',
                'btnAria' => 'Revisar apelación de ' . $apelacion->nombre_trabajador,
                'url' => route('faltas_disciplinarias.proceso.index', $apelacion->id),
            ];
        }

        // En descargos (priorizando citación próxima)
        $citacion = FaltaDisciplinaria::query()
            ->where('estado', 2)
            ->orderByRaw('CASE WHEN fecha_citacion IS NULL THEN 1 ELSE 0 END, fecha_citacion ASC')
            ->first(['id', 'codigo', 'nombre_trabajador', 'fecha_citacion', 'hora_citacion']);

        if ($citacion) {
            if ($citacion->fecha_citacion) {
                $fechaC = Carbon::parse($citacion->fecha_citacion);
                $tag = $fechaC->isToday() ? 'Hoy' : ($fechaC->isTomorrow() ? 'Mañana' : $fechaC->format('d/m'));
                $meta = ($citacion->codigo ?: "Falta #{$citacion->id}") . ($citacion->hora_citacion ? " · {$citacion->hora_citacion}" : ' · Citación programada');
            } else {
                $tag = 'Descargos';
                $meta = ($citacion->codigo ?: "Falta #{$citacion->id}") . ' · Proceso en etapa de descargos';
            }
            $items[] = [
                'dot' => 'sky',
                'tag' => $tag,
                'pill' => 'sky',
                'title' => 'Descargos · ' . $citacion->nombre_trabajador,
                'meta' => $meta,
                'btn' => 'Abrir',
                'btnAria' => 'Abrir descargos de ' . $citacion->nombre_trabajador,
                'url' => route('faltas_disciplinarias.proceso.index', $citacion->id),
            ];
        }

        // Prórroga por vencer
        $prorroga = Prorroga::query()
            ->where('estado', 1)
            ->whereDate('vence_prorroga', '>=', $hoy->toDateString())
            ->whereDate('vence_prorroga', '<=', $limite30Dias->toDateString())
            ->orderBy('vence_prorroga')
            ->first(['id', 'codigo', 'cedula', 'vence_prorroga', 'preaviso']);

        if ($prorroga) {
            $dias = (int) $hoy->diffInDays(Carbon::parse($prorroga->vence_prorroga), false);
            $sinPreaviso = empty($prorroga->preaviso) || mb_strtolower(trim((string) $prorroga->preaviso)) === 'no';
            $items[] = [
                'dot' => 'amber',
                'tag' => "{$dias} d",
                'pill' => 'amber',
                'title' => 'Prórroga ' . ($prorroga->codigo ?: "#{$prorroga->id}") . ($sinPreaviso ? ' sin preaviso' : ''),
                'meta' => 'Cédula ' . $prorroga->cedula . ' · Vence ' . Carbon::parse($prorroga->vence_prorroga)->format('d/m/Y'),
                'btn' => 'Ver',
                'btnAria' => 'Ver prórroga ' . ($prorroga->codigo ?: $prorroga->id),
                'url' => route('prorrogas.index', ['vencimiento' => 'por_vencer']),
            ];
        }

        // Primera decisión / por tomar decisión
        if (count($items) < 4) {
            $decision = FaltaDisciplinaria::query()
                ->whereIn('estado', [3, 4])
                ->orderByDesc('estado')
                ->orderBy('updated_at')
                ->first(['id', 'codigo', 'nombre_trabajador', 'estado']);

            if ($decision) {
                $esPrimera = (int) $decision->estado === 4;
                $items[] = [
                    'dot' => 'teal',
                    'tag' => $esPrimera ? 'Decisión 1ª' : 'Decisión',
                    'pill' => 'teal',
                    'title' => ($decision->codigo ?: "Falta #{$decision->id}") . ' · ' . $decision->nombre_trabajador,
                    'meta' => $esPrimera ? 'Primera decisión pendiente de cierre/apelación' : 'Pendiente por tomar decisión',
                    'btn' => 'Revisar',
                    'btnAria' => 'Revisar decisión de ' . $decision->nombre_trabajador,
                    'url' => route('faltas_disciplinarias.proceso.index', $decision->id),
                ];
            }
        }

        // Llamado pendiente de recibido
        if (count($items) < 4) {
            $llamado = LlamadoAtencion::query()
                ->where('estado', 3)
                ->orderBy('fecha_notificacion')
                ->first(['id', 'codigo', 'trabajador', 'fecha_notificacion']);

            if ($llamado) {
                $items[] = [
                    'dot' => 'teal',
                    'tag' => 'Recibido',
                    'pill' => 'teal',
                    'title' => 'Llamado ' . ($llamado->codigo ?: "#{$llamado->id}") . ' sin PDF',
                    'meta' => ($llamado->trabajador ?: 'Trabajador') . ' · Pendiente firma de recibido',
                    'btn' => 'Cargar',
                    'btnAria' => 'Cargar recibido del llamado ' . ($llamado->codigo ?: $llamado->id),
                    'url' => route('llamados_atencion.index', ['estado' => 3]),
                ];
            }
        }

        // Falta por gestionar más reciente (si aún quedan espacios)
        if (count($items) < 4) {
            $porGestionarCount = FaltaDisciplinaria::query()->where('estado', 1)->count();
            if ($porGestionarCount > 0) {
                $items[] = [
                    'dot' => 'amber',
                    'tag' => (string) $porGestionarCount,
                    'pill' => 'amber',
                    'title' => $porGestionarCount === 1
                        ? '1 falta por gestionar'
                        : "{$porGestionarCount} faltas por gestionar",
                    'meta' => 'Reportes registrados pendientes de iniciar trámite',
                    'btn' => 'Ver',
                    'btnAria' => 'Ver faltas por gestionar',
                    'url' => route('faltas_disciplinarias.index', ['estado' => 1]),
                ];
            }
        }

        return array_slice($items, 0, 4);
    }

    private function buildDisciplinaryCard(): array
    {
        $counts = FaltaDisciplinaria::query()
            ->whereIn('estado', [1, 2, 3, 4, 5])
            ->select('estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $porGestionar = (int) ($counts[1] ?? 0);
        $enDescargos = (int) ($counts[2] ?? 0);
        $enDecision = (int) (($counts[3] ?? 0) + ($counts[4] ?? 0));
        $enApelacion = (int) ($counts[5] ?? 0);
        $totalActivos = $porGestionar + $enDescargos + $enDecision + $enApelacion;

        return [
            'type' => 'segmented',
            'title' => 'Disciplinarios activos',
            'sub' => 'Distribución por estado actual',
            'badge' => $totalActivos === 1 ? '1 caso' : "{$totalActivos} casos",
            'pill' => 'amber',
            'total' => $totalActivos,
            'segments' => [
                ['label' => 'Por gestionar', 'value' => $porGestionar, 'color' => '#f59e0b'],
                ['label' => 'Descargos', 'value' => $enDescargos, 'color' => '#0ea5e9'],
                ['label' => 'Decisión', 'value' => $enDecision, 'color' => '#14b8a6'],
                ['label' => 'Apelación', 'value' => $enApelacion, 'color' => '#e11d48'],
            ],
            'url' => route('faltas_disciplinarias.index'),
            'cta' => 'Ir a zona disciplinaria',
        ];
    }

    private function buildContractsCard(
        Carbon $hoy,
        Carbon $inicioMes,
        Carbon $finMes,
        Carbon $limite30Dias,
        bool $includeLlamados = false
    ): array {
        $prorrogas30 = Prorroga::query()
            ->where('estado', 1)
            ->whereDate('vence_prorroga', '>=', $hoy->toDateString())
            ->whereDate('vence_prorroga', '<=', $limite30Dias->toDateString())
            ->count();

        $otrosisMes = Otrosi::query()
            ->where('activo', 1)
            ->whereBetween('fecha_renovacion', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->count();

        $inasistenciasDias = (int) inasistencia::query()
            ->where('estado', 1)
            ->whereBetween('fecha_inicio', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->sum('total_dias');

        if ($includeLlamados) {
            $llamadosPendientes = LlamadoAtencion::query()->where('estado', 3)->count();
            return [
                'type' => 'metrics',
                'title' => 'Llamados y contratos',
                'sub' => 'Resumen operativo del mes',
                'badge' => 'Seguimiento',
                'pill' => 'sky',
                'items' => [
                    ['label' => 'Sin recibido', 'value' => (string) $llamadosPendientes, 'note' => 'Llamados PDF'],
                    ['label' => 'Prórrogas ≤30d', 'value' => (string) $prorrogas30, 'note' => 'Por revisar'],
                    ['label' => 'Otrosí (mes)', 'value' => (string) $otrosisMes, 'note' => 'Emitidos'],
                    ['label' => 'Inasistencias', 'value' => "{$inasistenciasDias}d", 'note' => 'Este mes'],
                ],
                'url' => route('prorrogas.index'),
                'cta' => 'Ver contratos y llamados',
            ];
        }

        $suspensionesDias = (int) Suspension::query()
            ->where('estado', 1)
            ->whereBetween('fecha_inicio', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->sum('total_dias');

        return [
            'type' => 'metrics',
            'title' => 'Contratos y ausentismo',
            'sub' => 'Resumen operativo del mes',
            'badge' => 'Este mes',
            'pill' => 'teal',
            'items' => [
                ['label' => 'Prórrogas ≤30d', 'value' => (string) $prorrogas30, 'note' => 'Por vencer'],
                ['label' => 'Otrosí emitidos', 'value' => (string) $otrosisMes, 'note' => 'Este mes'],
                ['label' => 'Inasistencias', 'value' => "{$inasistenciasDias}d", 'note' => 'Días mes'],
                ['label' => 'Suspensiones', 'value' => "{$suspensionesDias}d", 'note' => 'Días mes'],
            ],
            'url' => route('prorrogas.index'),
            'cta' => 'Ver novedades y prórrogas',
        ];
    }

    private function buildWellnessCard(): array
    {
        $empleadosActivos = Empleado::query()->where('estado', 1)->count();
        $enGestacion = EstadoGestacion::query()->where('activo', 1)->where('caso', 'EN PROCESO')->count();
        $nacidos = EstadoGestacion::query()->where('caso', 'NACIO')->count();

        return [
            'type' => 'wellness',
            'title' => 'Personal y bienestar',
            'sub' => 'Plantilla activa y Zona Gestación',
            'badge' => 'Al día',
            'pill' => 'emerald',
            'big' => number_format($empleadosActivos, 0, ',', '.'),
            'bigLabel' => 'empleados activos',
            'chip1' => "{$enGestacion} en gestación activa",
            'chip2' => "{$nacidos} nacimientos reg.",
            'url' => route('empleados.index'),
            'cta' => 'Abrir Empleados y Gestación',
        ];
    }

    private function initLastSixMonths(Carbon $hoy): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $d = $hoy->copy()->startOfMonth()->subMonths($i);
            $months[$d->format('Y-m')] = [
                'label' => ucfirst(mb_substr($d->locale('es')->translatedFormat('M'), 0, 3)),
                'value' => 0,
                'current' => $i === 0,
            ];
        }
        return $months;
    }
}
