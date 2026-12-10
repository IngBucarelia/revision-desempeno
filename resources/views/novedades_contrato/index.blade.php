@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');

    $editId = request()->input('editar');
    $editRecord = $editId ? \App\Models\NovedadContrato::find($editId) : null;
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    $currentPage = $novedades->currentPage();
    $lastPage = $novedades->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = $movimientos->lastPage();
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    $isNovedadTab = $activeTab === 'novedades';
    $empleadoSeleccionadoId = old('empleado_id', $empleadoPreseleccionado?->id);
@endphp

<x-app-layout title="Novedades de Contrato | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Personal" title="Novedades de Contrato" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="novedad-hero-title">
                <div class="module-hero-copy">
                    <h1 id="novedad-hero-title" class="module-hero-title">Novedades de Contrato</h1>
                    <p class="module-hero-subtitle">
                        Consulta y administra las novedades de contrato del personal, incluyendo desvinculaciones, renovaciones y cambios de modalidad en un solo lugar.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        data-tab-target="tab-movimientos"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 3-6.7" />
                            <path d="M3 4v5h5" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                        <span>Ver movimientos</span>
                    </button>

                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-novedad"
                        data-open-dialog="modal-crear-novedad"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nueva novedad</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de novedades">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Novedades registradas</p>
                        <p class="module-stat-value">{{ $totalNovedades }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6" />
                            <path d="M8 13h8M8 17h5" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Desvinculaciones</p>
                        <p class="module-stat-value">{{ $desvinculaciones }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--rose" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Renovaciones</p>
                        <p class="module-stat-value">{{ $renovaciones }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Movimientos registrados</p>
                        <p class="module-stat-value">{{ $totalMovimientos }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 12a9 9 0 1 0 3-6.7" />
                            <path d="M3 4v5h5" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                    </span>
                </article>
            </section>

            <section class="module-panel" aria-label="Novedades y movimientos">
                <div class="module-tabs" data-module-tabs>
                    <div class="module-tablist" role="tablist" aria-label="Secciones de Novedades">
                        <button
                            type="button"
                            id="tab-novedades"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isNovedadTab ? 'true' : 'false' }}"
                            aria-controls="panel-novedades"
                            tabindex="{{ $isNovedadTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h5" />
                            </svg>
                            <span>Novedades</span>
                            <span class="module-tab-badge">{{ $novedades->total() }}</span>
                        </button>

                        <button
                            type="button"
                            id="tab-movimientos"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isNovedadTab ? 'false' : 'true' }}"
                            aria-controls="panel-movimientos"
                            tabindex="{{ $isNovedadTab ? '-1' : '0' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 12a9 9 0 1 0 3-6.7" />
                                <path d="M3 4v5h5" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                            <span>Movimientos</span>
                            <span class="module-tab-badge">{{ $movimientos->total() }}</span>
                        </button>
                    </div>

                    <div class="module-tabpanels">
                        {{-- PESTAÑA: NOVEDADES --}}
                        <section
                            id="panel-novedades"
                            role="tabpanel"
                            aria-labelledby="tab-novedades"
                            tabindex="{{ $isNovedadTab ? '0' : '-1' }}"
                            @if (! $isNovedadTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('novedades_contrato.index') }}"
                                    role="search"
                                    data-server-filters
                                >
                                    <input type="hidden" name="tab" value="novedades">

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
                                            placeholder="Buscar por empleado, documento o tipo..."
                                            aria-label="Buscar novedades por empleado, documento o tipo"
                                            autocomplete="off"
                                            spellcheck="false"
                                            data-filter-search
                                        >
                                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                                    </div>

                                    <select name="tipo_novedad" class="module-filter-select" aria-label="Filtrar novedades por tipo" data-filter-select>
                                        <option value="">Todos los tipos</option>
                                        @foreach ($tiposNovedad as $tipo => $etiqueta)
                                            <option value="{{ $tipo }}" @selected($tipoNovedad === $tipo)>{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>

                                    <select name="anio" class="module-filter-select" aria-label="Filtrar novedades por año" data-filter-select>
                                        <option value="">Todos los años</option>
                                        @foreach ($anios as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <div class="module-toolbar-meta">
                                        @if ($search !== '' || $tipoNovedad !== '' || $anio !== '')
                                            <a href="{{ route('novedades_contrato.index', ['tab' => 'novedades']) }}" class="module-reset-link">Limpiar filtros</a>
                                        @endif
                                        <span role="status">
                                            Mostrando {{ $novedades->firstItem() ?? 0 }}–{{ $novedades->lastItem() ?? 0 }} de {{ $novedades->total() }}
                                        </span>
                                    </div>
                                </form>

                                @if ($novedades->isEmpty())
                                    <div class="module-empty-state">
                                        <p>No se encontraron novedades que coincidan con los filtros aplicados.</p>
                                        @if ($search !== '' || $tipoNovedad !== '' || $anio !== '')
                                            <a href="{{ route('novedades_contrato.index', ['tab' => 'novedades']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @else
                                            <button
                                                type="button"
                                                class="corp-btn corp-btn--primary"
                                                command="show-modal"
                                                commandfor="modal-crear-novedad"
                                                data-open-dialog="modal-crear-novedad"
                                            >
                                                Registrar la primera novedad
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="novedad-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Documento'; --col-label-3: 'Tipo'; --col-label-4: 'Fecha'; --col-label-5: 'Acciones';"
                                        >
                                            <caption id="novedad-table-caption" class="visually-hidden">
                                                Listado de novedades de contrato
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Empleado</th>
                                                    <th scope="col">Documento</th>
                                                    <th scope="col">Tipo</th>
                                                    <th scope="col">Fecha</th>
                                                    <th scope="col">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($novedades as $novedad)
                                                    @php
                                                        $empleadoNombre = $novedad->nombre_trabajador ?? 'Empleado no registrado';
                                                        $parts = preg_split('/\s+/', trim((string) $empleadoNombre)) ?: [];
                                                        $initials = collect($parts)
                                                            ->take(2)
                                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                            ->implode('') ?: 'N';

                                                        $tipoLabel = match($novedad->tipo_novedad) {
                                                            'D' => 'Desvinculación',
                                                            'R' => 'Renovación',
                                                            'C' => 'Cambio Modalidad',
                                                            default => 'Otro'
                                                        };

                                                        $tipoRaw = $novedad->tipo_novedad;

                                                        $payload = [
                                                            'id' => $novedad->id,
                                                            'nombre_trabajador' => $empleadoNombre,
                                                            'codigo_trabajador' => $novedad->codigo_trabajador,
                                                            'tipo_novedad' => $tipoLabel,
                                                            'tipo_novedad_raw' => $tipoRaw,
                                                            'tipo_contrato' => $novedad->tipo_contrato ?? '',
                                                            'fecha_novedad' => $novedad->fecha_novedad,
                                                            'fecha_reporte' => $novedad->fecha_reporte,
                                                            'created_at' => optional($novedad->created_at)->format('Y-m-d H:i'),
                                                            'initials' => $initials,
                                                            'show_url' => route('novedades_contrato.verDetalle', $novedad->id),
                                                            'pdf_url' => route('novedades_contrato.imprimir', $novedad->id),
                                                        ];
                                                    @endphp

                                                    <tr>
                                                        <th scope="row">
                                                            <div class="table-user-cell">
                                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis" title="{{ $empleadoNombre }}">{{ $empleadoNombre }}</span>
                                                                    <span class="table-user-email" title="{{ $novedad->codigo_trabajador }}">{{ $novedad->codigo_trabajador }}</span>
                                                                </div>
                                                            </div>
                                                        </th>

                                                        <td class="table-mono">{{ $novedad->codigo_trabajador }}</td>
                                                        <td>
                                                            <span class="table-pill table-pill--emerald">{{ $tipoLabel }}</span>
                                                        </td>
                                                        <td class="table-mono">{{ $formatDate($novedad->fecha_novedad) }}</td>

                                                        <td class="table-actions-cell">
                                                            <div class="table-actions-group">
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--view"
                                                                    aria-label="Ver novedad de {{ $empleadoNombre }}"
                                                                    title="Ver detalle"
                                                                    data-view-novedad
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                        <circle cx="12" cy="12" r="3" />
                                                                    </svg>
                                                                </button>

                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--edit"
                                                                    aria-label="Editar novedad de {{ $empleadoNombre }}"
                                                                    title="Editar novedad"
                                                                    data-edit-novedad
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M12 20h9" />
                                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                    </svg>
                                                                </button>

                                                                <a
                                                                    href="{{ route('novedades_contrato.imprimir', $novedad->id) }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="table-action-btn table-action-btn--print"
                                                                    aria-label="Imprimir novedad de {{ $empleadoNombre }}"
                                                                    title="Imprimir PDF"
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M6 9V2h12v7" />
                                                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                        <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                    </svg>
                                                                </a>

                                                                @if ($novedad->activo)
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--delete"
                                                                        aria-label="Anular novedad de {{ $empleadoNombre }}"
                                                                        title="Anular novedad"
                                                                        data-delete-novedad
                                                                        data-novedad='@json($payload)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M3 6h18" />
                                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                        </svg>
                                                                    </button>
                                                                @else
                                                                    <span class="table-action-btn" style="opacity:0.5; cursor: not-allowed;" title="Novedad anulada" aria-label="Novedad anulada">
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M3 6h18" />
                                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                        </svg>
                                                                    </span>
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
                                            Mostrando {{ $novedades->firstItem() }}–{{ $novedades->lastItem() }} de {{ $novedades->total() }} novedades
                                        </span>

                                        @if ($novedades->hasPages())
                                            <nav class="module-pagination-controls" aria-label="Paginación de novedades">
                                                @if ($novedades->onFirstPage())
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </span>
                                                @else
                                                    <a href="{{ $novedades->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </a>
                                                @endif

                                                @if ($pageStart > 1)
                                                    <a href="{{ $novedades->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                    @if ($pageStart > 2)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                @endif

                                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                                    @if ($page === $currentPage)
                                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                    @else
                                                        <a href="{{ $novedades->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                    @endif
                                                @endfor

                                                @if ($pageEnd < $lastPage)
                                                    @if ($pageEnd < $lastPage - 1)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                    <a href="{{ $novedades->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                                @endif

                                                @if ($novedades->hasMorePages())
                                                    <a href="{{ $novedades->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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

                        {{-- PESTAÑA: MOVIMIENTOS --}}
                        <section
                            id="panel-movimientos"
                            role="tabpanel"
                            aria-labelledby="tab-movimientos"
                            tabindex="{{ $isNovedadTab ? '-1' : '0' }}"
                            @if ($isNovedadTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('novedades_contrato.index') }}"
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
                                            placeholder="Buscar por novedad, acción, usuario o empleado..."
                                            aria-label="Buscar movimientos por novedad, acción, usuario o empleado"
                                            autocomplete="off"
                                            spellcheck="false"
                                            data-filter-search
                                        >
                                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($movSearch === '') hidden @endif>×</button>
                                    </div>

                                    <select name="mov_accion" class="module-filter-select" aria-label="Filtrar movimientos por acción" data-filter-select>
                                        <option value="">Todas las acciones</option>
                                        @foreach ($acciones as $accionOpcion)
                                            <option value="{{ $accionOpcion }}" @selected($movAccion === $accionOpcion)>{{ $accionOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <select name="mov_anio" class="module-filter-select" aria-label="Filtrar movimientos por año" data-filter-select>
                                        <option value="">Todos los años</option>
                                        @foreach ($aniosMovimientos as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $movAnio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <div class="module-toolbar-meta">
                                        @if ($movSearch !== '' || $movAccion !== '' || $movAnio !== '')
                                            <a href="{{ route('novedades_contrato.index', ['tab' => 'movimientos']) }}" class="module-reset-link">Limpiar filtros</a>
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
                                            <a href="{{ route('novedades_contrato.index', ['tab' => 'movimientos']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="movimientos-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Novedad'; --col-label-3: 'Acción'; --col-label-4: 'Usuario';"
                                        >
                                            <caption id="movimientos-table-caption" class="visually-hidden">
                                                Historial de movimientos de novedades
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Fecha y hora</th>
                                                    <th scope="col">Novedad</th>
                                                    <th scope="col">Acción</th>
                                                    <th scope="col">Usuario</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($movimientos as $movimiento)
                                                    @php
                                                        $accion = $movimiento->accion;
                                                        $accionClass = match ($accion) {
                                                            'Creación' => 'table-pill--emerald',
                                                            'Edición' => 'table-pill--amber',
                                                            'Eliminación' => 'table-pill--rose',
                                                            default => 'table-pill--sky',
                                                        };
                                                        $empleadoMovimiento = $movimiento->llamado_id ?? '—';
                                                    @endphp

                                                    <tr>
                                                        <td class="table-mono">{{ $formatDateTime($movimiento->fecha_hora) }}</td>
                                                        <td>
                                                            <div class="table-user-details">
                                                                <span class="module-cell-ellipsis">
                                                                    Novedad #{{ $movimiento->codigo_llamado ?: ($movimiento->llamado_id ?? '—') }}
                                                                </span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="table-pill {{ $accionClass }}">{{ $accion }}</span>
                                                        </td>
                                                        <td class="text-end">{{ $movimiento->usuario?->name ?? 'Sistema' }}</td>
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
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- MODAL: VER NOVEDAD --}}
    <dialog
        id="modal-ver-novedad"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-ver-novedad-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-ver-novedad-title" class="corp-dialog-title">Detalle de Novedad</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-novedad" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>
        <div class="corp-dialog-body">
            <div class="profile-header">
                <div class="profile-avatar" id="view-novedad-avatar" aria-hidden="true">N</div>
                <div class="profile-copy">
                    <p id="view-novedad-empleado" class="profile-name">—</p>
                    <p id="view-novedad-subtitle" class="view-empleado-sub">—</p>
                    <span class="table-pill table-pill--emerald">Novedad</span>
                </div>
            </div>
            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Documento</dt>
                            <dd id="view-novedad-documento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Tipo</dt>
                            <dd id="view-novedad-tipo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha Novedad</dt>
                            <dd id="view-novedad-fecha-novedad" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Fechas</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Fecha de Reporte</dt>
                            <dd id="view-novedad-fecha-reporte" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Registrado</dt>
                            <dd id="view-novedad-registrado" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>
        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-novedad" data-close-dialog>Cerrar</button>
            <a id="view-novedad-documento-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Ver documento</a>
            <a id="view-novedad-pdf-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Imprimir PDF</a>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    {{-- MODAL: CREAR NOVEDAD --}}
    <dialog
        id="modal-crear-novedad"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-novedad-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-novedad-title" class="corp-dialog-title">Registrar nueva novedad</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-novedad" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-novedad" class="corp-dialog-body" method="POST" action="{{ route('novedades_contrato.store') }}" data-module-form aria-labelledby="modal-crear-novedad-title">
            @csrf

            @if ($createBag->any())
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>Revisa los datos ingresados:</strong>
                    <ul>
                        @foreach ($createBag->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-reporte" class="corp-label">Fecha de Reporte <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-reporte" type="date" name="fecha_reporte" class="corp-input" value="{{ old('fecha_reporte') }}" required data-error="create-fecha-reporte-error">
                    <p id="create-fecha-reporte-error" class="corp-field-error">Selecciona la fecha de reporte.</p>
                </div>

                <div class="corp-field">
                    <label for="create-tipo-novedad" class="corp-label">Tipo de Novedad <span aria-hidden="true">*</span></label>
                    <select id="create-tipo-novedad" name="tipo_novedad" class="corp-select" required data-error="create-tipo-novedad-error">
                        <option value="" disabled @selected(! old('tipo_novedad'))>Selecciona un tipo</option>
                        <option value="D" @selected(old('tipo_novedad') === 'D')>Desvinculación</option>
                        <option value="R" @selected(old('tipo_novedad') === 'R')>Renovación</option>
                        <option value="C" @selected(old('tipo_novedad') === 'C')>Cambio Modalidad</option>
                    </select>
                    <p id="create-tipo-novedad-error" class="corp-field-error">Selecciona el tipo de novedad.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-nombre-trabajador" class="corp-label">Nombre del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-nombre-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador') }}" placeholder="Nombre completo del trabajador" required data-error="create-nombre-trabajador-error">
                    <p id="create-nombre-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="create-codigo-trabajador" class="corp-label">Código del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-codigo-trabajador" type="text" name="codigo_trabajador" class="corp-input" value="{{ old('codigo_trabajador') }}" placeholder="Cédula o código del trabajador" required data-error="create-codigo-trabajador-error">
                    <p id="create-codigo-trabajador-error" class="corp-field-error">Ingresa el código del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-novedad" class="corp-label">Fecha de Novedad <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-novedad" type="date" name="fecha_novedad" class="corp-input" value="{{ old('fecha_novedad') }}" required data-error="create-fecha-novedad-error">
                    <p id="create-fecha-novedad-error" class="corp-field-error">Selecciona la fecha de novedad.</p>
                </div>

                <div class="corp-field">
                    <label for="create-tipo-contrato" class="corp-label">Tipo de Contrato <span aria-hidden="true">*</span></label>
                    <input id="create-tipo-contrato" type="text" name="tipo_contrato" class="corp-input" value="{{ old('tipo_contrato') }}" placeholder="Ej: Término fijo, indefinido" required data-error="create-tipo-contrato-error">
                    <p id="create-tipo-contrato-error" class="corp-field-error">Ingresa el tipo de contrato.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-novedad" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar novedad</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR NOVEDAD --}}
    <dialog
        id="modal-editar-novedad"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-novedad-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-novedad-title" class="corp-dialog-title">Editar novedad</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-novedad" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-novedad"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('novedades_contrato.update', $editRecord->id) : '' }}"
            data-action-template="{{ route('novedades_contrato.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-novedad-title"
        >
            @csrf
            @method('PUT')

            @if ($editBag->any())
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>No se pudieron guardar los cambios:</strong>
                    <ul>
                        @foreach ($editBag->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-nombre-trabajador" class="corp-label">Nombre del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-nombre-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador', $editRecord?->nombre_trabajador) }}" required data-error="edit-nombre-trabajador-error">
                    <p id="edit-nombre-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-codigo-trabajador" class="corp-label">Código del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-codigo-trabajador" type="text" name="codigo_trabajador" class="corp-input" value="{{ old('codigo_trabajador', $editRecord?->codigo_trabajador) }}" required data-error="edit-codigo-trabajador-error">
                    <p id="edit-codigo-trabajador-error" class="corp-field-error">Ingresa el código del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-reporte" class="corp-label">Fecha de Reporte <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-reporte" type="date" name="fecha_reporte" class="corp-input" value="{{ old('fecha_reporte', $editRecord?->fecha_reporte) }}" required data-error="edit-fecha-reporte-error">
                    <p id="edit-fecha-reporte-error" class="corp-field-error">Selecciona la fecha de reporte.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-tipo-novedad" class="corp-label">Tipo de Novedad <span aria-hidden="true">*</span></label>
                    <select id="edit-tipo-novedad" name="tipo_novedad" class="corp-select" required data-error="edit-tipo-novedad-error">
                        <option value="" disabled @selected(! old('tipo_novedad', $editRecord?->tipo_novedad))>Selecciona un tipo</option>
                        <option value="D" @selected(old('tipo_novedad', $editRecord?->tipo_novedad) === 'D')>Desvinculación</option>
                        <option value="R" @selected(old('tipo_novedad', $editRecord?->tipo_novedad) === 'R')>Renovación</option>
                        <option value="C" @selected(old('tipo_novedad', $editRecord?->tipo_novedad) === 'C')>Cambio Modalidad</option>
                    </select>
                    <p id="edit-tipo-novedad-error" class="corp-field-error">Selecciona el tipo de novedad.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-novedad" class="corp-label">Fecha de Novedad <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-novedad" type="date" name="fecha_novedad" class="corp-input" value="{{ old('fecha_novedad', $editRecord?->fecha_novedad) }}" required data-error="edit-fecha-novedad-error">
                    <p id="edit-fecha-novedad-error" class="corp-field-error">Selecciona la fecha de novedad.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-tipo-contrato" class="corp-label">Tipo de Contrato <span aria-hidden="true">*</span></label>
                    <input id="edit-tipo-contrato" type="text" name="tipo_contrato" class="corp-input" value="{{ old('tipo_contrato', $editRecord?->tipo_contrato) }}" required data-error="edit-tipo-contrato-error">
                    <p id="edit-tipo-contrato-error" class="corp-field-error">Ingresa el tipo de contrato.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-novedad" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: ANULAR NOVEDAD --}}
    <dialog
        id="modal-eliminar-novedad"
        class="corp-dialog corp-dialog--compact"
        closedby="any"
        aria-labelledby="modal-eliminar-novedad-title"
    >
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-novedad-title" class="corp-dialog-title">Anular novedad</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-eliminar-novedad"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-eliminar-novedad"
            class="corp-dialog-body"
            method="POST"
            action=""
            data-action-template="{{ route('novedades_contrato.destroy', '__ID__') }}"
            aria-labelledby="modal-eliminar-novedad-title"
        >
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas anular esta novedad? Dejará de aparecer en el listado y no podrá asignarse en nuevos registros. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-novedad-trabajador"></strong><br>
                <span id="delete-novedad-documento"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-eliminar-novedad"
                    data-close-dialog
                    autofocus
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--danger">
                    Sí, anular
                </button>
            </footer>
        </form>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-novedad');
                const createDialog = document.getElementById('modal-crear-novedad');
                const editDialog = document.getElementById('modal-editar-novedad');
                const deleteDialog = document.getElementById('modal-eliminar-novedad');
                const editForm = document.getElementById('form-editar-novedad');
                const deleteForm = document.getElementById('form-eliminar-novedad');
                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';
                const viewDocumentoLink = document.getElementById('view-novedad-documento-link');
                const viewPdfLink = document.getElementById('view-novedad-pdf-link');

                let currentViewData = null;

                const parseData = (button) => {
                    try {
                        return JSON.parse(button.dataset.record || '{}');
                    } catch (error) {
                        return {};
                    }
                };

                const parseDataDelete = (button) => {
                    try {
                        return JSON.parse(button.dataset.novedad || '{}');
                    } catch (error) {
                        return {};
                    }
                };

                const openDialog = (dialog) => {
                    if (!dialog) return;
                    dialog.removeAttribute('data-closing');
                    if (!dialog.open) dialog.showModal();
                };

                const setText = (id, value) => {
                    const element = document.getElementById(id);
                    if (!element) return;
                    const hasValue = value !== null && value !== undefined && String(value).trim() !== '';
                    element.textContent = hasValue ? value : '—';
                };

                const formatDate = (value) => {
                    if (!value) return '—';
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
                    return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
                };

                const formatDateTime = (value) => {
                    if (!value) return '—';
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
                    return match ? `${match[3]}/${match[2]}/${match[1]} ${match[4]}:${match[5]}` : String(value);
                };

                const fillView = (data) => {
                    setText('view-novedad-empleado', data.nombre_trabajador);
                    setText('view-novedad-subtitle', data.codigo_trabajador ? `Documento ${data.codigo_trabajador}` : '—');
                    setText('view-novedad-documento', data.codigo_trabajador);
                    setText('view-novedad-tipo', data.tipo_novedad);
                    setText('view-novedad-fecha-novedad', formatDate(data.fecha_novedad));
                    setText('view-novedad-fecha-reporte', formatDate(data.fecha_reporte));
                    setText('view-novedad-registrado', formatDateTime(data.created_at));

                    const avatar = document.getElementById('view-novedad-avatar');
                    if (avatar) avatar.textContent = data.initials || 'N';

                    if (viewDocumentoLink) viewDocumentoLink.href = data.show_url || '#';
                    if (viewPdfLink) viewPdfLink.href = data.pdf_url || '#';
                };

                const fillEdit = (data) => {
                    if (!editForm || !editDialog) return;
                    try {
                        editForm.action = editTemplate.replace('__ID__', data.id || '');
                    } catch (e) {
                        editForm.action = '';
                    }
                    setValue('edit-nombre-trabajador', data.nombre_trabajador);
                    setValue('edit-codigo-trabajador', data.codigo_trabajador);
                    setValue('edit-fecha-reporte', data.fecha_reporte);
                    setValue('edit-tipo-novedad', data.tipo_novedad_raw ?? data.tipo_novedad);
                    setValue('edit-fecha-novedad', data.fecha_novedad);
                    setValue('edit-tipo-contrato', data.tipo_contrato ?? '');
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-novedad]');
                    if (viewButton) {
                        currentViewData = parseData(viewButton);
                        fillView(currentViewData);
                        openDialog(viewDialog);
                        return;
                    }

                    const viewEditButton = event.target.closest('[data-view-edit]');
                    if (viewEditButton && currentViewData) {
                        viewDialog?.close();
                        fillEdit(currentViewData);
                        openDialog(editDialog);
                        document.getElementById('edit-nombre-trabajador')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-novedad]');
                    if (editButton) {
                        try {
                            fillEdit(parseData(editButton));
                        } catch (e) {
                            // Si falla el llenado, seguir intentando abrir el dialog
                        }
                        openDialog(editDialog);
                        document.getElementById('edit-nombre-trabajador')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-novedad]');
                    if (deleteButton) {
                        const data = parseDataDelete(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-novedad-trabajador', data.nombre_trabajador);
                            setText('delete-novedad-documento', data.codigo_trabajador ? `Documento ${data.codigo_trabajador}` : '—');
                            openDialog(deleteDialog);
                        }
                    }
                });

                document.querySelectorAll('[data-tab-target]').forEach((button) => {
                    button.addEventListener('click', () => {
                        document.getElementById(button.dataset.tabTarget)?.click();
                    });
                });
            })();
        </script>
    @endpush
</x-app-layout>
