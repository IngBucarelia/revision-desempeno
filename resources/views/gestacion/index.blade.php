@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';

    $currentPage = $registros->currentPage();
    $lastPage = $registros->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);
@endphp

<x-app-layout title="Zona de Gestación | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
    @endpush

    <x-appbar section="Bienestar" title="Zona de Gestación" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="gestion-hero-title">
                <div class="module-hero-copy">
                    <h1 id="gestion-hero-title" class="module-hero-title">Zona de Gestación</h1>
                    <p class="module-hero-subtitle">
                        Consulta y administra los registros de gestación del personal, incluyendo embarazos, nacimientos y casos familiares en un solo lugar.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-gestion"
                        data-open-dialog="modal-crear-gestion"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nuevo registro</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de zona de gestación">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Registros de gestación</p>
                        <p class="module-stat-value">{{ $totalGestaciones }}</p>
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
                        <p class="module-stat-label">Registros activos</p>
                        <p class="module-stat-value">{{ $activas }}</p>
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
                        <p class="module-stat-label">En gestación</p>
                        <p class="module-stat-value">{{ $enGestacion }}</p>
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
                        <p class="module-stat-label">Nacimientos</p>
                        <p class="module-stat-value">{{ $nacidos }}</p>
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

            <section class="module-panel" aria-label="Registros de zona de gestación">
                <div class="module-tabpanel-inner">
                    <form
                        class="module-toolbar"
                        method="GET"
                        action="{{ route('gestacion.index') }}"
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
                                placeholder="Buscar por cédula, trabajador o esposa..."
                                aria-label="Buscar registros de gestación por cédula, trabajador o esposa"
                                autocomplete="off"
                                spellcheck="false"
                                data-filter-search
                            >
                            <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                        </div>

                        <select name="caso" class="module-filter-select" aria-label="Filtrar registros por caso" data-filter-select>
                            <option value="">Todos los casos</option>
                            @foreach ($casos as $casoOpcion)
                                <option value="{{ $casoOpcion }}" @selected($caso === $casoOpcion)>{{ $casoOpcion }}</option>
                            @endforeach
                        </select>

                        <select name="anio" class="module-filter-select" aria-label="Filtrar registros por año" data-filter-select>
                            <option value="">Todos los años</option>
                            @foreach ($anios as $anioOpcion)
                                <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                            @endforeach
                        </select>

                        <select name="activo" class="module-filter-select" aria-label="Filtrar por disponibilidad" data-filter-select>
                            <option value="">Todos los registros</option>
                            <option value="1" @selected($activo === '1')>Activos</option>
                            <option value="0" @selected($activo === '0')>Archivados</option>
                        </select>

                        <div class="module-toolbar-meta">
                            @if ($search !== '' || $caso !== '' || $anio !== '' || $activo !== '')
                                <a href="{{ route('gestacion.index') }}" class="module-reset-link">Limpiar filtros</a>
                            @endif
                            <span role="status">
                                Mostrando {{ $registros->firstItem() ?? 0 }}–{{ $registros->lastItem() ?? 0 }} de {{ $registros->total() }}
                            </span>
                        </div>
                    </form>

                    @if ($registros->isEmpty())
                        <div class="module-empty-state">
                            <p>No se encontraron registros de gestación que coincidan con los filtros aplicados.</p>
                            @if ($search !== '' || $caso !== '' || $anio !== '' || $activo !== '')
                                <a href="{{ route('gestacion.index') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                            @else
                                <button
                                    type="button"
                                    class="corp-btn corp-btn--primary"
                                    command="show-modal"
                                    commandfor="modal-crear-gestion"
                                    data-open-dialog="modal-crear-gestion"
                                >
                                    Registrar el primer caso
                                </button>
                            @endif
                        </div>
                    @else
                        <div tabindex="0" role="region" aria-labelledby="gestion-table-caption" class="module-table-wrapper">
                            <table
                                class="module-table module-table--compact"
                                style="--col-label-2: 'Cédula'; --col-label-3: 'Trabajador'; --col-label-4: 'Esposa'; --col-label-5: 'Caso'; --col-label-6: 'Fecha'; --col-label-7: 'Acciones';"
                            >
                                <caption id="gestion-table-caption" class="visually-hidden">
                                    Listado de registros de zona de gestación
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Empleado</th>
                                        <th scope="col">Cédula</th>
                                        <th scope="col">Trabajador</th>
                                        <th scope="col">Esposa / Gestante</th>
                                        <th scope="col">Caso</th>
                                        <th scope="col">Fecha</th>
                                        <th scope="col">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($registros as $reg)
                                        @php
                                            $nombreTrabajador = $reg->nombre_trabajador ?? 'Trabajador no registrado';
                                            $parts = preg_split('/\s+/', trim((string) $nombreTrabajador)) ?: [];
                                            $initials = collect($parts)
                                                ->take(2)
                                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                ->implode('') ?: 'G';

                                            $casoLabel = match($reg->caso) {
                                                'EN PROCESO' => 'En Gestación',
                                                'NACIO' => 'Nació',
                                                'FALLECIMIENTO DEL BEBE' => 'Fallecimiento del Bebé',
                                                'OTRO' => 'Otro',
                                                default => $reg->caso,
                                            };

                                            $casoClass = match($reg->caso) {
                                                'EN PROCESO' => 'table-pill--emerald',
                                                'NACIO' => 'table-pill--sky',
                                                'FALLECIMIENTO DEL BEBE' => 'table-pill--rose',
                                                'OTRO' => 'table-pill--slate',
                                                default => 'table-pill--sky',
                                            };

                                            $payload = [
                                                'id' => $reg->id,
                                                'cedula' => $reg->cedula,
                                                'nombre_trabajador' => $nombreTrabajador,
                                                'nombre_esposa' => $reg->nombre_esposa,
                                                'caso' => $casoLabel,
                                                'caso_raw' => $reg->caso,
                                                'fecha_documento' => $reg->fecha_documento,
                                                'fecha_nacimiento' => $reg->fecha_nacimiento,
                                                'activo' => (bool) $reg->activo,
                                                'estado' => $reg->estado,
                                                'created_at' => optional($reg->created_at)->format('Y-m-d H:i'),
                                                'initials' => $initials,
                                            ];
                                        @endphp

                                        <tr @if (! $reg->activo) style="opacity:0.7; background: rgba(0,0,0,0.03);" @endif>
                                            <th scope="row">
                                                <div class="table-user-cell">
                                                    <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                    <div class="table-user-details">
                                                        <span class="module-cell-ellipsis" title="{{ $nombreTrabajador }}">{{ $nombreTrabajador }}</span>
                                                        <span class="table-user-email" title="{{ $reg->cedula }}">{{ $reg->cedula }}</span>
                                                    </div>
                                                </div>
                                            </th>

                                            <td class="table-mono">{{ $reg->cedula }}</td>
                                            <td class="table-mono">{{ $nombreTrabajador }}</td>
                                            <td>
                                                <span class="module-cell-ellipsis">{{ $reg->nombre_esposa }}</span>
                                            </td>
                                            <td>
                                                <span class="table-pill {{ $casoClass }}">{{ $casoLabel }}</span>
                                            </td>
                                            <td class="table-mono">{{ $formatDate($reg->fecha_documento) }}</td>

                                            <td class="table-actions-cell">
                                                <div class="table-actions-group">
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--view"
                                                        aria-label="Ver registro de gestación de {{ $nombreTrabajador }}"
                                                        title="Ver detalle"
                                                        data-view-gestion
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
                                                        aria-label="Editar registro de gestación de {{ $nombreTrabajador }}"
                                                        title="Editar registro"
                                                        data-edit-gestion
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M12 20h9" />
                                                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                        </svg>
                                                    </button>

                                                    @if ($reg->activo)
                                                        <form
                                                            action="{{ route('gestacion.inhabilitar', $reg->id) }}"
                                                            method="POST"
                                                            class="d-inline table-delete-form"
                                                            data-delete-target="modal-eliminar-gestion"
                                                        >
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="table-action-btn table-action-btn--delete"
                                                                aria-label="Inhabilitar registro de gestación de {{ $nombreTrabajador }}"
                                                                title="Inhabilitar registro"
                                                                onclick="return confirm('¿Inhabilitar este registro de gestación?');"
                                                            >
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                    <polyline points="3 6 5 6 21 6" />
                                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="table-action-btn" style="opacity:0.5; cursor: not-allowed;" title="Registro archivado" aria-label="Registro archivado">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <polyline points="3 6 5 6 21 6" />
                                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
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
                                Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} registros
                            </span>

                            @if ($registros->hasPages())
                                <nav class="module-pagination-controls" aria-label="Paginación de gestación">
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
                    @endif
                </div>
            </section>
        </div>
    </div>

    {{-- MODAL: CREAR GESTACIÓN --}}
    <dialog
        id="modal-crear-gestion"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-gestion-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-gestion-title" class="corp-dialog-title">Registrar nuevo caso de gestación</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-gestion" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-gestion" class="corp-dialog-body" method="POST" action="{{ route('gestacion.store') }}" data-module-form aria-labelledby="modal-crear-gestion-title">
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
                    <label for="create-cedula" class="corp-label">Cédula del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-cedula" type="text" name="cedula" class="corp-input" value="{{ old('cedula') }}" placeholder="Ej: 12345678" required data-error="create-cedula-error">
                    <p id="create-cedula-error" class="corp-field-error">Ingresa la cédula del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="create-nombre-trabajador" class="corp-label">Nombre del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-nombre-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador') }}" placeholder="Nombre completo del trabajador" required data-error="create-nombre-trabajador-error">
                    <p id="create-nombre-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-nombre-esposa" class="corp-label">Nombre de la Esposa / Gestante <span aria-hidden="true">*</span></label>
                    <input id="create-nombre-esposa" type="text" name="nombre_esposa" class="corp-input" value="{{ old('nombre_esposa') }}" placeholder="Nombre completo de la esposa o gestante" required data-error="create-nombre-esposa-error">
                    <p id="create-nombre-esposa-error" class="corp-field-error">Ingresa el nombre de la esposa/gestante.</p>
                </div>

                <div class="corp-field">
                    <label for="create-caso" class="corp-label">Caso / Estado <span aria-hidden="true">*</span></label>
                    <select id="create-caso" name="caso" class="corp-select" required data-error="create-caso-error">
                        <option value="" disabled @selected(! old('caso'))>Selecciona un caso</option>
                        <option value="EN PROCESO" @selected(old('caso') === 'EN PROCESO')>En Gestación (EN PROCESO)</option>
                        <option value="NACIO" @selected(old('caso') === 'NACIO')>Nació (NACIO)</option>
                        <option value="FALLECIMIENTO DEL BEBE" @selected(old('caso') === 'FALLECIMIENTO DEL BEBE')>Fallecimiento del Bebé</option>
                        <option value="OTRO" @selected(old('caso') === 'OTRO')>Otro</option>
                    </select>
                    <p id="create-caso-error" class="corp-field-error">Selecciona el caso/estado.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-documento" class="corp-label">Fecha del Documento</label>
                    <input id="create-fecha-documento" type="date" name="fecha_documento" class="corp-input" value="{{ old('fecha_documento') }}">
                </div>

                <div class="corp-field">
                    <label for="create-fecha-nacimiento" class="corp-label">Fecha de Nacimiento</label>
                    <input id="create-fecha-nacimiento" type="date" name="fecha_nacimiento" class="corp-input" value="{{ old('fecha_nacimiento') }}">
                    <p class="corp-field-error" style="font-size: 0.75rem; margin-top: 0.25rem; color: #6b7280;">Registrar solo cuando el caso sea "Nació".</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label class="corp-label" style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="activo" value="1" {{ old('activo', true) ? 'checked' : '' }}>
                        <span>Registro activo (visible en alertas)</span>
                    </label>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-gestion" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar registro</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR GESTACIÓN --}}
    <dialog
        id="modal-editar-gestion"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-gestion-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-gestion-title" class="corp-dialog-title">Editar registro de gestación</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-gestion" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-gestion"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('gestacion.update', $editRecord->id) : '' }}"
            data-action-template="{{ route('gestacion.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-gestion-title"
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
                    <label for="edit-cedula" class="corp-label">Cédula del Trabajador</label>
                    <input id="edit-cedula" type="text" name="cedula" class="corp-input" value="{{ old('cedula', $editRecord?->cedula) }}" required data-error="edit-cedula-error">
                    <p id="edit-cedula-error" class="corp-field-error">Ingresa la cédula del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-nombre-trabajador" class="corp-label">Nombre del Trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-nombre-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador', $editRecord?->nombre_trabajador) }}" required data-error="edit-nombre-trabajador-error">
                    <p id="edit-nombre-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-nombre-esposa" class="corp-label">Nombre de la Esposa / Gestante <span aria-hidden="true">*</span></label>
                    <input id="edit-nombre-esposa" type="text" name="nombre_esposa" class="corp-input" value="{{ old('nombre_esposa', $editRecord?->nombre_esposa) }}" required data-error="edit-nombre-esposa-error">
                    <p id="edit-nombre-esposa-error" class="corp-field-error">Ingresa el nombre de la esposa/gestante.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-caso" class="corp-label">Caso / Estado <span aria-hidden="true">*</span></label>
                    <select id="edit-caso" name="caso" class="corp-select" required data-error="edit-caso-error">
                        <option value="" disabled @selected(! old('caso', $editRecord?->caso))>Selecciona un caso</option>
                        <option value="EN PROCESO" @selected(old('caso', $editRecord?->caso) === 'EN PROCESO')>En Gestación (EN PROCESO)</option>
                        <option value="NACIO" @selected(old('caso', $editRecord?->caso) === 'NACIO')>Nació (NACIO)</option>
                        <option value="FALLECIMIENTO DEL BEBE" @selected(old('caso', $editRecord?->caso) === 'FALLECIMIENTO DEL BEBE')>Fallecimiento del Bebé</option>
                        <option value="OTRO" @selected(old('caso', $editRecord?->caso) === 'OTRO')>Otro</option>
                    </select>
                    <p id="edit-caso-error" class="corp-field-error">Selecciona el caso/estado.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-documento" class="corp-label">Fecha del Documento</label>
                    <input id="edit-fecha-documento" type="date" name="fecha_documento" class="corp-input" value="{{ old('fecha_documento', $editRecord?->fecha_documento) }}">
                </div>

                <div class="corp-field">
                    <label for="edit-fecha-nacimiento" class="corp-label">Fecha de Nacimiento</label>
                    <input id="edit-fecha-nacimiento" type="date" name="fecha_nacimiento" class="corp-input" value="{{ old('fecha_nacimiento', $editRecord?->fecha_nacimiento) }}">
                    <p class="corp-field-error" style="font-size: 0.75rem; margin-top: 0.25rem; color: #6b7280;">Registrar solo cuando el caso sea "Nació".</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label class="corp-label" style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="activo" value="1" {{ old('activo', $editRecord?->activo ?? true) ? 'checked' : '' }}>
                        <span>Registro activo (visible en alertas)</span>
                    </label>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-gestion" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER GESTACIÓN --}}
    <dialog id="modal-ver-gestion" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-gestion-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-gestion-title" class="corp-dialog-title">Ficha de Gestación</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-gestion" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-gestion-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">G</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-gestion-trabajador" class="view-empleado-name">—</h2>
                    <p id="view-gestion-subtitle" class="view-empleado-sub">—</p>
                    <span id="view-gestion-estado" class="table-pill table-pill--sky">Gestación</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información del Trabajador</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Cédula</dt>
                            <dd id="view-gestion-cedula" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Nombre del Trabajador</dt>
                            <dd id="view-gestion-nombre-trabajador">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Esposa / Gestante</dt>
                            <dd id="view-gestion-nombre-esposa">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Estado del Caso</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Caso</dt>
                            <dd id="view-gestion-caso">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Estado</dt>
                            <dd id="view-gestion-estado-campo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Disponible</dt>
                            <dd id="view-gestion-activo">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Fechas</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Fecha del Documento</dt>
                            <dd id="view-gestion-fecha-documento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha de Nacimiento</dt>
                            <dd id="view-gestion-fecha-nacimiento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Registrado</dt>
                            <dd id="view-gestion-registrado" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-gestion" data-close-dialog>Cerrar</button>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-gestion');
                const editDialog = document.getElementById('modal-editar-gestion');
                const editForm = document.getElementById('form-editar-gestion');
                const editTemplate = editForm?.dataset.actionTemplate || '';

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
                    setText('view-gestion-trabajador', data.nombre_trabajador);
                    setText('view-gestion-subtitle', data.cedula ? `C.C. ${data.cedula}` : '—');
                    setText('view-gestion-estado', data.estado);
                    setText('view-gestion-cedula', data.cedula);
                    setText('view-gestion-nombre-trabajador', data.nombre_trabajador);
                    setText('view-gestion-nombre-esposa', data.nombre_esposa);
                    setText('view-gestion-caso', data.caso);
                    setText('view-gestion-estado-campo', data.estado);
                    setText('view-gestion-activo', data.activo ? 'Sí' : 'No');
                    setText('view-gestion-fecha-documento', formatDate(data.fecha_documento));
                    setText('view-gestion-fecha-nacimiento', formatDate(data.fecha_nacimiento));
                    setText('view-gestion-registrado', formatDate(data.created_at));

                    const avatar = document.getElementById('view-gestion-avatar');
                    if (avatar) avatar.textContent = data.initials || 'G';
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-cedula', data.cedula);
                    setValue('edit-nombre-trabajador', data.nombre_trabajador);
                    setValue('edit-nombre-esposa', data.nombre_esposa);
                    setValue('edit-caso', data.caso_raw ?? '');
                    setValue('edit-fecha-documento', data.fecha_documento);
                    setValue('edit-fecha-nacimiento', data.fecha_nacimiento);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-gestion]');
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

                    const editButton = event.target.closest('[data-edit-gestion]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-nombre-trabajador')?.focus();
                    }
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
