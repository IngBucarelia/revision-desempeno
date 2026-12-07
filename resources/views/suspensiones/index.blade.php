@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $importBag = $viewErrors->getBag('default');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));

    $importErrors = session('import_errors', []);
    $importErrorCount = session('import_error_count', count($importErrors));
    $importImported = session('import_imported', 0);
    $openImportModal = ! empty($importErrors) || $importBag->any() || request()->boolean('importar');

    $currentPage = $suspensiones->currentPage();
    $lastPage = $suspensiones->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $faltasUrl = url('/buscar-faltas-disciplinarias/suspenciones/__CEDULA__');
@endphp

<x-app-layout title="Suspensiones | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
    @endpush

    <x-appbar section="Personal" title="Suspensiones" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="suspensiones-hero-title">
                <div class="module-hero-copy">
                    <h1 id="suspensiones-hero-title" class="module-hero-title">Suspensiones</h1>
                    <p class="module-hero-subtitle">
                        Administra las suspensiones del personal, sus periodos y los días de sanción acumulados.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        command="show-modal"
                        commandfor="modal-importar-suspensiones"
                        data-open-dialog="modal-importar-suspensiones"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Importar</span>
                    </button>

                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-suspension"
                        data-open-dialog="modal-crear-suspension"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Agregar nueva</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de suspensiones">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Suspensiones activas</p>
                        <p class="module-stat-value">{{ $totalRegistros }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="m9 16 6-6M15 16l-6-6" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Días acumulados</p>
                        <p class="module-stat-value">{{ $totalDias }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Este mes</p>
                        <p class="module-stat-value">{{ $esteMes }}</p>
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
                        <p class="module-stat-label">Empleados sancionados</p>
                        <p class="module-stat-value">{{ $empleadosAfectados }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </span>
                </article>
            </section>

            <section class="module-panel" aria-labelledby="suspensiones-table-caption">
                <form class="module-toolbar" method="GET" action="{{ route('suspensiones.index') }}" role="search" data-server-filters>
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
                            placeholder="Buscar por cédula, empleado, código de falta o fecha..."
                            aria-label="Buscar suspensiones por cédula, empleado, código de falta o fecha"
                            autocomplete="off"
                            spellcheck="false"
                            data-filter-search
                        >
                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                    </div>

                    <select name="anio" class="module-filter-select" aria-label="Filtrar por año" data-filter-select>
                        <option value="">Todos los años</option>
                        @foreach ($anios as $anioOpcion)
                            <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                        @endforeach
                    </select>

                    <div class="module-toolbar-meta">
                        @if ($search !== '' || $anio !== '')
                            <a href="{{ route('suspensiones.index') }}" class="module-reset-link">Limpiar filtros</a>
                        @endif
                        <span role="status">
                            Mostrando {{ $suspensiones->firstItem() ?? 0 }}–{{ $suspensiones->lastItem() ?? 0 }} de {{ $suspensiones->total() }}
                        </span>
                    </div>
                </form>

                @if ($suspensiones->isEmpty())
                    <div class="module-empty-state">
                        <p>No se encontraron suspensiones que coincidan con los filtros aplicados.</p>
                        @if ($search !== '' || $anio !== '')
                            <a href="{{ route('suspensiones.index') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                        @else
                            <button type="button" class="corp-btn corp-btn--primary" command="show-modal" commandfor="modal-crear-suspension" data-open-dialog="modal-crear-suspension">
                                Registrar la primera suspensión
                            </button>
                        @endif
                    </div>
                @else
                    <div tabindex="0" role="region" aria-labelledby="suspensiones-table-caption" class="module-table-wrapper">
                        <table
                            class="module-table module-table--compact"
                            style="--col-label-2: 'Código falta'; --col-label-3: 'Registro'; --col-label-4: 'Periodo'; --col-label-5: 'Días'; --col-label-6: 'Acciones';"
                        >
                            <caption id="suspensiones-table-caption" class="visually-hidden">
                                Listado de suspensiones activas
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Empleado</th>
                                    <th scope="col">Código falta</th>
                                    <th scope="col">Registro</th>
                                    <th scope="col">Periodo</th>
                                    <th scope="col">Días</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($suspensiones as $suspension)
                                    @php
                                        $empleadoNombre = $suspension->empleado?->nombre ?? 'Empleado no registrado';
                                        $parts = preg_split('/\s+/', trim((string) $empleadoNombre)) ?: [];
                                        $initials = collect($parts)
                                            ->take(2)
                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('') ?: 'S';

                                        $payload = [
                                            'id' => $suspension->id,
                                            'cedula' => $suspension->cedula,
                                            'empleado_nombre' => $empleadoNombre,
                                            'codigo_falta' => $suspension->codigo_falta,
                                            'fecha_registro' => $suspension->fecha_registro,
                                            'fecha_inicio' => $suspension->fecha_inicio,
                                            'fecha_fin' => $suspension->fecha_fin,
                                            'total_dias' => $suspension->total_dias,
                                            'initials' => $initials,
                                        ];
                                    @endphp

                                    <tr>
                                        <th scope="row">
                                            <div class="table-user-cell">
                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                <div class="table-user-details">
                                                    <span class="module-cell-ellipsis" title="{{ $empleadoNombre }}">{{ $empleadoNombre }}</span>
                                                    <span class="table-user-email" title="{{ $suspension->cedula }}">{{ $suspension->cedula }}</span>
                                                </div>
                                            </div>
                                        </th>

                                        <td>
                                            <span class="table-pill table-pill--sky" title="Código de falta">{{ $suspension->codigo_falta ?: '—' }}</span>
                                        </td>

                                        <td class="table-mono">{{ $formatDate($suspension->fecha_registro) }}</td>

                                        <td class="table-mono">
                                            {{ $formatDate($suspension->fecha_inicio) }} – {{ $formatDate($suspension->fecha_fin) }}
                                        </td>

                                        <td>
                                            <span class="table-pill table-pill--amber">{{ $suspension->total_dias }} día(s)</span>
                                        </td>

                                        <td class="table-actions-cell">
                                            <div class="table-actions-group">
                                                <button type="button" class="table-action-btn table-action-btn--view" aria-label="Ver suspensión de {{ $empleadoNombre }}" title="Ver detalle" data-view-suspension data-record='@json($payload)'>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </button>

                                                <button type="button" class="table-action-btn table-action-btn--edit" aria-label="Editar suspensión de {{ $empleadoNombre }}" title="Editar suspensión" data-edit-suspension data-record='@json($payload)'>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 20h9" />
                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                    </svg>
                                                </button>

                                                <button type="button" class="table-action-btn table-action-btn--delete" aria-label="Eliminar suspensión de {{ $empleadoNombre }}" title="Eliminar suspensión" data-delete-suspension data-record='@json($payload)'>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18" />
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="module-pagination-bar">
                        <span>
                            Mostrando {{ $suspensiones->firstItem() }}–{{ $suspensiones->lastItem() }} de {{ $suspensiones->total() }} suspensiones
                        </span>

                        @if ($suspensiones->hasPages())
                            <nav class="module-pagination-controls" aria-label="Paginación de suspensiones">
                                @if ($suspensiones->onFirstPage())
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                    </span>
                                @else
                                    <a href="{{ $suspensiones->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                    </a>
                                @endif

                                @if ($pageStart > 1)
                                    <a href="{{ $suspensiones->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                    @if ($pageStart > 2)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                @endif

                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                    @if ($page === $currentPage)
                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $suspensiones->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endfor

                                @if ($pageEnd < $lastPage)
                                    @if ($pageEnd < $lastPage - 1)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                    <a href="{{ $suspensiones->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                @endif

                                @if ($suspensiones->hasMorePages())
                                    <a href="{{ $suspensiones->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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
            </section>
        </div>
    </div>

    {{-- MODAL: IMPORTAR SUSPENSIONES --}}
    <dialog id="modal-importar-suspensiones" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-importar-suspensiones-title" @if ($openImportModal) data-auto-open="true" @endif>
        <header class="corp-dialog-header">
            <h1 id="modal-importar-suspensiones-title" class="corp-dialog-title">Importar suspensiones</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-importar-suspensiones" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
            </button>
        </header>

        <form id="form-importar-suspensiones" class="corp-dialog-body" method="POST" action="{{ route('suspensiones.import.store') }}" enctype="multipart/form-data" data-module-form aria-labelledby="modal-importar-suspensiones-title">
            @csrf

            @if (! empty($importErrors))
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>
                        @if ($importImported > 0)
                            Se importaron {{ $importImported }} registro(s), pero {{ $importErrorCount }} fila(s) presentaron problemas:
                        @else
                            No se pudo importar el archivo ({{ $importErrorCount }} problema(s)):
                        @endif
                    </strong>
                    <ul>
                        @foreach ($importErrors as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                    @if ($importErrorCount > count($importErrors))
                        <p>… y {{ $importErrorCount - count($importErrors) }} problema(s) más.</p>
                    @endif
                </div>
            @endif

            @if ($importBag->any())
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>Revisa el archivo:</strong>
                    <ul>
                        @foreach ($importBag->all() as $importError)
                            <li>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="import-guide">
                <h2 class="import-guide-title">Antes de cargar el archivo</h2>
                <ul class="import-guide-list">
                    <li>La <strong>primera fila</strong> debe tener los encabezados y cada fila siguiente una suspensión.</li>
                    <li>Formatos permitidos: <strong>.xlsx</strong> o <strong>.csv</strong> (máximo 10 MB). Si usas CSV, guárdalo como <strong>CSV UTF-8</strong>.</li>
                    <li>Las fechas deben ir como texto en formato <strong>AAAA-MM-DD</strong> (ejemplo: 2024-01-15).</li>
                    <li>La <strong>cédula</strong> debe pertenecer a un empleado registrado.</li>
                    <li>La fecha de inicio no puede ser posterior a la fecha fin.</li>
                    <li>Si el <strong>total_dias</strong> viene vacío, se calcula automáticamente con las fechas.</li>
                    <li>No se permite duplicar una suspensión activa con la misma cédula y el mismo periodo.</li>
                </ul>
            </div>

            <div class="import-columns">
                <table class="import-columns-table">
                    <caption class="visually-hidden">Columnas aceptadas en el archivo de importación</caption>
                    <thead>
                        <tr><th scope="col">Columna</th><th scope="col">Obligatoria</th><th scope="col">Ejemplo / observación</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><code>cedula</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>1193216382 · empleado registrado</td></tr>
                        <tr><td><code>codigo_falta</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>ID de la falta disciplinaria sancionada</td></tr>
                        <tr><td><code>fecha_registro</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>2024-01-15</td></tr>
                        <tr><td><code>fecha_inicio</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>2024-01-15</td></tr>
                        <tr><td><code>fecha_fin</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>2024-01-17 · mayor o igual al inicio</td></tr>
                        <tr><td><code>total_dias</code></td><td><span class="import-req import-req--rec">Recomendada</span></td><td>3 · si viene vacío se calcula</td></tr>
                        <tr><td><code>estado</code></td><td><span class="import-req import-req--no">Opcional</span></td><td>1 = activa, 0 = inactiva</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="corp-field">
                <label for="import-archivo-suspensiones" class="corp-label">Archivo de Excel o CSV <span aria-hidden="true">*</span></label>
                <p id="import-archivo-suspensiones-hint" class="corp-hint">Selecciona el archivo .xlsx o .csv que deseas cargar.</p>
                <input id="import-archivo-suspensiones" type="file" name="archivo" class="corp-input corp-input--file" accept=".xlsx,.csv" required aria-describedby="import-archivo-suspensiones-hint" data-error="import-archivo-suspensiones-error">
                <p id="import-archivo-suspensiones-error" class="corp-field-error">Selecciona el archivo que deseas importar.</p>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-importar-suspensiones" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Importar suspensiones</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: CREAR SUSPENSIÓN --}}
    <dialog id="modal-crear-suspension" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-crear-suspension-title" @if ($openCreateModal) data-auto-open="true" @endif>
        <header class="corp-dialog-header">
            <h1 id="modal-crear-suspension-title" class="corp-dialog-title">Registrar nueva suspensión</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-suspension" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
            </button>
        </header>

        <form id="form-crear-suspension" class="corp-dialog-body" method="POST" action="{{ route('suspensiones.store') }}" data-module-form data-dias-form aria-labelledby="modal-crear-suspension-title">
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
                    <label for="create-cedula-suspension" class="corp-label">Empleado <span aria-hidden="true">*</span></label>
                    <select id="create-cedula-suspension" name="cedula" class="corp-select" required data-error="create-cedula-suspension-error">
                        <option value="" disabled @selected(! $openCreateModal || ! old('cedula'))>Selecciona un empleado</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->codigo }}" @selected($openCreateModal && (string) old('cedula') === (string) $empleado->codigo)>
                                {{ $empleado->nombre }} ({{ $empleado->codigo }})
                            </option>
                        @endforeach
                    </select>
                    <p id="create-cedula-suspension-error" class="corp-field-error">Selecciona el empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-codigo-falta-suspension" class="corp-label">Falta disciplinaria <span aria-hidden="true">*</span></label>
                    <select
                        id="create-codigo-falta-suspension"
                        name="codigo_falta"
                        class="corp-select"
                        required
                        data-faltas-select
                        data-faltas-url="{{ $faltasUrl }}"
                        data-current="{{ $openCreateModal ? old('codigo_falta') : '' }}"
                        data-error="create-codigo-falta-suspension-error"
                    >
                        <option value="">Selecciona una falta disciplinaria</option>
                    </select>
                    <p id="create-codigo-falta-suspension-error" class="corp-field-error">Selecciona la falta disciplinaria.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-registro-suspension" class="corp-label">Fecha de registro <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-registro-suspension" type="date" name="fecha_registro" class="corp-input" value="{{ $openCreateModal ? old('fecha_registro', now()->toDateString()) : now()->toDateString() }}" required data-error="create-fecha-registro-suspension-error">
                    <p id="create-fecha-registro-suspension-error" class="corp-field-error">Selecciona la fecha de registro.</p>
                </div>

                <div class="corp-field">
                    <label for="create-total-dias-suspension" class="corp-label">Total de días</label>
                    <input id="create-total-dias-suspension" type="number" name="total_dias" class="corp-input" value="{{ $openCreateModal ? old('total_dias') : '' }}" readonly min="1" data-error="create-total-dias-suspension-error">
                    <p id="create-total-dias-suspension-error" class="corp-field-error">El total de días se calcula con las fechas.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-inicio-suspension" class="corp-label">Fecha de inicio <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-inicio-suspension" type="date" name="fecha_inicio" class="corp-input" value="{{ $openCreateModal ? old('fecha_inicio') : '' }}" required data-error="create-fecha-inicio-suspension-error">
                    <p id="create-fecha-inicio-suspension-error" class="corp-field-error">Selecciona la fecha de inicio.</p>
                </div>

                <div class="corp-field">
                    <label for="create-fecha-fin-suspension" class="corp-label">Fecha fin <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-fin-suspension" type="date" name="fecha_fin" class="corp-input" value="{{ $openCreateModal ? old('fecha_fin') : '' }}" required data-error="create-fecha-fin-suspension-error">
                    <p id="create-fecha-fin-suspension-error" class="corp-field-error">Selecciona la fecha fin.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-suspension" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar suspensión</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR SUSPENSIÓN --}}
    <dialog id="modal-editar-suspension" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-editar-suspension-title" @if ($openEditModal) data-auto-open="true" @endif>
        <header class="corp-dialog-header">
            <h1 id="modal-editar-suspension-title" class="corp-dialog-title">Editar suspensión</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-suspension" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
            </button>
        </header>

        <form
            id="form-editar-suspension"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('suspensiones.update', $editRecord->id) : '' }}"
            data-action-template="{{ route('suspensiones.update', '__ID__') }}"
            data-module-form
            data-dias-form
            aria-labelledby="modal-editar-suspension-title"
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
                    <label for="edit-cedula-suspension" class="corp-label">Empleado <span aria-hidden="true">*</span></label>
                    <select id="edit-cedula-suspension" name="cedula" class="corp-select" required data-error="edit-cedula-suspension-error">
                        <option value="" disabled @selected(! $openEditModal || ! old('cedula', $editRecord?->cedula))>Selecciona un empleado</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->codigo }}" @selected($openEditModal && (string) old('cedula', $editRecord?->cedula) === (string) $empleado->codigo)>
                                {{ $empleado->nombre }} ({{ $empleado->codigo }})
                            </option>
                        @endforeach
                    </select>
                    <p id="edit-cedula-suspension-error" class="corp-field-error">Selecciona el empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-codigo-falta-suspension" class="corp-label">Falta disciplinaria <span aria-hidden="true">*</span></label>
                    <select
                        id="edit-codigo-falta-suspension"
                        name="codigo_falta"
                        class="corp-select"
                        required
                        data-faltas-select
                        data-faltas-url="{{ $faltasUrl }}"
                        data-current="{{ $openEditModal ? old('codigo_falta', $editRecord?->codigo_falta) : '' }}"
                        data-error="edit-codigo-falta-suspension-error"
                    >
                        <option value="">Selecciona una falta disciplinaria</option>
                    </select>
                    <p id="edit-codigo-falta-suspension-error" class="corp-field-error">Selecciona la falta disciplinaria.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-registro-suspension" class="corp-label">Fecha de registro <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-registro-suspension" type="date" name="fecha_registro" class="corp-input" value="{{ $openEditModal ? old('fecha_registro', $editRecord?->fecha_registro) : '' }}" required data-error="edit-fecha-registro-suspension-error">
                    <p id="edit-fecha-registro-suspension-error" class="corp-field-error">Selecciona la fecha de registro.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-total-dias-suspension" class="corp-label">Total de días</label>
                    <input id="edit-total-dias-suspension" type="number" name="total_dias" class="corp-input" value="{{ $openEditModal ? old('total_dias', $editRecord?->total_dias) : '' }}" readonly min="1" data-error="edit-total-dias-suspension-error">
                    <p id="edit-total-dias-suspension-error" class="corp-field-error">El total de días se calcula con las fechas.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-inicio-suspension" class="corp-label">Fecha de inicio <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-inicio-suspension" type="date" name="fecha_inicio" class="corp-input" value="{{ $openEditModal ? old('fecha_inicio', $editRecord?->fecha_inicio) : '' }}" required data-error="edit-fecha-inicio-suspension-error">
                    <p id="edit-fecha-inicio-suspension-error" class="corp-field-error">Selecciona la fecha de inicio.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-fecha-fin-suspension" class="corp-label">Fecha fin <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-fin-suspension" type="date" name="fecha_fin" class="corp-input" value="{{ $openEditModal ? old('fecha_fin', $editRecord?->fecha_fin) : '' }}" required data-error="edit-fecha-fin-suspension-error">
                    <p id="edit-fecha-fin-suspension-error" class="corp-field-error">Selecciona la fecha fin.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-suspension" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER SUSPENSIÓN --}}
    <dialog id="modal-ver-suspension" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-suspension-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-suspension-title" class="corp-dialog-title">Ficha de la suspensión</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-suspension" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-suspension-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">S</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-suspension-empleado" class="view-empleado-name">—</h2>
                    <p id="view-suspension-subtitle" class="view-empleado-sub">—</p>
                    <span class="table-pill table-pill--rose">Suspensión</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Empleado y registro</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item"><dt>Cédula</dt><dd id="view-suspension-cedula" class="table-mono">—</dd></div>
                        <div class="profile-fact-item"><dt>Código de falta</dt><dd id="view-suspension-codigo-falta" class="table-mono">—</dd></div>
                        <div class="profile-fact-item"><dt>Fecha de registro</dt><dd id="view-suspension-registro" class="table-mono">—</dd></div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Periodo</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item"><dt>Fecha de inicio</dt><dd id="view-suspension-inicio" class="table-mono">—</dd></div>
                        <div class="profile-fact-item"><dt>Fecha fin</dt><dd id="view-suspension-fin" class="table-mono">—</dd></div>
                        <div class="profile-fact-item"><dt>Total de días</dt><dd id="view-suspension-dias">—</dd></div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-suspension" data-close-dialog>Cerrar</button>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    {{-- MODAL: ELIMINAR SUSPENSIÓN --}}
    <dialog id="modal-eliminar-suspension" class="corp-dialog corp-dialog--compact" closedby="any" aria-labelledby="modal-eliminar-suspension-title">
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-suspension-title" class="corp-dialog-title">Eliminar suspensión</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-eliminar-suspension" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
            </button>
        </header>

        <form id="form-eliminar-suspension" class="corp-dialog-body" method="POST" action="" data-action-template="{{ route('suspensiones.destroy', '__ID__') }}" aria-labelledby="modal-eliminar-suspension-title">
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas eliminar esta suspensión? Dejará de aparecer en el listado. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-suspension-empleado"></strong><br>
                <span id="delete-suspension-periodo"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-eliminar-suspension" data-close-dialog autofocus>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--danger">Sí, eliminar</button>
            </footer>
        </form>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-suspension');
                const editDialog = document.getElementById('modal-editar-suspension');
                const deleteDialog = document.getElementById('modal-eliminar-suspension');
                const editForm = document.getElementById('form-editar-suspension');
                const deleteForm = document.getElementById('form-eliminar-suspension');
                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';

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

                const setValue = (id, value) => {
                    const element = document.getElementById(id);
                    if (element) element.value = value ?? '';
                };

                const formatDate = (value) => {
                    if (!value) return '—';
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
                    return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
                };

                const loadFaltas = (form, selectedValue = '') => {
                    const cedulaSelect = form?.querySelector('[name="cedula"]');
                    const faltaSelect = form?.querySelector('[data-faltas-select]');
                    if (!cedulaSelect || !faltaSelect) return;

                    const cedula = cedulaSelect.value;
                    const urlTemplate = faltaSelect.dataset.faltasUrl || '';
                    faltaSelect.replaceChildren(new Option('Selecciona una falta disciplinaria', ''));

                    if (!cedula || !urlTemplate) return;

                    fetch(urlTemplate.replace('__CEDULA__', encodeURIComponent(cedula)))
                        .then((response) => response.ok ? response.json() : [])
                        .then((data) => {
                            data.forEach((falta) => {
                                faltaSelect.append(new Option(
                                    `Falta #${falta.id} - ${falta.descripcion_falta} - ${falta.fecha_reporte}`,
                                    falta.id
                                ));
                            });

                            if (selectedValue && !Array.from(faltaSelect.options).some((option) => option.value === String(selectedValue))) {
                                faltaSelect.append(new Option(`Falta #${selectedValue} (actual)`, selectedValue));
                            }

                            if (selectedValue) {
                                faltaSelect.value = String(selectedValue);
                            }
                        })
                        .catch(() => {});
                };

                const bindFaltas = (form) => {
                    if (!form) return;
                    const cedulaSelect = form.querySelector('[name="cedula"]');
                    const faltaSelect = form.querySelector('[data-faltas-select]');
                    if (!cedulaSelect || !faltaSelect) return;

                    cedulaSelect.addEventListener('change', () => loadFaltas(form));

                    if (cedulaSelect.value) {
                        loadFaltas(form, faltaSelect.dataset.current || '');
                    }
                };

                const bindDias = (form) => {
                    if (!form) return;
                    const inicio = form.querySelector('[name="fecha_inicio"]');
                    const fin = form.querySelector('[name="fecha_fin"]');
                    const total = form.querySelector('[name="total_dias"]');
                    if (!inicio || !fin || !total) return;

                    const calc = () => {
                        if (!inicio.value || !fin.value) {
                            total.value = '';
                            return;
                        }

                        const start = new Date(`${inicio.value}T00:00:00`);
                        const end = new Date(`${fin.value}T00:00:00`);

                        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) {
                            total.value = '';
                            return;
                        }

                        const days = Math.floor((end - start) / 86400000) + 1;
                        total.value = days > 0 ? days : '';
                    };

                    inicio.addEventListener('change', calc);
                    fin.addEventListener('change', calc);
                    calc();
                };

                document.querySelectorAll('form[data-dias-form]').forEach((form) => {
                    bindDias(form);
                    bindFaltas(form);
                });

                const fillView = (data) => {
                    setText('view-suspension-empleado', data.empleado_nombre);
                    setText('view-suspension-subtitle', data.cedula ? `Cédula ${data.cedula}` : '—');
                    setText('view-suspension-cedula', data.cedula);
                    setText('view-suspension-codigo-falta', data.codigo_falta);
                    setText('view-suspension-registro', formatDate(data.fecha_registro));
                    setText('view-suspension-inicio', formatDate(data.fecha_inicio));
                    setText('view-suspension-fin', formatDate(data.fecha_fin));
                    setText('view-suspension-dias', data.total_dias ? `${data.total_dias} día(s)` : '—');

                    const avatar = document.getElementById('view-suspension-avatar');
                    if (avatar) avatar.textContent = data.initials || 'S';
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-cedula-suspension', data.cedula);
                    setValue('edit-fecha-registro-suspension', data.fecha_registro);
                    setValue('edit-fecha-inicio-suspension', data.fecha_inicio);
                    setValue('edit-fecha-fin-suspension', data.fecha_fin);
                    setValue('edit-total-dias-suspension', data.total_dias);

                    const faltaSelect = editForm.querySelector('[data-faltas-select]');
                    if (faltaSelect) faltaSelect.dataset.current = data.codigo_falta || '';
                    loadFaltas(editForm, data.codigo_falta || '');

                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-suspension]');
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
                        document.getElementById('edit-cedula-suspension')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-suspension]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-cedula-suspension')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-suspension]');
                    if (deleteButton) {
                        const data = parseData(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-suspension-empleado', data.empleado_nombre);
                            setText('delete-suspension-periodo', `${formatDate(data.fecha_inicio)} – ${formatDate(data.fecha_fin)}`);
                            openDialog(deleteDialog);
                        }
                    }
                });

                const filterForm = document.querySelector('[data-server-filters]');
                if (filterForm) {
                    const searchInput = filterForm.querySelector('[data-filter-search]');
                    const clearButton = filterForm.querySelector('[data-filter-clear]');
                    const filterSelect = filterForm.querySelector('[data-filter-select]');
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

                    filterSelect?.addEventListener('change', () => {
                        window.clearTimeout(debounceTimer);
                        submitFilters();
                    });

                    filterForm.addEventListener('submit', () => {
                        window.clearTimeout(debounceTimer);
                    });
                }
            })();
        </script>
    @endpush
</x-app-layout>
