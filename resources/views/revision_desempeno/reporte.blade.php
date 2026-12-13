@php
    $etapaMeta = [
        'gh' => ['label' => 'Gestión Humana', 'class' => 'table-pill--sky'],
        'jefe' => ['label' => 'Jefatura', 'class' => 'table-pill--teal'],
        'sst' => ['label' => 'SST', 'class' => 'table-pill--amber'],
        'gerencia' => ['label' => 'Gerencia', 'class' => 'table-pill--rose'],
        'terminado' => ['label' => 'Terminado', 'class' => 'table-pill--emerald'],
    ];

    $hayFiltros = $search !== ''
        || $etapa !== ''
        || $anio !== ''
        || $fechaInicio !== ''
        || $fechaFin !== '';
@endphp

<x-app-layout title="Reporte de Revisiones | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Operación y Desempeño" title="Reporte de Revisiones" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="reporte-revision-hero-title">
                <div class="module-hero-copy">
                    <h1 id="reporte-revision-hero-title" class="module-hero-title">Reporte de Revisiones de Desempeño</h1>
                    <p class="module-hero-subtitle">
                        Consulta, filtra y genera reportes PDF de las revisiones de desempeño registradas.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <a
                        href="{{ route('revision_desempeno.index') }}"
                        class="module-hero-cta module-hero-cta--secondary"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" />
                        </svg>
                        <span>Volver a revisión de desempeño</span>
                    </a>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de revisiones">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Revisiones totales</p>
                        <p class="module-stat-value">{{ $totalRevisiones }}</p>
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
                        <p class="module-stat-label">Terminadas</p>
                        <p class="module-stat-value">{{ $revisionesTerminadas }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Pendientes</p>
                        <p class="module-stat-value">{{ $revisionesPendientes }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                    </span>
                </article>
            </section>

            <section class="module-panel" aria-label="Listado y filtros de reportes de revisión">
                <div class="module-tabpanel-inner">
                    <form
                        class="module-toolbar"
                        method="GET"
                        action="{{ route('revision_desempeno.reporte') }}"
                        role="search"
                        data-server-filters
                    >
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
                            @foreach ($etapaMeta as $etapaKey => $meta)
                                <option value="{{ $etapaKey }}" @selected($etapa === $etapaKey)>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>

                        <select name="anio" class="module-filter-select" aria-label="Filtrar por año" data-filter-select>
                            <option value="">Todos los años</option>
                            @foreach ($anios as $anioOpcion)
                                <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                            @endforeach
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
                                <a href="{{ route('revision_desempeno.reporte') }}" class="module-reset-link">Limpiar filtros</a>
                            @endif
                            <span role="status">
                                Mostrando {{ $registros->firstItem() ?? 0 }}–{{ $registros->lastItem() ?? 0 }} de {{ $registros->total() }}
                            </span>
                        </div>
                    </form>

                    @if ($registros->isEmpty())
                        <div class="module-empty-state">
                            <p>No se encontraron revisiones que coincidan con los filtros aplicados.</p>
                            @if ($hayFiltros)
                                <a href="{{ route('revision_desempeno.reporte') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                            @endif
                        </div>
                    @else
                        <div tabindex="0" role="region" aria-labelledby="revision-reporte-table-caption" class="module-table-wrapper">
                            <table
                                class="module-table module-table--compact"
                                style="--col-label-2: 'Empleado'; --col-label-3: 'Etapa'; --col-label-4: 'Fecha solicitud'; --col-label-5: 'Cumple'; --col-label-6: 'Acciones';"
                            >
                                <caption id="revision-reporte-table-caption" class="visually-hidden">
                                    Listado de revisiones de desempeño para reportes
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 2.5rem;">
                                            <input
                                                type="checkbox"
                                                id="select-all-revisiones"
                                                aria-label="Seleccionar todas las revisiones de esta página"
                                            >
                                        </th>
                                        <th scope="col">Empleado</th>
                                        <th scope="col">Etapa</th>
                                        <th scope="col">Fecha solicitud</th>
                                        <th scope="col">Cumple</th>
                                        <th scope="col">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($registros as $registro)
                                        @php
                                            $etapaKey = $registro->etapaActual();
                                            $meta = $etapaMeta[$etapaKey] ?? ['label' => 'Sin etapa', 'class' => 'table-pill--slate'];

                                            $parts = preg_split('/\s+/', trim((string) $registro->nombre_trabajador)) ?: [];
                                            $initials = collect($parts)
                                                ->take(2)
                                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                ->implode('') ?: 'R';

                                            $cumpleValor = $registro->gerenciaCumpleNormalizado();
                                            $cumpleLabel = $registro->gerenciaCumpleEtiqueta();
                                            $cumpleClass = match ($cumpleValor) {
                                                'si' => 'table-pill--emerald',
                                                'no' => 'table-pill--rose',
                                                default => 'table-pill--slate',
                                            };

                                            $fechaSolicitud = $registro->fecha_solicitud
                                                ? \Illuminate\Support\Carbon::parse($registro->fecha_solicitud)->format('d/m/Y')
                                                : '—';
                                        @endphp

                                        <tr>
                                            <td>
                                                <input
                                                    type="checkbox"
                                                    name="ids[]"
                                                    value="{{ $registro->id }}"
                                                    form="form-pdf-seleccionados"
                                                    class="checkbox-selector"
                                                    aria-label="Seleccionar revisión de {{ $registro->nombre_trabajador }}"
                                                >
                                            </td>

                                            <th scope="row">
                                                <div class="table-user-cell">
                                                    <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                    <div class="table-user-details">
                                                        <span class="module-cell-ellipsis" title="{{ $registro->nombre_trabajador }}">{{ $registro->nombre_trabajador }}</span>
                                                        <span class="table-user-email table-mono">#{{ $registro->id }} · {{ $registro->cedula }}</span>
                                                    </div>
                                                </div>
                                            </th>

                                            <td>
                                                <span class="table-pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                            </td>

                                            <td class="table-mono">{{ $fechaSolicitud }}</td>

                                            <td>
                                                <span class="table-pill {{ $cumpleClass }}">{{ $cumpleLabel }}</span>
                                            </td>

                                            <td class="table-actions-cell">
                                                <div class="table-actions-group">
                                                    <a
                                                        href="{{ route('revision.imprimir', $registro->id) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="table-action-btn table-action-btn--print"
                                                        title="Imprimir PDF"
                                                        aria-label="Imprimir PDF de {{ $registro->nombre_trabajador }}"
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
                                Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} revisiones
                            </span>

                            @if ($registros->hasPages())
                                <nav class="module-pagination-controls" aria-label="Paginación de revisiones">
                                    @if ($registros->onFirstPage())
                                        <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                        </span>
                                    @else
                                        <a href="{{ $registros->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                        </a>
                                    @endif

                                    @if ($pageStart > 1)
                                        <a href="{{ $registros->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                        @if ($pageStart > 2)
                                            <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                        @endif
                                    @endif

                                    @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                        @if ($page === $currentPage)
                                            <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                        @else
                                            <a href="{{ $registros->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                        @endif
                                    @endfor

                                    @if ($pageEnd < $lastPage)
                                        @if ($pageEnd < $lastPage - 1)
                                            <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                        @endif
                                        <a href="{{ $registros->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                    @endif

                                    @if ($registros->hasMorePages())
                                        <a href="{{ $registros->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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

                        <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: flex-end; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(15, 23, 42, 0.08);">
                            <form id="form-pdf-seleccionados" action="{{ route('revision_desempeno.reporte_pdf') }}" method="POST" target="_blank">
                                @csrf
                                <button
                                    type="submit"
                                    class="corp-btn corp-btn--primary"
                                    aria-label="Generar PDF con las revisiones seleccionadas"
                                >
                                    Generar PDF Seleccionados
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            document.getElementById('select-all-revisiones')?.addEventListener('change', (event) => {
                const checked = event.target.checked;
                document.querySelectorAll('.checkbox-selector').forEach((checkbox) => {
                    checkbox.checked = checked;
                });
            });
        </script>
    @endpush
</x-app-layout>
