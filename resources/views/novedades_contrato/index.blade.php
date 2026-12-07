@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = isset($editRecord) && $editRecord && ($editBag->any() || request()->filled('editar'));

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
    $editRecord = null;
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

                                                        $payload = [
                                                            'id' => $novedad->id,
                                                            'nombre_trabajador' => $empleadoNombre,
                                                            'codigo_trabajador' => $novedad->codigo_trabajador,
                                                            'tipo_novedad' => $tipoLabel,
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

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-novedad');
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

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-novedad]');
                    if (viewButton) {
                        currentViewData = parseData(viewButton);
                        fillView(currentViewData);
                        openDialog(viewDialog);
                        return;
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
