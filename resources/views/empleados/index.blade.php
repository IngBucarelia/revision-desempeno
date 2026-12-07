@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = $editEmpleado && ($editBag->any() || request()->filled('editar'));

    $importErrors = session('import_errors', []);
    $importErrorCount = session('import_error_count', count($importErrors));
    $importImported = session('import_imported', 0);
    $openImportModal = ! empty($importErrors) || request()->boolean('importar');

    $currentPage = $empleados->currentPage();
    $lastPage = $empleados->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);
@endphp

<x-app-layout title="Listado de Empleados | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Personal" title="Listado de Empleados" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO DEL MÓDULO --}}
            <section class="module-hero" aria-labelledby="empleados-hero-title">
                <div class="module-hero-copy">
                    <h1 id="empleados-hero-title" class="module-hero-title">Listado de Empleados</h1>
                    <p class="module-hero-subtitle">
                        Consulta, filtra y administra la información del talento humano registrado en nómina.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        id="btn-importar-empleados"
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        command="show-modal"
                        commandfor="modal-importar-empleados"
                        data-open-dialog="modal-importar-empleados"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        <span>Importar</span>
                    </button>

                    <button
                        id="btn-nuevo-empleado"
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-empleado"
                        data-open-dialog="modal-crear-empleado"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                            <circle cx="8.5" cy="7" r="4" />
                            <line x1="20" y1="8" x2="20" y2="14" />
                            <line x1="23" y1="11" x2="17" y2="11" />
                        </svg>
                        <span>Agregar nuevo</span>
                    </button>
                </div>
            </section>

            {{-- RESUMEN KPI --}}
            <section class="module-stats-grid" aria-label="Resumen de empleados">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Empleados activos</p>
                        <p class="module-stat-value">{{ $totalActivos }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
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
                        <p class="module-stat-label">Roles / cargos</p>
                        <p class="module-stat-value">{{ $totalRoles }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="7" width="18" height="13" rx="2" />
                            <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            <path d="M3 12h18" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Con jefe asignado</p>
                        <p class="module-stat-value">{{ $conJefe }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <polyline points="17 11 19 13 23 9" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Áreas / labores</p>
                        <p class="module-stat-value">{{ $totalLabores }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18" />
                            <path d="M5 21V7l7-4 7 4v14" />
                            <path d="M9 21v-4h6v4" />
                            <path d="M9 11h.01M15 11h.01" />
                        </svg>
                    </span>
                </article>
            </section>

            {{-- PANEL DE FILTROS Y TABLA --}}
            <section class="module-panel" aria-labelledby="empleados-table-caption">
                <form
                    class="module-toolbar"
                    method="GET"
                    action="{{ route('empleados.index') }}"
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
                            placeholder="Buscar por nombre, cédula, correo o cargo..."
                            aria-label="Buscar empleados por nombre, cédula, correo, cargo o rol"
                            autocomplete="off"
                            spellcheck="false"
                            data-filter-search
                        >
                        <button
                            type="button"
                            class="module-search-clear"
                            data-filter-clear
                            aria-label="Limpiar búsqueda"
                            @if ($search === '') hidden @endif
                        >×</button>
                    </div>

                    <select
                        name="rol"
                        class="module-filter-select"
                        aria-label="Filtrar por rol"
                        data-filter-select
                    >
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}" @selected($rol === $roleOption)>
                                {{ \Illuminate\Support\Str::ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    </select>

                    <div class="module-toolbar-meta">
                        @if ($search !== '' || $rol !== '')
                            <a href="{{ route('empleados.index') }}" class="module-reset-link">Limpiar filtros</a>
                        @endif
                        <span role="status">
                            Mostrando {{ $empleados->firstItem() ?? 0 }}–{{ $empleados->lastItem() ?? 0 }} de {{ $empleados->total() }}
                        </span>
                    </div>
                </form>

                @if ($empleados->isEmpty())
                    <div class="module-empty-state">
                        <p>No se encontraron empleados que coincidan con los filtros aplicados.</p>
                        @if ($search !== '' || $rol !== '')
                            <a href="{{ route('empleados.index') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                        @else
                            <button
                                type="button"
                                class="corp-btn corp-btn--primary"
                                command="show-modal"
                                commandfor="modal-crear-empleado"
                                data-open-dialog="modal-crear-empleado"
                            >
                                Agregar el primer empleado
                            </button>
                        @endif
                    </div>
                @else
                    <div
                        tabindex="0"
                        role="region"
                        aria-labelledby="empleados-table-caption"
                        class="module-table-wrapper"
                    >
                        <table
                            class="module-table module-table--compact"
                            style="--col-label-2: 'Cédula'; --col-label-3: 'Cargo / Labor'; --col-label-4: 'Rol'; --col-label-5: 'Acciones';"
                        >
                            <caption id="empleados-table-caption" class="visually-hidden">
                                Listado de empleados activos
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Colaborador</th>
                                    <th scope="col">Cédula</th>
                                    <th scope="col">Cargo / Labor</th>
                                    <th scope="col">Rol</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($empleados as $empleado)
                                    @php
                                        $parts = preg_split('/\s+/', trim((string) $empleado->nombre)) ?: [];
                                        $initials = collect($parts)
                                            ->take(2)
                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('') ?: 'E';

                                        $payload = [
                                            'id' => $empleado->id,
                                            'codigo' => $empleado->codigo,
                                            'nombre' => $empleado->nombre,
                                            'correo' => $empleado->correo,
                                            'telefono' => $empleado->telefono,
                                            'labor' => $empleado->labor,
                                            'rol' => $empleado->rol,
                                            'estado_civil' => $empleado->estado_civil,
                                            'numero_contrato' => $empleado->numero_contrato,
                                            'fecha_ingreso' => $empleado->fecha_ingreso,
                                            'fecha_terminacion' => $empleado->fecha_terminacion,
                                            'periodo_prueba' => $empleado->periodo_prueba,
                                            'id_jefe' => $empleado->id_jefe,
                                            'jefe_nombre' => $jefeNames->get($empleado->id_jefe)
                                                ?: ((int) $empleado->id_jefe > 0 ? 'Registro no disponible' : 'No asignado'),
                                            'initials' => $initials,
                                        ];
                                    @endphp

                                    <tr>
                                        <th scope="row">
                                            <div class="table-user-cell">
                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                <div class="table-user-details">
                                                    <span class="module-cell-ellipsis" title="{{ $empleado->nombre }}">
                                                        {{ $empleado->nombre }}
                                                    </span>
                                                    <span class="table-user-email" title="{{ $empleado->correo }}">
                                                        {{ $empleado->correo ?: 'Sin correo' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </th>

                                        <td class="table-mono">{{ $empleado->codigo ?: '—' }}</td>

                                        <td>
                                            {{ $empleado->labor ? \Illuminate\Support\Str::ucfirst($empleado->labor) : '—' }}
                                        </td>

                                        <td>
                                            @if ($empleado->rol)
                                                <span class="table-pill table-pill--sky" title="{{ $empleado->rol }}">
                                                    {{ \Illuminate\Support\Str::ucfirst($empleado->rol) }}
                                                </span>
                                            @else
                                                <span class="table-pill table-pill--slate">Sin rol</span>
                                            @endif
                                        </td>

                                        <td class="table-actions-cell">
                                            <div class="table-actions-group">
                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--view"
                                                    aria-label="Ver información de {{ $empleado->nombre }}"
                                                    title="Ver detalle"
                                                    data-view-empleado
                                                    data-empleado='@json($payload)'
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                        <circle cx="12" cy="12" r="3" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--edit"
                                                    aria-label="Editar empleado {{ $empleado->nombre }}"
                                                    title="Editar empleado"
                                                    data-edit-empleado
                                                    data-empleado='@json($payload)'
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 20h9" />
                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--delete"
                                                    aria-label="Eliminar empleado {{ $empleado->nombre }}"
                                                    title="Eliminar empleado"
                                                    data-delete-empleado
                                                    data-empleado='@json($payload)'
                                                >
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
                            Mostrando {{ $empleados->firstItem() }}–{{ $empleados->lastItem() }} de {{ $empleados->total() }} empleados
                        </span>

                        @if ($empleados->hasPages())
                            <nav class="module-pagination-controls" aria-label="Paginación de empleados">
                                @if ($empleados->onFirstPage())
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m15 18-6-6 6-6" />
                                        </svg>
                                    </span>
                                @else
                                    <a href="{{ $empleados->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m15 18-6-6 6-6" />
                                        </svg>
                                    </a>
                                @endif

                                @if ($pageStart > 1)
                                    <a href="{{ $empleados->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                    @if ($pageStart > 2)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                @endif

                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                    @if ($page === $currentPage)
                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $empleados->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endfor

                                @if ($pageEnd < $lastPage)
                                    @if ($pageEnd < $lastPage - 1)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                    <a href="{{ $empleados->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                @endif

                                @if ($empleados->hasMorePages())
                                    <a href="{{ $empleados->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" />
                                        </svg>
                                    </a>
                                @else
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página siguiente">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" />
                                        </svg>
                                    </span>
                                @endif
                            </nav>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- SUGERENCIAS PARA LOS CAMPOS EDITABLES --}}
    <datalist id="roles-empleado-list">
        @foreach ($roles as $roleOption)
            <option value="{{ $roleOption }}"></option>
        @endforeach
    </datalist>

    <datalist id="labores-empleado-list">
        @foreach ($labores as $laborOption)
            <option value="{{ $laborOption }}"></option>
        @endforeach
    </datalist>

    <datalist id="estados-civiles-list">
        @foreach ($estadosCiviles as $estadoCivil)
            <option value="{{ $estadoCivil }}"></option>
        @endforeach
    </datalist>

    {{-- MODAL: IMPORTAR EMPLEADOS DESDE EXCEL / CSV --}}
    <dialog
        id="modal-importar-empleados"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-importar-empleados-title"
        @if ($openImportModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-importar-empleados-title" class="corp-dialog-title">Importar empleados</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-importar-empleados"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-importar-empleados"
            class="corp-dialog-body"
            method="POST"
            action="{{ route('empleados.importar') }}"
            enctype="multipart/form-data"
            data-module-form
            aria-labelledby="modal-importar-empleados-title"
        >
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

            <div class="import-guide">
                <h2 class="import-guide-title">Antes de cargar el archivo</h2>
                <ul class="import-guide-list">
                    <li>La <strong>primera fila</strong> debe tener los encabezados y cada fila siguiente un empleado.</li>
                    <li>Formatos permitidos: <strong>.xlsx</strong> o <strong>.csv</strong> (máximo 10 MB). Si usas CSV, guárdalo como <strong>CSV UTF-8</strong>.</li>
                    <li>Escribe el <strong>código (cédula)</strong> como texto para evitar que Excel lo convierta a notación científica.</li>
                    <li>Las fechas deben ir como texto en formato <strong>AAAA-MM-DD</strong> (ejemplo: 2024-01-15).</li>
                    <li>Si el <strong>código ya existe</strong>, el registro se actualiza; si no, se crea.</li>
                    <li>Usa <strong>estado = 1</strong> para que el empleado quede activo y aparezca en el listado.</li>
                    <li>En <strong>id_jefe</strong> puedes poner el ID interno o la cédula del jefe.</li>
                    <li>El <strong>correo</strong> es único: no puede repetirse en otro empleado.</li>
                </ul>
            </div>

            <div class="import-columns">
                <table class="import-columns-table">
                    <caption class="visually-hidden">Columnas aceptadas en el archivo de importación</caption>
                    <thead>
                        <tr>
                            <th scope="col">Columna</th>
                            <th scope="col">Obligatoria</th>
                            <th scope="col">Ejemplo / observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>codigo</code></td>
                            <td><span class="import-req import-req--yes">Sí</span></td>
                            <td>1193216382 · texto, único</td>
                        </tr>
                        <tr>
                            <td><code>nombre</code></td>
                            <td><span class="import-req import-req--yes">Sí</span></td>
                            <td>ABREU CASTELLANOS LUIS MANUEL</td>
                        </tr>
                        <tr>
                            <td><code>fecha_ingreso</code></td>
                            <td><span class="import-req import-req--yes">Sí</span></td>
                            <td>2022-01-17</td>
                        </tr>
                        <tr>
                            <td><code>labor</code></td>
                            <td><span class="import-req import-req--yes">Sí</span></td>
                            <td>RECEPCION</td>
                        </tr>
                        <tr>
                            <td><code>telefono</code></td>
                            <td><span class="import-req import-req--rec">Recomendada</span></td>
                            <td>3175833899</td>
                        </tr>
                        <tr>
                            <td><code>estado_civil</code></td>
                            <td><span class="import-req import-req--rec">Recomendada</span></td>
                            <td>Soltero</td>
                        </tr>
                        <tr>
                            <td><code>correo</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>correo@empresa.com · único</td>
                        </tr>
                        <tr>
                            <td><code>rol</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>operario de planta</td>
                        </tr>
                        <tr>
                            <td><code>periodo_prueba</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>2022-01-31</td>
                        </tr>
                        <tr>
                            <td><code>numero_contrato</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>1</td>
                        </tr>
                        <tr>
                            <td><code>fecha_terminacion</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>2024-06-30</td>
                        </tr>
                        <tr>
                            <td><code>id_jefe</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>3348 o cédula del jefe</td>
                        </tr>
                        <tr>
                            <td><code>estado</code></td>
                            <td><span class="import-req import-req--no">Opcional</span></td>
                            <td>1 = activo, 0 = inactivo</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="corp-field">
                <label for="import-archivo" class="corp-label">Archivo de Excel o CSV <span aria-hidden="true">*</span></label>
                <p id="import-archivo-hint" class="corp-hint">Selecciona el archivo .xlsx o .csv que deseas cargar.</p>
                <input
                    id="import-archivo"
                    type="file"
                    name="archivo"
                    class="corp-input corp-input--file"
                    accept=".xlsx,.csv"
                    required
                    aria-describedby="import-archivo-hint"
                    data-error="import-archivo-error"
                >
                <p id="import-archivo-error" class="corp-field-error">Selecciona el archivo que deseas importar.</p>
            </div>

            <footer class="corp-dialog-footer">
                <a
                    class="corp-btn corp-btn--secondary import-download-link"
                    href="{{ route('empleados.importar.plantilla') }}"
                >
                    Descargar plantilla
                </a>
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-importar-empleados"
                    data-close-dialog
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--primary">
                    Importar empleados
                </button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 1: CREAR EMPLEADO --}}
    <dialog
        id="modal-crear-empleado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-empleado-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-empleado-title" class="corp-dialog-title">Registrar nuevo empleado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-crear-empleado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-crear-empleado"
            class="corp-dialog-body"
            method="POST"
            action="{{ route('empleados.store') }}"
            data-module-form
            aria-labelledby="modal-crear-empleado-title"
        >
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
                    <label for="create-nombre" class="corp-label">Nombre completo <span aria-hidden="true">*</span></label>
                    <input
                        id="create-nombre"
                        type="text"
                        name="nombre"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('nombre') : '' }}"
                        required
                        autofocus
                        autocomplete="name"
                        maxlength="255"
                        data-error="create-nombre-error"
                    >
                    <p id="create-nombre-error" class="corp-field-error">Ingresa el nombre completo del empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-codigo" class="corp-label">Cédula / Documento <span aria-hidden="true">*</span></label>
                    <p id="create-codigo-hint" class="corp-hint">Solo dígitos numéricos.</p>
                    <input
                        id="create-codigo"
                        type="text"
                        name="codigo"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('codigo') : '' }}"
                        required
                        inputmode="numeric"
                        pattern="[0-9]{1,20}"
                        maxlength="20"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        aria-describedby="create-codigo-hint"
                        data-error="create-codigo-error"
                    >
                    <p id="create-codigo-error" class="corp-field-error">Ingresa el número de documento (solo dígitos).</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-correo" class="corp-label">Correo electrónico <span aria-hidden="true">*</span></label>
                    <input
                        id="create-correo"
                        type="email"
                        name="correo"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('correo') : '' }}"
                        required
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        maxlength="255"
                        data-error="create-correo-error"
                    >
                    <p id="create-correo-error" class="corp-field-error">Ingresa un correo electrónico válido.</p>
                </div>

                <div class="corp-field">
                    <label for="create-telefono" class="corp-label">Teléfono <span aria-hidden="true">*</span></label>
                    <input
                        id="create-telefono"
                        type="tel"
                        name="telefono"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('telefono') : '' }}"
                        required
                        inputmode="tel"
                        maxlength="20"
                        autocomplete="tel"
                        data-error="create-telefono-error"
                    >
                    <p id="create-telefono-error" class="corp-field-error">Ingresa el número de teléfono.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-estado-civil" class="corp-label">Estado civil <span aria-hidden="true">*</span></label>
                    <input
                        id="create-estado-civil"
                        type="text"
                        name="estado_civil"
                        list="estados-civiles-list"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('estado_civil', 'Soltero') : 'Soltero' }}"
                        required
                        maxlength="40"
                        data-error="create-estado-civil-error"
                    >
                    <p id="create-estado-civil-error" class="corp-field-error">Selecciona o escribe el estado civil.</p>
                </div>

                <div class="corp-field">
                    <label for="create-labor" class="corp-label">Cargo / Labor <span aria-hidden="true">*</span></label>
                    <input
                        id="create-labor"
                        type="text"
                        name="labor"
                        list="labores-empleado-list"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('labor') : '' }}"
                        required
                        maxlength="100"
                        data-error="create-labor-error"
                    >
                    <p id="create-labor-error" class="corp-field-error">Ingresa el cargo o labor.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-rol" class="corp-label">Rol <span aria-hidden="true">*</span></label>
                    <input
                        id="create-rol"
                        type="text"
                        name="rol"
                        list="roles-empleado-list"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('rol') : '' }}"
                        required
                        maxlength="100"
                        data-error="create-rol-error"
                    >
                    <p id="create-rol-error" class="corp-field-error">Selecciona o escribe el rol.</p>
                </div>

                <div class="corp-field">
                    <label for="create-numero-contrato" class="corp-label">Número de contrato</label>
                    <input
                        id="create-numero-contrato"
                        type="text"
                        name="numero_contrato"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('numero_contrato') : '' }}"
                        maxlength="50"
                    >
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-ingreso" class="corp-label">Fecha de ingreso <span aria-hidden="true">*</span></label>
                    <input
                        id="create-fecha-ingreso"
                        type="date"
                        name="fecha_ingreso"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('fecha_ingreso') : '' }}"
                        required
                        data-error="create-fecha-ingreso-error"
                    >
                    <p id="create-fecha-ingreso-error" class="corp-field-error">Selecciona la fecha de ingreso.</p>
                </div>

                <div class="corp-field">
                    <label for="create-fecha-terminacion" class="corp-label">Fecha de terminación</label>
                    <input
                        id="create-fecha-terminacion"
                        type="date"
                        name="fecha_terminacion"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('fecha_terminacion') : '' }}"
                    >
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-periodo-prueba" class="corp-label">Fin del periodo de prueba</label>
                    <p class="corp-hint">Fecha en que finaliza el periodo de prueba (opcional).</p>
                    <input
                        id="create-periodo-prueba"
                        type="date"
                        name="periodo_prueba"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('periodo_prueba') : '' }}"
                    >
                </div>

                <div class="corp-field">
                    <label for="create-id-jefe" class="corp-label">Jefe inmediato <span aria-hidden="true">*</span></label>
                    <select
                        id="create-id-jefe"
                        name="id_jefe"
                        class="corp-select"
                        required
                        data-error="create-id-jefe-error"
                    >
                        <option value="" disabled @selected(! $openCreateModal || ! old('id_jefe'))>Selecciona un jefe inmediato</option>
                        @foreach ($jefes as $jefe)
                            <option value="{{ $jefe->id }}" @selected($openCreateModal && (string) old('id_jefe') === (string) $jefe->id)>
                                {{ $jefe->nombre }} ({{ $jefe->codigo }}){{ (int) $jefe->estado === 0 ? ' · inactivo' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p id="create-id-jefe-error" class="corp-field-error">Selecciona el jefe inmediato.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-crear-empleado"
                    data-close-dialog
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--primary">
                    Guardar empleado
                </button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 2: EDITAR EMPLEADO --}}
    <dialog
        id="modal-editar-empleado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-empleado-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-empleado-title" class="corp-dialog-title">Editar empleado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-editar-empleado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-empleado"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('empleados.update', $editEmpleado->id) : '' }}"
            data-action-template="{{ route('empleados.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-empleado-title"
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
                    <label for="edit-nombre" class="corp-label">Nombre completo <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-nombre"
                        type="text"
                        name="nombre"
                        class="corp-input"
                        value="{{ $openEditModal ? old('nombre', $editEmpleado?->nombre) : '' }}"
                        required
                        autofocus
                        autocomplete="name"
                        maxlength="255"
                        data-error="edit-nombre-error"
                    >
                    <p id="edit-nombre-error" class="corp-field-error">Ingresa el nombre completo del empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-codigo" class="corp-label">Cédula / Documento <span aria-hidden="true">*</span></label>
                    <p id="edit-codigo-hint" class="corp-hint">Solo dígitos numéricos.</p>
                    <input
                        id="edit-codigo"
                        type="text"
                        name="codigo"
                        class="corp-input"
                        value="{{ $openEditModal ? old('codigo', $editEmpleado?->codigo) : '' }}"
                        required
                        inputmode="numeric"
                        pattern="[0-9]{1,20}"
                        maxlength="20"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        aria-describedby="edit-codigo-hint"
                        data-error="edit-codigo-error"
                    >
                    <p id="edit-codigo-error" class="corp-field-error">Ingresa el número de documento (solo dígitos).</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-correo" class="corp-label">Correo electrónico <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-correo"
                        type="email"
                        name="correo"
                        class="corp-input"
                        value="{{ $openEditModal ? old('correo', $editEmpleado?->correo) : '' }}"
                        required
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        maxlength="255"
                        data-error="edit-correo-error"
                    >
                    <p id="edit-correo-error" class="corp-field-error">Ingresa un correo electrónico válido.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-telefono" class="corp-label">Teléfono <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-telefono"
                        type="tel"
                        name="telefono"
                        class="corp-input"
                        value="{{ $openEditModal ? old('telefono', $editEmpleado?->telefono) : '' }}"
                        required
                        inputmode="tel"
                        maxlength="20"
                        autocomplete="tel"
                        data-error="edit-telefono-error"
                    >
                    <p id="edit-telefono-error" class="corp-field-error">Ingresa el número de teléfono.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-estado-civil" class="corp-label">Estado civil <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-estado-civil"
                        type="text"
                        name="estado_civil"
                        list="estados-civiles-list"
                        class="corp-input"
                        value="{{ $openEditModal ? old('estado_civil', $editEmpleado?->estado_civil) : '' }}"
                        required
                        maxlength="40"
                        data-error="edit-estado-civil-error"
                    >
                    <p id="edit-estado-civil-error" class="corp-field-error">Selecciona o escribe el estado civil.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-labor" class="corp-label">Cargo / Labor <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-labor"
                        type="text"
                        name="labor"
                        list="labores-empleado-list"
                        class="corp-input"
                        value="{{ $openEditModal ? old('labor', $editEmpleado?->labor) : '' }}"
                        required
                        maxlength="100"
                        data-error="edit-labor-error"
                    >
                    <p id="edit-labor-error" class="corp-field-error">Ingresa el cargo o labor.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-rol" class="corp-label">Rol <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-rol"
                        type="text"
                        name="rol"
                        list="roles-empleado-list"
                        class="corp-input"
                        value="{{ $openEditModal ? old('rol', $editEmpleado?->rol) : '' }}"
                        required
                        maxlength="100"
                        data-error="edit-rol-error"
                    >
                    <p id="edit-rol-error" class="corp-field-error">Selecciona o escribe el rol.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-numero-contrato" class="corp-label">Número de contrato</label>
                    <input
                        id="edit-numero-contrato"
                        type="text"
                        name="numero_contrato"
                        class="corp-input"
                        value="{{ $openEditModal ? old('numero_contrato', $editEmpleado?->numero_contrato) : '' }}"
                        maxlength="50"
                    >
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-ingreso" class="corp-label">Fecha de ingreso <span aria-hidden="true">*</span></label>
                    <input
                        id="edit-fecha-ingreso"
                        type="date"
                        name="fecha_ingreso"
                        class="corp-input"
                        value="{{ $openEditModal ? old('fecha_ingreso', $editEmpleado?->fecha_ingreso) : '' }}"
                        required
                        data-error="edit-fecha-ingreso-error"
                    >
                    <p id="edit-fecha-ingreso-error" class="corp-field-error">Selecciona la fecha de ingreso.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-fecha-terminacion" class="corp-label">Fecha de terminación</label>
                    <input
                        id="edit-fecha-terminacion"
                        type="date"
                        name="fecha_terminacion"
                        class="corp-input"
                        value="{{ $openEditModal ? old('fecha_terminacion', $editEmpleado?->fecha_terminacion) : '' }}"
                    >
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-periodo-prueba" class="corp-label">Fin del periodo de prueba</label>
                    <p class="corp-hint">Fecha en que finaliza el periodo de prueba (opcional).</p>
                    <input
                        id="edit-periodo-prueba"
                        type="date"
                        name="periodo_prueba"
                        class="corp-input"
                        value="{{ $openEditModal ? old('periodo_prueba', $editEmpleado?->periodo_prueba) : '' }}"
                    >
                </div>

                <div class="corp-field">
                    <label for="edit-id-jefe" class="corp-label">Jefe inmediato <span aria-hidden="true">*</span></label>
                    <p class="corp-hint">No puede ser el mismo empleado.</p>
                    <select
                        id="edit-id-jefe"
                        name="id_jefe"
                        class="corp-select"
                        required
                        data-error="edit-id-jefe-error"
                    >
                        <option value="" disabled @selected(! $openEditModal || ! old('id_jefe', $editEmpleado?->id_jefe))>Selecciona un jefe inmediato</option>
                        @if ($openEditModal && $editEmpleado?->id_jefe && ! $jefes->contains('id', (int) $editEmpleado->id_jefe))
                            <option value="{{ $editEmpleado->id_jefe }}" data-legacy-jefe selected>
                                Jefe actual (registro no disponible)
                            </option>
                        @endif
                        @foreach ($jefes as $jefe)
                            <option value="{{ $jefe->id }}" @selected($openEditModal && (string) old('id_jefe', $editEmpleado?->id_jefe) === (string) $jefe->id)>
                                {{ $jefe->nombre }} ({{ $jefe->codigo }}){{ (int) $jefe->estado === 0 ? ' · inactivo' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p id="edit-id-jefe-error" class="corp-field-error">Selecciona el jefe inmediato.</p>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-editar-empleado"
                    data-close-dialog
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--primary">
                    Guardar cambios
                </button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 3: VER EMPLEADO --}}
    <dialog
        id="modal-ver-empleado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-ver-empleado-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-ver-empleado-title" class="corp-dialog-title">Ficha del empleado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-ver-empleado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">E</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-nombre" class="view-empleado-name">—</h2>
                    <p id="view-subtitle" class="view-empleado-sub">—</p>
                    <span class="table-pill table-pill--emerald">Activo</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Identificación y contacto</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Cédula / Documento</dt>
                            <dd id="view-codigo" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Correo electrónico</dt>
                            <dd id="view-correo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Teléfono</dt>
                            <dd id="view-telefono" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Estado civil</dt>
                            <dd id="view-estado-civil">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información laboral</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Cargo / Labor</dt>
                            <dd id="view-labor">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Rol</dt>
                            <dd id="view-rol">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Número de contrato</dt>
                            <dd id="view-contrato" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Jefe inmediato</dt>
                            <dd id="view-jefe">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha de ingreso</dt>
                            <dd id="view-fecha-ingreso" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha de terminación</dt>
                            <dd id="view-fecha-terminacion" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fin del periodo de prueba</dt>
                            <dd id="view-periodo-prueba" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button
                type="button"
                class="corp-btn corp-btn--secondary"
                command="request-close"
                commandfor="modal-ver-empleado"
                data-close-dialog
            >
                Cerrar
            </button>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>
                Editar datos
            </button>
        </footer>
    </dialog>

    {{-- MODAL 4: ELIMINAR EMPLEADO --}}
    <dialog
        id="modal-eliminar-empleado"
        class="corp-dialog corp-dialog--compact"
        closedby="any"
        aria-labelledby="modal-eliminar-empleado-title"
    >
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-empleado-title" class="corp-dialog-title">Eliminar empleado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-eliminar-empleado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-eliminar-empleado"
            class="corp-dialog-body"
            method="POST"
            action=""
            data-action-template="{{ route('empleados.destroy', '__ID__') }}"
            aria-labelledby="modal-eliminar-empleado-title"
        >
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas eliminar a este empleado? Dejará de aparecer en el listado y no podrá asignarse en nuevos registros. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-empleado-nombre"></strong><br>
                <span id="delete-empleado-email"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-eliminar-empleado"
                    data-close-dialog
                    autofocus
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--danger">
                    Sí, eliminar
                </button>
            </footer>
        </form>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-empleado');
                const editDialog = document.getElementById('modal-editar-empleado');
                const deleteDialog = document.getElementById('modal-eliminar-empleado');
                const editForm = document.getElementById('form-editar-empleado');
                const deleteForm = document.getElementById('form-eliminar-empleado');
                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';

                let currentViewData = null;

                const parseData = (button) => {
                    try {
                        return JSON.parse(button.dataset.empleado || '{}');
                    } catch (error) {
                        return {};
                    }
                };

                const openDialog = (dialog) => {
                    if (!dialog) {
                        return;
                    }
                    dialog.removeAttribute('data-closing');
                    if (!dialog.open) {
                        dialog.showModal();
                    }
                };

                const setText = (id, value) => {
                    const element = document.getElementById(id);
                    if (!element) {
                        return;
                    }
                    const hasValue = value !== null && value !== undefined && String(value).trim() !== '';
                    element.textContent = hasValue ? value : '—';
                };

                const setValue = (id, value) => {
                    const element = document.getElementById(id);
                    if (element) {
                        element.value = value ?? '';
                    }
                };

                const formatDate = (value) => {
                    if (!value) {
                        return '—';
                    }
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
                    return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
                };

                const fillView = (data) => {
                    setText('view-nombre', data.nombre);
                    setText('view-subtitle', [data.labor, data.rol].filter(Boolean).join(' · ') || '—');
                    setText('view-codigo', data.codigo);
                    setText('view-correo', data.correo);
                    setText('view-telefono', data.telefono);
                    setText('view-estado-civil', data.estado_civil);
                    setText('view-labor', data.labor);
                    setText('view-rol', data.rol);
                    setText('view-contrato', data.numero_contrato);
                    setText('view-jefe', data.jefe_nombre);
                    setText('view-fecha-ingreso', formatDate(data.fecha_ingreso));
                    setText('view-fecha-terminacion', formatDate(data.fecha_terminacion));
                    setText('view-periodo-prueba', formatDate(data.periodo_prueba));

                    const avatar = document.getElementById('view-avatar');
                    if (avatar) {
                        avatar.textContent = data.initials || 'E';
                    }
                };

                const fillEdit = (data) => {
                    if (!editForm) {
                        return;
                    }

                    editForm.action = editTemplate.replace('__ID__', data.id || '');

                    setValue('edit-nombre', data.nombre);
                    setValue('edit-codigo', data.codigo);
                    setValue('edit-correo', data.correo);
                    setValue('edit-telefono', data.telefono);
                    setValue('edit-estado-civil', data.estado_civil);
                    setValue('edit-labor', data.labor);
                    setValue('edit-rol', data.rol);
                    setValue('edit-numero-contrato', data.numero_contrato);
                    setValue('edit-fecha-ingreso', data.fecha_ingreso);
                    setValue('edit-fecha-terminacion', data.fecha_terminacion);
                    setValue('edit-periodo-prueba', data.periodo_prueba);

                    const jefeSelect = document.getElementById('edit-id-jefe');
                    if (jefeSelect) {
                        jefeSelect.querySelectorAll('option[data-legacy-jefe]').forEach((option) => option.remove());

                        Array.from(jefeSelect.options).forEach((option) => {
                            if (option.value === '') {
                                option.disabled = true;
                                return;
                            }
                            option.disabled = option.value === String(data.id);
                        });

                        const currentJefe = data.id_jefe ? String(data.id_jefe) : '';
                        if (currentJefe && !Array.from(jefeSelect.options).some((option) => option.value === currentJefe)) {
                            const legacy = document.createElement('option');
                            legacy.value = currentJefe;
                            legacy.textContent = 'Jefe actual (registro no disponible)';
                            legacy.dataset.legacyJefe = 'true';
                            jefeSelect.append(legacy);
                        }

                        jefeSelect.value = currentJefe;
                    }

                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-empleado]');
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
                        document.getElementById('edit-nombre')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-empleado]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-nombre')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-empleado]');
                    if (deleteButton) {
                        const data = parseData(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-empleado-nombre', data.nombre);
                            setText('delete-empleado-email', data.correo);
                            openDialog(deleteDialog);
                        }
                    }
                });

                const filterForm = document.querySelector('[data-server-filters]');
                if (filterForm) {
                    const searchInput = filterForm.querySelector('[data-filter-search]');
                    const clearButton = filterForm.querySelector('[data-filter-clear]');
                    const roleSelect = filterForm.querySelector('[data-filter-select]');
                    let debounceTimer;

                    const submitFilters = () => {
                        if (typeof filterForm.requestSubmit === 'function') {
                            filterForm.requestSubmit();
                        } else {
                            filterForm.submit();
                        }
                    };

                    searchInput?.addEventListener('input', () => {
                        if (clearButton) {
                            clearButton.hidden = searchInput.value.trim() === '';
                        }
                        window.clearTimeout(debounceTimer);
                        debounceTimer = window.setTimeout(submitFilters, 450);
                    });

                    clearButton?.addEventListener('click', () => {
                        if (searchInput) {
                            searchInput.value = '';
                        }
                        if (clearButton) {
                            clearButton.hidden = true;
                        }
                        window.clearTimeout(debounceTimer);
                        submitFilters();
                    });

                    roleSelect?.addEventListener('change', () => {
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
