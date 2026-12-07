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

    $currentPage = $prorrogas->currentPage();
    $lastPage = $prorrogas->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $todayTs = strtotime(date('Y-m-d'));
    $soonTs = strtotime('+30 days', $todayTs);
@endphp

<x-app-layout title="Prórrogas | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
    @endpush

    <x-appbar section="Personal" title="Prórrogas" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="prorrogas-hero-title">
                <div class="module-hero-copy">
                    <h1 id="prorrogas-hero-title" class="module-hero-title">Prórrogas de contrato</h1>
                    <p class="module-hero-subtitle">
                        Controla los vencimientos, preavisos y causas de terminación de las prórrogas del personal.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        command="show-modal"
                        commandfor="modal-importar-prorrogas"
                        data-open-dialog="modal-importar-prorrogas"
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
                        commandfor="modal-crear-prorroga"
                        data-open-dialog="modal-crear-prorroga"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Agregar nueva</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de prórrogas">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Prórrogas activas</p>
                        <p class="module-stat-value">{{ $totalActivas }}</p>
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
                        <p class="module-stat-label">Vigentes</p>
                        <p class="module-stat-value">{{ $vigentes }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Por vencer (30 días)</p>
                        <p class="module-stat-value">{{ $porVencer }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Vencidas</p>
                        <p class="module-stat-value">{{ $vencidas }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            <path d="M12 9v4M12 17h.01" />
                        </svg>
                    </span>
                </article>
            </section>

            <section class="module-panel" aria-labelledby="prorrogas-table-caption">
                <form
                    class="module-toolbar"
                    method="GET"
                    action="{{ route('prorrogas.index') }}"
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
                            placeholder="Buscar por código, cédula, empleado o causa..."
                            aria-label="Buscar prórrogas por código, cédula, empleado o causa"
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

                    <select name="vencimiento" class="module-filter-select" aria-label="Filtrar por vencimiento" data-filter-select>
                        <option value="">Todos los vencimientos</option>
                        <option value="vigente" @selected($vencimiento === 'vigente')>Vigentes</option>
                        <option value="por_vencer" @selected($vencimiento === 'por_vencer')>Por vencer (30 días)</option>
                        <option value="vencida" @selected($vencimiento === 'vencida')>Vencidas</option>
                    </select>

                    <div class="module-toolbar-meta">
                        @if ($search !== '' || $vencimiento !== '')
                            <a href="{{ route('prorrogas.index') }}" class="module-reset-link">Limpiar filtros</a>
                        @endif
                        <span role="status">
                            Mostrando {{ $prorrogas->firstItem() ?? 0 }}–{{ $prorrogas->lastItem() ?? 0 }} de {{ $prorrogas->total() }}
                        </span>
                    </div>
                </form>

                @if ($prorrogas->isEmpty())
                    <div class="module-empty-state">
                        <p>No se encontraron prórrogas que coincidan con los filtros aplicados.</p>
                        @if ($search !== '' || $vencimiento !== '')
                            <a href="{{ route('prorrogas.index') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                        @else
                            <button
                                type="button"
                                class="corp-btn corp-btn--primary"
                                command="show-modal"
                                commandfor="modal-crear-prorroga"
                                data-open-dialog="modal-crear-prorroga"
                            >
                                Registrar la primera prórroga
                            </button>
                        @endif
                    </div>
                @else
                    <div tabindex="0" role="region" aria-labelledby="prorrogas-table-caption" class="module-table-wrapper">
                        <table
                            class="module-table module-table--compact"
                            style="--col-label-2: 'Código'; --col-label-3: 'Preaviso'; --col-label-4: 'Inicio'; --col-label-5: 'Vencimiento'; --col-label-6: 'Estado'; --col-label-7: 'Acciones';"
                        >
                            <caption id="prorrogas-table-caption" class="visually-hidden">
                                Listado de prórrogas activas
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Empleado</th>
                                    <th scope="col">Código</th>
                                    <th scope="col">Preaviso</th>
                                    <th scope="col">Inicio</th>
                                    <th scope="col">Vencimiento</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($prorrogas as $prorroga)
                                    @php
                                        $empleadoNombre = $prorroga->empleado?->nombre ?? 'Empleado no registrado';
                                        $parts = preg_split('/\s+/', trim((string) $empleadoNombre)) ?: [];
                                        $initials = collect($parts)
                                            ->take(2)
                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('') ?: 'P';

                                        $venceTs = $prorroga->vence_prorroga ? strtotime($prorroga->vence_prorroga) : null;
                                        $status = 'Sin fecha';
                                        $statusClass = 'table-pill--slate';

                                        if ($venceTs !== null) {
                                            if ($venceTs < $todayTs) {
                                                $status = 'Vencida';
                                                $statusClass = 'table-pill--rose';
                                            } elseif ($venceTs <= $soonTs) {
                                                $status = 'Por vencer';
                                                $statusClass = 'table-pill--amber';
                                            } else {
                                                $status = 'Vigente';
                                                $statusClass = 'table-pill--emerald';
                                            }
                                        }

                                        $payload = [
                                            'id' => $prorroga->id,
                                            'codigo' => $prorroga->codigo,
                                            'cedula' => $prorroga->cedula,
                                            'empleado_nombre' => $empleadoNombre,
                                            'preaviso' => (int) $prorroga->preaviso,
                                            'fecha_preaviso' => $prorroga->fecha_preaviso,
                                            'inicio_prorroga' => $prorroga->inicio_prorroga,
                                            'vence_prorroga' => $prorroga->vence_prorroga,
                                            'causa_terminacion_contrato' => $prorroga->causa_terminacion_contrato,
                                            'status' => $status,
                                            'status_class' => $statusClass,
                                            'initials' => $initials,
                                        ];
                                    @endphp

                                    <tr>
                                        <th scope="row">
                                            <div class="table-user-cell">
                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                <div class="table-user-details">
                                                    <span class="module-cell-ellipsis" title="{{ $empleadoNombre }}">{{ $empleadoNombre }}</span>
                                                    <span class="table-user-email" title="{{ $prorroga->cedula }}">{{ $prorroga->cedula }}</span>
                                                </div>
                                            </div>
                                        </th>

                                        <td class="table-mono">{{ $prorroga->codigo ?: '—' }}</td>

                                        <td>
                                            @if ((int) $prorroga->preaviso === 1)
                                                <span class="table-pill table-pill--emerald">Con preaviso</span>
                                            @else
                                                <span class="table-pill table-pill--slate">Sin preaviso</span>
                                            @endif
                                        </td>

                                        <td class="table-mono">{{ $formatDate($prorroga->inicio_prorroga) }}</td>
                                        <td class="table-mono">{{ $formatDate($prorroga->vence_prorroga) }}</td>

                                        <td>
                                            <span class="table-pill {{ $statusClass }}">{{ $status }}</span>
                                        </td>

                                        <td class="table-actions-cell">
                                            <div class="table-actions-group">
                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--view"
                                                    aria-label="Ver prórroga {{ $prorroga->codigo }}"
                                                    title="Ver detalle"
                                                    data-view-prorroga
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
                                                    aria-label="Editar prórroga {{ $prorroga->codigo }}"
                                                    title="Editar prórroga"
                                                    data-edit-prorroga
                                                    data-record='@json($payload)'
                                                >
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 20h9" />
                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    class="table-action-btn table-action-btn--delete"
                                                    aria-label="Eliminar prórroga {{ $prorroga->codigo }}"
                                                    title="Eliminar prórroga"
                                                    data-delete-prorroga
                                                    data-record='@json($payload)'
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
                            Mostrando {{ $prorrogas->firstItem() }}–{{ $prorrogas->lastItem() }} de {{ $prorrogas->total() }} prórrogas
                        </span>

                        @if ($prorrogas->hasPages())
                            <nav class="module-pagination-controls" aria-label="Paginación de prórrogas">
                                @if ($prorrogas->onFirstPage())
                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m15 18-6-6 6-6" />
                                        </svg>
                                    </span>
                                @else
                                    <a href="{{ $prorrogas->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m15 18-6-6 6-6" />
                                        </svg>
                                    </a>
                                @endif

                                @if ($pageStart > 1)
                                    <a href="{{ $prorrogas->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                    @if ($pageStart > 2)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                @endif

                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                    @if ($page === $currentPage)
                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $prorrogas->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                    @endif
                                @endfor

                                @if ($pageEnd < $lastPage)
                                    @if ($pageEnd < $lastPage - 1)
                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                    @endif
                                    <a href="{{ $prorrogas->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                @endif

                                @if ($prorrogas->hasMorePages())
                                    <a href="{{ $prorrogas->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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

    {{-- MODAL: IMPORTAR PRÓRROGAS --}}
    <dialog
        id="modal-importar-prorrogas"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-importar-prorrogas-title"
        @if ($openImportModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-importar-prorrogas-title" class="corp-dialog-title">Importar prórrogas</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-importar-prorrogas" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-importar-prorrogas" class="corp-dialog-body" method="POST" action="{{ route('prorrogas.importar') }}" enctype="multipart/form-data" data-module-form aria-labelledby="modal-importar-prorrogas-title">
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
                    <li>La <strong>primera fila</strong> debe tener los encabezados y cada fila siguiente una prórroga.</li>
                    <li>Formatos permitidos: <strong>.xlsx</strong> o <strong>.csv</strong> (máximo 10 MB). Si usas CSV, guárdalo como <strong>CSV UTF-8</strong>.</li>
                    <li>Las fechas deben ir como texto en formato <strong>AAAA-MM-DD</strong> (ejemplo: 2024-01-15).</li>
                    <li>Si el <strong>código ya existe</strong>, la prórroga se actualiza; si no, se crea.</li>
                    <li>La <strong>cédula</strong> debe pertenecer a un empleado registrado.</li>
                    <li>La fecha de vencimiento no puede ser anterior a la fecha de inicio.</li>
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
                        <tr><td><code>codigo</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>PRR-0001 · único</td></tr>
                        <tr><td><code>cedula</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>1193216382 · empleado registrado</td></tr>
                        <tr><td><code>inicio_prorroga</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>2024-01-15</td></tr>
                        <tr><td><code>vence_prorroga</code></td><td><span class="import-req import-req--yes">Sí</span></td><td>2024-07-15 · mayor o igual al inicio</td></tr>
                        <tr><td><code>preaviso</code></td><td><span class="import-req import-req--no">Opcional</span></td><td>1 = sí, 0 = no</td></tr>
                        <tr><td><code>fecha_preaviso</code></td><td><span class="import-req import-req--no">Opcional</span></td><td>2024-01-10</td></tr>
                        <tr><td><code>causa_terminacion_contrato</code></td><td><span class="import-req import-req--no">Opcional</span></td><td>Texto libre</td></tr>
                        <tr><td><code>estado</code></td><td><span class="import-req import-req--no">Opcional</span></td><td>1 = activa, 0 = inactiva</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="corp-field">
                <label for="import-archivo-prorrogas" class="corp-label">Archivo de Excel o CSV <span aria-hidden="true">*</span></label>
                <p id="import-archivo-prorrogas-hint" class="corp-hint">Selecciona el archivo .xlsx o .csv que deseas cargar.</p>
                <input id="import-archivo-prorrogas" type="file" name="archivo" class="corp-input corp-input--file" accept=".xlsx,.csv" required aria-describedby="import-archivo-prorrogas-hint" data-error="import-archivo-prorrogas-error">
                <p id="import-archivo-prorrogas-error" class="corp-field-error">Selecciona el archivo que deseas importar.</p>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-importar-prorrogas" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Importar prórrogas</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: CREAR PRÓRROGA --}}
    <dialog id="modal-crear-prorroga" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-crear-prorroga-title" @if ($openCreateModal) data-auto-open="true" @endif>
        <header class="corp-dialog-header">
            <h1 id="modal-crear-prorroga-title" class="corp-dialog-title">Registrar nueva prórroga</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-prorroga" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-prorroga" class="corp-dialog-body" method="POST" action="{{ route('prorrogas.store') }}" data-module-form aria-labelledby="modal-crear-prorroga-title">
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
                    <label for="create-cedula" class="corp-label">Empleado <span aria-hidden="true">*</span></label>
                    <select id="create-cedula" name="cedula" class="corp-select" required data-error="create-cedula-error">
                        <option value="" disabled @selected(! $openCreateModal || ! old('cedula'))>Selecciona un empleado</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->codigo }}" @selected($openCreateModal && (string) old('cedula') === (string) $empleado->codigo)>
                                {{ $empleado->nombre }} ({{ $empleado->codigo }})
                            </option>
                        @endforeach
                    </select>
                    <p id="create-cedula-error" class="corp-field-error">Selecciona el empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-preaviso" class="corp-label">¿Hubo preaviso? <span aria-hidden="true">*</span></label>
                    <select id="create-preaviso" name="preaviso" class="corp-select" required>
                        <option value="0" @selected(! $openCreateModal || (string) old('preaviso', '0') === '0')>No</option>
                        <option value="1" @selected($openCreateModal && (string) old('preaviso') === '1')>Sí</option>
                    </select>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-inicio-prorroga" class="corp-label">Inicio de la prórroga <span aria-hidden="true">*</span></label>
                    <input id="create-inicio-prorroga" type="date" name="inicio_prorroga" class="corp-input" value="{{ $openCreateModal ? old('inicio_prorroga') : '' }}" required data-error="create-inicio-prorroga-error">
                    <p id="create-inicio-prorroga-error" class="corp-field-error">Selecciona la fecha de inicio.</p>
                </div>

                <div class="corp-field">
                    <label for="create-vence-prorroga" class="corp-label">Vencimiento <span aria-hidden="true">*</span></label>
                    <input id="create-vence-prorroga" type="date" name="vence_prorroga" class="corp-input" value="{{ $openCreateModal ? old('vence_prorroga') : '' }}" required data-error="create-vence-prorroga-error">
                    <p id="create-vence-prorroga-error" class="corp-field-error">Selecciona la fecha de vencimiento.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-preaviso" class="corp-label">Fecha de preaviso</label>
                    <input id="create-fecha-preaviso" type="date" name="fecha_preaviso" class="corp-input" value="{{ $openCreateModal ? old('fecha_preaviso') : '' }}">
                </div>

                <div class="corp-field">
                    <label for="create-causa" class="corp-label">Causa de terminación</label>
                    <input id="create-causa" type="text" name="causa_terminacion_contrato" class="corp-input" value="{{ $openCreateModal ? old('causa_terminacion_contrato') : '' }}" maxlength="255">
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-prorroga" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar prórroga</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR PRÓRROGA --}}
    <dialog id="modal-editar-prorroga" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-editar-prorroga-title" @if ($openEditModal) data-auto-open="true" @endif>
        <header class="corp-dialog-header">
            <h1 id="modal-editar-prorroga-title" class="corp-dialog-title">Editar prórroga</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-prorroga" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-prorroga"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('prorrogas.update', $editRecord->id) : '' }}"
            data-action-template="{{ route('prorrogas.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-prorroga-title"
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
                    <label for="edit-cedula" class="corp-label">Empleado <span aria-hidden="true">*</span></label>
                    <select id="edit-cedula" name="cedula" class="corp-select" required data-error="edit-cedula-error">
                        <option value="" disabled @selected(! $openEditModal || ! old('cedula', $editRecord?->cedula))>Selecciona un empleado</option>
                        @foreach ($empleados as $empleado)
                            <option value="{{ $empleado->codigo }}" @selected($openEditModal && (string) old('cedula', $editRecord?->cedula) === (string) $empleado->codigo)>
                                {{ $empleado->nombre }} ({{ $empleado->codigo }})
                            </option>
                        @endforeach
                    </select>
                    <p id="edit-cedula-error" class="corp-field-error">Selecciona el empleado.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-preaviso" class="corp-label">¿Hubo preaviso? <span aria-hidden="true">*</span></label>
                    <select id="edit-preaviso" name="preaviso" class="corp-select" required>
                        <option value="0" @selected($openEditModal && (string) old('preaviso', $editRecord?->preaviso ?? '0') === '0')>No</option>
                        <option value="1" @selected($openEditModal && (string) old('preaviso', $editRecord?->preaviso) === '1')>Sí</option>
                    </select>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-inicio-prorroga" class="corp-label">Inicio de la prórroga <span aria-hidden="true">*</span></label>
                    <input id="edit-inicio-prorroga" type="date" name="inicio_prorroga" class="corp-input" value="{{ $openEditModal ? old('inicio_prorroga', $editRecord?->inicio_prorroga) : '' }}" required data-error="edit-inicio-prorroga-error">
                    <p id="edit-inicio-prorroga-error" class="corp-field-error">Selecciona la fecha de inicio.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-vence-prorroga" class="corp-label">Vencimiento <span aria-hidden="true">*</span></label>
                    <input id="edit-vence-prorroga" type="date" name="vence_prorroga" class="corp-input" value="{{ $openEditModal ? old('vence_prorroga', $editRecord?->vence_prorroga) : '' }}" required data-error="edit-vence-prorroga-error">
                    <p id="edit-vence-prorroga-error" class="corp-field-error">Selecciona la fecha de vencimiento.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-preaviso" class="corp-label">Fecha de preaviso</label>
                    <input id="edit-fecha-preaviso" type="date" name="fecha_preaviso" class="corp-input" value="{{ $openEditModal ? old('fecha_preaviso', $editRecord?->fecha_preaviso) : '' }}">
                </div>

                <div class="corp-field">
                    <label for="edit-causa" class="corp-label">Causa de terminación</label>
                    <input id="edit-causa" type="text" name="causa_terminacion_contrato" class="corp-input" value="{{ $openEditModal ? old('causa_terminacion_contrato', $editRecord?->causa_terminacion_contrato) : '' }}" maxlength="255">
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-prorroga" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER PRÓRROGA --}}
    <dialog id="modal-ver-prorroga" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-prorroga-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-prorroga-title" class="corp-dialog-title">Ficha de la prórroga</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-prorroga" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-prorroga-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">P</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-prorroga-empleado" class="view-empleado-name">—</h2>
                    <p id="view-prorroga-subtitle" class="view-empleado-sub">—</p>
                    <span id="view-prorroga-status" class="table-pill table-pill--slate">—</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Identificación</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Código</dt>
                            <dd id="view-prorroga-codigo" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Cédula del empleado</dt>
                            <dd id="view-prorroga-cedula" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Preaviso</dt>
                            <dd id="view-prorroga-preaviso">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha de preaviso</dt>
                            <dd id="view-prorroga-fecha-preaviso" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Vigencia</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Inicio</dt>
                            <dd id="view-prorroga-inicio" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Vencimiento</dt>
                            <dd id="view-prorroga-vence" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Causa de terminación</dt>
                            <dd id="view-prorroga-causa">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-prorroga" data-close-dialog>Cerrar</button>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    {{-- MODAL: ELIMINAR PRÓRROGA --}}
    <dialog id="modal-eliminar-prorroga" class="corp-dialog corp-dialog--compact" closedby="any" aria-labelledby="modal-eliminar-prorroga-title">
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-prorroga-title" class="corp-dialog-title">Eliminar prórroga</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-eliminar-prorroga" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-eliminar-prorroga" class="corp-dialog-body" method="POST" action="" data-action-template="{{ route('prorrogas.destroy', '__ID__') }}" aria-labelledby="modal-eliminar-prorroga-title">
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas eliminar esta prórroga? Dejará de aparecer en el listado. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-prorroga-codigo"></strong><br>
                <span id="delete-prorroga-empleado"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-eliminar-prorroga" data-close-dialog autofocus>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--danger">Sí, eliminar</button>
            </footer>
        </form>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-prorroga');
                const editDialog = document.getElementById('modal-editar-prorroga');
                const deleteDialog = document.getElementById('modal-eliminar-prorroga');
                const editForm = document.getElementById('form-editar-prorroga');
                const deleteForm = document.getElementById('form-eliminar-prorroga');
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

                const fillView = (data) => {
                    setText('view-prorroga-empleado', data.empleado_nombre);
                    setText('view-prorroga-subtitle', [data.codigo, data.cedula].filter(Boolean).join(' · ') || '—');
                    setText('view-prorroga-codigo', data.codigo);
                    setText('view-prorroga-cedula', data.cedula);
                    setText('view-prorroga-preaviso', Number(data.preaviso) === 1 ? 'Sí' : 'No');
                    setText('view-prorroga-fecha-preaviso', formatDate(data.fecha_preaviso));
                    setText('view-prorroga-inicio', formatDate(data.inicio_prorroga));
                    setText('view-prorroga-vence', formatDate(data.vence_prorroga));
                    setText('view-prorroga-causa', data.causa_terminacion_contrato);

                    const avatar = document.getElementById('view-prorroga-avatar');
                    if (avatar) avatar.textContent = data.initials || 'P';

                    const status = document.getElementById('view-prorroga-status');
                    if (status) {
                        status.textContent = data.status || '—';
                        status.className = `table-pill ${data.status_class || 'table-pill--slate'}`;
                    }
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-cedula', data.cedula);
                    setValue('edit-preaviso', String(data.preaviso ?? 0));
                    setValue('edit-inicio-prorroga', data.inicio_prorroga);
                    setValue('edit-vence-prorroga', data.vence_prorroga);
                    setValue('edit-fecha-preaviso', data.fecha_preaviso);
                    setValue('edit-causa', data.causa_terminacion_contrato);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-prorroga]');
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
                        document.getElementById('edit-cedula')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-prorroga]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-cedula')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-prorroga]');
                    if (deleteButton) {
                        const data = parseData(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-prorroga-codigo', data.codigo);
                            setText('delete-prorroga-empleado', data.empleado_nombre);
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
