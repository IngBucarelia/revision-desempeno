@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    $currentPage = $otrosis->currentPage();
    $lastPage = $otrosis->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = $movimientos->lastPage();
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    $isOtrosiTab = $activeTab === 'otrosi';
    $prorrogasSugeridas = (int) request()->input('prorrogas', 1);
    $empleadoSeleccionadoId = old('empleado_id', $empleadoPreseleccionado?->id);
@endphp

<x-app-layout title="Otrosí | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Personal" title="Otrosí" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="otrosi-hero-title">
                <div class="module-hero-copy">
                    <h1 id="otrosi-hero-title" class="module-hero-title">Otrosí al contrato</h1>
                    <p class="module-hero-subtitle">
                        Consulta los otrosí del personal, administra sus renovaciones y revisa el historial de movimientos en un solo lugar.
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
                        commandfor="modal-crear-otrosi"
                        data-open-dialog="modal-crear-otrosi"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nuevo otrosí</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de otrosí">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Otrosí registrados</p>
                        <p class="module-stat-value">{{ $totalOtrosis }}</p>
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
                        <p class="module-stat-label">Renovaciones este mes</p>
                        <p class="module-stat-value">{{ $renovacionesMes }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="m9 16 2 2 4-4" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Empleados con otrosí</p>
                        <p class="module-stat-value">{{ $empleadosConOtrosi }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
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

            <section class="module-panel" aria-label="Otrosí y movimientos">
                <div class="module-tabs" data-module-tabs>
                    <div class="module-tablist" role="tablist" aria-label="Secciones de Otrosí">
                        <button
                            type="button"
                            id="tab-otrosi"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isOtrosiTab ? 'true' : 'false' }}"
                            aria-controls="panel-otrosi"
                            tabindex="{{ $isOtrosiTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h5" />
                            </svg>
                            <span>Otrosí</span>
                            <span class="module-tab-badge">{{ $otrosis->total() }}</span>
                        </button>

                        <button
                            type="button"
                            id="tab-movimientos"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isOtrosiTab ? 'false' : 'true' }}"
                            aria-controls="panel-movimientos"
                            tabindex="{{ $isOtrosiTab ? '-1' : '0' }}"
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
                        {{-- PESTAÑA: OTROSÍ --}}
                        <section
                            id="panel-otrosi"
                            role="tabpanel"
                            aria-labelledby="tab-otrosi"
                            tabindex="{{ $isOtrosiTab ? '0' : '-1' }}"
                            @if (! $isOtrosiTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('otrosis.index') }}"
                                    role="search"
                                    data-server-filters
                                >
                                    <input type="hidden" name="tab" value="otrosi">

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
                                            placeholder="Buscar por empleado, documento o periodo..."
                                            aria-label="Buscar otrosí por empleado, documento o periodo"
                                            autocomplete="off"
                                            spellcheck="false"
                                            data-filter-search
                                        >
                                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                                    </div>

                                    <select name="anio" class="module-filter-select" aria-label="Filtrar otrosí por año de renovación" data-filter-select>
                                        <option value="">Todos los años</option>
                                        @foreach ($anios as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <div class="module-toolbar-meta">
                                        @if ($search !== '' || $anio !== '')
                                            <a href="{{ route('otrosis.index', ['tab' => 'otrosi']) }}" class="module-reset-link">Limpiar filtros</a>
                                        @endif
                                        <span role="status">
                                            Mostrando {{ $otrosis->firstItem() ?? 0 }}–{{ $otrosis->lastItem() ?? 0 }} de {{ $otrosis->total() }}
                                        </span>
                                    </div>
                                </form>

                                @if ($otrosis->isEmpty())
                                    <div class="module-empty-state">
                                        <p>No se encontraron otrosí que coincidan con los filtros aplicados.</p>
                                        @if ($search !== '' || $anio !== '')
                                            <a href="{{ route('otrosis.index', ['tab' => 'otrosi']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @else
                                            <button
                                                type="button"
                                                class="corp-btn corp-btn--primary"
                                                command="show-modal"
                                                commandfor="modal-crear-otrosi"
                                                data-open-dialog="modal-crear-otrosi"
                                            >
                                                Registrar el primer otrosí
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="otrosi-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Documento'; --col-label-3: 'Renovación'; --col-label-4: 'Periodo'; --col-label-5: 'Prórroga'; --col-label-6: 'Acciones';"
                                        >
                                            <caption id="otrosi-table-caption" class="visually-hidden">
                                                Listado de otrosí registrados
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Empleado</th>
                                                    <th scope="col">Documento</th>
                                                    <th scope="col">Renovación</th>
                                                    <th scope="col">Periodo</th>
                                                    <th scope="col">Prórroga</th>
                                                    <th scope="col">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($otrosis as $otrosi)
                                                    @php
                                                        $empleadoNombre = $otrosi->empleado?->nombre ?? 'Empleado no registrado';
                                                        $parts = preg_split('/\s+/', trim((string) $empleadoNombre)) ?: [];
                                                        $initials = collect($parts)
                                                            ->take(2)
                                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                            ->implode('') ?: 'O';

                                                        $payload = [
                                                            'id' => $otrosi->id,
                                                            'empleado_id' => $otrosi->empleado_id,
                                                            'empleado_nombre' => $empleadoNombre,
                                                            'codigo_trabajador' => $otrosi->codigo_trabajador,
                                                            'fecha_renovacion' => $otrosi->fecha_renovacion,
                                                            'periodo' => $otrosi->periodo,
                                                            'numero_prorrogas' => $otrosi->numero_prorrogas,
                                                            'revision_id' => $otrosi->revision_desempeno_id,
                                                            'revision_url' => $otrosi->revisionDesempeno
                                                                ? route('revision_desempeno.index', [
                                                                    'vista' => 'terminadas',
                                                                    'search' => $otrosi->revision_desempeno_id,
                                                                ])
                                                                : null,
                                                            'created_at' => optional($otrosi->created_at)->format('Y-m-d H:i'),
                                                            'initials' => $initials,
                                                            'show_url' => route('otrosis.show', $otrosi->id),
                                                            'pdf_url' => route('otrosis.imprimir', $otrosi->id),
                                                        ];
                                                    @endphp

                                                    <tr>
                                                        <th scope="row">
                                                            <div class="table-user-cell">
                                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis" title="{{ $empleadoNombre }}">{{ $empleadoNombre }}</span>
                                                                    <span class="table-user-email" title="{{ $otrosi->codigo_trabajador }}">{{ $otrosi->codigo_trabajador }}</span>
                                                                </div>
                                                            </div>
                                                        </th>

                                                        <td class="table-mono">{{ $otrosi->codigo_trabajador }}</td>
                                                        <td class="table-mono">{{ $formatDate($otrosi->fecha_renovacion) }}</td>
                                                        <td>{{ $otrosi->periodo }}</td>
                                                        <td>
                                                            <span class="table-pill table-pill--sky">#{{ $otrosi->numero_prorrogas }}</span>
                                                        </td>

                                                        <td class="table-actions-cell">
                                                            <div class="table-actions-group">
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--view"
                                                                    aria-label="Ver otrosí de {{ $empleadoNombre }}"
                                                                    title="Ver detalle"
                                                                    data-view-otrosi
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
                                                                    aria-label="Editar otrosí de {{ $empleadoNombre }}"
                                                                    title="Editar otrosí"
                                                                    data-edit-otrosi
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M12 20h9" />
                                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                    </svg>
                                                                </button>

                                                                <a
                                                                    href="{{ route('otrosis.imprimir', $otrosi->id) }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="table-action-btn table-action-btn--print"
                                                                    aria-label="Imprimir otrosí de {{ $empleadoNombre }}"
                                                                    title="Imprimir PDF"
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M6 9V2h12v7" />
                                                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                        <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                    </svg>
                                                                </a>

                                                                @if ($otrosi->activo)
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--delete"
                                                                        aria-label="Anular otrosí de {{ $empleadoNombre }}"
                                                                        title="Anular otrosí"
                                                                        data-delete-otrosi
                                                                        data-otrosi='@json($payload)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M3 6h18" />
                                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                        </svg>
                                                                    </button>
                                                                @else
                                                                    <span class="table-action-btn" style="opacity:0.5; cursor: not-allowed;" title="Otrosí anulado" aria-label="Otrosí anulado">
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
                                            Mostrando {{ $otrosis->firstItem() }}–{{ $otrosis->lastItem() }} de {{ $otrosis->total() }} otrosí
                                        </span>

                                        @if ($otrosis->hasPages())
                                            <nav class="module-pagination-controls" aria-label="Paginación de otrosí">
                                                @if ($otrosis->onFirstPage())
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </span>
                                                @else
                                                    <a href="{{ $otrosis->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </a>
                                                @endif

                                                @if ($pageStart > 1)
                                                    <a href="{{ $otrosis->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                    @if ($pageStart > 2)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                @endif

                                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                                    @if ($page === $currentPage)
                                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                    @else
                                                        <a href="{{ $otrosis->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                    @endif
                                                @endfor

                                                @if ($pageEnd < $lastPage)
                                                    @if ($pageEnd < $lastPage - 1)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                    <a href="{{ $otrosis->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                                @endif

                                                @if ($otrosis->hasMorePages())
                                                    <a href="{{ $otrosis->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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
                            tabindex="{{ $isOtrosiTab ? '-1' : '0' }}"
                            @if ($isOtrosiTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('otrosis.index') }}"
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
                                            placeholder="Buscar por otrosí, acción, usuario o empleado..."
                                            aria-label="Buscar movimientos por otrosí, acción, usuario o empleado"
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
                                            <a href="{{ route('otrosis.index', ['tab' => 'movimientos']) }}" class="module-reset-link">Limpiar filtros</a>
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
                                            <a href="{{ route('otrosis.index', ['tab' => 'movimientos']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="movimientos-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Otrosí'; --col-label-3: 'Acción'; --col-label-4: 'Usuario';"
                                        >
                                            <caption id="movimientos-table-caption" class="visually-hidden">
                                                Historial de movimientos de otrosí
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Fecha y hora</th>
                                                    <th scope="col">Otrosí</th>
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
                                                            'Actualización' => 'table-pill--amber',
                                                            'Eliminación' => 'table-pill--rose',
                                                            default => 'table-pill--sky',
                                                        };
                                                        $empleadoMovimiento = $movimiento->otrosi?->empleado?->nombre;
                                                    @endphp

                                                    <tr>
                                                        <td class="table-mono">{{ $formatDateTime($movimiento->fecha_hora) }}</td>
                                                        <td>
                                                            <div class="table-user-details">
                                                                <span class="module-cell-ellipsis">
                                                                    Otrosí #{{ $movimiento->codigo_otrosi ?: ($movimiento->otrosi_id ?? '—') }}
                                                                </span>
                                                                @if ($empleadoMovimiento)
                                                                    <span class="table-user-email" title="{{ $empleadoMovimiento }}">{{ $empleadoMovimiento }}</span>
                                                                @endif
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

    {{-- MODAL: CREAR OTROSÍ --}}
    <dialog
        id="modal-crear-otrosi"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-otrosi-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-otrosi-title" class="corp-dialog-title">Registrar nuevo otrosí</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-otrosi" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-otrosi" class="corp-dialog-body" method="POST" action="{{ route('otrosis.store') }}" data-module-form aria-labelledby="modal-crear-otrosi-title">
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
                    <label for="create-empleado" class="corp-label">Empleado <span aria-hidden="true">*</span></label>
                    <select id="create-empleado" name="empleado_id" class="corp-select" required data-error="create-empleado-error">
                        <option value="" disabled @selected(! $empleadoSeleccionadoId)>Selecciona un empleado</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->id }}" @selected((string) $empleadoSeleccionadoId === (string) $empleado->id)>
                                {{ $empleado->nombre }} ({{ $empleado->codigo }})
                            </option>
                        @endforeach
                    </select>
                    <p id="create-empleado-error" class="corp-field-error">Selecciona el empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-periodo" class="corp-label">Periodo de renovación <span aria-hidden="true">*</span></label>
                    <input id="create-periodo" type="text" name="periodo" class="corp-input" value="{{ old('periodo') }}" placeholder="Ej: Tres (03) meses" maxlength="255" required data-error="create-periodo-error">
                    <p id="create-periodo-error" class="corp-field-error">Escribe el periodo de renovación.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-renovacion" class="corp-label">Fecha de renovación <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-renovacion" type="date" name="fecha_renovacion" class="corp-input" value="{{ old('fecha_renovacion') }}" required data-error="create-fecha-renovacion-error">
                    <p id="create-fecha-renovacion-error" class="corp-field-error">Selecciona la fecha de renovación.</p>
                </div>

                <div class="corp-field">
                    <label for="create-numero-prorrogas" class="corp-label">Número de prórrogas <span aria-hidden="true">*</span></label>
                    <input id="create-numero-prorrogas" type="number" name="numero_prorrogas" class="corp-input" value="{{ old('numero_prorrogas', $prorrogasSugeridas) }}" min="1" required data-error="create-numero-prorrogas-error">
                    <p id="create-numero-prorrogas-error" class="corp-field-error">Indica el número de prórrogas.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-otrosi" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar otrosí</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR OTROSÍ --}}
    <dialog
        id="modal-editar-otrosi"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-otrosi-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-otrosi-title" class="corp-dialog-title">Editar otrosí</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-otrosi" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-otrosi"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('otrosis.update', $editRecord->id) : '' }}"
            data-action-template="{{ route('otrosis.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-otrosi-title"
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
                    <label for="edit-empleado-nombre" class="corp-label">Empleado</label>
                    <input id="edit-empleado-nombre" type="text" class="corp-input" value="{{ $openEditModal ? ($editRecord?->empleado?->nombre) : '' }}" readonly>
                </div>

                <div class="corp-field">
                    <label for="edit-empleado-documento" class="corp-label">Documento</label>
                    <input id="edit-empleado-documento" type="text" class="corp-input" value="{{ $openEditModal ? ($editRecord?->codigo_trabajador) : '' }}" readonly>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-periodo" class="corp-label">Periodo de renovación <span aria-hidden="true">*</span></label>
                    <input id="edit-periodo" type="text" name="periodo" class="corp-input" value="{{ old('periodo', $editRecord?->periodo) }}" maxlength="255" required data-error="edit-periodo-error">
                    <p id="edit-periodo-error" class="corp-field-error">Escribe el periodo de renovación.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-fecha-renovacion" class="corp-label">Fecha de renovación <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-renovacion" type="date" name="fecha_renovacion" class="corp-input" value="{{ old('fecha_renovacion', $editRecord?->fecha_renovacion) }}" required data-error="edit-fecha-renovacion-error">
                    <p id="edit-fecha-renovacion-error" class="corp-field-error">Selecciona la fecha de renovación.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-numero-prorrogas" class="corp-label">Número de prórrogas <span aria-hidden="true">*</span></label>
                    <input id="edit-numero-prorrogas" type="number" name="numero_prorrogas" class="corp-input" value="{{ old('numero_prorrogas', $editRecord?->numero_prorrogas) }}" min="1" required data-error="edit-numero-prorrogas-error">
                    <p id="edit-numero-prorrogas-error" class="corp-field-error">Indica el número de prórrogas.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-otrosi" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER OTROSÍ --}}
    <dialog id="modal-ver-otrosi" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-otrosi-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-otrosi-title" class="corp-dialog-title">Ficha del otrosí</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-otrosi" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-otrosi-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">O</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-otrosi-empleado" class="view-empleado-name">—</h2>
                    <p id="view-otrosi-subtitle" class="view-empleado-sub">—</p>
                    <span class="table-pill table-pill--emerald">Otrosí</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Documento</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Documento</dt>
                            <dd id="view-otrosi-documento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Periodo</dt>
                            <dd id="view-otrosi-periodo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Número de prórroga</dt>
                            <dd id="view-otrosi-prorroga">—</dd>
                        </div>
                        <div id="view-otrosi-revision-row" class="profile-fact-item" hidden>
                            <dt>Revisión de origen</dt>
                            <dd>
                                <a id="view-otrosi-revision-link" href="#" class="table-doc-link">—</a>
                            </dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Vigencia</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Fecha de renovación</dt>
                            <dd id="view-otrosi-renovacion" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Registrado</dt>
                            <dd id="view-otrosi-registrado" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-otrosi" data-close-dialog>Cerrar</button>
            <a id="view-otrosi-documento-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Ver documento</a>
            <a id="view-otrosi-pdf-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Imprimir PDF</a>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    {{-- MODAL: ANULAR OTROSÍ --}}
    <dialog
        id="modal-eliminar-otrosi"
        class="corp-dialog corp-dialog--compact"
        closedby="any"
        aria-labelledby="modal-eliminar-otrosi-title"
    >
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-otrosi-title" class="corp-dialog-title">Anular otrosí</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-eliminar-otrosi"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-eliminar-otrosi"
            class="corp-dialog-body"
            method="POST"
            action=""
            data-action-template="{{ route('otrosis.destroy', '__ID__') }}"
            aria-labelledby="modal-eliminar-otrosi-title"
        >
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas anular este otrosí? Dejará de aparecer en el listado y no podrá asignarse en nuevos registros. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-otrosi-empleado"></strong><br>
                <span id="delete-otrosi-documento"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-eliminar-otrosi"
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
                const viewDialog = document.getElementById('modal-ver-otrosi');
                const editDialog = document.getElementById('modal-editar-otrosi');
                const editForm = document.getElementById('form-editar-otrosi');
                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteDialog = document.getElementById('modal-eliminar-otrosi');
                const deleteForm = document.getElementById('form-eliminar-otrosi');
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';
                const viewDocumentoLink = document.getElementById('view-otrosi-documento-link');
                const viewPdfLink = document.getElementById('view-otrosi-pdf-link');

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
                        return JSON.parse(button.dataset.otrosi || '{}');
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

                const setValue = (id, value) => {
                    const element = document.getElementById(id);
                    if (element) element.value = value ?? '';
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
                    setText('view-otrosi-empleado', data.empleado_nombre);
                    setText('view-otrosi-subtitle', data.codigo_trabajador ? `Documento ${data.codigo_trabajador}` : '—');
                    setText('view-otrosi-documento', data.codigo_trabajador);
                    setText('view-otrosi-periodo', data.periodo);
                    setText('view-otrosi-prorroga', data.numero_prorrogas ? `#${data.numero_prorrogas}` : '—');
                    setText('view-otrosi-renovacion', formatDate(data.fecha_renovacion));
                    setText('view-otrosi-registrado', formatDateTime(data.created_at));

                    const revisionRow = document.getElementById('view-otrosi-revision-row');
                    const revisionLink = document.getElementById('view-otrosi-revision-link');
                    if (revisionRow) revisionRow.hidden = !data.revision_url;
                    if (revisionLink) {
                        revisionLink.href = data.revision_url || '#';
                        revisionLink.textContent = data.revision_id ? `Revisión #${data.revision_id}` : '—';
                    }

                    const avatar = document.getElementById('view-otrosi-avatar');
                    if (avatar) avatar.textContent = data.initials || 'O';

                    if (viewDocumentoLink) viewDocumentoLink.href = data.show_url || '#';
                    if (viewPdfLink) viewPdfLink.href = data.pdf_url || '#';
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-empleado-nombre', data.empleado_nombre);
                    setValue('edit-empleado-documento', data.codigo_trabajador);
                    setValue('edit-periodo', data.periodo);
                    setValue('edit-fecha-renovacion', data.fecha_renovacion);
                    setValue('edit-numero-prorrogas', data.numero_prorrogas);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-otrosi]');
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
                        document.getElementById('edit-periodo')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-otrosi]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-periodo')?.focus();
                    }

                    const deleteButton = event.target.closest('[data-delete-otrosi]');
                    if (deleteButton) {
                        const data = parseDataDelete(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-otrosi-empleado', data.empleado_nombre);
                            setText('delete-otrosi-documento', data.codigo_trabajador ? `Documento ${data.codigo_trabajador}` : '—');
                            openDialog(deleteDialog);
                        }
                    }
                });

                document.querySelectorAll('[data-tab-target]').forEach((button) => {
                    button.addEventListener('click', () => {
                        document.getElementById(button.dataset.tabTarget)?.click();
                    });
                });

                document.querySelectorAll('[data-server-filters]').forEach((filterForm) => {
                    const searchInput = filterForm.querySelector('[data-filter-search]');
                    const clearButton = filterForm.querySelector('[data-filter-clear]');
                    const selects = filterForm.querySelectorAll('[data-filter-select]');
                    let debounceTimer;

                    const submitFilters = () => {
                        if (typeof filterForm.requestSubmit === 'function') {
                            filterForm.requestSubmit();
                        } else {
                            filterForm.submit();
                        }
                    };

                    searchInput?.addEventListener('input', () => {
                        if (clearButton) clearButton.hidden = searchInput.value.trim() === '';
                        window.clearTimeout(debounceTimer);
                        debounceTimer = window.setTimeout(submitFilters, 450);
                    });

                    clearButton?.addEventListener('click', () => {
                        if (searchInput) searchInput.value = '';
                        if (clearButton) clearButton.hidden = true;
                        window.clearTimeout(debounceTimer);
                        submitFilters();
                    });

                    selects.forEach((select) => {
                        select.addEventListener('change', () => {
                            window.clearTimeout(debounceTimer);
                            submitFilters();
                        });
                    });

                    filterForm.addEventListener('submit', () => {
                        window.clearTimeout(debounceTimer);
                    });
                });
            })();
        </script>
    @endpush
</x-app-layout>
