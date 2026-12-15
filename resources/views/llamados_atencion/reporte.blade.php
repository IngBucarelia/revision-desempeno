<x-app-layout title="Reporte de Llamados de Atención | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Bienestar" title="Reporte de Llamados" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="reporte-hero-title">
                <div class="module-hero-copy">
                    <h1 id="reporte-hero-title" class="module-hero-title">Reporte de Llamados de Atención</h1>
                    <p class="module-hero-subtitle">
                        Gestión y generación de reportes de llamados registrados.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <a
                        href="{{ route('llamados_atencion.index') }}"
                        class="module-hero-cta module-hero-cta--secondary"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" />
                        </svg>
                        <span>Volver a llamados de atención</span>
                    </a>

                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-llamado"
                        data-open-dialog="modal-crear-llamado"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nuevo llamado</span>
                    </button>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de reportes">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Llamados totales</p>
                        <p class="module-stat-value">{{ $totalLlamados }}</p>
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
                        <p class="module-stat-label">Firmados</p>
                        <p class="module-stat-value">{{ $llamadosFirmados }}</p>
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
                        <p class="module-stat-label">Pendientes</p>
                        <p class="module-stat-value">{{ $llamadosPendientes }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                            <path d="m9 16 2 2 4-4" />
                        </svg>
                    </span>
                </article>
            </section>

            <section class="module-panel" aria-label="Listado y filtros de reporte">
                <div class="module-tabpanel-inner">
                    <form
                        class="module-toolbar"
                        method="GET"
                        action="{{ route('llamados.reporte') }}"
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
                                placeholder="Buscar por empleado, documento o asunto..."
                                aria-label="Buscar reportes por empleado, documento o asunto"
                                autocomplete="off"
                                spellcheck="false"
                                data-filter-search
                            >
                            <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                        </div>

                        <select name="firma_notificacion" class="module-filter-select" aria-label="Filtrar por estado de firma" data-filter-select>
                            <option value="">Todos los estados</option>
                            <option value="no" @selected(request('firma_notificacion') == 'no')>Pendiente</option>
                            <option value="si" @selected(request('firma_notificacion') == 'si')>Firmado</option>
                        </select>

                        <select name="anio" class="module-filter-select" aria-label="Filtrar por año" data-filter-select>
                            <option value="">Todos los años</option>
                            @foreach ($anios as $anioOpcion)
                                <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                            @endforeach
                        </select>

                        <div class="module-toolbar-meta">
                            @if ($search !== '' || $firma_notificacion !== '' || $anio !== '')
                                <a href="{{ route('llamados.reporte') }}" class="module-reset-link">Limpiar filtros</a>
                            @endif
                            <span role="status">
                                Mostrando {{ $registros->firstItem() ?? 0 }}–{{ $registros->lastItem() ?? 0 }} de {{ $registros->total() }}
                            </span>
                        </div>
                    </form>

                    @if ($registros->isEmpty())
                        <div class="module-empty-state">
                            <p>No se encontraron reportes de llamados que coincidan con los filtros aplicados.</p>
                            @if ($search !== '' || $firma_notificacion !== '' || $anio !== '')
                                <a href="{{ route('llamados.reporte') }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                            @else
                                <button
                                    type="button"
                                    class="corp-btn corp-btn--primary"
                                    command="show-modal"
                                    commandfor="modal-crear-llamado"
                                    data-open-dialog="modal-crear-llamado"
                                >
                                    Registrar el primer llamado
                                </button>
                            @endif
                        </div>
                    @else
                        <div tabindex="0" role="region" aria-labelledby="llamados-table-caption" class="module-table-wrapper">
                            <table
                                class="module-table module-table--compact"
                                style="--col-label-2: 'Empleado'; --col-label-3: 'Código'; --col-label-4: 'Asunto'; --col-label-5: 'Fecha Notif.'; --col-label-6: 'Estado'; --col-label-7: 'Acciones';"
                            >
                                <caption id="llamados-table-caption" class="visually-hidden">
                                    Listado de reportes de llamados de atención
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 2.5rem;">
                                            <input
                                                type="checkbox"
                                                id="select-all-llamados"
                                                aria-label="Seleccionar todos los llamados de esta página"
                                            >
                                        </th>
                                        <th scope="col">Empleado</th>
                                        <th scope="col">Código</th>
                                        <th scope="col">Asunto</th>
                                        <th scope="col">Fecha Notif.</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($registros as $reg)
                                        @php
                                            $parts = preg_split('/\s+/', trim((string) $reg->trabajador)) ?: [];
                                            $initials = collect($parts)
                                                ->take(2)
                                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                ->implode('') ?: 'L';

                                            $isFirmado = $reg->firma_notificacion === 'si';
                                            $estadoClass = $isFirmado ? 'table-pill--emerald' : 'table-pill--amber';
                                            $estadoLabel = $isFirmado ? 'Firmado' : 'Pendiente';

                                            $fechaNotifFormateada = $reg->fecha_notificacion
                                                ? \Illuminate\Support\Carbon::parse($reg->fecha_notificacion)->format('d/m/Y')
                                                : '—';

                                            $payload = [
                                                'id' => $reg->id,
                                                'codigo' => $reg->codigo,
                                                'documento' => $reg->documento,
                                                'trabajador' => $reg->trabajador,
                                                'asunto' => $reg->asunto,
                                                'fecha_notificacion' => $reg->fecha_notificacion,
                                                'firma_notificacion' => $reg->firma_notificacion,
                                                'created_at' => optional($reg->created_at)->format('Y-m-d H:i'),
                                            ];
                                        @endphp

                                        <tr>
                                            <td>
                                                <input
                                                    type="checkbox"
                                                    name="ids[]"
                                                    value="{{ $reg->id }}"
                                                    form="form-pdf-seleccionados"
                                                    class="checkbox-selector"
                                                    aria-label="Seleccionar llamado de {{ $reg->trabajador }}"
                                                >
                                            </td>

                                            <th scope="row">
                                                <div class="table-user-cell">
                                                    <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                    <div class="table-user-details">
                                                        <span class="module-cell-ellipsis" title="{{ $reg->trabajador }}">{{ $reg->trabajador }}</span>
                                                        <span class="table-user-email" title="{{ $reg->documento }}">{{ $reg->documento }}</span>
                                                    </div>
                                                </div>
                                            </th>

                                            <td class="table-mono">{{ $reg->codigo }}</td>

                                            <td>
                                                <span class="module-cell-ellipsis" title="{{ $reg->asunto }}">{{ $reg->asunto }}</span>
                                            </td>

                                            <td class="table-mono">{{ $fechaNotifFormateada }}</td>

                                            <td>
                                                <span class="table-pill {{ $estadoClass }}">
                                                    {{ $estadoLabel }}
                                                </span>
                                            </td>

                                            <td class="table-actions-cell">
                                                <div class="table-actions-group">
                                                    <button
                                                        type="button"
                                                        class="table-action-btn table-action-btn--view"
                                                        aria-label="Ver llamado de atención de {{ $reg->trabajador }}"
                                                        title="Ver detalle"
                                                        data-view-llamado
                                                        data-record='@json($payload)'
                                                    >
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                            <circle cx="12" cy="12" r="3" />
                                                        </svg>
                                                    </button>

                                                    @if ($reg->pdf_recibido)
                                                        <a
                                                            href="{{ asset($reg->pdf_recibido) }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="table-action-btn table-action-btn--recibido-view"
                                                            aria-label="Ver recibido PDF del llamado de {{ $reg->trabajador }}"
                                                            title="Ver recibido PDF"
                                                        >
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                                                <path d="M14 2v6h6" />
                                                                <path d="m9 15 2 2 4-4" />
                                                            </svg>
                                                        </a>
                                                    @endif

                                                    <a
                                                        href="{{ route('llamado.imprimir', $reg->id) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="table-action-btn table-action-btn--print"
                                                        aria-label="Imprimir PDF de {{ $reg->trabajador }}"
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
                                Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} reportes
                            </span>

                            @if ($registros->hasPages())
                                <nav class="module-pagination-controls" aria-label="Paginación de reportes">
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
                            <form id="form-pdf-seleccionados" action="{{ route('llamados.reporte_pdf') }}" method="POST" target="_blank">
                                @csrf
                                <button
                                    type="submit"
                                    class="corp-btn corp-btn--primary"
                                    aria-label="Generar PDF con los reportes seleccionados"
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

    {{-- MODAL: CREAR LLAMADO --}}
    <dialog
        id="modal-crear-llamado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-llamado-title"
        @if ($errors->any()) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-llamado-title" class="corp-dialog-title">Registrar nuevo llamado de atención</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-llamado" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-llamado" class="corp-dialog-body" method="POST" action="{{ route('llamados_atencion.store') }}" data-module-form aria-labelledby="modal-crear-llamado-title">
            @csrf

            @if($errors->any())
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>Revisa los datos ingresados:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-documento" class="corp-label">Código/Documento <span aria-hidden="true">*</span></label>
                    <input id="create-documento" type="text" name="documento" class="corp-input" placeholder="Ej: LA-001" required data-error="create-documento-error">
                    <p id="create-documento-error" class="corp-field-error">Ingresa el código o documento del llamado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-trabajador" class="corp-label">Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-trabajador" type="text" name="trabajador" class="corp-input" placeholder="Nombre completo del trabajador" required data-error="create-trabajador-error">
                    <p id="create-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-asunto" class="corp-label">Asunto <span aria-hidden="true">*</span></label>
                    <input id="create-asunto" type="text" name="asunto" class="corp-input" placeholder="Descripción del llamado" required data-error="create-asunto-error">
                    <p id="create-asunto-error" class="corp-field-error">Ingresa el asunto del llamado.</p>
                </div>

                <div class="corp-field">
                    <label for="create-firma" class="corp-label">Estado de Firma</span></label>
                    <div class="corp-form-checkbox">
                        <label>
                            <input type="radio" name="firma_notificacion" value="si" {{ request('firma_notificacion') == 'si' ? 'checked' : '' }}>
                            Firmado
                        </label>
                        <label>
                            <input type="radio" name="firma_notificacion" value="no" {{ request('firma_notificacion') == 'no' ? 'checked' : '' }}>
                            Pendiente
                        </label>
                    </div>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha" class="corp-label">Fecha Notificación</label>
                    <input id="create-fecha" type="date" name="fecha_notificacion" class="corp-input" value="{{ old('fecha_notificacion') }}">
                </div>

                <div class="corp-field">
                    <label for="create-hora" class="corp-label">Hora Notificación</label>
                    <input id="create-hora" type="time" name="hora_notificacion" class="corp-input" value="{{ old('hora_notificacion') }}">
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
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-llamado" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar llamado</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER LLAMADO --}}
    <dialog id="modal-ver-llamado" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-llamado-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-llamado-title" class="corp-dialog-title">Ficha de Llamado de Atención</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-llamado" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-llamado-head">
                <span id="view-llamado-avatar" class="table-user-avatar view-llamado-avatar" aria-hidden="true">L</span>
                <div class="view-llamado-head-copy">
                    <h2 id="view-llamado-trabajador" class="view-llamado-name">—</h2>
                    <p id="view-llamado-subtitle" class="view-llamado-sub">—</p>
                    <span id="view-llamado-estado" class="table-pill table-pill--sky">Gestión</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información del Llamado</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Código</dt>
                            <dd id="view-llamado-codigo" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Trabajador</dt>
                            <dd id="view-llamado-trabajador-detalle">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Asunto</dt>
                            <dd id="view-llamado-asunto">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Estado</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Firma Notificación</dt>
                            <dd id="view-llamado-firma" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha Notificación</dt>
                            <dd id="view-llamado-fecha" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Activo</dt>
                            <dd id="view-llamado-activo">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Fechas</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Registrado</dt>
                            <dd id="view-llamado-registrado" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-llamado" data-close-dialog>Cerrar</button>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-llamado');
                const editDialog = document.getElementById('modal-editar-llamado');
                const viewForm = document.getElementById('form-ver-llamado');
                const editForm = document.getElementById('form-editar-llamado');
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
                    setText('view-llamado-trabajador', data.trabajador);
                    setText('view-llamado-codigo', data.codigo);
                    setText('view-llamado-asunto', data.asunto);
                    setText('view-llamado-firma', data.firma_notificacion);
                    setText('view-llamado-fecha', formatDate(data.fecha_notificacion));
                    setText('view-llamado-activo', data.activo ? 'Sí' : 'No');
                    setText('view-llamado-registrado', formatDate(data.created_at));

                    const avatar = document.getElementById('view-llamado-avatar');
                    if (avatar) avatar.textContent = data.trabajador ? data.trabajador.split(' ')[0].charAt(0).toUpperCase() : 'L';
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-documento', data.codigo);
                    setValue('edit-trabajador', data.trabajador);
                    setValue('edit-asunto', data.asunto);
                    setValue('edit-firma', data.firma_notificacion ?? '');
                    setValue('edit-fecha', data.fecha_notificacion);
                    setValue('edit-hora', data.hora_notificacion);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                document.addEventListener('click', (event) => {
                    const viewButton = event.target.closest('[data-view-llamado]');
                    if (viewButton) {
                        currentViewData = parseData(viewButton);
                        fillView(currentViewData);
                        openDialog(viewDialog);
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-llamado]');
                    if (editButton) {
                        fillEdit(parseData(editButton));
                        openDialog(editDialog);
                        document.getElementById('edit-trabajador')?.focus();
                    }
                });

                document.getElementById('select-all-llamados')?.addEventListener('change', (event) => {
                    const checked = event.target.checked;
                    document.querySelectorAll('.checkbox-selector').forEach((checkbox) => {
                        checkbox.checked = checked;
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