@php
    $roleId = (int) (auth()->user()->role_id ?? 0);
    $userId = (int) (auth()->id() ?? 0);

    $canCreate = in_array($roleId, [1, 2, 7, 12], true);
    $canReports = in_array($roleId, [1, 2, 12], true);
    $canMovements = in_array($roleId, [1, 2, 12], true);
    $canReminders = in_array($roleId, [1, 2], true);
    $canReturnStage = $roleId === 1;

    $puedeEditarPorEtapa = [
        'gh' => in_array($roleId, [1, 2, 12], true),
        'jefe' => in_array($roleId, [1, 2, 4, 10, 12, 13], true),
        'sst' => in_array($roleId, [1, 3, 11, 12, 13], true),
        'gerencia' => in_array($roleId, [1, 5, 12], true),
    ];

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';
    $assignmentCorrectionErrors = ($errors ?? new \Illuminate\Support\ViewErrorBag())->getBag('assignment_correction');

    $stageMeta = [
        'gh' => ['label' => 'Gestión Humana', 'class' => 'table-pill--sky'],
        'sst' => ['label' => 'SST', 'class' => 'table-pill--amber'],
        'jefe' => ['label' => 'Jefe inmediato', 'class' => 'table-pill--teal'],
        'gerencia' => ['label' => 'Gerencia', 'class' => 'table-pill--rose'],
        'terminado' => ['label' => 'Terminada', 'class' => 'table-pill--emerald'],
    ];

    $etapaDisponibleParaUsuario = function ($revision) use ($roleId, $userId, $canSeeAll, $etapa) {
        if (
            $canSeeAll
            && in_array($etapa, ['gh', 'jefe', 'sst', 'gerencia'], true)
            && $revision->etapaPendiente($etapa)
        ) {
            return $etapa;
        }

        if ($revision->etapaCompletada('gerencia')) {
            return 'terminado';
        }

        if ($roleId === 2) {
            if ((int) $revision->asignado_gh === $userId && $revision->etapaPendiente('gh')) {
                return 'gh';
            }
            if ((int) $revision->jefe === $userId && $revision->etapaPendiente('jefe')) {
                return 'jefe';
            }
        }

        if (in_array($roleId, [3, 11, 13], true)) {
            if ((int) $revision->asignado_sst === $userId && $revision->etapaPendiente('sst')) {
                return 'sst';
            }
            if ($roleId === 13 && (int) $revision->jefe === $userId && $revision->etapaPendiente('jefe')) {
                return 'jefe';
            }
        }

        if (
            in_array($roleId, [4, 10], true)
            && (int) $revision->jefe === $userId
            && $revision->etapaPendiente('jefe')
        ) {
            return 'jefe';
        }

        if ($roleId === 5 && $revision->etapaPendiente('gerencia')) {
            return 'gerencia';
        }

        return $revision->etapaActual();
    };

    $puedeRevisar = function (string $etapa, $revision) use ($roleId, $userId, $canSeeAll, $puedeEditarPorEtapa) {
        if ($etapa === 'terminado' || ! $revision->etapaPendiente($etapa)) {
            return false;
        }

        if (empty($puedeEditarPorEtapa[$etapa])) {
            return false;
        }

        if ($canSeeAll) {
            return true;
        }

        return match ($etapa) {
            'gh' => $roleId === 2 && (int) $revision->asignado_gh === $userId,
            'jefe' => in_array($roleId, [2, 4, 10, 13], true) && (int) $revision->jefe === $userId,
            'sst' => in_array($roleId, [3, 11, 13], true) && (int) $revision->asignado_sst === $userId,
            'gerencia' => $roleId === 5,
            default => false,
        };
    };

    $revisionLabel = fn (string $etapa) => match ($etapa) {
        'gh' => 'Revisar GH',
        'jefe' => 'Revisar jefe',
        'sst' => 'Revisar SST',
        'gerencia' => 'Revisar gerencia',
        default => 'Ver detalle',
    };

    $currentPage = $revisiones->currentPage();
    $lastPage = max(1, $revisiones->lastPage());
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $isRevisionTab = $activeTab === 'revisiones';

    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = max(1, $movimientos->lastPage());
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    $stageCards = [
        ['key' => 'gh', 'label' => 'Pendientes GH', 'icon' => 'module-stat-icon--emerald'],
        ['key' => 'sst', 'label' => 'Pendientes SST', 'icon' => 'module-stat-icon--sky'],
        ['key' => 'jefe', 'label' => 'Pendientes Jefe', 'icon' => 'module-stat-icon--teal'],
        ['key' => 'gerencia', 'label' => 'Pendientes Gerencia', 'icon' => 'module-stat-icon--amber'],
    ];
@endphp

<x-app-layout title="Revisión de Desempeño | Bandeja" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
        <style>
            .module-stat-card--link {
                text-decoration: none;
                color: inherit;
                transition: transform 140ms ease, box-shadow 140ms ease;
            }
            .module-stat-card--link:hover {
                transform: translateY(-2px);
                box-shadow: 0 18px 34px -16px rgba(11, 43, 20, 0.28);
            }
            .module-stat-card--link:focus-visible {
                outline: 2.5px solid var(--corp-focus);
                outline-offset: 3px;
            }
            .revision-etapa-cell {
                white-space: nowrap;
            }
            .reminder-progress-body {
                align-items: center;
                text-align: center;
                padding: 1.9rem 1.6rem 2rem;
            }
            .reminder-progress-spinner {
                width: 46px;
                height: 46px;
                border-radius: 50%;
                border: 4px solid rgba(15, 71, 32, 0.16);
                border-top-color: #0f7a3d;
                animation: reminder-spin 0.85s linear infinite;
            }
            .reminder-progress-text {
                margin: 0;
                max-width: 36ch;
                font-size: 0.95rem;
                line-height: 1.55;
                color: #475569;
            }
            .reminder-progress-bar {
                position: relative;
                overflow: hidden;
                width: 100%;
                max-width: 22rem;
                height: 6px;
                border-radius: 999px;
                background: rgba(15, 71, 32, 0.12);
            }
            .reminder-progress-bar > span {
                position: absolute;
                inset: 0;
                width: 40%;
                border-radius: inherit;
                background: linear-gradient(90deg, rgba(15, 122, 61, 0), #0f7a3d, rgba(15, 122, 61, 0));
                animation: reminder-slide 1.2s ease-in-out infinite;
            }
            @keyframes reminder-spin {
                to {
                    transform: rotate(360deg);
                }
            }
            @keyframes reminder-slide {
                0% {
                    transform: translateX(-120%);
                }
                100% {
                    transform: translateX(320%);
                }
            }
            @media (prefers-reduced-motion: reduce) {
                .reminder-progress-spinner,
                .reminder-progress-bar > span {
                    animation-duration: 1.6s;
                }
            }
        </style>
    @endpush

    <x-appbar section="Operación y Desempeño" title="Revisión de Desempeño" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO DEL MÓDULO --}}
            <section class="module-hero" aria-labelledby="revision-hero-title">
                <div class="module-hero-copy">
                    <h1 id="revision-hero-title" class="module-hero-title">Bandeja de Revisión de Desempeño</h1>
                    <p class="module-hero-subtitle">
                        @if ($canSeeAll)
                            Consulta y gestiona todas las revisiones del sistema. Filtra por etapa, cumplimiento o fechas para ubicar un caso en segundos.
                        @else
                            Aquí ves únicamente las revisiones que puedes gestionar según tu rol. Usa los filtros para priorizar tus pendientes.
                        @endif
                    </p>
                </div>

                <div class="module-hero-actions">
                    @if ($canCreate)
                        <button type="button" class="module-hero-cta" data-open-dialog="modal-crear-revision">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 5v14" />
                                <path d="M5 12h14" />
                            </svg>
                            <span>Nueva revisión</span>
                        </button>
                    @endif

                    @if ($canReports)
                        <a href="{{ route('revision_desempeno.reporte') }}" class="module-hero-cta module-hero-cta--secondary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h5" />
                            </svg>
                            <span>Reportes PDF</span>
                        </a>
                    @endif

                    @if ($canReminders)
                        <button
                            type="submit"
                            form="form-enviar-recordatorios"
                            class="module-hero-cta module-hero-cta--secondary"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2" />
                                <path d="m22 6-10 7L2 6" />
                            </svg>
                            <span>Enviar recordatorio</span>
                        </button>
                    @endif
                </div>
            </section>

            {{-- TARJETAS DE RESUMEN --}}
            <section class="module-stats-grid" aria-label="Resumen de revisiones por etapa">
                @foreach ($stageCards as $card)
                    @if (! empty($stageAccess[$card['key']]))
                        <a
                            href="{{ route('revision_desempeno.index', ['etapa' => $card['key'], 'vista' => 'pendientes']) }}"
                            class="module-stat-card module-stat-card--link"
                            aria-label="Filtrar {{ $card['label'] }}"
                        >
                            <div class="module-stat-copy">
                                <p class="module-stat-label">{{ $card['label'] }}</p>
                                <p class="module-stat-value">{{ $counts[$card['key']] ?? 0 }}</p>
                            </div>
                            <span class="module-stat-icon {{ $card['icon'] }}" aria-hidden="true">
                                @switch($card['key'])
                                    @case('gh')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="8" y="2" width="8" height="4" rx="1" />
                                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                            <path d="m9 14 2 2 4-4" />
                                        </svg>
                                        @break
                                    @case('sst')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                        @break
                                    @case('jefe')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                        @break
                                    @default
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <polyline points="12 6 12 12 16 14" />
                                        </svg>
                                @endswitch
                            </span>
                        </a>
                    @endif
                @endforeach

                @if ($canSeeTerminadas)
                    <a
                        href="{{ route('revision_desempeno.index', ['vista' => 'terminadas']) }}"
                        class="module-stat-card module-stat-card--link"
                        aria-label="Ver revisiones terminadas"
                    >
                        <div class="module-stat-copy">
                            <p class="module-stat-label">Terminadas</p>
                            <p class="module-stat-value">{{ $counts['terminado'] ?? 0 }}</p>
                        </div>
                        <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                <polyline points="22 4 12 14.01 9 11.01" />
                            </svg>
                        </span>
                    </a>
                @endif
            </section>

            {{-- PANEL DE FILTROS Y TABLA --}}
            <section class="module-panel" aria-label="Revisiones de desempeño y movimientos">
                <div class="module-tabs" data-module-tabs>
                    <div class="module-tablist" role="tablist" aria-label="Secciones de Revisión de Desempeño">
                        <button
                            type="button"
                            id="tab-revisiones"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isRevisionTab ? 'true' : 'false' }}"
                            aria-controls="panel-revisiones"
                            tabindex="{{ $isRevisionTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="8" y="2" width="8" height="4" rx="1" />
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                <path d="m9 14 2 2 4-4" />
                            </svg>
                            <span>Revisiones</span>
                            <span class="module-tab-badge">{{ $revisiones->total() }}</span>
                        </button>

                        @if ($canMovements)
                            <button
                                type="button"
                                id="tab-movimientos"
                                class="module-tab"
                                role="tab"
                                aria-selected="{{ $isRevisionTab ? 'false' : 'true' }}"
                                aria-controls="panel-movimientos"
                                tabindex="{{ $isRevisionTab ? '-1' : '0' }}"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 12a9 9 0 1 0 3-6.7" />
                                    <path d="M3 4v5h5" />
                                    <path d="M12 7v5l3 2" />
                                </svg>
                                <span>Movimientos</span>
                                <span class="module-tab-badge">{{ $totalMovimientos }}</span>
                            </button>
                        @endif
                    </div>

                    <div class="module-tabpanels">
                        {{-- PESTAÑA: REVISIONES --}}
                        <section
                            id="panel-revisiones"
                            role="tabpanel"
                            aria-labelledby="tab-revisiones"
                            tabindex="{{ $isRevisionTab ? '0' : '-1' }}"
                            @if (! $isRevisionTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                <search>
                    <form
                        class="module-toolbar"
                        method="GET"
                        action="{{ route('revision_desempeno.index') }}"
                        data-server-filters
                    >
                        <input type="hidden" name="tab" value="revisiones">
                        <div class="module-search-wrap">
                            <svg class="module-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            </svg>
                            <input
                                type="search"
                                name="search"
                                class="module-filter-input"
                                value="{{ $search }}"
                                placeholder="Buscar por cédula, nombre, código o cargo..."
                                aria-label="Buscar revisiones por cédula, nombre, código o cargo"
                                autocomplete="off"
                                spellcheck="false"
                                data-filter-search
                            >
                            <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                        </div>

                        <select name="etapa" class="module-filter-select" aria-label="Filtrar por etapa" data-filter-select>
                            <option value="">Todas las etapas</option>
                            @foreach ($stageCards as $card)
                                @if (! empty($stageAccess[$card['key']]))
                                    <option value="{{ $card['key'] }}" @selected($etapa === $card['key'])>{{ $stageMeta[$card['key']]['label'] }}</option>
                                @endif
                            @endforeach
                        </select>

                        <select name="vista" class="module-filter-select" aria-label="Filtrar por estado del proceso" data-filter-select>
                            <option value="pendientes" @selected($vista === 'pendientes')>Pendientes</option>
                            @if ($canSeeTerminadas)
                                <option value="terminadas" @selected($vista === 'terminadas')>Terminadas</option>
                            @endif
                            <option value="todas" @selected($vista === 'todas')>Todas</option>
                        </select>

                        <select name="cumple" class="module-filter-select" aria-label="Filtrar por cumplimiento final" data-filter-select>
                            <option value="">Cumplimiento: todos</option>
                            <option value="si" @selected($cumple === 'si')>Sí cumple</option>
                            <option value="no" @selected($cumple === 'no')>No cumple</option>
                        </select>

                        <input
                            type="date"
                            name="fecha_inicio"
                            class="module-filter-input"
                            style="width: auto; min-width: 145px; padding-inline: 0.75rem;"
                            value="{{ $fechaInicio }}"
                            aria-label="Fecha solicitud desde"
                            title="Fecha solicitud desde"
                        >

                        <input
                            type="date"
                            name="fecha_fin"
                            class="module-filter-input"
                            style="width: auto; min-width: 145px; padding-inline: 0.75rem;"
                            value="{{ $fechaFin }}"
                            aria-label="Fecha solicitud hasta"
                            title="Fecha solicitud hasta"
                        >

                        <button type="submit" class="corp-btn corp-btn--secondary" style="min-height: 44px; padding: 0.45rem 0.9rem;">
                            Filtrar
                        </button>

                        <div class="module-toolbar-meta">
                            @if ($hayFiltros)
                                <a href="{{ route('revision_desempeno.index') }}" class="module-reset-link">Limpiar filtros</a>
                            @endif
                            <span role="status">
                                Mostrando {{ $revisiones->firstItem() ?? 0 }}–{{ $revisiones->lastItem() ?? 0 }} de {{ $revisiones->total() }} revisiones
                            </span>
                        </div>
                    </form>
                </search>

                @if ($revisiones->isEmpty())
                    <div class="module-empty-state">
                        <p>No hay revisiones que coincidan con los filtros aplicados.</p>
                        @if ($hayFiltros)
                            <a href="{{ route('revision_desempeno.index') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                        @elseif ($canCreate)
                            <button type="button" class="corp-btn corp-btn--primary" data-open-dialog="modal-crear-revision">Crear primera revisión</button>
                        @endif
                    </div>
                @else
                    <div tabindex="0" role="region" aria-labelledby="revision-table-caption" class="module-table-wrapper">
                        <table
                            class="module-table module-table--compact"
                            style="--col-label-2: 'Etapa'; --col-label-3: 'GH responsable'; --col-label-4: 'Jefe responsable'; --col-label-5: 'Fecha solicitud'; --col-label-6: 'Actualizado'; --col-label-7: 'Cumple'; --col-label-8: 'Acciones';"
                        >
                            <caption id="revision-table-caption" class="visually-hidden">
                                Listado de revisiones de desempeño
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Empleado</th>
                                    <th scope="col">Etapa</th>
                                    <th scope="col">GH responsable</th>
                                    <th scope="col">Jefe responsable</th>
                                    <th scope="col">Fecha solicitud</th>
                                    <th scope="col">Actualizado</th>
                                    <th scope="col">Cumple</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($revisiones as $revision)
                                    @php
                                        $etapaKey = $etapaDisponibleParaUsuario($revision);
                                        $meta = $stageMeta[$etapaKey] ?? ['label' => 'Sin etapa', 'class' => 'table-pill--slate'];

                                        $parts = preg_split('/\s+/', trim((string) $revision->nombre_trabajador)) ?: [];
                                        $initials = collect($parts)
                                            ->take(2)
                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('') ?: 'R';

                                        $ghResponsable = $revision->asignado_gh
                                            ? ($responsables[$revision->asignado_gh] ?? 'Usuario #' . $revision->asignado_gh)
                                            : 'Sin asignar';
                                        $jefeResponsable = $revision->jefe
                                            ? ($responsables[$revision->jefe] ?? 'Usuario #' . $revision->jefe)
                                            : 'Sin asignar';

                                        $cumpleValor = $revision->gerenciaCumpleNormalizado();
                                        $cumpleLabel = $revision->gerenciaCumpleEtiqueta();
                                        $cumpleClass = match ($cumpleValor) {
                                            'si' => 'table-pill--emerald',
                                            'no' => 'table-pill--rose',
                                            default => 'table-pill--slate',
                                        };

                                        $mostrarRevision = $puedeRevisar($etapaKey, $revision);
                                        $payload = $payloads[$revision->id] ?? null;
                                    @endphp

                                    <tr>
                                        <th scope="row">
                                            <div class="table-user-cell">
                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                <div class="table-user-details">
                                                    <span class="module-cell-ellipsis" title="{{ $revision->nombre_trabajador }}">{{ $revision->nombre_trabajador }}</span>
                                                    <span class="table-user-email table-mono">#{{ $revision->id }} · {{ $revision->cedula }}</span>
                                                </div>
                                            </div>
                                        </th>

                                        <td class="revision-etapa-cell">
                                            <span class="table-pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                        </td>

                                        <td>
                                            <span class="module-cell-ellipsis" title="{{ $ghResponsable }}">{{ $ghResponsable }}</span>
                                        </td>

                                        <td>
                                            <span class="module-cell-ellipsis" title="{{ $jefeResponsable }}">{{ $jefeResponsable }}</span>
                                        </td>

                                        <td class="table-mono">{{ $formatDate($revision->fecha_solicitud) }}</td>
                                        <td class="table-mono">{{ $formatDateTime($revision->updated_at) }}</td>

                                        <td>
                                            <span class="table-pill {{ $cumpleClass }}">{{ $cumpleLabel }}</span>
                                        </td>

                                        <td class="table-actions-cell">
                                            <div class="table-actions-group">
                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--view"
                                                    title="Ver detalle"
                                                    aria-label="Ver detalle de {{ $revision->nombre_trabajador }}"
                                                    data-view-revision
                                                    data-record='@json($payload)'
                                                    @if ($mostrarRevision) data-edit-stage="{{ $etapaKey }}" @endif
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </button>

                                                @if ($mostrarRevision)
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--edit"
                                                        title="{{ $revisionLabel($etapaKey) }}"
                                                        aria-label="{{ $revisionLabel($etapaKey) }} de {{ $revision->nombre_trabajador }}"
                                                        data-edit-revision
                                                        data-stage="{{ $etapaKey }}"
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 20h9" />
                                                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                        </svg>
                                                    </button>
                                                @endif

                                                @if (! empty($payload['can_correct_responsables']))
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--manage"
                                                        title="Corregir responsables"
                                                        aria-label="Corregir responsables de {{ $revision->nombre_trabajador }}"
                                                        data-correct-assignments
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                                            <circle cx="9" cy="7" r="4" />
                                                            <path d="m19 8 2 2-4 4h-3v-3Z" />
                                                        </svg>
                                                    </button>
                                                @endif

                                                @if ($canReturnStage && $etapaKey !== \App\Models\RevisionDesempeno::ESTADO_GH)
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--manage"
                                                        title="Devolver a una etapa anterior"
                                                        aria-label="Devolver a una etapa anterior la revisión de {{ $revision->nombre_trabajador }}"
                                                        data-return-revision
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M9 14 4 9l5-5" />
                                                            <path d="M4 9h11a5 5 0 0 1 5 5v4" />
                                                        </svg>
                                                    </button>
                                                @endif

                                                <a
                                                    href="{{ route('revision.imprimir', $revision->id) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="table-action-btn table-action-btn--print"
                                                    title="Imprimir PDF"
                                                    aria-label="Imprimir PDF de {{ $revision->nombre_trabajador }}"
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M6 9V2h12v7" />
                                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                        <rect x="6" y="14" width="12" height="8" rx="1" />
                                                    </svg>
                                                </a>

                                                @if (! empty($payload['otrosi']))
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--view"
                                                        title="Ver otro sí #{{ $payload['otrosi']['id'] }}"
                                                        aria-label="Ver otro sí vinculado a la revisión {{ $revision->id }}"
                                                        data-view-revision-otrosi
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                                            <path d="M14 2v6h6" />
                                                            <path d="M8 13h8M8 17h5" />
                                                        </svg>
                                                    </button>

                                                    <a
                                                        href="{{ $payload['otrosi']['pdf_url'] }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="table-action-btn table-action-btn--print"
                                                        title="Imprimir otro sí #{{ $payload['otrosi']['id'] }}"
                                                        aria-label="Imprimir otro sí vinculado a la revisión {{ $revision->id }}"
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M6 9V2h12v7" />
                                                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                            <rect x="6" y="14" width="12" height="8" rx="1" />
                                                        </svg>
                                                    </a>
                                                @elseif (! empty($payload['can_generate_otrosi']))
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--manage"
                                                        title="Generar nuevo otro sí"
                                                        aria-label="Generar nuevo otro sí para {{ $revision->nombre_trabajador }}"
                                                        data-create-otrosi
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                                            <path d="M14 2v6h6M12 11v6M9 14h6" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="module-pagination-bar">
                        <span>
                            Mostrando {{ $revisiones->firstItem() }}–{{ $revisiones->lastItem() }} de {{ $revisiones->total() }} revisiones
                        </span>

                        @if ($revisiones->hasPages())
                            <nav class="module-pagination-controls" aria-label="Paginación de revisiones">
                                @if ($revisiones->onFirstPage())
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                    </span>
                                @else
                                    <a href="{{ $revisiones->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                    </a>
                                @endif

                                @if ($pageStart > 1)
                                    <a href="{{ $revisiones->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                    @if ($pageStart > 2)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                @endif

                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                    @if ($page === $currentPage)
                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $revisiones->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endfor

                                @if ($pageEnd < $lastPage)
                                    @if ($pageEnd < $lastPage - 1)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                    <a href="{{ $revisiones->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                @endif

                                @if ($revisiones->hasMorePages())
                                    <a href="{{ $revisiones->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                    </a>
                                @else
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página siguiente">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                    </span>
                                @endif
                            </nav>
                        @endif
                    </div>
                @endif
                            </div>{{-- /.module-tabpanel-inner --}}
                        </section>

                        @if ($canMovements)
                            {{-- PESTAÑA: MOVIMIENTOS --}}
                            <section
                                id="panel-movimientos"
                                role="tabpanel"
                                aria-labelledby="tab-movimientos"
                                tabindex="{{ $isRevisionTab ? '-1' : '0' }}"
                                @if ($isRevisionTab) hidden @endif
                            >
                                <div class="module-tabpanel-inner">
                                    <form
                                        class="module-toolbar"
                                        method="GET"
                                        action="{{ route('revision_desempeno.index') }}"
                                        role="search"
                                        data-server-filters
                                    >
                                        <input type="hidden" name="tab" value="movimientos">

                                        <div class="module-search-wrap">
                                            <svg class="module-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="11" cy="11" r="8" />
                                                <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                            </svg>
                                            <input
                                                type="search"
                                                name="mov_search"
                                                class="module-filter-input"
                                                value="{{ $movSearch }}"
                                                placeholder="Buscar por revisión, acción o usuario..."
                                                aria-label="Buscar movimientos por revisión, acción o usuario"
                                                autocomplete="off"
                                                spellcheck="false"
                                                data-filter-search
                                            >
                                            <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($movSearch === '') hidden @endif>×</button>
                                        </div>

                                        <select name="mov_accion" class="module-filter-select" aria-label="Filtrar movimientos por acción" data-filter-select>
                                            <option value="">Todas las acciones</option>
                                            @foreach ($movAcciones as $accionOpcion)
                                                <option value="{{ $accionOpcion }}" @selected($movAccion === $accionOpcion)>{{ $accionOpcion }}</option>
                                            @endforeach
                                        </select>

                                        <select name="mov_anio" class="module-filter-select" aria-label="Filtrar movimientos por año" data-filter-select>
                                            <option value="">Todos los años</option>
                                            @foreach ($movAnios as $anioOpcion)
                                                <option value="{{ $anioOpcion }}" @selected((string) $movAnio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                            @endforeach
                                        </select>

                                        <div class="module-toolbar-meta">
                                            @if ($movSearch !== '' || $movAccion !== '' || $movAnio !== '')
                                                <a href="{{ route('revision_desempeno.index', ['tab' => 'movimientos']) }}" class="module-reset-link">Limpiar filtros</a>
                                            @endif
                                            <span role="status">
                                                Mostrando {{ $movimientos->firstItem() ?? 0 }}–{{ $movimientos->lastItem() ?? 0 }} de {{ $movimientos->total() }}
                                            </span>
                                        </div>
                                    </form>

                                    @if ($movimientos->isEmpty())
                                        <div class="module-empty-state">
                                            <p>No se encontraron movimientos que coincidan con los filtros aplicados.</p>
                                            @if ($movSearch !== '' || $movAccion !== '' || $movAnio !== '')
                                                <a href="{{ route('revision_desempeno.index', ['tab' => 'movimientos']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                            @endif
                                        </div>
                                    @else
                                        <div tabindex="0" role="region" aria-labelledby="movimientos-revision-table-caption" class="module-table-wrapper">
                                            <table
                                                class="module-table module-table--compact"
                                                style="--col-label-2: 'Revisión'; --col-label-3: 'Acción'; --col-label-4: 'Usuario';"
                                            >
                                                <caption id="movimientos-revision-table-caption" class="visually-hidden">
                                                    Historial de movimientos de revisiones de desempeño
                                                </caption>
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Fecha y hora</th>
                                                        <th scope="col">Revisión</th>
                                                        <th scope="col">Acción</th>
                                                        <th scope="col">Usuario</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($movimientos as $movimiento)
                                                        @php
                                                            $accion = $movimiento->accion;
                                                            $accionClass = match (mb_strtolower((string) $accion)) {
                                                                'creación', 'creacion', 'crear' => 'table-pill--emerald',
                                                                'edición', 'edicion', 'actualización', 'actualizacion' => 'table-pill--amber',
                                                                'desactivación', 'desactivacion', 'eliminación', 'eliminacion' => 'table-pill--rose',
                                                                default => 'table-pill--sky',
                                                            };
                                                        @endphp

                                                        <tr>
                                                            <td class="table-mono">{{ $formatDateTime($movimiento->fecha_hora) }}</td>
                                                            <td>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis">
                                                                        Revisión #{{ $movimiento->codigo_llamado ?: ($movimiento->llamado_id ?? '—') }}
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span class="table-pill {{ $accionClass }}">{{ $accion }}</span>
                                                            </td>
                                                            <td>{{ $movimiento->usuario?->name ?? 'Sistema' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="module-pagination-bar">
                                            <span>
                                                Mostrando {{ $movimientos->firstItem() }}–{{ $movimientos->lastItem() }} de {{ $movimientos->total() }} movimientos
                                            </span>

                                            @if ($movimientos->hasPages())
                                                <nav class="module-pagination-controls" aria-label="Paginación de movimientos">
                                                    @if ($movimientos->onFirstPage())
                                                        <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                        </span>
                                                    @else
                                                        <a href="{{ $movimientos->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                        </a>
                                                    @endif

                                                    @if ($movPageStart > 1)
                                                        <a href="{{ $movimientos->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                        @if ($movPageStart > 2)
                                                            <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                        @endif
                                                    @endif

                                                    @for ($page = $movPageStart; $page <= $movPageEnd; $page++)
                                                        @if ($page === $movCurrentPage)
                                                            <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                        @else
                                                            <a href="{{ $movimientos->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                        @endif
                                                    @endfor

                                                    @if ($movPageEnd < $movLastPage)
                                                        @if ($movPageEnd < $movLastPage - 1)
                                                            <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                        @endif
                                                        <a href="{{ $movimientos->url($movLastPage) }}" class="module-page-btn" aria-label="Página {{ $movLastPage }}">{{ $movLastPage }}</a>
                                                    @endif

                                                    @if ($movimientos->hasMorePages())
                                                        <a href="{{ $movimientos->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                                        </a>
                                                    @else
                                                        <span class="module-page-btn" aria-disabled="true" aria-label="Página siguiente">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                                                        </span>
                                                    @endif
                                                </nav>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </section>
                        @endif
                    </div>{{-- /.module-tabpanels --}}
                </div>{{-- /.module-tabs --}}
            </section>
        </div>
    </div>

    {{-- Envío de recordatorios: formulario y modal de progreso --}}
    <form id="form-enviar-recordatorios" method="POST" action="{{ route('revision.enviar.recordatorios') }}" hidden>
        @csrf
    </form>

    <dialog
        id="modal-enviando-recordatorios"
        class="corp-dialog corp-dialog--compact"
        closedby="none"
        aria-labelledby="reminder-progress-title"
        aria-describedby="reminder-progress-desc"
    >
        <header class="corp-dialog-header">
            <h1 id="reminder-progress-title" class="corp-dialog-title">Enviando recordatorios</h1>
        </header>
        <div class="corp-dialog-body reminder-progress-body">
            <span class="reminder-progress-spinner" aria-hidden="true"></span>
            <p id="reminder-progress-desc" class="reminder-progress-text" role="status" aria-live="polite">
                Estamos enviando los correos de recordatorio a los responsables de las revisiones pendientes. Esta ventana se cerrará automáticamente al terminar.
            </p>
            <div class="reminder-progress-bar" role="progressbar" aria-label="Progreso de envío de recordatorios" aria-valuemin="0" aria-valuemax="100" aria-valuetext="En progreso">
                <span></span>
            </div>
        </div>
    </dialog>

    @include('revision_desempeno.partials.modal-crear-revision')
    @include('revision_desempeno.partials.modal-ver-revision')
    @include('otrosis.partials.modal-ver-otrosi', ['showEditButton' => false])
    @include('revision_desempeno.partials.modal-generar-otrosi')
    @include('revision_desempeno.partials.modal-editar-gh')
    @include('revision_desempeno.partials.modal-editar-jefe')
    @include('revision_desempeno.partials.modal-editar-sst')
    @include('revision_desempeno.partials.modal-editar-gerencia')
    @include('revision_desempeno.partials.modal-corregir-jefe', [
        'assignmentCorrectionErrors' => $assignmentCorrectionErrors,
    ])
    @if ($canReturnStage)
        @include('revision_desempeno.partials.modal-devolver-etapa')
    @endif

    @php
        $revisionModalConfig = [
            'currentUserId' => auth()->id(),
            'currentUserName' => auth()->user()->name,
            'currentUserSignature' => auth()->user()->firma,
            'currentUserSignatureUrl' => auth()->user()->firma
                ? asset(auth()->user()->firma)
                : null,
            'contractDateUpdateUrl' => route('revision_desempeno.update-contract-date', ['revision' => '__REVISION__']),
            'autoOpen' => $autoOpenStage !== '' && $autoOpenRecord
                ? [
                    'stage' => $autoOpenStage,
                    'record' => $autoOpenRecord,
                    'old' => $autoOpenOld,
                ]
                : null,
        ];
    @endphp

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script type="application/json" id="revision-modal-config">@json($revisionModalConfig)</script>
        <script src="{{ asset('js/revision-desempeno-modals.js') }}?v={{ filemtime(public_path('js/revision-desempeno-modals.js')) }}" defer></script>
        <script>
            (() => {
                const form = document.getElementById('form-enviar-recordatorios');
                const dialog = document.getElementById('modal-enviando-recordatorios');

                if (!form || !dialog) {
                    return;
                }

                // Mientras se envían los recordatorios el modal no debe cerrarse (ni con Esc ni clic fuera).
                dialog.addEventListener('cancel', (event) => {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }, true);

                form.addEventListener('submit', () => {
                    if (!dialog.open) {
                        dialog.showModal();
                    }
                });
            })();
        </script>
    @endpush
</x-app-layout>
