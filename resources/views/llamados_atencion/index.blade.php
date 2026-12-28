@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any() || request()->boolean('nuevo');

    $editId = request()->input('editar');
    $editRecord = $editId ? \App\Models\LlamadoAtencion::find($editId) : null;
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    $currentPage = $llamados->currentPage();
    $lastPage = $llamados->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = $movimientos->lastPage();
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    $isLlamadosTab = $activeTab === 'llamados';

    $estadoLabels = [
        1 => 'Importado masivamente',
        3 => 'Pendiente recibido',
        4 => 'Recibido confirmado',
        0 => 'Desactivado',
    ];

    $estadoBadgeClass = [
        1 => 'table-pill--slate',
        3 => 'table-pill--amber',
        4 => 'table-pill--emerald',
        0 => 'table-pill--rose',
    ];
@endphp

<x-app-layout title="Llamados y Recordatorios | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
    @endpush

    <x-appbar section="Talento y Contratos" title="Llamados y Recordatorios" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            <section class="module-hero" aria-labelledby="llamado-hero-title">
                <div class="module-hero-copy">
                    <h1 id="llamado-hero-title" class="module-hero-title">Llamados y Recordatorios</h1>
                    <p class="module-hero-subtitle">
                        Consulta y administra los llamados de atención del personal, incluyendo notificaciones, faltas y evidencias en un solo lugar.
                    </p>
                </div>

                <div class="module-hero-actions">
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

                    <button
                        type="button"
                        class="module-hero-cta module-hero-cta--secondary"
                        command="show-modal"
                        commandfor="modal-importar-llamado"
                        data-open-dialog="modal-importar-llamado"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 10L15 15H9L12 10Z" />
                            <path d="M12 3V12" />
                        </svg>
                        <span>Importar CSV</span>
                    </button>

                    <a
                        href="{{ route('llamados.reporte') }}"
                        class="module-hero-cta module-hero-cta--secondary"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                            <path d="M14 2v6h6" />
                            <path d="M8 13h8M8 17h5" />
                        </svg>
                        <span>Generar reporte</span>
                    </a>
                </div>
            </section>

            <section class="module-stats-grid" aria-label="Resumen de llamados y recordatorios">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Llamados registrados</p>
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
                        <p class="module-stat-label">Pendiente recibido</p>
                        <p class="module-stat-value">{{ $pendientes }}</p>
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
                        <p class="module-stat-label">Recibido confirmado</p>
                        <p class="module-stat-value">{{ $recibidos }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 12a9 9 0 1 0 3-6.7" />
                            <path d="M3 4v5h5" />
                            <path d="M12 7v5l3 2" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Movimientos registrados</p>
                        <p class="module-stat-value">{{ $totalMovimientos }}</p>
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
            </section>

            <section class="module-panel" aria-label="Llamados y movimientos">
                <div class="module-tabs" data-module-tabs>
                    <div class="module-tablist" role="tablist" aria-label="Secciones de Llamados">
                        <button
                            type="button"
                            id="tab-llamados"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isLlamadosTab ? 'true' : 'false' }}"
                            aria-controls="panel-llamados"
                            tabindex="{{ $isLlamadosTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h5" />
                            </svg>
                            <span>Llamados</span>
                            <span class="module-tab-badge">{{ $llamados->total() }}</span>
                        </button>

                        <button
                            type="button"
                            id="tab-movimientos"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isLlamadosTab ? 'false' : 'true' }}"
                            aria-controls="panel-movimientos"
                            tabindex="{{ $isLlamadosTab ? '-1' : '0' }}"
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
                        {{-- PESTAÑA: LLAMADOS --}}
                        <section
                            id="panel-llamados"
                            role="tabpanel"
                            aria-labelledby="tab-llamados"
                            tabindex="{{ $isLlamadosTab ? '0' : '-1' }}"
                            @if (! $isLlamadosTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('llamados_atencion.index') }}"
                                    role="search"
                                    data-server-filters
                                >
                                    <input type="hidden" name="tab" value="llamados">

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
                                            placeholder="Buscar por trabajador, documento o asunto..."
                                            aria-label="Buscar llamados por trabajador, documento o asunto"
                                            autocomplete="off"
                                            spellcheck="false"
                                            data-filter-search
                                        >
                                        <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                                    </div>

                                    <select name="clase_falta" class="module-filter-select" aria-label="Filtrar llamados por clase de falta" data-filter-select>
                                        <option value="">Todas las clases</option>
                                        @foreach ($clasesFalta as $claseOpcion)
                                            <option value="{{ $claseOpcion }}" @selected($claseFalta === $claseOpcion)>{{ $claseOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <select name="estado" class="module-filter-select" aria-label="Filtrar llamados por estado" data-filter-select>
                                        <option value="">Todos los estados</option>
                                        @foreach ($estados as $estadoValor => $estadoEtiqueta)
                                            <option value="{{ $estadoValor }}" @selected((string) $estado === (string) $estadoValor)>{{ $estadoEtiqueta }}</option>
                                        @endforeach
                                    </select>

                                    <select name="anio" class="module-filter-select" aria-label="Filtrar llamados por año" data-filter-select>
                                        <option value="">Todos los años</option>
                                        @foreach ($anios as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $anio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <div class="module-toolbar-meta">
                                        @if ($search !== '' || $claseFalta !== '' || $estado !== '' || $anio !== '')
                                            <a href="{{ route('llamados_atencion.index', ['tab' => 'llamados']) }}" class="module-reset-link">Limpiar filtros</a>
                                        @endif
                                        <span role="status">
                                            Mostrando {{ $llamados->firstItem() ?? 0 }}–{{ $llamados->lastItem() ?? 0 }} de {{ $llamados->total() }}
                                        </span>
                                    </div>
                                </form>

                                @if ($llamados->isEmpty())
                                    <div class="module-empty-state">
                                        <p>No se encontraron llamados que coincidan con los filtros aplicados.</p>
                                        @if ($search !== '' || $claseFalta !== '' || $estado !== '' || $anio !== '')
                                            <a href="{{ route('llamados_atencion.index', ['tab' => 'llamados']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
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
                                    <div tabindex="0" role="region" aria-labelledby="llamado-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Clase Falta'; --col-label-3: 'Faltas'; --col-label-4: 'Fecha Notif.'; --col-label-5: 'Estado'; --col-label-6: 'Acciones';"
                                        >
                                            <caption id="llamado-table-caption" class="visually-hidden">
                                                Listado de llamados de atención
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Empleado</th>
                                                    <th scope="col">Clase Falta</th>
                                                    <th scope="col">Faltas</th>
                                                    <th scope="col">Fecha Notif.</th>
                                                    <th scope="col">Estado</th>
                                                    <th scope="col">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($llamados as $llamado)
                                                    @php
                                                        $parts = preg_split('/\s+/', trim((string) $llamado->trabajador)) ?: [];
                                                        $initials = collect($parts)
                                                            ->take(2)
                                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                                            ->implode('') ?: 'L';

                                                        $estadoValor = (int) $llamado->estado;
                                                        $estadoEtiqueta = $estadoLabels[$estadoValor] ?? 'Desconocido';
                                                        $estadoClass = $estadoBadgeClass[$estadoValor] ?? 'table-pill--slate';

                                                        $docLlamado = trim((string) $llamado->documento);
                                                        $totalFaltas = (int) ($faltasPorTrabajador[$docLlamado] ?? 0);

                                                        $payload = [
                                                            'id' => $llamado->id,
                                                            'codigo' => $llamado->codigo,
                                                            'documento' => $llamado->documento,
                                                            'trabajador' => $llamado->trabajador,
                                                            'labor' => $llamado->labor,
                                                            'clase_falta' => $llamado->clase_falta,
                                                            'fecha_notificacion' => $llamado->fecha_notificacion,
                                                            'fecha_falta' => $llamado->fecha_falta,
                                                            'asunto' => $llamado->asunto,
                                                            'descripcion_falta' => $llamado->descripcion_falta,
                                                            'observaciones' => $llamado->observaciones,
                                                            'documento_notificacion' => $llamado->documento_notificacion,
                                                            'nombre_notificacion' => $llamado->nombre_notificacion,
                                                            'cargo' => $llamado->cargo,
                                                            'jefe' => $llamado->jefe,
                                                            'estado' => $estadoValor,
                                                            'pdf_evidencia' => $llamado->pdf_evidencia,
                                                            'pdf_recibido' => $llamado->pdf_recibido,
                                                            'pdf_recibido_url' => $llamado->pdf_recibido ? asset($llamado->pdf_recibido) : null,
                                                            'created_at' => optional($llamado->created_at)->format('Y-m-d H:i'),
                                                            'initials' => $initials,
                                                            'show_url' => route('llamados_atencion.detalle', $llamado->id),
                                                            'pdf_url' => route('llamado.imprimir', $llamado->id),
                                                        ];
                                                    @endphp

                                                    <tr>
                                                        <th scope="row">
                                                            <div class="table-user-cell">
                                                                <span class="table-user-avatar" aria-hidden="true">{{ $initials }}</span>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis" title="{{ $llamado->trabajador }}">{{ $llamado->trabajador }}</span>
                                                                    <span class="table-user-email" title="{{ $llamado->documento }}">{{ $llamado->documento }}</span>
                                                                </div>
                                                            </div>
                                                        </th>

                                                        <td>
                                                            <span class="module-cell-ellipsis">{{ $llamado->clase_falta }}</span>
                                                        </td>
                                                        <td>
                                                            @if ($totalFaltas > 0)
                                                                <span class="table-pill table-pill--sky" title="{{ $totalFaltas }} falta(s) disciplinaria(s) registrada(s)">
                                                                    {{ $totalFaltas }} {{ $totalFaltas === 1 ? 'falta' : 'faltas' }}
                                                                </span>
                                                            @else
                                                                <span class="table-pill table-pill--slate" style="opacity: 0.72;">0 faltas</span>
                                                            @endif
                                                        </td>
                                                        <td class="table-mono">{{ $formatDate($llamado->fecha_notificacion) }}</td>
                                                        <td>
                                                            <span class="table-pill {{ $estadoClass }}">{{ $estadoEtiqueta }}</span>
                                                        </td>

                                                        <td class="table-actions-cell">
                                                            <div class="table-actions-group">
                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--view"
                                                                    aria-label="Ver llamado de {{ $llamado->trabajador }}"
                                                                    title="Ver detalle"
                                                                    data-view-llamado
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                        <circle cx="12" cy="12" r="3" />
                                                                    </svg>
                                                                </button>

                                                                @if (in_array($estadoValor, [1, 3], true))
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--recibido"
                                                                        aria-label="Registrar recibido del llamado de {{ $llamado->trabajador }}"
                                                                        title="Registrar recibido"
                                                                        data-recibido-llamado
                                                                        data-record='@json($payload)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                                            <path d="m17 8-5-5-5 5" />
                                                                            <path d="M12 3v12" />
                                                                        </svg>
                                                                    </button>
                                                                @endif

                                                                @if ($llamado->pdf_recibido)
                                                                    <a
                                                                        href="{{ asset($llamado->pdf_recibido) }}"
                                                                        target="_blank"
                                                                        rel="noopener"
                                                                        class="table-action-btn table-action-btn--recibido-view"
                                                                        aria-label="Ver recibido PDF del llamado de {{ $llamado->trabajador }}"
                                                                        title="Ver recibido PDF"
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                                                            <path d="M14 2v6h6" />
                                                                            <path d="m9 15 2 2 4-4" />
                                                                        </svg>
                                                                    </a>
                                                                @endif

                                                                <button
                                                                    type="button"
                                                                    class="table-action-btn table-action-btn--edit"
                                                                    aria-label="Editar llamado de {{ $llamado->trabajador }}"
                                                                    title="Editar llamado"
                                                                    data-edit-llamado
                                                                    data-record='@json($payload)'
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M12 20h9" />
                                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                    </svg>
                                                                </button>

                                                                <a
                                                                    href="{{ route('llamado.imprimir', $llamado->id) }}"
                                                                    target="_blank"
                                                                    rel="noopener"
                                                                    class="table-action-btn table-action-btn--print"
                                                                    aria-label="Imprimir llamado de {{ $llamado->trabajador }}"
                                                                    title="Imprimir PDF"
                                                                >
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                        <path d="M6 9V2h12v7" />
                                                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                        <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                    </svg>
                                                                </a>

                                                                @if ($estadoValor !== 0)
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--delete"
                                                                        aria-label="Desactivar llamado de {{ $llamado->trabajador }}"
                                                                        title="Desactivar llamado"
                                                                        data-delete-llamado
                                                                        data-llamado='@json($payload)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M3 6h18" />
                                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                        </svg>
                                                                    </button>
                                                                @else
                                                                    <span class="table-action-btn" style="opacity:0.5; cursor: not-allowed;" title="Llamado desactivado" aria-label="Llamado desactivado">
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
                                            Mostrando {{ $llamados->firstItem() }}–{{ $llamados->lastItem() }} de {{ $llamados->total() }} llamados
                                        </span>

                                        @if ($llamados->hasPages())
                                            <nav class="module-pagination-controls" aria-label="Paginación de llamados">
                                                @if ($llamados->onFirstPage())
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </span>
                                                @else
                                                    <a href="{{ $llamados->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </a>
                                                @endif

                                                @if ($pageStart > 1)
                                                    <a href="{{ $llamados->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                    @if ($pageStart > 2)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                @endif

                                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                                    @if ($page === $currentPage)
                                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                    @else
                                                        <a href="{{ $llamados->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                    @endif
                                                @endfor

                                                @if ($pageEnd < $lastPage)
                                                    @if ($pageEnd < $lastPage - 1)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                    <a href="{{ $llamados->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                                @endif

                                                @if ($llamados->hasMorePages())
                                                    <a href="{{ $llamados->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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
                            tabindex="{{ $isLlamadosTab ? '-1' : '0' }}"
                            @if ($isLlamadosTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <form
                                    class="module-toolbar"
                                    method="GET"
                                    action="{{ route('llamados_atencion.index') }}"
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
                                            placeholder="Buscar por llamado, acción o usuario..."
                                            aria-label="Buscar movimientos por llamado, acción o usuario"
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
                                        @foreach ($anios as $anioOpcion)
                                            <option value="{{ $anioOpcion }}" @selected((string) $movAnio === (string) $anioOpcion)>{{ $anioOpcion }}</option>
                                        @endforeach
                                    </select>

                                    <div class="module-toolbar-meta">
                                        @if ($movSearch !== '' || $movAccion !== '' || $movAnio !== '')
                                            <a href="{{ route('llamados_atencion.index', ['tab' => 'movimientos']) }}" class="module-reset-link">Limpiar filtros</a>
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
                                            <a href="{{ route('llamados_atencion.index', ['tab' => 'movimientos']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="movimientos-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Llamado'; --col-label-3: 'Acción'; --col-label-4: 'Usuario';"
                                        >
                                            <caption id="movimientos-table-caption" class="visually-hidden">
                                                Historial de movimientos de llamados
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Fecha y hora</th>
                                                    <th scope="col">Llamado</th>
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
                                                            'Desactivación' => 'table-pill--rose',
                                                            default => 'table-pill--sky',
                                                        };
                                                    @endphp

                                                    <tr>
                                                        <td class="table-mono">{{ $formatDateTime($movimiento->fecha_hora) }}</td>
                                                        <td>
                                                            <div class="table-user-details">
                                                                <span class="module-cell-ellipsis">
                                                                    Llamado #{{ $movimiento->codigo_llamado ?: ($movimiento->llamado_id ?? '—') }}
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
                    </div>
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
        @if ($openCreateModal) data-auto-open="true" @endif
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

        <form id="form-crear-llamado" class="corp-dialog-body" method="POST" action="{{ route('llamados_atencion.store') }}" enctype="multipart/form-data" data-module-form aria-labelledby="modal-crear-llamado-title">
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
                    <label for="create-documento" class="corp-label">Documento del trabajador <span aria-hidden="true">*</span></label>
                    <p id="create-documento-hint" class="corp-hint">Ingresa la cédula para cargar contrato, nombre y labor automáticamente.</p>
                    <div style="display: flex; gap: 0.5rem;">
                        <input
                            id="create-documento"
                            type="text"
                            name="documento"
                            class="corp-input"
                            value="{{ old('documento') }}"
                            placeholder="Ej: 1002363791"
                            inputmode="numeric"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                            autofocus
                            aria-describedby="create-documento-hint"
                            data-error="create-documento-error"
                            data-empleado-lookup="create"
                        >
                        <button type="button" class="corp-btn corp-btn--secondary" data-lookup-btn="create" style="flex-shrink: 0;">Buscar</button>
                    </div>
                    <p id="create-lookup-status" class="corp-hint" aria-live="polite"></p>
                    <p id="create-documento-error" class="corp-field-error">Ingresa el número de documento del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="create-codigo" class="corp-label"># Contrato</label>
                    <input id="create-codigo" type="text" name="codigo" class="corp-input" value="{{ old('codigo') }}" placeholder="Se autocompleta al buscar">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-trabajador" class="corp-label">Nombre Trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-trabajador" type="text" name="trabajador" class="corp-input" value="{{ old('trabajador') }}" placeholder="Nombre completo del trabajador" required data-error="create-trabajador-error">
                    <p id="create-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="create-labor" class="corp-label">Labor <span aria-hidden="true">*</span></label>
                    <input id="create-labor" type="text" name="labor" class="corp-input" value="{{ old('labor') }}" placeholder="Labor del trabajador" required data-error="create-labor-error">
                    <p id="create-labor-error" class="corp-field-error">Ingresa la labor.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-notificacion" class="corp-label">Fecha Notificación <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-notificacion" type="date" name="fecha_notificacion" class="corp-input" value="{{ old('fecha_notificacion') }}" required data-error="create-fecha-notificacion-error">
                    <p id="create-fecha-notificacion-error" class="corp-field-error">Selecciona la fecha de notificación.</p>
                </div>

                <div class="corp-field">
                    <label for="create-fecha-falta" class="corp-label">Fecha Falta <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-falta" type="date" name="fecha_falta" class="corp-input" value="{{ old('fecha_falta') }}" required data-error="create-fecha-falta-error">
                    <p id="create-fecha-falta-error" class="corp-field-error">Selecciona la fecha de falta.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-asunto" class="corp-label">Asunto <span aria-hidden="true">*</span></label>
                    <input id="create-asunto" type="text" name="asunto" class="corp-input" value="{{ old('asunto') }}" placeholder="Asunto del llamado" required data-error="create-asunto-error">
                    <p id="create-asunto-error" class="corp-field-error">Ingresa el asunto.</p>
                </div>

                <div class="corp-field">
                    <label for="create-clase-falta" class="corp-label">Clase de Falta <span aria-hidden="true">*</span></label>
                    <select id="create-clase-falta" name="clase_falta" class="corp-select" required data-error="create-clase-falta-error">
                        <option value="" disabled @selected(! old('clase_falta'))>Seleccione una clase</option>
                        @foreach ($clasesFalta as $clase)
                            <option value="{{ $clase }}" @selected(old('clase_falta') === $clase)>{{ $clase }}</option>
                        @endforeach
                    </select>
                    <p id="create-clase-falta-error" class="corp-field-error">Selecciona la clase de falta.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-descripcion-falta" class="corp-label">Descripción de la Falta <span aria-hidden="true">*</span></label>
                    <textarea id="create-descripcion-falta" name="descripcion_falta" class="corp-input" rows="3" required data-error="create-descripcion-falta-error">{{ old('descripcion_falta') }}</textarea>
                    <p id="create-descripcion-falta-error" class="corp-field-error">Ingresa la descripción de la falta.</p>
                </div>

                <div class="corp-field">
                    <label for="create-observaciones" class="corp-label">Observaciones</label>
                    <textarea id="create-observaciones" name="observaciones" class="corp-input" rows="3">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-documento-notificacion" class="corp-label">Documento Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="create-documento-notificacion" type="text" name="documento_notificacion" class="corp-input" value="{{ old('documento_notificacion') }}" placeholder="Cédula de quien notifica" required data-error="create-documento-notificacion-error">
                    <p id="create-documento-notificacion-error" class="corp-field-error">Ingresa el documento de quien notifica.</p>
                </div>

                <div class="corp-field">
                    <label for="create-nombre-notificacion" class="corp-label">Nombre Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="create-nombre-notificacion" type="text" name="nombre_notificacion" class="corp-input" value="{{ old('nombre_notificacion') }}" placeholder="Nombre de quien notifica" required data-error="create-nombre-notificacion-error">
                    <p id="create-nombre-notificacion-error" class="corp-field-error">Ingresa el nombre de quien notifica.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-cargo" class="corp-label">Cargo Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="create-cargo" type="text" name="cargo" class="corp-input" value="{{ old('cargo') }}" placeholder="Cargo de quien notifica" required data-error="create-cargo-error">
                    <p id="create-cargo-error" class="corp-field-error">Ingresa el cargo de quien notifica.</p>
                </div>

                <div class="corp-field">
                    <label for="create-jefe" class="corp-label">Jefe Asignado <span aria-hidden="true">*</span></label>
                    <select id="create-jefe" name="jefe" class="corp-select" required data-error="create-jefe-error">
                        <option value="" disabled @selected(! old('jefe'))>Seleccione un jefe</option>
                        @foreach ($jefes as $jefe)
                            <option value="{{ $jefe->id }}" @selected(old('jefe') === $jefe->id)>{{ $jefe->name }}</option>
                        @endforeach
                    </select>
                    <p id="create-jefe-error" class="corp-field-error">Selecciona el jefe.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-pdf-evidencia" class="corp-label">Evidencia (PDF)</label>
                    <input id="create-pdf-evidencia" type="file" name="pdf_evidencia" accept="application/pdf" class="corp-input">
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-llamado" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar llamado</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: EDITAR LLAMADO --}}
    <dialog
        id="modal-editar-llamado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-llamado-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-llamado-title" class="corp-dialog-title">Editar llamado de atención</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-llamado" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-llamado"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('llamados_atencion.update', $editRecord->id) : '' }}"
            enctype="multipart/form-data"
            data-action-template="{{ route('llamados_atencion.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-llamado-title"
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
                    <label for="edit-codigo" class="corp-label"># Contrato</label>
                    <input id="edit-codigo" type="text" name="codigo" class="corp-input" value="{{ old('codigo', $editRecord?->codigo) }}" readonly>
                </div>

                <div class="corp-field">
                    <label for="edit-documento" class="corp-label">Número Documento <span aria-hidden="true">*</span></label>
                    <input id="edit-documento" type="text" name="documento" class="corp-input" value="{{ old('documento', $editRecord?->documento) }}" required data-error="edit-documento-error">
                    <p id="edit-documento-error" class="corp-field-error">Ingresa el número de documento.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-trabajador" class="corp-label">Nombre Trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-trabajador" type="text" name="trabajador" class="corp-input" value="{{ old('trabajador', $editRecord?->trabajador) }}" required data-error="edit-trabajador-error">
                    <p id="edit-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-labor" class="corp-label">Labor <span aria-hidden="true">*</span></label>
                    <input id="edit-labor" type="text" name="labor" class="corp-input" value="{{ old('labor', $editRecord?->labor) }}" required data-error="edit-labor-error">
                    <p id="edit-labor-error" class="corp-field-error">Ingresa la labor.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-notificacion" class="corp-label">Fecha Notificación <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-notificacion" type="date" name="fecha_notificacion" class="corp-input" value="{{ old('fecha_notificacion', $editRecord?->fecha_notificacion) }}" required data-error="edit-fecha-notificacion-error">
                    <p id="edit-fecha-notificacion-error" class="corp-field-error">Selecciona la fecha de notificación.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-fecha-falta" class="corp-label">Fecha Falta <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-falta" type="date" name="fecha_falta" class="corp-input" value="{{ old('fecha_falta', $editRecord?->fecha_falta) }}" required data-error="edit-fecha-falta-error">
                    <p id="edit-fecha-falta-error" class="corp-field-error">Selecciona la fecha de falta.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-asunto" class="corp-label">Asunto <span aria-hidden="true">*</span></label>
                    <input id="edit-asunto" type="text" name="asunto" class="corp-input" value="{{ old('asunto', $editRecord?->asunto) }}" required data-error="edit-asunto-error">
                    <p id="edit-asunto-error" class="corp-field-error">Ingresa el asunto.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-clase-falta" class="corp-label">Clase de Falta <span aria-hidden="true">*</span></label>
                    <select id="edit-clase-falta" name="clase_falta" class="corp-select" required data-error="edit-clase-falta-error">
                        <option value="" disabled @selected(! old('clase_falta', $editRecord?->clase_falta))>Seleccione una clase</option>
                        @foreach ($clasesFalta as $clase)
                            <option value="{{ $clase }}" @selected(old('clase_falta', $editRecord?->clase_falta) === $clase)>{{ $clase }}</option>
                        @endforeach
                    </select>
                    <p id="edit-clase-falta-error" class="corp-field-error">Selecciona la clase de falta.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-descripcion-falta" class="corp-label">Descripción de la Falta <span aria-hidden="true">*</span></label>
                    <textarea id="edit-descripcion-falta" name="descripcion_falta" class="corp-input" rows="3" required data-error="edit-descripcion-falta-error">{{ old('descripcion_falta', $editRecord?->descripcion_falta) }}</textarea>
                    <p id="edit-descripcion-falta-error" class="corp-field-error">Ingresa la descripción de la falta.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-observaciones" class="corp-label">Observaciones</label>
                    <textarea id="edit-observaciones" name="observaciones" class="corp-input" rows="3">{{ old('observaciones', $editRecord?->observaciones) }}</textarea>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-documento-notificacion" class="corp-label">Documento Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="edit-documento-notificacion" type="text" name="documento_notificacion" class="corp-input" value="{{ old('documento_notificacion', $editRecord?->documento_notificacion) }}" required data-error="edit-documento-notificacion-error">
                    <p id="edit-documento-notificacion-error" class="corp-field-error">Ingresa el documento de quien notifica.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-nombre-notificacion" class="corp-label">Nombre Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="edit-nombre-notificacion" type="text" name="nombre_notificacion" class="corp-input" value="{{ old('nombre_notificacion', $editRecord?->nombre_notificacion) }}" required data-error="edit-nombre-notificacion-error">
                    <p id="edit-nombre-notificacion-error" class="corp-field-error">Ingresa el nombre de quien notifica.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-cargo" class="corp-label">Cargo Quien Notifica <span aria-hidden="true">*</span></label>
                    <input id="edit-cargo" type="text" name="cargo" class="corp-input" value="{{ old('cargo', $editRecord?->cargo) }}" required data-error="edit-cargo-error">
                    <p id="edit-cargo-error" class="corp-field-error">Ingresa el cargo de quien notifica.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-jefe" class="corp-label">Jefe Asignado <span aria-hidden="true">*</span></label>
                    <select id="edit-jefe" name="jefe" class="corp-select" required data-error="edit-jefe-error">
                        <option value="" disabled @selected(! old('jefe', $editRecord?->jefe))>Seleccione un jefe</option>
                        @foreach ($jefes as $jefe)
                            <option value="{{ $jefe->id }}" @selected(old('jefe', $editRecord?->jefe) === $jefe->id)>{{ $jefe->name }}</option>
                        @endforeach
                    </select>
                    <p id="edit-jefe-error" class="corp-field-error">Selecciona el jefe.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-pdf-evidencia" class="corp-label">Evidencia (PDF)</label>
                    <input id="edit-pdf-evidencia" type="file" name="pdf_evidencia" accept="application/pdf" class="corp-input">
                    @if ($editRecord?->pdf_evidencia)
                        <p class="corp-field-error" style="font-size: 0.75rem; margin-top: 0.25rem; color: #6b7280;">
                            <a href="{{ asset($editRecord->pdf_evidencia) }}" target="_blank" rel="noopener">📄 Ver PDF actual</a>
                        </p>
                    @endif
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-llamado" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: VER LLAMADO --}}
    <dialog id="modal-ver-llamado" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-llamado-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-llamado-title" class="corp-dialog-title">Ficha de Llamado</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-llamado" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-llamado-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">L</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-llamado-trabajador" class="view-empleado-name">—</h2>
                    <p id="view-llamado-subtitle" class="view-empleado-sub">—</p>
                    <span id="view-llamado-estado" class="table-pill table-pill--sky">Llamado</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información del Empleado</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Código</dt>
                            <dd id="view-llamado-codigo" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Documento</dt>
                            <dd id="view-llamado-documento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Trabajador</dt>
                            <dd id="view-llamado-nombre-trabajador">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Labor</dt>
                            <dd id="view-llamado-labor">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Detalle de la Falta</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Clase de Falta</dt>
                            <dd id="view-llamado-clase-falta">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Asunto</dt>
                            <dd id="view-llamado-asunto">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Descripción</dt>
                            <dd id="view-llamado-descripcion-falta">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Observaciones</dt>
                            <dd id="view-llamado-observaciones">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Fechas y Notificación</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Fecha Notificación</dt>
                            <dd id="view-llamado-fecha-notificacion" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha Falta</dt>
                            <dd id="view-llamado-fecha-falta" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Estado</dt>
                            <dd id="view-llamado-estado-campo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Registrado</dt>
                            <dd id="view-llamado-registrado" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Quien Notifica</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Documento</dt>
                            <dd id="view-llamado-documento-notificacion" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Nombre</dt>
                            <dd id="view-llamado-nombre-notificacion">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Cargo</dt>
                            <dd id="view-llamado-cargo">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-llamado" data-close-dialog>Cerrar</button>
            <a id="view-llamado-recibido-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary" hidden>Ver recibido</a>
            <a id="view-llamado-pdf-link" href="#" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary">Imprimir PDF</a>
            <button type="button" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
        </footer>
    </dialog>

    {{-- MODAL: REGISTRAR RECIBIDO --}}
    <dialog
        id="modal-recibido-llamado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-recibido-llamado-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-recibido-llamado-title" class="corp-dialog-title">Registrar recibido del llamado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-recibido-llamado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-recibido-llamado"
            class="corp-dialog-body"
            method="POST"
            action=""
            enctype="multipart/form-data"
            data-module-form
            data-action-template="{{ route('llamados_atencion.recibido.store', '__ID__') }}"
            aria-labelledby="modal-recibido-llamado-title"
        >
            @csrf

            <div class="view-empleado-head">
                <span id="recibido-llamado-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">L</span>
                <div class="view-empleado-head-copy">
                    <h2 id="recibido-llamado-trabajador" class="view-empleado-name">—</h2>
                    <p id="recibido-llamado-subtitle" class="view-empleado-sub">—</p>
                    <span id="recibido-llamado-estado" class="table-pill table-pill--amber">Pendiente recibido</span>
                </div>
            </div>

            <dl class="profile-dl">
                <div class="profile-fact-item">
                    <dt>Código</dt>
                    <dd id="recibido-llamado-codigo" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Clase de falta</dt>
                    <dd id="recibido-llamado-clase-falta">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Fecha notificación</dt>
                    <dd id="recibido-llamado-fecha" class="table-mono">—</dd>
                </div>
                <div class="profile-fact-item">
                    <dt>Asunto</dt>
                    <dd id="recibido-llamado-asunto">—</dd>
                </div>
            </dl>

            <div class="corp-field">
                <label for="recibido-pdf" class="corp-label">PDF firmado del recibido <span aria-hidden="true">*</span></label>
                <input
                    id="recibido-pdf"
                    type="file"
                    name="pdf_recibido"
                    accept="application/pdf,.pdf"
                    class="corp-input corp-input--file"
                    required
                >
                <p class="corp-hint">Solo archivos PDF. Tamaño máximo permitido: 2 MB.</p>
                <p id="recibido-pdf-error" class="corp-field-error">Selecciona el PDF firmado del recibido.</p>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-recibido-llamado" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Confirmar recibido</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: DESACTIVAR LLAMADO --}}
    <dialog
        id="modal-eliminar-llamado"
        class="corp-dialog corp-dialog--compact"
        closedby="any"
        aria-labelledby="modal-eliminar-llamado-title"
    >
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-llamado-title" class="corp-dialog-title">Desactivar llamado</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-eliminar-llamado"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-eliminar-llamado"
            class="corp-dialog-body"
            method="POST"
            action=""
            data-action-template="{{ route('llamados_atencion.destroy', '__ID__') }}"
            aria-labelledby="modal-eliminar-llamado-title"
        >
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas desactivar este llamado? Dejará de aparecer en el listado y no podrá asignarse en nuevos registros. Esta acción es una baja lógica.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-llamado-trabajador"></strong><br>
                <span id="delete-llamado-documento"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-eliminar-llamado"
                    data-close-dialog
                    autofocus
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--danger">
                    Sí, desactivar
                </button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL: IMPORTAR CSV --}}
    <dialog
        id="modal-importar-llamado"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-importar-llamado-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-importar-llamado-title" class="corp-dialog-title">Importar Llamados desde CSV</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-importar-llamado" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="import-instructions">
                <h3>Formato del archivo CSV</h3>
                <p>El archivo debe contener las siguientes columnas en el orden indicado:</p>

                <table class="import-columns-table">
                    <thead>
                        <tr>
                            <th>Columna</th>
                            <th>Descripción</th>
                            <th>Requerido</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>codigo</code></td>
                            <td>Código del contrato</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>documento</code></td>
                            <td>Número de cédula del trabajador</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>trabajador</code></td>
                            <td>Nombre completo del trabajador</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>clase_falta</code></td>
                            <td>Tipo de clase de falta (ej: Disciplinaria, Calidad Labor)</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>labor</code></td>
                            <td>Labor del trabajador</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>fecha_notificacion</code></td>
                            <td>Fecha de notificación (YYYY-MM-DD)</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>fecha_falta</code></td>
                            <td>Fecha de la falta (YYYY-MM-DD)</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>asunto</code></td>
                            <td>Asunto del llamado</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>descripcion_falta</code></td>
                            <td>Descripción detallada de la falta</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>observaciones</code></td>
                            <td>Observaciones adicionales</td>
                            <td>No</td>
                        </tr>
                        <tr>
                            <td><code>documento_notificacion</code></td>
                            <td>Cédula de quien notifica</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>nombre_notificacion</code></td>
                            <td>Nombre de quien notifica</td>
                            <td>Sí</td>
                        </tr>
                        <tr>
                            <td><code>cargo</code></td>
                            <td>Cargo de quien notifica</td>
                            <td>Sí</td>
                        </tr>
                    </tbody>
                </table>

                <div class="import-example">
                    <h4>Ejemplo de contenido:</h4>
                    <pre>codigo,documento,trabajador,clase_falta,labor,fecha_notificacion,fecha_falta,asunto,descripcion_falta,observaciones,documento_notificacion,nombre_notificacion,cargo
1,12345678,JUAN PEREZ,Disciplinaria,Auxiliar,2026-01-15,2026-01-10,Inasistencia,No se presentó a laborar,Sin justificativo,87654321,MARIA GARCIA,Jefe de Talento</pre>
                </div>
            </div>

            <form action="{{ route('llamados.importar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="corp-form-row">
                    <div class="corp-field">
                        <label for="import-archivo" class="corp-label">Archivo CSV <span aria-hidden="true">*</span></label>
                        <input id="import-archivo" type="file" name="archivo" accept=".csv,.xlsx,.xls" class="corp-input" required data-error="import-archivo-error">
                        <p id="import-archivo-error" class="corp-field-error">Selecciona un archivo CSV.</p>
                    </div>
                </div>

                <footer class="corp-dialog-footer">
                    <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-importar-llamado" data-close-dialog>Cancelar</button>
                    <button type="submit" class="corp-btn corp-btn--primary">Importar Llamados</button>
                </footer>
            </form>
        </div>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-llamado');
                const editDialog = document.getElementById('modal-editar-llamado');
                const deleteDialog = document.getElementById('modal-eliminar-llamado');
                const importDialog = document.getElementById('modal-importar-llamado');
                const recibidoDialog = document.getElementById('modal-recibido-llamado');
                const recibidoForm = document.getElementById('form-recibido-llamado');
                const recibidoInput = document.getElementById('recibido-pdf');
                const recibidoError = document.getElementById('recibido-pdf-error');
                const recibidoTemplate = recibidoForm?.dataset.actionTemplate || '';
                const recibidoDefaultError = recibidoError?.textContent || 'Selecciona el PDF firmado del recibido.';
                const editForm = document.getElementById('form-editar-llamado');
                const deleteForm = document.getElementById('form-eliminar-llamado');
                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';
                const createDocInput = document.getElementById('create-documento');
                const createLookupBtn = document.querySelector('[data-lookup-btn="create"]');
                const createLookupStatus = document.getElementById('create-lookup-status');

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
                        return JSON.parse(button.dataset.llamado || '{}');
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

                const lookupEmpleado = async () => {
                    const documento = (createDocInput?.value || '').trim();
                    if (!documento) {
                        if (createLookupStatus) {
                            createLookupStatus.textContent = 'Ingresa el documento del trabajador.';
                            createLookupStatus.style.color = '#b91c1c';
                        }
                        createDocInput?.focus();
                        return;
                    }

                    if (createLookupStatus) {
                        createLookupStatus.textContent = 'Buscando trabajador...';
                        createLookupStatus.style.color = '';
                    }
                    if (createLookupBtn) {
                        createLookupBtn.disabled = true;
                        createLookupBtn.textContent = 'Buscando...';
                    }

                    try {
                        const response = await fetch(`/buscar-empleado/${encodeURIComponent(documento)}`);
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}`);
                        }

                        const data = await response.json();
                        if (data.status === 'found' && data.empleado) {
                            setValue('create-codigo', data.empleado.numero_contrato || '0');
                            setValue('create-documento', data.empleado.codigo || documento);
                            setValue('create-trabajador', data.empleado.nombre || '');
                            setValue('create-labor', data.empleado.labor || '');
                            if (createLookupStatus) {
                                createLookupStatus.textContent = `Trabajador encontrado: ${data.empleado.nombre}`;
                                createLookupStatus.style.color = '#15803d';
                            }
                        } else if (createLookupStatus) {
                            createLookupStatus.textContent = 'No existe un empleado con ese documento. Regístralo primero en Empleados.';
                            createLookupStatus.style.color = '#b91c1c';
                        }
                    } catch (error) {
                        if (createLookupStatus) {
                            createLookupStatus.textContent = 'No se pudo consultar el empleado.';
                            createLookupStatus.style.color = '#b91c1c';
                        }
                    } finally {
                        if (createLookupBtn) {
                            createLookupBtn.disabled = false;
                            createLookupBtn.textContent = 'Buscar';
                        }
                    }
                };

                createDocInput?.addEventListener('change', lookupEmpleado);
                createLookupBtn?.addEventListener('click', lookupEmpleado);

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
                    setText('view-llamado-trabajador', data.trabajador);
                    setText('view-llamado-subtitle', data.documento ? `Documento ${data.documento}` : '—');
                    setText('view-llamado-estado', data.estado ? 'Activo' : 'Desactivado');
                    setText('view-llamado-codigo', data.codigo);
                    setText('view-llamado-documento', data.documento);
                    setText('view-llamado-nombre-trabajador', data.trabajador);
                    setText('view-llamado-labor', data.labor);
                    setText('view-llamado-clase-falta', data.clase_falta);
                    setText('view-llamado-asunto', data.asunto);
                    setText('view-llamado-descripcion-falta', data.descripcion_falta);
                    setText('view-llamado-observaciones', data.observaciones);
                    setText('view-llamado-fecha-notificacion', formatDate(data.fecha_notificacion));
                    setText('view-llamado-fecha-falta', formatDate(data.fecha_falta));
                    setText('view-llamado-estado-campo', data.estado ? 'Activo' : 'Desactivado');
                    setText('view-llamado-registrado', formatDateTime(data.created_at));
                    setText('view-llamado-documento-notificacion', data.documento_notificacion);
                    setText('view-llamado-nombre-notificacion', data.nombre_notificacion);
                    setText('view-llamado-cargo', data.cargo);

                    const avatar = document.getElementById('view-llamado-avatar');
                    if (avatar) avatar.textContent = data.initials || 'L';

                    const pdfLink = document.getElementById('view-llamado-pdf-link');
                    if (pdfLink) pdfLink.href = data.pdf_url || '#';

                    const recibidoLink = document.getElementById('view-llamado-recibido-link');
                    if (recibidoLink) {
                        if (data.pdf_recibido_url) {
                            recibidoLink.href = data.pdf_recibido_url;
                            recibidoLink.hidden = false;
                        } else {
                            recibidoLink.href = '#';
                            recibidoLink.hidden = true;
                        }
                    }
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    try {
                        editForm.action = editTemplate.replace('__ID__', data.id || '');
                    } catch (e) {
                        editForm.action = '';
                    }
                    setValue('edit-codigo', data.codigo);
                    setValue('edit-documento', data.documento);
                    setValue('edit-trabajador', data.trabajador);
                    setValue('edit-labor', data.labor);
                    setValue('edit-fecha-notificacion', data.fecha_notificacion);
                    setValue('edit-fecha-falta', data.fecha_falta);
                    setValue('edit-asunto', data.asunto);
                    setValue('edit-clase-falta', data.clase_falta);
                    setValue('edit-descripcion-falta', data.descripcion_falta);
                    setValue('edit-observaciones', data.observaciones);
                    setValue('edit-documento-notificacion', data.documento_notificacion);
                    setValue('edit-nombre-notificacion', data.nombre_notificacion);
                    setValue('edit-cargo', data.cargo);
                    setValue('edit-jefe', data.jefe);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                const resetRecibidoValidation = () => {
                    if (!recibidoInput) return;
                    recibidoInput.setCustomValidity('');
                    if (recibidoError) recibidoError.textContent = recibidoDefaultError;
                };

                const validateRecibidoFile = () => {
                    if (!recibidoInput) return true;
                    const file = recibidoInput.files && recibidoInput.files[0];
                    let message = '';

                    if (file) {
                        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
                        if (!isPdf) {
                            message = 'El archivo debe ser un PDF.';
                        } else if (file.size > 2 * 1024 * 1024) {
                            message = 'El PDF no debe superar los 2 MB.';
                        }
                    }

                    recibidoInput.setCustomValidity(message);
                    if (recibidoError && message) recibidoError.textContent = message;
                    return message === '';
                };

                const openRecibido = (button) => {
                    if (!recibidoForm) return;
                    const data = parseData(button);

                    recibidoForm.action = recibidoTemplate.replace('__ID__', data.id || '');
                    setText('recibido-llamado-trabajador', data.trabajador);
                    setText('recibido-llamado-subtitle', data.documento ? `Documento ${data.documento}` : '—');
                    setText('recibido-llamado-codigo', data.codigo);
                    setText('recibido-llamado-clase-falta', data.clase_falta);
                    setText('recibido-llamado-fecha', formatDate(data.fecha_notificacion));
                    setText('recibido-llamado-asunto', data.asunto);

                    const estadoLabels = {
                        1: 'Importado masivamente',
                        3: 'Pendiente recibido',
                        4: 'Recibido confirmado',
                        0: 'Desactivado',
                    };
                    setText('recibido-llamado-estado', estadoLabels[data.estado] || 'Pendiente recibido');

                    const avatar = document.getElementById('recibido-llamado-avatar');
                    if (avatar) {
                        avatar.textContent =
                            data.initials ||
                            (data.trabajador ? String(data.trabajador).trim().charAt(0).toUpperCase() : 'L');
                    }

                    if (recibidoInput) recibidoInput.value = '';
                    resetRecibidoValidation();
                    openDialog(recibidoDialog);
                    recibidoInput?.focus();
                };

                recibidoInput?.addEventListener('change', () => {
                    validateRecibidoFile();
                });

                recibidoForm?.addEventListener('submit', (event) => {
                    if (!validateRecibidoFile()) {
                        event.preventDefault();
                        recibidoInput?.reportValidity();
                    }
                });

                document.addEventListener('click', (event) => {
                    const recibidoButton = event.target.closest('[data-recibido-llamado]');
                    if (recibidoButton) {
                        openRecibido(recibidoButton);
                        return;
                    }

                    const viewButton = event.target.closest('[data-view-llamado]');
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
                        document.getElementById('edit-trabajador')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-llamado]');
                    if (editButton) {
                        try {
                            fillEdit(parseData(editButton));
                        } catch (e) {
                            // continue to open dialog
                        }
                        openDialog(editDialog);
                        document.getElementById('edit-trabajador')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-llamado]');
                    if (deleteButton) {
                        const data = parseDataDelete(deleteButton);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-llamado-trabajador', data.trabajador);
                            setText('delete-llamado-documento', data.documento ? `Documento ${data.documento}` : '—');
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
