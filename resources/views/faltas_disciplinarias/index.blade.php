@php
    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $manageBag = $viewErrors->getBag('manage');
    $bulkFinalizationBag = $viewErrors->getBag('bulk_finalization');

    $openCreateModal = $createBag->any() || request()->boolean('nuevo');
    $openEditModal = $editRecord && ($editBag->any() || request()->filled('editar'));
    $openManageModal = $manageRecord && ($manageBag->any() || request()->filled('gestionar'));

    $importErrors = session('import_errors', []);
    $importErrorCount = session('import_error_count', count($importErrors));
    $importImported = session('import_imported', 0);
    $openImportModal = ! empty($importErrors) || request()->boolean('importar');

    $roleId = (int) (auth()->user()->role_id ?? 0);
    $canManage = \App\Support\DisciplinaryWorkflow::roleCan($roleId, 'manage');
    $canDelete = \App\Support\DisciplinaryWorkflow::roleCan($roleId, 'deactivate');
    $hasFirmaColumn = \Illuminate\Support\Facades\Schema::hasColumn('faltas_disciplinarias', 'firma_empleado');
    $userFirma = auth()->user()->firma ?? null;

    $formatDate = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : '—';
    $formatDateInput = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '';
    $formatDateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';

    $currentPage = $faltas->currentPage();
    $lastPage = $faltas->lastPage();
    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    $movCurrentPage = $movimientos->currentPage();
    $movLastPage = $movimientos->lastPage();
    $movPageStart = max(1, $movCurrentPage - 2);
    $movPageEnd = min($movLastPage, $movCurrentPage + 2);

    $isFaltasTab = $activeTab === 'faltas';
    $hasActiveFilters = $search !== ''
        || $claseFalta !== ''
        || $estado !== ''
        || $resultadoFinal !== ''
        || $anio !== ''
        || $fechaInicio !== ''
        || $fechaFin !== '';

    $estadoLabels = \App\Support\DisciplinaryWorkflow::stateLabels();
    $estadoBadgeClass = \App\Support\DisciplinaryWorkflow::stateBadgeClasses();
    $decisionLabels = collect($decisionDefinitions)
        ->mapWithKeys(fn ($definition, $key) => [$key => $definition['label']])
        ->all();

    $buildPayload = function ($falta) use ($estadoLabels, $estadoBadgeClass, $formatDateInput, $decisionLabels) {
        $parts = preg_split('/\s+/', trim((string) $falta->nombre_trabajador)) ?: [];
        $initials = collect($parts)
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'F';

        $estadoValor = (int) ($falta->estado ?? 1);
        $firstCuestionario = $falta->relationLoaded('cuestionarios') ? $falta->cuestionarios->first() : null;
        $hasDescargoDetalle = $falta->relationLoaded('descargoDetalles') && $falta->descargoDetalles !== null;
        $documentTypes = config('disciplinary_workflow.document_types', []);
        $documentOrder = array_flip(array_keys($documentTypes));
        $printDocuments = collect([
            [
                'key' => 'falta',
                'name' => 'Registro de falta disciplinaria',
                'date' => optional($falta->created_at)->format('d/m/Y H:i'),
                'view_url' => route('procesos.imprimir', $falta->id),
                'download_url' => route('procesos.imprimir', ['id' => $falta->id, 'download' => 1]),
            ],
        ]);

        if ($falta->relationLoaded('documentos')) {
            $printDocuments = $printDocuments->concat(
                $falta->documentos
                    ->where('vigente', true)
                    ->reject(fn ($document) => $document->estado === 'eliminado')
                    ->sortBy(fn ($document) => $documentOrder[$document->tipo] ?? 99)
                    ->map(function ($document) use ($documentTypes) {
                        return [
                            'key' => 'document-' . $document->id,
                            'name' => data_get(
                                $documentTypes,
                                $document->tipo . '.label',
                                ucfirst(str_replace('_', ' ', $document->tipo))
                            ),
                            'date' => optional($document->fecha_generacion)->format('d/m/Y H:i') ?: 'Fecha no registrada',
                            'view_url' => route('documentos_disciplinarios.show', $document),
                            'download_url' => route('documentos_disciplinarios.show', [
                                'document' => $document,
                                'download' => 1,
                            ]),
                        ];
                    })
                    ->values()
            );
        }

        return [
            'id' => $falta->id,
            'codigo' => $falta->codigo,
            'numero_documento_trabajador' => $falta->numero_documento_trabajador,
            'nombre_trabajador' => $falta->nombre_trabajador,
            'labor' => $falta->labor,
            'tipo_falta' => $falta->tipo_falta,
            'clase_falta' => $falta->clase_falta,
            'cantidad' => $falta->cantidad,
            'fecha_reporte' => $formatDateInput($falta->fecha_reporte),
            'hora_reporte' => $falta->hora_reporte ? substr((string) $falta->hora_reporte, 0, 5) : '',
            'fecha_falta' => $formatDateInput($falta->fecha_falta),
            'hora_falta' => $falta->hora_falta ? substr((string) $falta->hora_falta, 0, 5) : '',
            'descripcion_falta' => $falta->descripcion_falta,
            'nombre_testigo' => $falta->nombre_testigo,
            'cargo_testigo' => $falta->cargo_testigo,
            'evidencias_adicionales' => $falta->evidencias_adicionales,
            'comentarios_adicionales' => $falta->comentarios_adicionales,
            'comentarios_gestion_humana' => $falta->comentarios_gestion_humana,
            'comentarios_descargos' => $falta->comentarios_descargos,
            'fecha_citacion' => $formatDateInput($falta->fecha_citacion),
            'hora_citacion' => $falta->hora_citacion ? substr((string) $falta->hora_citacion, 0, 5) : '',
            'compromiso' => (int) ($falta->compromiso ?? 0),
            'descargo' => (int) ($falta->descargo ?? 0),
            'llamado_atencion' => (int) ($falta->llamado_atencion ?? 0),
            'sancion' => (int) ($falta->sancion ?? 0),
            'suspencion' => (int) ($falta->suspencion ?? 0),
            'terminacion_contrato' => (int) ($falta->terminacion_contrato ?? 0),
            'apelo' => $falta->apelo !== null ? (int) $falta->apelo : null,
            'comentario_apelacion' => $falta->comentario_apelacion,
            'respondio_apelacion' => $falta->respondio_apelacion !== null ? (int) $falta->respondio_apelacion : null,
            'respuesta_apelacion' => $falta->respuesta_apelacion,
            'decision_principal' => $falta->decision_principal,
            'decision_principal_label' => $decisionLabels[$falta->decision_principal] ?? '',
            'resultado_final' => $falta->resultado_final,
            'resultado_final_label' => $decisionLabels[$falta->resultado_final] ?? '',
            'estado' => $estadoValor,
            'estado_label' => $estadoLabels[$estadoValor] ?? 'Desconocido',
            'estado_class' => $estadoBadgeClass[$estadoValor] ?? 'table-pill--slate',
            'pdf_evidencia_url' => $falta->pdf_evidencia ? asset($falta->pdf_evidencia) : '',
            'pdf_descargo_url' => $falta->pdf_descargo ? asset($falta->pdf_descargo) : '',
            'pdf_url' => route('procesos.imprimir', $falta->id),
            'print_documents' => $printDocuments->values()->all(),
            'aviso_url' => route('faltas_disciplinarias.aviso', $falta->id),
            'workflow_url' => route('faltas_disciplinarias.proceso.index', $falta->id),
            'llamados_url' => route('llamados_atencion.index', [
                'search' => $falta->numero_documento_trabajador,
            ]),
            'formulario_descargos_url' => route('faltas_disciplinarias.formulario_descargos', $falta->id),
            'ver_descargos_url' => $hasDescargoDetalle ? route('faltas_disciplinarias.ver_descargos', $falta->id) : '',
            'cuestionario_create_url' => route('cuestionarios.create', ['faltaId' => $falta->id]),
            'cuestionario_show_url' => $firstCuestionario ? route('cuestionarios.show', $firstCuestionario->id) : '',
            'created_at' => optional($falta->created_at)->format('Y-m-d H:i'),
            'initials' => $initials,
        ];
    };

    $managePayload = $openManageModal && $manageRecord ? $buildPayload($manageRecord) : null;
@endphp

<x-app-layout title="Faltas Disciplinarias | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/fix-filters.css') }}?v={{ filemtime(public_path('css/fix-filters.css')) }}">
        <script src="{{ asset('js/server-filters.js') }}?v={{ filemtime(public_path('js/server-filters.js')) }}" defer></script>
        <style>
            .bulk-finalization-toolbar {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 0.75rem;
                align-items: center;
                margin-bottom: 0.75rem;
            }
            .bulk-finalization-search-wrap {
                position: relative;
                min-width: 0;
            }
            .bulk-finalization-search-icon {
                position: absolute;
                inset-inline-start: 0.85rem;
                inset-block-start: 50%;
                width: 18px;
                height: 18px;
                color: #64748b;
                pointer-events: none;
                translate: 0 -50%;
            }
            .bulk-finalization-search-input {
                width: 100%;
                min-height: 42px;
                padding-inline-start: 2.5rem;
            }
            .bulk-finalization-actions {
                display: flex;
                flex-wrap: wrap;
                justify-content: flex-end;
                gap: 0.5rem;
            }
            .bulk-finalization-actions .corp-btn {
                min-height: 40px;
                padding: 0.5rem 0.85rem;
                white-space: nowrap;
            }
            .bulk-finalization-list {
                max-height: min(330px, 38dvh);
                overflow: auto;
                border: 1px solid rgba(15, 71, 32, 0.16);
                border-radius: 14px;
                background: #fff;
                box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
            }
            .bulk-finalization-table {
                width: 100%;
                min-width: 720px;
                border-collapse: collapse;
                font-size: 0.85rem;
            }
            .bulk-finalization-table th {
                position: sticky;
                top: 0;
                z-index: 1;
                padding: 0.7rem;
                background: #edf5ef;
                color: #164b2c;
                text-align: left;
                box-shadow: 0 1px 0 rgba(15, 71, 32, 0.1);
            }
            .bulk-finalization-table td {
                padding: 0.65rem 0.7rem;
                border-top: 1px solid rgba(15, 71, 32, 0.1);
                vertical-align: middle;
            }
            .bulk-finalization-table tbody tr:not(#bulk-finalization-empty):hover {
                background: #f8fbf9;
            }
            .bulk-finalization-table input[type="checkbox"] {
                width: 1rem;
                height: 1rem;
                accent-color: #0f7a3d;
            }
            .bulk-finalization-summary {
                display: flex;
                justify-content: space-between;
                gap: 1rem;
                margin: 0.75rem 0;
                color: #475569;
                font-size: 0.9rem;
            }
            .bulk-finalization-summary strong {
                color: #0f5132;
            }
            .bulk-finalization-row[hidden] {
                display: none;
            }
            #modal-finalizar-faltas-masivamente {
                width: min(1080px, calc(100vw - 2rem));
            }
            #modal-finalizar-faltas-masivamente .corp-dialog-body {
                gap: 0.8rem;
            }
            #modal-finalizar-faltas-masivamente .bulk-finalization-intro {
                padding: 0.8rem 1rem;
                background: linear-gradient(135deg, #f0fdf4, #f8fafc);
            }
            #modal-finalizar-faltas-masivamente .bulk-finalization-intro p {
                margin: 0;
                line-height: 1.5;
            }
            #modal-finalizar-faltas-masivamente .corp-dialog-footer {
                position: sticky;
                bottom: -1.25rem;
                z-index: 3;
                margin: 0 -1.35rem -1.25rem;
                padding: 0.9rem 1.35rem 1rem;
                border-top: 1px solid rgba(15, 71, 32, 0.12);
                background: rgba(255, 255, 255, 0.97);
                backdrop-filter: blur(8px);
            }
            @media (max-width: 720px) {
                .bulk-finalization-toolbar {
                    grid-template-columns: 1fr;
                }
                .bulk-finalization-actions {
                    justify-content: flex-start;
                }
                #modal-finalizar-faltas-masivamente .bulk-finalization-actions .corp-btn {
                    flex: 1 1 auto;
                }
            }
        </style>
    @endpush

    <x-appbar section="Procesos Disciplinarios" title="Faltas Disciplinarias" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO DEL MÓDULO --}}
            <section class="module-hero" aria-labelledby="faltas-hero-title">
                <div class="module-hero-copy">
                    <h1 id="faltas-hero-title" class="module-hero-title">Faltas Disciplinarias</h1>
                    <p class="module-hero-subtitle">
                        Administra el ciclo completo de procesos disciplinarios del personal: registro, descargos, decisiones, apelaciones e importación masiva en un solo lugar.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-falta"
                        data-open-dialog="modal-crear-falta"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Nueva falta</span>
                    </button>

                    @if ($canManage)
                        <button
                            type="button"
                            class="module-hero-cta module-hero-cta--secondary"
                            command="show-modal"
                            commandfor="modal-importar-faltas"
                            data-open-dialog="modal-importar-faltas"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="17 8 12 3 7 8" />
                                <line x1="12" y1="3" x2="12" y2="15" />
                            </svg>
                            <span>Importar CSV / Excel</span>
                        </button>

                        <button
                            type="button"
                            class="module-hero-cta module-hero-cta--secondary"
                            command="show-modal"
                            commandfor="modal-finalizar-faltas-masivamente"
                            data-open-dialog="modal-finalizar-faltas-masivamente"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 11l3 3L22 4" />
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                            </svg>
                            <span>Pasar a decisión final</span>
                        </button>

                        <a
                            href="{{ route('faltas.reporte') }}"
                            class="module-hero-cta module-hero-cta--secondary"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h5" />
                            </svg>
                            <span>Generar reporte</span>
                        </a>
                    @endif
                </div>
            </section>

            @if (session('success'))
                <div class="workflow-alert" style="border-color: #86efac; color: #166534; background: #f0fdf4;" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="workflow-alert" role="alert">{{ session('error') }}</div>
            @endif

            @if (session('aviso_falta_id'))
                <div class="import-guide" role="status" style="flex-direction: row; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                    <div>
                        <strong style="color: #065f46;">Etapa actualizada.</strong>
                        <span>¿Deseas enviar el aviso por correo electrónico o WhatsApp al colaborador?</span>
                    </div>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <a href="{{ route('faltas_disciplinarias.aviso', session('aviso_falta_id')) }}" class="corp-btn corp-btn--primary" style="min-height: 36px; padding: 0.4rem 0.9rem;">
                            Enviar aviso
                        </a>
                        <a href="{{ route('procesos.imprimir', session('aviso_falta_id')) }}" target="_blank" rel="noopener" class="corp-btn corp-btn--secondary" style="min-height: 36px; padding: 0.4rem 0.9rem;">
                            Imprimir PDF
                        </a>
                    </div>
                </div>
            @endif

            {{-- TARJETAS KPI --}}
            <section class="module-stats-grid" aria-label="Resumen de faltas disciplinarias">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Faltas registradas</p>
                        <p class="module-stat-value">{{ $totalFaltas }}</p>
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
                        <p class="module-stat-label">Por gestionar / Descargos</p>
                        <p class="module-stat-value">{{ $porGestionar + $enDescargos }}</p>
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
                        <p class="module-stat-label">En decisión / Apelación</p>
                        <p class="module-stat-value">{{ $pendientesDecision }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Decisión final</p>
                        <p class="module-stat-value">{{ $finalizadas }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </span>
                </article>
            </section>

            {{-- PANEL PRINCIPAL CON PESTAÑAS --}}
            <section class="module-panel" aria-label="Listado de faltas disciplinarias y movimientos">
                <div class="module-tabs" data-module-tabs>
                    <div class="module-tablist" role="tablist" aria-label="Secciones de Faltas Disciplinarias">
                        <button
                            type="button"
                            id="tab-faltas"
                            class="module-tab"
                            role="tab"
                            aria-selected="{{ $isFaltasTab ? 'true' : 'false' }}"
                            tabindex="{{ $isFaltasTab ? '0' : '-1' }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                                <line x1="12" y1="9" x2="12" y2="13" />
                                <line x1="12" y1="17" x2="12.01" y2="17" />
                            </svg>
                            <span>Faltas Disciplinarias</span>
                            <span class="module-tab-badge">{{ $totalFaltasFiltradas }}</span>
                        </button>

                        @if ($canManage)
                            <button
                                type="button"
                                id="tab-movimientos"
                                class="module-tab"
                                role="tab"
                                aria-selected="{{ $isFaltasTab ? 'false' : 'true' }}"
                                tabindex="{{ $isFaltasTab ? '-1' : '0' }}"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 12a9 9 0 1 0 3-6.7" />
                                    <path d="M3 4v5h5" />
                                    <path d="M12 7v5l3 2" />
                                </svg>
                                <span>Movimientos</span>
                                <span class="module-tab-badge">{{ $movimientos->total() }}</span>
                            </button>
                        @endif
                    </div>

                    <div class="module-tabpanels">
                        {{-- PESTAÑA 1: FALTAS DISCIPLINARIAS --}}
                        <section
                            id="panel-faltas"
                            role="tabpanel"
                            aria-labelledby="tab-faltas"
                            tabindex="{{ $isFaltasTab ? '0' : '-1' }}"
                            @if (! $isFaltasTab) hidden @endif
                        >
                            <div class="module-tabpanel-inner">
                                <search>
                                    <form
                                        class="module-toolbar"
                                        method="GET"
                                        action="{{ route('faltas_disciplinarias.index') }}"
                                        data-server-filters
                                    >
                                        <input type="hidden" name="tab" value="faltas">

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
                                                placeholder="Buscar por trabajador, cédula, código o labor..."
                                                aria-label="Buscar faltas por trabajador, cédula, código o labor"
                                                autocomplete="off"
                                                spellcheck="false"
                                                data-filter-search
                                            >
                                            <button type="button" class="module-search-clear" data-filter-clear aria-label="Limpiar búsqueda" @if ($search === '') hidden @endif>×</button>
                                        </div>

                                        <select name="estado" class="module-filter-select" aria-label="Filtrar por estado" data-filter-select>
                                            <option value="">Todos los estados</option>
                                            @foreach ($estados as $estadoValor => $estadoEtiqueta)
                                                <option value="{{ $estadoValor }}" @selected((string) $estado === (string) $estadoValor)>{{ $estadoEtiqueta }}</option>
                                            @endforeach
                                        </select>

                                        @if ($workflowEnabled)
                                            <select name="resultado_final" class="module-filter-select" aria-label="Filtrar por resultado final" data-filter-select>
                                                <option value="">Todos los resultados</option>
                                                @foreach ($decisionDefinitions as $decisionKey => $decisionDefinition)
                                                    <option value="{{ $decisionKey }}" @selected($resultadoFinal === $decisionKey)>
                                                        {{ $decisionDefinition['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif

                                        <select name="clase_falta" class="module-filter-select" aria-label="Filtrar por clase de falta" data-filter-select>
                                            <option value="">Todas las clases</option>
                                            @foreach ($clasesFalta as $claseOpcion)
                                                <option value="{{ $claseOpcion }}" @selected($claseFalta === $claseOpcion)>{{ $claseOpcion }}</option>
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
                                            aria-label="Fecha falta desde"
                                            title="Fecha de falta desde"
                                        >

                                        <input
                                            type="date"
                                            name="fecha_fin"
                                            class="module-filter-input"
                                            style="width: auto; min-width: 145px; padding-inline: 0.75rem;"
                                            value="{{ $fechaFin }}"
                                            aria-label="Fecha falta hasta"
                                            title="Fecha de falta hasta"
                                        >

                                        <button type="submit" class="corp-btn corp-btn--secondary" style="min-height: 44px; padding: 0.45rem 0.9rem;">
                                            Filtrar
                                        </button>

                                        <div class="module-toolbar-meta">
                                            @if ($hasActiveFilters)
                                                <a href="{{ route('faltas_disciplinarias.index', ['tab' => 'faltas']) }}" class="module-reset-link">Limpiar filtros</a>
                                            @endif
                                            <span role="status">
                                                Mostrando {{ $faltas->firstItem() ?? 0 }}–{{ $faltas->lastItem() ?? 0 }} de {{ $faltas->total() }} trabajadores ({{ $totalFaltasFiltradas }} faltas)
                                            </span>
                                        </div>
                                    </form>
                                </search>

                                @if ($faltas->isEmpty())
                                    <div class="module-empty-state">
                                        <p>No se encontraron faltas disciplinarias que coincidan con los filtros aplicados.</p>
                                        @if ($hasActiveFilters)
                                            <a href="{{ route('faltas_disciplinarias.index', ['tab' => 'faltas']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                        @else
                                            <button
                                                type="button"
                                                class="corp-btn corp-btn--primary"
                                                command="show-modal"
                                                commandfor="modal-crear-falta"
                                                data-open-dialog="modal-crear-falta"
                                            >
                                                Registrar primera falta
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <div tabindex="0" role="region" aria-labelledby="faltas-table-caption" class="module-table-wrapper">
                                        <table
                                            class="module-table module-table--compact"
                                            style="--col-label-2: 'Cédula'; --col-label-3: 'Contrato'; --col-label-4: 'Faltas'; --col-label-5: 'Llamados'; --col-label-6: 'Última falta'; --col-label-7: 'Estado'; --col-label-8: 'Acciones';"
                                        >
                                            <caption id="faltas-table-caption" class="visually-hidden">
                                                Listado de trabajadores con faltas disciplinarias
                                            </caption>
                                            <thead>
                                                <tr>
                                                    <th scope="col">Empleado</th>
                                                    <th scope="col">Cédula</th>
                                                    <th scope="col"># Contrato</th>
                                                    <th scope="col">Faltas</th>
                                                    <th scope="col">Llamados</th>
                                                    <th scope="col">Última falta</th>
                                                    <th scope="col">Estado</th>
                                                    <th scope="col">Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($faltas as $grupo)
                                                    @php
                                                        $doc = (string) $grupo->numero_documento_trabajador;
                                                        $docKey = preg_replace('/[^a-zA-Z0-9_-]/', '', $doc) ?: 'row-' . $loop->index;
                                                        $faltasGrupo = $faltasPorTrabajador->get($doc, collect());
                                                        $faltaPrincipal = $faltasGrupo->first();
                                                        if (! $faltaPrincipal) {
                                                            continue;
                                                        }

                                                        $payloadPrincipal = $buildPayload($faltaPrincipal);
                                                        $estadoPrincipal = $payloadPrincipal['estado'];
                                                        $totalGrupo = $faltasGrupo->count();

                                                        $llamadosGrupo = $llamadosPorTrabajador->get($doc, collect());
                                                        $totalLlamadosGrupo = $llamadosGrupo->count();
                                                        $llamadosPayload = [
                                                            'trabajador' => $faltaPrincipal->nombre_trabajador,
                                                            'documento' => $doc,
                                                            'search_url' => route('llamados_atencion.index', ['search' => $doc]),
                                                            'items' => $llamadosGrupo->map(fn ($ll) => [
                                                                'id' => $ll->id,
                                                                'codigo' => $ll->codigo,
                                                                'clase_falta' => $ll->clase_falta ?: '—',
                                                                'asunto' => $ll->asunto ?: '—',
                                                                'fecha' => $formatDate($ll->fecha_notificacion),
                                                                'estado' => match ((int) $ll->estado) {
                                                                    1 => 'Importado masivamente',
                                                                    3 => 'Pendiente recibido',
                                                                    4 => 'Recibido confirmado',
                                                                    default => 'Activo',
                                                                },
                                                                'pdf_url' => route('llamado.imprimir', $ll->id),
                                                            ])->values()->all(),
                                                        ];
                                                    @endphp

                                                    <tr @if ($estadoPrincipal === 0 && $totalGrupo === 1) style="opacity:0.65; background: rgba(0,0,0,0.025);" @endif>
                                                        <th scope="row">
                                                            <div class="table-user-cell">
                                                                <span class="table-user-avatar" aria-hidden="true">{{ $payloadPrincipal['initials'] }}</span>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis" title="{{ $faltaPrincipal->nombre_trabajador }}">{{ $faltaPrincipal->nombre_trabajador }}</span>
                                                                </div>
                                                            </div>
                                                        </th>

                                                        <td class="table-mono">{{ $doc }}</td>

                                                        <td>
                                                            <span class="table-pill table-pill--slate table-mono">#{{ $faltaPrincipal->codigo ?: '—' }}</span>
                                                        </td>

                                                        <td>
                                                            <button
                                                                type="button"
                                                                class="table-pill table-pill--sky"
                                                                style="cursor: pointer; border: 1px solid rgba(14, 165, 233, 0.3);"
                                                                aria-expanded="false"
                                                                aria-controls="cases-{{ $docKey }}"
                                                                data-toggle-cases="{{ $docKey }}"
                                                                title="Desplegar faltas de {{ $faltaPrincipal->nombre_trabajador }}"
                                                            >
                                                                <span>{{ $totalGrupo }} {{ $totalGrupo === 1 ? 'falta' : 'faltas' }}</span>
                                                                <svg viewBox="0 0 20 20" fill="currentColor" width="14" height="14" aria-hidden="true" data-chevron>
                                                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                                                </svg>
                                                            </button>
                                                        </td>

                                                        <td>
                                                            @if ($totalLlamadosGrupo > 0)
                                                                <button
                                                                    type="button"
                                                                    class="table-pill table-pill--amber"
                                                                    style="cursor: pointer; border: 1px solid rgba(245, 158, 11, 0.35);"
                                                                    data-view-llamados-worker
                                                                    data-llamados='@json($llamadosPayload)'
                                                                    title="Ver {{ $totalLlamadosGrupo }} llamado(s) de atención"
                                                                >
                                                                    {{ $totalLlamadosGrupo }} {{ $totalLlamadosGrupo === 1 ? 'llamado' : 'llamados' }}
                                                                </button>
                                                            @else
                                                                <span class="table-pill table-pill--slate" style="opacity: 0.72;">0 llamados</span>
                                                            @endif
                                                        </td>

                                                        <td>
                                                            <div class="table-user-details">
                                                                <span class="module-cell-ellipsis" title="{{ $faltaPrincipal->clase_falta }}">{{ $faltaPrincipal->clase_falta ?: '—' }}</span>
                                                                <span class="table-user-email table-mono">{{ $formatDate($faltaPrincipal->fecha_falta) }}</span>
                                                            </div>
                                                        </td>

                                                        <td>
                                                            <span class="table-pill {{ $payloadPrincipal['estado_class'] }}">{{ $payloadPrincipal['estado_label'] }}</span>
                                                        </td>

                                                        <td class="table-actions-cell">
                                                            <div class="table-actions-group">
                                                                @if ($totalGrupo > 1)
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--view"
                                                                        aria-expanded="false"
                                                                        aria-controls="cases-{{ $docKey }}"
                                                                        data-toggle-cases="{{ $docKey }}"
                                                                        title="Desplegar las {{ $totalGrupo }} faltas para gestionar"
                                                                        aria-label="Desplegar las {{ $totalGrupo }} faltas de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <line x1="8" y1="6" x2="21" y2="6" />
                                                                            <line x1="8" y1="12" x2="21" y2="12" />
                                                                            <line x1="8" y1="18" x2="21" y2="18" />
                                                                            <line x1="3" y1="6" x2="3.01" y2="6" />
                                                                            <line x1="3" y1="12" x2="3.01" y2="12" />
                                                                            <line x1="3" y1="18" x2="3.01" y2="18" />
                                                                        </svg>
                                                                    </button>
                                                                @else
                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--view"
                                                                        aria-label="Ver falta disciplinaria de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                        title="Ver detalle"
                                                                        data-view-falta
                                                                        data-record='@json($payloadPrincipal)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                            <circle cx="12" cy="12" r="3" />
                                                                        </svg>
                                                                    </button>

                                                                    @if ($canManage && $estadoPrincipal >= 1 && $estadoPrincipal <= ($workflowEnabled ? 6 : 5))
                                                                        @if ($workflowEnabled)
                                                                            <a
                                                                                href="{{ $payloadPrincipal['workflow_url'] }}"
                                                                                class="table-action-btn table-action-btn--manage"
                                                                                aria-label="Abrir ficha del proceso de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                                title="Abrir ficha del proceso"
                                                                            >
                                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                    <path d="M9 11l3 3L22 4" />
                                                                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                                                                </svg>
                                                                            </a>
                                                                        @else
                                                                            <button
                                                                                type="button"
                                                                                class="table-action-btn table-action-btn--manage"
                                                                                aria-label="Gestionar etapa de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                                title="Gestionar etapa ({{ $payloadPrincipal['estado_label'] }})"
                                                                                data-manage-falta
                                                                                data-record='@json($payloadPrincipal)'
                                                                            >
                                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                    <path d="M9 11l3 3L22 4" />
                                                                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                                                                </svg>
                                                                            </button>
                                                                        @endif
                                                                    @endif

                                                                    @if ($canManage && $estadoPrincipal !== 0)
                                                                        <button
                                                                            type="button"
                                                                            class="table-action-btn table-action-btn--edit"
                                                                            aria-label="Editar falta disciplinaria de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                            title="Editar datos"
                                                                            data-edit-falta
                                                                            data-record='@json($payloadPrincipal)'
                                                                        >
                                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                <path d="M12 20h9" />
                                                                                <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                            </svg>
                                                                        </button>
                                                                    @endif

                                                                    <button
                                                                        type="button"
                                                                        class="table-action-btn table-action-btn--print"
                                                                        aria-label="Imprimir PDF de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                        title="Ver documentos disponibles"
                                                                        data-print-documents
                                                                        data-record='@json($payloadPrincipal)'
                                                                    >
                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M6 9V2h12v7" />
                                                                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                            <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                        </svg>
                                                                    </button>

                                                                    @if ($canDelete && $estadoPrincipal !== 0)
                                                                        <button
                                                                            type="button"
                                                                            class="table-action-btn table-action-btn--delete"
                                                                            aria-label="Desactivar falta disciplinaria de {{ $faltaPrincipal->nombre_trabajador }}"
                                                                            title="Desactivar falta"
                                                                            data-delete-falta
                                                                            data-falta='@json($payloadPrincipal)'
                                                                        >
                                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                <path d="M3 6h18" />
                                                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                            </svg>
                                                                        </button>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>

                                                    <tr id="cases-{{ $docKey }}" class="employee-cases-row" hidden>
                                                        <td colspan="8" style="background: rgba(236, 253, 245, 0.55); padding: 0.75rem 1rem;">
                                                            <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                                                                <div style="font-size: 0.78rem; font-weight: 700; color: var(--corp-emerald-800); text-transform: uppercase; letter-spacing: 0.04em;">
                                                                    Procesos disciplinarios de {{ $faltaPrincipal->nombre_trabajador }} ({{ $totalGrupo }})
                                                                </div>
                                                                @foreach ($faltasGrupo as $faltaItem)
                                                                    @php
                                                                        $itemPayload = $buildPayload($faltaItem);
                                                                        $itemEstado = $itemPayload['estado'];
                                                                    @endphp
                                                                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.65rem 0.85rem; border-radius: 12px; background: rgba(255, 255, 255, 0.85); border: 1px solid rgba(20, 72, 34, 0.12);">
                                                                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem; min-width: 0; flex: 1 1 320px;">
                                                                            <span class="table-pill table-pill--slate table-mono">#{{ $faltaItem->codigo ?: '—' }}</span>
                                                                            <strong style="font-size: 0.84rem; color: var(--corp-text);">{{ $faltaItem->clase_falta ?: 'Sin clase' }}</strong>
                                                                            <span class="table-mono" style="font-size: 0.8rem; color: var(--corp-text-muted);">{{ $formatDate($faltaItem->fecha_falta) }}</span>
                                                                            <span class="table-pill {{ $itemPayload['estado_class'] }}">{{ $itemPayload['estado_label'] }}</span>
                                                                            <span style="font-size: 0.8rem; color: var(--corp-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 340px;" title="{{ $faltaItem->descripcion_falta }}">
                                                                                {{ \Illuminate\Support\Str::limit($faltaItem->descripcion_falta, 70) }}
                                                                            </span>
                                                                        </div>

                                                                        <div class="table-actions-group">
                                                                            <button
                                                                                type="button"
                                                                                class="table-action-btn table-action-btn--view"
                                                                                aria-label="Ver falta #{{ $faltaItem->id }} de {{ $faltaItem->nombre_trabajador }}"
                                                                                title="Ver detalle"
                                                                                data-view-falta
                                                                                data-record='@json($itemPayload)'
                                                                            >
                                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                                    <circle cx="12" cy="12" r="3" />
                                                                                </svg>
                                                                            </button>

                                                                            @if ($canManage && $itemEstado >= 1 && $itemEstado <= ($workflowEnabled ? 6 : 5))
                                                                                @if ($workflowEnabled)
                                                                                    <a
                                                                                        href="{{ $itemPayload['workflow_url'] }}"
                                                                                        class="table-action-btn table-action-btn--manage"
                                                                                        aria-label="Abrir ficha del proceso de falta #{{ $faltaItem->id }}"
                                                                                        title="Abrir ficha del proceso"
                                                                                    >
                                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                            <path d="M9 11l3 3L22 4" />
                                                                                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                                                                        </svg>
                                                                                    </a>
                                                                                @else
                                                                                    <button
                                                                                        type="button"
                                                                                        class="table-action-btn table-action-btn--manage"
                                                                                        aria-label="Gestionar etapa de falta #{{ $faltaItem->id }}"
                                                                                        title="Gestionar etapa ({{ $itemPayload['estado_label'] }})"
                                                                                        data-manage-falta
                                                                                        data-record='@json($itemPayload)'
                                                                                    >
                                                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                            <path d="M9 11l3 3L22 4" />
                                                                                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                                                                        </svg>
                                                                                    </button>
                                                                                @endif
                                                                            @endif

                                                                            @if ($canManage && $itemEstado !== 0)
                                                                                <button
                                                                                    type="button"
                                                                                    class="table-action-btn table-action-btn--edit"
                                                                                    aria-label="Editar falta #{{ $faltaItem->id }}"
                                                                                    title="Editar datos"
                                                                                    data-edit-falta
                                                                                    data-record='@json($itemPayload)'
                                                                                >
                                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                        <path d="M12 20h9" />
                                                                                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                                                    </svg>
                                                                                </button>
                                                                            @endif

                                                                            <button
                                                                                type="button"
                                                                                class="table-action-btn table-action-btn--print"
                                                                                aria-label="Imprimir PDF falta #{{ $faltaItem->id }}"
                                                                                title="Ver documentos disponibles"
                                                                                data-print-documents
                                                                                data-record='@json($itemPayload)'
                                                                            >
                                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                    <path d="M6 9V2h12v7" />
                                                                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                                                                    <rect x="6" y="14" width="12" height="8" rx="1" />
                                                                                </svg>
                                                                            </button>

                                                                            @if ($canDelete && $itemEstado !== 0)
                                                                                <button
                                                                                    type="button"
                                                                                    class="table-action-btn table-action-btn--delete"
                                                                                    aria-label="Desactivar falta #{{ $faltaItem->id }}"
                                                                                    title="Desactivar falta"
                                                                                    data-delete-falta
                                                                                    data-falta='@json($itemPayload)'
                                                                                >
                                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                        <path d="M3 6h18" />
                                                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
                                                                                        <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                                                                    </svg>
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="module-pagination-bar">
                                        <span>
                                            Mostrando {{ $faltas->firstItem() }}–{{ $faltas->lastItem() }} de {{ $faltas->total() }} trabajadores ({{ $totalFaltasFiltradas }} faltas)
                                        </span>

                                        @if ($faltas->hasPages())
                                            <nav class="module-pagination-controls" aria-label="Paginación de faltas disciplinarias">
                                                @if ($faltas->onFirstPage())
                                                    <span class="module-page-btn" aria-disabled="true" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </span>
                                                @else
                                                    <a href="{{ $faltas->previousPageUrl() }}" class="module-page-btn" rel="prev" aria-label="Página anterior">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                                                    </a>
                                                @endif

                                                @if ($pageStart > 1)
                                                    <a href="{{ $faltas->url(1) }}" class="module-page-btn" aria-label="Página 1">1</a>
                                                    @if ($pageStart > 2)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                @endif

                                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                                    @if ($page === $currentPage)
                                                        <span class="module-page-btn" aria-current="page">{{ $page }}</span>
                                                    @else
                                                        <a href="{{ $faltas->url($page) }}" class="module-page-btn" aria-label="Página {{ $page }}">{{ $page }}</a>
                                                    @endif
                                                @endfor

                                                @if ($pageEnd < $lastPage)
                                                    @if ($pageEnd < $lastPage - 1)
                                                        <span class="module-page-ellipsis" aria-hidden="true">…</span>
                                                    @endif
                                                    <a href="{{ $faltas->url($lastPage) }}" class="module-page-btn" aria-label="Página {{ $lastPage }}">{{ $lastPage }}</a>
                                                @endif

                                                @if ($faltas->hasMorePages())
                                                    <a href="{{ $faltas->nextPageUrl() }}" class="module-page-btn" rel="next" aria-label="Página siguiente">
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

                        {{-- PESTAÑA 2: MOVIMIENTOS --}}
                        @if ($canManage)
                            <section
                                id="panel-movimientos"
                                role="tabpanel"
                                aria-labelledby="tab-movimientos"
                                tabindex="{{ $isFaltasTab ? '-1' : '0' }}"
                                @if ($isFaltasTab) hidden @endif
                            >
                                <div class="module-tabpanel-inner">
                                    <search>
                                        <form
                                            class="module-toolbar"
                                            method="GET"
                                            action="{{ route('faltas_disciplinarias.index') }}"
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
                                                    placeholder="Buscar por proceso, trabajador, acción o usuario..."
                                                    aria-label="Buscar movimientos por proceso, acción o usuario"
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
                                                    <a href="{{ route('faltas_disciplinarias.index', ['tab' => 'movimientos']) }}" class="module-reset-link">Limpiar filtros</a>
                                                @endif
                                                <span role="status">
                                                    Mostrando {{ $movimientos->firstItem() ?? 0 }}–{{ $movimientos->lastItem() ?? 0 }} de {{ $movimientos->total() }}
                                                </span>
                                            </div>
                                        </form>
                                    </search>

                                    @if ($movimientos->isEmpty())
                                        <div class="module-empty-state">
                                            <p>No se encontraron movimientos que coincidan con los filtros aplicados.</p>
                                            @if ($movSearch !== '' || $movAccion !== '' || $movAnio !== '')
                                                <a href="{{ route('faltas_disciplinarias.index', ['tab' => 'movimientos']) }}" class="corp-btn corp-btn--secondary">Restablecer filtros</a>
                                            @endif
                                        </div>
                                    @else
                                        <div tabindex="0" role="region" aria-labelledby="movimientos-faltas-caption" class="module-table-wrapper">
                                            <table
                                                class="module-table module-table--compact"
                                                style="--col-label-2: 'Proceso / Trabajador'; --col-label-3: 'Acción'; --col-label-4: 'Usuario';"
                                            >
                                                <caption id="movimientos-faltas-caption" class="visually-hidden">
                                                    Historial de movimientos de faltas disciplinarias
                                                </caption>
                                                <thead>
                                                    <tr>
                                                        <th scope="col">Fecha y hora</th>
                                                        <th scope="col">Proceso / Trabajador</th>
                                                        <th scope="col">Acción</th>
                                                        <th scope="col">Usuario</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($movimientos as $movimiento)
                                                        @php
                                                            $accion = $movimiento->accion;
                                                            $accionClass = match ($accion) {
                                                                'Creación', 'Importación' => 'table-pill--emerald',
                                                                'Edición', 'Primera Decision' => 'table-pill--amber',
                                                                'Desactivación' => 'table-pill--rose',
                                                                default => 'table-pill--sky',
                                                            };
                                                        @endphp

                                                        <tr>
                                                            <td class="table-mono">{{ $formatDateTime($movimiento->fecha_hora) }}</td>
                                                            <td>
                                                                <div class="table-user-details">
                                                                    <span class="module-cell-ellipsis">
                                                                        {{ $movimiento->proceso?->nombre_trabajador ?? ('Proceso #' . ($movimiento->codigo_proceso ?: ($movimiento->proceso_id ?? '—'))) }}
                                                                    </span>
                                                                    <span class="table-user-email">
                                                                        Contrato #{{ $movimiento->codigo_proceso ?: ($movimiento->proceso_id ?? '—') }}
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
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- MODAL 1: CREAR FALTA DISCIPLINARIA --}}
    <dialog
        id="modal-crear-falta"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-crear-falta-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-falta-title" class="corp-dialog-title">Registrar falta disciplinaria</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-crear-falta" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form id="form-crear-falta" class="corp-dialog-body" method="POST" action="{{ route('faltas_disciplinarias.store') }}" enctype="multipart/form-data" data-module-form aria-labelledby="modal-crear-falta-title">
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
                            name="numero_documento_trabajador"
                            class="corp-input"
                            value="{{ old('numero_documento_trabajador') }}"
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
                    <label for="create-trabajador" class="corp-label">Nombre del trabajador <span aria-hidden="true">*</span></label>
                    <input id="create-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ old('nombre_trabajador') }}" placeholder="Nombre completo" required data-error="create-trabajador-error">
                    <p id="create-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="create-labor" class="corp-label">Labor <span aria-hidden="true">*</span></label>
                    <input id="create-labor" type="text" name="labor" class="corp-input" value="{{ old('labor') }}" placeholder="Cargo o labor" required data-error="create-labor-error">
                    <p id="create-labor-error" class="corp-field-error">Ingresa la labor del trabajador.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-reporte" class="corp-label">Fecha de reporte <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-reporte" type="date" name="fecha_reporte" class="corp-input" value="{{ old('fecha_reporte', date('Y-m-d')) }}" required data-error="create-fecha-reporte-error">
                    <p id="create-fecha-reporte-error" class="corp-field-error">Selecciona la fecha de reporte.</p>
                </div>

                <div class="corp-field">
                    <label for="create-hora-reporte" class="corp-label">Hora de reporte</label>
                    <input id="create-hora-reporte" type="time" name="hora_reporte" class="corp-input" value="{{ old('hora_reporte', date('H:i')) }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-fecha-falta" class="corp-label">Fecha de la falta <span aria-hidden="true">*</span></label>
                    <input id="create-fecha-falta" type="date" name="fecha_falta" class="corp-input" value="{{ old('fecha_falta') }}" required data-error="create-fecha-falta-error">
                    <p id="create-fecha-falta-error" class="corp-field-error">Selecciona la fecha de la falta.</p>
                </div>

                <div class="corp-field">
                    <label for="create-hora-falta" class="corp-label">Hora de la falta</label>
                    <input id="create-hora-falta" type="time" name="hora_falta" class="corp-input" value="{{ old('hora_falta') }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-tipo-falta" class="corp-label">Tipo de falta <span aria-hidden="true">*</span></label>
                    <select id="create-tipo-falta" name="tipo_falta" class="corp-select" required data-error="create-tipo-falta-error">
                        <option value="" disabled @selected(! old('tipo_falta'))>Seleccione un tipo</option>
                        @foreach ($tiposFalta as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo_falta') === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                    <p id="create-tipo-falta-error" class="corp-field-error">Selecciona el tipo de falta.</p>
                </div>

                <div class="corp-field">
                    <label for="create-clase-falta" class="corp-label">Clase de falta <span aria-hidden="true">*</span></label>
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
                    <label for="create-cantidad" class="corp-label">Cantidad / Reincidencia</label>
                    <input id="create-cantidad" type="number" name="cantidad" class="corp-input" value="{{ old('cantidad', 1) }}" min="0">
                </div>

                <div class="corp-field">
                    <label for="create-pdf-evidencia" class="corp-label">Evidencia (PDF)</label>
                    <input id="create-pdf-evidencia" type="file" name="pdf_evidencia" accept="application/pdf" class="corp-input corp-input--file">
                </div>
            </div>

            <div class="corp-field">
                <label for="create-descripcion" class="corp-label">Descripción de la falta <span aria-hidden="true">*</span></label>
                <textarea id="create-descripcion" name="descripcion_falta" class="corp-input" rows="3" placeholder="Describe detalladamente los hechos ocurridos..." required data-error="create-descripcion-error">{{ old('descripcion_falta') }}</textarea>
                <p id="create-descripcion-error" class="corp-field-error">Ingresa la descripción de la falta.</p>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-testigo" class="corp-label">Nombre del testigo</label>
                    <input id="create-testigo" type="text" name="nombre_testigo" class="corp-input" value="{{ old('nombre_testigo') }}" placeholder="Opcional">
                </div>

                <div class="corp-field">
                    <label for="create-cargo-testigo" class="corp-label">Cargo del testigo</label>
                    <input id="create-cargo-testigo" type="text" name="cargo_testigo" class="corp-input" value="{{ old('cargo_testigo') }}" placeholder="Opcional">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-evidencias-adicionales" class="corp-label">Evidencias adicionales</label>
                    <textarea id="create-evidencias-adicionales" name="evidencias_adicionales" class="corp-input" rows="2" placeholder="Opcional">{{ old('evidencias_adicionales') }}</textarea>
                </div>

                <div class="corp-field">
                    <label for="create-comentarios-adicionales" class="corp-label">Comentarios adicionales</label>
                    <textarea id="create-comentarios-adicionales" name="comentarios_adicionales" class="corp-input" rows="2" placeholder="Opcional">{{ old('comentarios_adicionales') }}</textarea>
                </div>
            </div>

            @if ($hasFirmaColumn && ! $userFirma)
                <div class="corp-field">
                    <label for="create-firma-empleado" class="corp-label">Firma de quien aprueba (JPG/PNG)</label>
                    <input id="create-firma-empleado" type="file" name="firma_empleado" accept="image/png,image/jpeg" class="corp-input corp-input--file">
                </div>
            @endif

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-crear-falta" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar falta</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 2: EDITAR FALTA DISCIPLINARIA --}}
    <dialog
        id="modal-editar-falta"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-editar-falta-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-falta-title" class="corp-dialog-title">Editar falta disciplinaria</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-editar-falta" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-falta"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('faltas_disciplinarias.update', $editRecord->id) : '' }}"
            enctype="multipart/form-data"
            data-action-template="{{ route('faltas_disciplinarias.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-falta-title"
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
                    <label for="edit-documento" class="corp-label">Documento del trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-documento" type="text" name="numero_documento_trabajador" class="corp-input" value="{{ $openEditModal ? old('numero_documento_trabajador', $editRecord?->numero_documento_trabajador) : '' }}" required data-error="edit-documento-error">
                    <p id="edit-documento-error" class="corp-field-error">Ingresa el número de documento.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-codigo" class="corp-label"># Contrato</label>
                    <input id="edit-codigo" type="text" name="codigo" class="corp-input" value="{{ $openEditModal ? old('codigo', $editRecord?->codigo) : '' }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-trabajador" class="corp-label">Nombre del trabajador <span aria-hidden="true">*</span></label>
                    <input id="edit-trabajador" type="text" name="nombre_trabajador" class="corp-input" value="{{ $openEditModal ? old('nombre_trabajador', $editRecord?->nombre_trabajador) : '' }}" required data-error="edit-trabajador-error">
                    <p id="edit-trabajador-error" class="corp-field-error">Ingresa el nombre del trabajador.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-labor" class="corp-label">Labor <span aria-hidden="true">*</span></label>
                    <input id="edit-labor" type="text" name="labor" class="corp-input" value="{{ $openEditModal ? old('labor', $editRecord?->labor) : '' }}" required data-error="edit-labor-error">
                    <p id="edit-labor-error" class="corp-field-error">Ingresa la labor.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-reporte" class="corp-label">Fecha de reporte <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-reporte" type="date" name="fecha_reporte" class="corp-input" value="{{ $openEditModal ? old('fecha_reporte', $formatDateInput($editRecord?->fecha_reporte)) : '' }}" required data-error="edit-fecha-reporte-error">
                    <p id="edit-fecha-reporte-error" class="corp-field-error">Selecciona la fecha de reporte.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-hora-reporte" class="corp-label">Hora de reporte</label>
                    <input id="edit-hora-reporte" type="time" name="hora_reporte" class="corp-input" value="{{ $openEditModal ? old('hora_reporte', $editRecord?->hora_reporte ? substr((string) $editRecord->hora_reporte, 0, 5) : '') : '' }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-fecha-falta" class="corp-label">Fecha de la falta <span aria-hidden="true">*</span></label>
                    <input id="edit-fecha-falta" type="date" name="fecha_falta" class="corp-input" value="{{ $openEditModal ? old('fecha_falta', $formatDateInput($editRecord?->fecha_falta)) : '' }}" required data-error="edit-fecha-falta-error">
                    <p id="edit-fecha-falta-error" class="corp-field-error">Selecciona la fecha de la falta.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-hora-falta" class="corp-label">Hora de la falta</label>
                    <input id="edit-hora-falta" type="time" name="hora_falta" class="corp-input" value="{{ $openEditModal ? old('hora_falta', $editRecord?->hora_falta ? substr((string) $editRecord->hora_falta, 0, 5) : '') : '' }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-tipo-falta" class="corp-label">Tipo de falta <span aria-hidden="true">*</span></label>
                    <select id="edit-tipo-falta" name="tipo_falta" class="corp-select" required data-error="edit-tipo-falta-error">
                        <option value="" disabled>Seleccione un tipo</option>
                        @foreach ($tiposFalta as $tipo)
                            <option value="{{ $tipo }}" @selected($openEditModal && old('tipo_falta', $editRecord?->tipo_falta) === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                    <p id="edit-tipo-falta-error" class="corp-field-error">Selecciona el tipo de falta.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-clase-falta" class="corp-label">Clase de falta <span aria-hidden="true">*</span></label>
                    <select id="edit-clase-falta" name="clase_falta" class="corp-select" required data-error="edit-clase-falta-error">
                        <option value="" disabled>Seleccione una clase</option>
                        @foreach ($clasesFalta as $clase)
                            <option value="{{ $clase }}" @selected($openEditModal && old('clase_falta', $editRecord?->clase_falta) === $clase)>{{ $clase }}</option>
                        @endforeach
                    </select>
                    <p id="edit-clase-falta-error" class="corp-field-error">Selecciona la clase de falta.</p>
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-cantidad" class="corp-label">Cantidad / Reincidencia</label>
                    <input id="edit-cantidad" type="number" name="cantidad" class="corp-input" value="{{ $openEditModal ? old('cantidad', $editRecord?->cantidad) : '' }}" min="0">
                </div>

                <div class="corp-field">
                    <label for="edit-pdf-evidencia" class="corp-label">Reemplazar evidencia (PDF)</label>
                    <input id="edit-pdf-evidencia" type="file" name="pdf_evidencia" accept="application/pdf" class="corp-input corp-input--file">
                </div>
            </div>

            <div class="corp-field">
                <label for="edit-descripcion" class="corp-label">Descripción de la falta <span aria-hidden="true">*</span></label>
                <textarea id="edit-descripcion" name="descripcion_falta" class="corp-input" rows="3" required data-error="edit-descripcion-error">{{ $openEditModal ? old('descripcion_falta', $editRecord?->descripcion_falta) : '' }}</textarea>
                <p id="edit-descripcion-error" class="corp-field-error">Ingresa la descripción de la falta.</p>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-testigo" class="corp-label">Nombre del testigo</label>
                    <input id="edit-testigo" type="text" name="nombre_testigo" class="corp-input" value="{{ $openEditModal ? old('nombre_testigo', $editRecord?->nombre_testigo) : '' }}">
                </div>

                <div class="corp-field">
                    <label for="edit-cargo-testigo" class="corp-label">Cargo del testigo</label>
                    <input id="edit-cargo-testigo" type="text" name="cargo_testigo" class="corp-input" value="{{ $openEditModal ? old('cargo_testigo', $editRecord?->cargo_testigo) : '' }}">
                </div>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-evidencias-adicionales" class="corp-label">Evidencias adicionales</label>
                    <textarea id="edit-evidencias-adicionales" name="evidencias_adicionales" class="corp-input" rows="2">{{ $openEditModal ? old('evidencias_adicionales', $editRecord?->evidencias_adicionales) : '' }}</textarea>
                </div>

                <div class="corp-field">
                    <label for="edit-comentarios-adicionales" class="corp-label">Comentarios adicionales</label>
                    <textarea id="edit-comentarios-adicionales" name="comentarios_adicionales" class="corp-input" rows="2">{{ $openEditModal ? old('comentarios_adicionales', $editRecord?->comentarios_adicionales) : '' }}</textarea>
                </div>
            </div>

            <footer class="corp-dialog-footer">
                <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-editar-falta" data-close-dialog>Cancelar</button>
                <button type="submit" class="corp-btn corp-btn--primary">Guardar cambios</button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 3: VER DETALLE DE FALTA --}}
    <dialog id="modal-ver-falta" class="corp-dialog corp-dialog--wide" closedby="any" aria-labelledby="modal-ver-falta-title">
        <header class="corp-dialog-header">
            <h1 id="modal-ver-falta-title" class="corp-dialog-title">Ficha de Falta Disciplinaria</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-ver-falta" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="view-falta-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">F</span>
                <div class="view-empleado-head-copy">
                    <h2 id="view-falta-trabajador" class="view-empleado-name">—</h2>
                    <p id="view-falta-subtitle" class="view-empleado-sub">—</p>
                    <span id="view-falta-estado" class="table-pill table-pill--sky">Proceso</span>
                </div>
            </div>

            <div class="profile-sections-grid">
                <article class="profile-group-card">
                    <h3 class="profile-group-title">Información del Empleado</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt># Contrato</dt>
                            <dd id="view-falta-codigo" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Documento</dt>
                            <dd id="view-falta-documento" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Labor</dt>
                            <dd id="view-falta-labor">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Cantidad</dt>
                            <dd id="view-falta-cantidad" class="table-mono">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Detalle de la Falta</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item">
                            <dt>Tipo de falta</dt>
                            <dd id="view-falta-tipo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Clase de falta</dt>
                            <dd id="view-falta-clase">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha / Hora falta</dt>
                            <dd id="view-falta-fecha-falta" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Fecha / Hora reporte</dt>
                            <dd id="view-falta-fecha-reporte" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Descripción</dt>
                            <dd id="view-falta-descripcion">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Testigo</dt>
                            <dd id="view-falta-testigo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Cargo testigo</dt>
                            <dd id="view-falta-cargo-testigo">—</dd>
                        </div>
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Evidencias / Comentarios adicionales</dt>
                            <dd id="view-falta-adicionales">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Gestión Humana y Descargos</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Comentarios Gestión Humana</dt>
                            <dd id="view-falta-gh">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Citación a descargos</dt>
                            <dd id="view-falta-citacion" class="table-mono">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>Soportes PDF</dt>
                            <dd id="view-falta-documentos" style="display: flex; flex-wrap: wrap; gap: 0.4rem;">—</dd>
                        </div>
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Observaciones de descargos</dt>
                            <dd id="view-falta-descargos">—</dd>
                        </div>
                    </dl>
                </article>

                <article class="profile-group-card">
                    <h3 class="profile-group-title">Decisión y Apelación</h3>
                    <dl class="profile-dl">
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Medidas tomadas</dt>
                            <dd id="view-falta-acciones">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>¿Apeló?</dt>
                            <dd id="view-falta-apelo">—</dd>
                        </div>
                        <div class="profile-fact-item">
                            <dt>¿Respuesta apelación?</dt>
                            <dd id="view-falta-respondio">—</dd>
                        </div>
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Comentario apelación</dt>
                            <dd id="view-falta-comentario-apelacion">—</dd>
                        </div>
                        <div class="profile-fact-item" style="grid-column: 1 / -1;">
                            <dt>Respuesta apelación</dt>
                            <dd id="view-falta-respuesta-apelacion">—</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-ver-falta" data-close-dialog>Cerrar</button>
            <button type="button" id="view-falta-pdf-link" class="corp-btn corp-btn--secondary" data-print-current>Ver documentos</button>
            <a id="view-falta-aviso-link" href="#" class="corp-btn corp-btn--secondary">Enviar aviso</a>
            @if ($workflowEnabled)
                <a id="view-falta-process-link" href="#" class="corp-btn corp-btn--secondary">Abrir ficha del proceso</a>
            @elseif ($canManage)
                <button type="button" id="view-falta-manage-btn" class="corp-btn corp-btn--secondary" data-view-manage>Gestionar etapa</button>
            @endif
            @if ($canManage)
                <button type="button" id="view-falta-edit-btn" class="corp-btn corp-btn--primary" data-view-edit>Editar datos</button>
            @endif
        </footer>
    </dialog>

    {{-- MODAL 4: GESTIONAR ETAPA DEL PROCESO DISCIPLINARIO --}}
    @if ($canManage)
        <dialog
            id="modal-gestionar-falta"
            class="corp-dialog corp-dialog--wide"
            closedby="any"
            aria-labelledby="modal-gestionar-falta-title"
            @if ($openManageModal) data-auto-open="true" @endif
        >
            <header class="corp-dialog-header">
                <h1 id="modal-gestionar-falta-title" class="corp-dialog-title">Gestionar proceso disciplinario</h1>
                <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-gestionar-falta" data-close-dialog>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </header>

            <form
                id="form-gestionar-falta"
                class="corp-dialog-body"
                method="POST"
                action=""
                enctype="multipart/form-data"
                data-fase1-template="{{ route('faltas_disciplinarias.fase1', '__ID__') }}"
                data-fase2-template="{{ route('faltas_disciplinarias.Updatefase2', '__ID__') }}"
                data-decision-template="{{ route('faltas_disciplinarias.updateFin', '__ID__') }}"
                data-apelar-template="{{ route('faltas_disciplinarias.apelar', '__ID__') }}"
                data-respuesta-template="{{ route('faltas_disciplinarias.respuestaapelar', '__ID__') }}"
                data-module-form
                aria-labelledby="modal-gestionar-falta-title"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="from_modal" value="1">

                @if ($manageBag->any())
                    <div class="corp-dialog-server-errors" role="alert">
                        <strong>Revisa los datos de la gestión:</strong>
                        <ul>
                            @foreach ($manageBag->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="view-empleado-head">
                    <span id="manage-falta-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">F</span>
                    <div class="view-empleado-head-copy">
                        <h2 id="manage-falta-trabajador" class="view-empleado-name">—</h2>
                        <p id="manage-falta-subtitle" class="view-empleado-sub">—</p>
                        <span id="manage-falta-estado" class="table-pill table-pill--amber">Etapa</span>
                    </div>
                </div>

                {{-- ETAPA 1: POR GESTIONAR -> CITAR A DESCARGOS / AVANZAR --}}
                <div id="manage-stage-1" data-manage-stage="1" hidden>
                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <label for="manage-fase1-gh" class="corp-label">Comentarios de Gestión Humana <span aria-hidden="true">*</span></label>
                        <textarea id="manage-fase1-gh" name="comentarios_gestion_humana" class="corp-input" rows="3" placeholder="Ingresa el análisis o instrucciones de Gestión Humana..." data-stage-required="1">{{ old('comentarios_gestion_humana') }}</textarea>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <label for="manage-fase1-estado" class="corp-label">Acción a realizar <span aria-hidden="true">*</span></label>
                        <select id="manage-fase1-estado" name="estado" class="corp-select" data-stage-required="1">
                            <option value="" disabled selected>Seleccione la siguiente etapa</option>
                            <option value="2">Citar a descargos</option>
                            <option value="3">Pasar directo a toma de decisión</option>
                            <option value="4">Cerrar en primera decisión</option>
                        </select>
                    </div>

                    <div id="manage-fase1-citacion" class="corp-form-row" hidden>
                        <div class="corp-field">
                            <label for="manage-fecha-citacion" class="corp-label">Fecha de citación a descargos <span aria-hidden="true">*</span></label>
                            <input id="manage-fecha-citacion" type="date" name="fecha_citacion" class="corp-input" value="{{ old('fecha_citacion') }}">
                        </div>

                        <div class="corp-field">
                            <label for="manage-hora-citacion" class="corp-label">Hora de citación a descargos <span aria-hidden="true">*</span></label>
                            <input id="manage-hora-citacion" type="time" name="hora_citacion" class="corp-input" value="{{ old('hora_citacion') }}">
                        </div>
                    </div>
                </div>

                {{-- ETAPA 2: EN DESCARGOS -> REGISTRAR DESCARGOS Y CUESTIONARIO --}}
                <div id="manage-stage-2" data-manage-stage="2" hidden>
                    <div class="import-guide" style="margin-bottom: 0.9rem;">
                        <h2 class="import-guide-title">Herramientas de descargos y cuestionario</h2>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            <a id="manage-link-formulario-descargos" href="#" class="corp-btn corp-btn--secondary" style="min-height: 38px;">
                                Abrir acta / formulario de descargos
                            </a>
                            <a id="manage-link-cuestionario" href="#" class="corp-btn corp-btn--secondary" style="min-height: 38px;">
                                Cuestionario de descargos
                            </a>
                            <a id="manage-link-ver-descargos" href="#" class="corp-btn corp-btn--secondary" style="min-height: 38px;" hidden>
                                Ver descargos guardados
                            </a>
                        </div>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <label for="manage-fase2-gh" class="corp-label">Comentarios de Gestión Humana</label>
                        <textarea id="manage-fase2-gh" name="comentarios_gestion_humana" class="corp-input" rows="2"></textarea>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <label for="manage-fase2-descargos" class="corp-label">Observaciones de descargos presentados <span aria-hidden="true">*</span></label>
                        <textarea id="manage-fase2-descargos" name="comentarios_descargos" class="corp-input" rows="3" placeholder="Resumen de los descargos presentados por el trabajador..." data-stage-required="2"></textarea>
                    </div>

                    <div class="corp-field">
                        <label for="manage-fase2-pdf" class="corp-label">Acta o evidencia de descargo (PDF)</label>
                        <input id="manage-fase2-pdf" type="file" name="pdf_descargo" accept="application/pdf" class="corp-input corp-input--file">
                    </div>
                </div>

                {{-- ETAPA 3: POR TOMAR DECISIÓN --}}
                <div id="manage-stage-3" data-manage-stage="3" hidden>
                    <div class="profile-fact-item" style="margin-bottom: 0.9rem;">
                        <dt>Descargos presentados</dt>
                        <dd id="manage-decision-descargos-preview">—</dd>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <label for="manage-decision-gh" class="corp-label">Comentarios de decisión (Gestión Humana)</label>
                        <textarea id="manage-decision-gh" name="comentarios_gestion_humana" class="corp-input" rows="3"></textarea>
                    </div>

                    <fieldset style="border: 1px solid rgba(20, 72, 34, 0.14); border-radius: 14px; padding: 0.9rem 1rem;">
                        <legend class="corp-label" style="padding: 0 0.4rem;">Tipo de acción a tomar</legend>
                        <div class="corp-form-row" style="margin-top: 0.35rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-compromiso" name="compromiso" value="1">
                                <span>Compromiso</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-llamado" name="llamado_atencion" value="1">
                                <span>Llamado de atención</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-sancion" name="sancion" value="1">
                                <span>Sanción</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-suspencion" name="suspencion" value="1">
                                <span>Suspensión</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-sin-sancion" name="cerrar_sin_sancion" value="1">
                                <span>Cerrar sin sanción</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="manage-chk-terminacion" name="terminacion_contrato" value="1">
                                <span>Terminación de contrato</span>
                            </label>
                        </div>
                    </fieldset>
                </div>

                {{-- ETAPA 4: PRIMERA DECISIÓN -> REGISTRAR APELACIÓN --}}
                <div id="manage-stage-4" data-manage-stage="4" hidden>
                    <div class="profile-fact-item" style="margin-bottom: 0.9rem;">
                        <dt>Medidas registradas en primera decisión</dt>
                        <dd id="manage-apelar-acciones-preview">—</dd>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <span class="corp-label">¿El trabajador apeló la decisión?</span>
                        <div style="display: flex; gap: 1.25rem; padding-top: 0.35rem;">
                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                                <input type="radio" id="manage-apelo-si" name="apelo" value="1">
                                <span>Sí, presentó apelación</span>
                            </label>
                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                                <input type="radio" id="manage-apelo-no" name="apelo" value="0" checked>
                                <span>No apeló</span>
                            </label>
                        </div>
                    </div>

                    <div id="manage-apelar-comentario-wrap" class="corp-field" hidden>
                        <label for="manage-comentario-apelacion" class="corp-label">Comentarios de la apelación</label>
                        <textarea id="manage-comentario-apelacion" name="comentario_apelacion" class="corp-input" rows="3" placeholder="Registra los argumentos o detalles de la apelación..."></textarea>
                    </div>
                </div>

                {{-- ETAPA 5: EN APELACIÓN -> RESPUESTA A APELACIÓN (DECISIÓN FINAL) --}}
                <div id="manage-stage-5" data-manage-stage="5" hidden>
                    <div class="profile-fact-item" style="margin-bottom: 0.9rem;">
                        <dt>Apelación del trabajador</dt>
                        <dd id="manage-respuesta-apelacion-preview">—</dd>
                    </div>

                    <div class="corp-field" style="margin-bottom: 0.9rem;">
                        <span class="corp-label">¿Se dio respuesta formal a la apelación?</span>
                        <div style="display: flex; gap: 1.25rem; padding-top: 0.35rem;">
                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                                <input type="radio" id="manage-respondio-si" name="respondio_apelacion" value="1" checked>
                                <span>Sí, responder apelación</span>
                            </label>
                            <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                                <input type="radio" id="manage-respondio-no" name="respondio_apelacion" value="0">
                                <span>Cerrar sin respuesta adicional</span>
                            </label>
                        </div>
                    </div>

                    <div id="manage-respuesta-texto-wrap" class="corp-field">
                        <label for="manage-respuesta-apelacion" class="corp-label">Respuesta definitiva de apelación</label>
                        <textarea id="manage-respuesta-apelacion" name="respuesta_apelacion" class="corp-input" rows="3" placeholder="Ingresa la decisión final frente a la apelación..."></textarea>
                    </div>
                </div>

                <footer class="corp-dialog-footer">
                    <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-gestionar-falta" data-close-dialog>Cancelar</button>
                    <button id="manage-submit-btn" type="submit" class="corp-btn corp-btn--primary">Guardar etapa</button>
                </footer>
            </form>
        </dialog>
    @endif

    {{-- MODAL 5: PASAR HISTÓRICOS A DECISIÓN FINAL --}}
    @if ($canManage)
        @php
            $selectedBulkFinalization = collect(old('faltas', []))
                ->map(fn ($id) => (int) $id)
                ->all();
        @endphp

        <dialog
            id="modal-finalizar-faltas-masivamente"
            class="corp-dialog corp-dialog--wide"
            closedby="any"
            aria-labelledby="modal-finalizar-faltas-title"
            @if ($bulkFinalizationBag->any()) data-auto-open="true" @endif
        >
            <header class="corp-dialog-header">
                <h1 id="modal-finalizar-faltas-title" class="corp-dialog-title">Pasar faltas a decisión final</h1>
                <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-finalizar-faltas-masivamente" data-close-dialog>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </header>

            <form
                id="form-finalizar-faltas-masivamente"
                class="corp-dialog-body"
                method="POST"
                action="{{ route('faltas_disciplinarias.finalize-massively') }}"
                data-module-form
                aria-labelledby="modal-finalizar-faltas-title"
            >
                @csrf

                @if ($bulkFinalizationBag->any())
                    <div class="corp-dialog-server-errors" role="alert">
                        <strong>No se pudo realizar el cierre masivo:</strong>
                        <ul>
                            @foreach ($bulkFinalizationBag->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="import-guide bulk-finalization-intro">
                    <h2 class="import-guide-title">Cierre histórico de procesos pendientes</h2>
                    <p class="corp-hint">
                        Selecciona las faltas que ya terminaron en la realidad. La decisión y la fecha indicadas se aplicarán a todas las seleccionadas, se dejarán en estado <strong>Decisión final</strong> y cada cambio quedará registrado en movimientos.
                    </p>
                </div>

                @if ($bulkFinalizationCandidates === [])
                    <div class="module-empty-state" style="padding: 2rem 1rem;">
                        <h3>No hay faltas pendientes por finalizar</h3>
                        <p>Todos los procesos activos ya se encuentran en Decisión final.</p>
                    </div>
                @else
                    <div class="bulk-finalization-toolbar">
                        <div class="bulk-finalization-search-wrap">
                            <svg class="bulk-finalization-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" />
                                <line x1="16.5" y1="16.5" x2="21" y2="21" />
                            </svg>
                            <input
                                id="bulk-finalization-search"
                                type="search"
                                class="module-filter-input bulk-finalization-search-input"
                                placeholder="Buscar por nombre, cédula, código o clase"
                                autocomplete="off"
                            >
                        </div>
                        <div class="bulk-finalization-actions">
                            <button id="bulk-select-visible" type="button" class="corp-btn corp-btn--secondary">Seleccionar visibles</button>
                            <button id="bulk-clear-selection" type="button" class="corp-btn corp-btn--secondary">Limpiar selección</button>
                        </div>
                    </div>

                    <div class="bulk-finalization-list" tabindex="0" role="region" aria-labelledby="bulk-finalization-results-caption">
                        <table class="bulk-finalization-table">
                            <caption id="bulk-finalization-results-caption" class="visually-hidden">
                                Faltas pendientes disponibles para cierre masivo
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 42px;">
                                        <input id="bulk-select-master" type="checkbox" aria-label="Seleccionar todos los resultados visibles">
                                    </th>
                                    <th scope="col">Proceso</th>
                                    <th scope="col">Empleado</th>
                                    <th scope="col">Falta</th>
                                    <th scope="col">Estado actual</th>
                                </tr>
                            </thead>
                            <tbody id="bulk-finalization-results">
                                @foreach ($bulkFinalizationCandidates as $candidate)
                                    @php
                                        $candidateSearch = mb_strtolower(trim(implode(' ', [
                                            $candidate['codigo'],
                                            $candidate['documento'],
                                            $candidate['nombre'],
                                            $candidate['labor'],
                                            $candidate['clase'],
                                        ])));
                                    @endphp
                                    <tr class="bulk-finalization-row" data-bulk-search="{{ $candidateSearch }}">
                                        <td>
                                            <input
                                                type="checkbox"
                                                name="faltas[]"
                                                value="{{ $candidate['id'] }}"
                                                data-bulk-candidate
                                                aria-label="Seleccionar proceso {{ $candidate['codigo'] }}"
                                                @checked(in_array((int) $candidate['id'], $selectedBulkFinalization, true))
                                            >
                                        </td>
                                        <td>
                                            <strong>{{ $candidate['codigo'] }}</strong><br>
                                            <span class="table-mono">{{ $candidate['fecha'] }}</span>
                                        </td>
                                        <td>
                                            <strong>{{ $candidate['nombre'] }}</strong><br>
                                            <span class="table-mono">C.C. {{ $candidate['documento'] }}</span>
                                        </td>
                                        <td>
                                            {{ $candidate['clase'] ?: 'Sin clase' }}<br>
                                            <span class="corp-hint">{{ $candidate['labor'] ?: 'Labor no registrada' }}</span>
                                        </td>
                                        <td>
                                            <span class="table-pill {{ $estadoBadgeClass[$candidate['estado']] ?? 'table-pill--slate' }}">
                                                {{ $candidate['estado_label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr id="bulk-finalization-empty" hidden>
                                    <td colspan="5" style="padding: 1.25rem; text-align: center;">
                                        No se encontraron procesos con ese criterio.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="bulk-finalization-summary" aria-live="polite">
                        <span id="bulk-finalization-visible">{{ count($bulkFinalizationCandidates) }} procesos disponibles</span>
                        <strong id="bulk-finalization-count">0 seleccionados</strong>
                    </div>

                    <div class="corp-form-row">
                        <div class="corp-field">
                            <label for="bulk-decision-final" class="corp-label">Decisión final <span aria-hidden="true">*</span></label>
                            <select id="bulk-decision-final" name="decision_final" class="corp-select" required>
                                <option value="">Selecciona una decisión</option>
                                @foreach ($decisionDefinitions as $decisionKey => $decisionDefinition)
                                    <option value="{{ $decisionKey }}" @selected(old('decision_final') === $decisionKey)>
                                        {{ $decisionDefinition['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="corp-field">
                            <label for="bulk-final-date" class="corp-label">Fecha de decisión final <span aria-hidden="true">*</span></label>
                            <input
                                id="bulk-final-date"
                                type="date"
                                name="fecha_decision_final"
                                class="corp-input"
                                value="{{ old('fecha_decision_final', date('Y-m-d')) }}"
                                required
                            >
                        </div>
                    </div>

                    <div class="corp-field" style="margin-top: 0.75rem;">
                        <label for="bulk-final-reason" class="corp-label">Motivo del cierre masivo <span aria-hidden="true">*</span></label>
                        <textarea
                            id="bulk-final-reason"
                            name="motivo_cierre_masivo"
                            class="corp-textarea"
                            rows="3"
                            maxlength="3000"
                            placeholder="Ej: Regularización de procesos históricos ya concluidos antes de la implementación del flujo actual."
                            required
                        >{{ old('motivo_cierre_masivo') }}</textarea>
                    </div>
                @endif

                <footer class="corp-dialog-footer">
                    <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-finalizar-faltas-masivamente" data-close-dialog>Cancelar</button>
                    @if ($bulkFinalizationCandidates !== [])
                        <button id="bulk-finalization-submit" type="submit" class="corp-btn corp-btn--primary" disabled>
                            Pasar seleccionadas a decisión final
                        </button>
                    @endif
                </footer>
            </form>
        </dialog>
    @endif

    {{-- MODAL 5: IMPORTAR FALTAS DISCIPLINARIAS --}}
    @if ($canManage)
        <dialog
            id="modal-importar-faltas"
            class="corp-dialog corp-dialog--wide"
            closedby="any"
            aria-labelledby="modal-importar-faltas-title"
            @if ($openImportModal) data-auto-open="true" @endif
        >
            <header class="corp-dialog-header">
                <h1 id="modal-importar-faltas-title" class="corp-dialog-title">Importar faltas disciplinarias</h1>
                <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-importar-faltas" data-close-dialog>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </header>

            <form
                id="form-importar-faltas"
                class="corp-dialog-body"
                method="POST"
                action="{{ route('procesos.importar') }}"
                enctype="multipart/form-data"
                data-module-form
                aria-labelledby="modal-importar-faltas-title"
            >
                @csrf

                @if (! empty($importErrors))
                    <div class="corp-dialog-server-errors" role="alert">
                        <strong>
                            @if ($importImported > 0)
                                Se importaron {{ $importImported }} registro(s), pero {{ $importErrorCount }} fila(s) presentaron problemas:
                            @else
                                No se pudo completar la importación ({{ $importErrorCount }} problema(s)):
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
                    <h2 class="import-guide-title">Qué necesitas para importar correctamente</h2>
                    <ul class="import-guide-list">
                        <li>Formatos aceptados: <strong>.xlsx</strong>, <strong>.xls</strong> o <strong>.csv</strong> (máximo 10 MB). Si exportas CSV, guárdalo en codificación <strong>CSV UTF-8</strong>.</li>
                        <li>La <strong>primera fila</strong> debe contener exactamente los encabezados en minúsculas y sin espacios adicionales.</li>
                        <li>El campo <strong>numero_documento_trabajador</strong> es obligatorio y el trabajador <strong>debe existir previamente</strong> en el módulo de Empleados.</li>
                        <li>Las fechas (<strong>fecha_falta</strong> y <strong>fecha_reporte</strong>) deben ir en formato <strong>AAAA-MM-DD</strong> (ej. {{ date('Y-m-d') }}) y las horas en <strong>HH:MM</strong>.</li>
                        <li>Si dejas vacío <strong>codigo</strong>, <strong>nombre_trabajador</strong> o <strong>labor</strong>, el sistema los completará automáticamente desde la ficha del empleado.</li>
                        <li>En <strong>estado</strong> usa: <code>1</code> Por gestionar (por defecto), <code>2</code> En descargos, <code>3</code> Por tomar decisión, <code>4</code> Primera decisión, <code>5</code> En apelación, <code>6</code> Decisión final.</li>
                        <li>Para columnas booleanas (<code>descargo</code>, <code>llamado_atencion</code>, <code>sancion</code>, <code>terminacion_contrato</code>) usa <code>1</code> / <code>si</code> o <code>0</code> / <code>no</code>.</li>
                    </ul>
                </div>

                <div class="import-columns">
                    <table class="import-columns-table">
                        <caption class="visually-hidden">Columnas soportadas para importar faltas disciplinarias</caption>
                        <thead>
                            <tr>
                                <th scope="col">Columna</th>
                                <th scope="col">Requisito</th>
                                <th scope="col">Formato / Ejemplo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>numero_documento_trabajador</code></td>
                                <td><span class="import-req import-req--yes">Obligatoria</span></td>
                                <td>Cédula existente en Empleados (ej. 1002363791)</td>
                            </tr>
                            <tr>
                                <td><code>fecha_falta</code></td>
                                <td><span class="import-req import-req--yes">Obligatoria</span></td>
                                <td>AAAA-MM-DD (ej. {{ date('Y-m-d') }})</td>
                            </tr>
                            <tr>
                                <td><code>descripcion_falta</code></td>
                                <td><span class="import-req import-req--yes">Obligatoria</span></td>
                                <td>Detalle de los hechos de la falta</td>
                            </tr>
                            <tr>
                                <td><code>tipo_falta</code></td>
                                <td><span class="import-req import-req--rec">Recomendada</span></td>
                                <td>Leve, Grave, etc.</td>
                            </tr>
                            <tr>
                                <td><code>clase_falta</code></td>
                                <td><span class="import-req import-req--rec">Recomendada</span></td>
                                <td>Calidad de Labor, Inasistencia, etc.</td>
                            </tr>
                            <tr>
                                <td><code>fecha_reporte</code></td>
                                <td><span class="import-req import-req--rec">Recomendada</span></td>
                                <td>AAAA-MM-DD (si falta, toma fecha_falta)</td>
                            </tr>
                            <tr>
                                <td><code>codigo</code>, <code>nombre_trabajador</code>, <code>labor</code></td>
                                <td><span class="import-req import-req--no">Opcional</span></td>
                                <td>Se autocompletan desde Empleados si están vacíos</td>
                            </tr>
                            <tr>
                                <td><code>hora_reporte</code>, <code>hora_falta</code>, <code>cantidad</code></td>
                                <td><span class="import-req import-req--no">Opcional</span></td>
                                <td>08:30 / 07:45 / número entero</td>
                            </tr>
                            <tr>
                                <td><code>nombre_testigo</code>, <code>cargo_testigo</code>, <code>evidencias_adicionales</code>, <code>comentarios_adicionales</code>, <code>comentarios_gestion_humana</code></td>
                                <td><span class="import-req import-req--no">Opcional</span></td>
                                <td>Texto libre</td>
                            </tr>
                            <tr>
                                <td><code>descargo</code>, <code>llamado_atencion</code>, <code>sancion</code>, <code>terminacion_contrato</code>, <code>estado</code></td>
                                <td><span class="import-req import-req--no">Opcional</span></td>
                                <td>1 / 0 (estado por defecto: 1)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="corp-field">
                    <label for="import-falta-archivo" class="corp-label">Archivo Excel o CSV <span aria-hidden="true">*</span></label>
                    <p id="import-falta-archivo-hint" class="corp-hint">Selecciona el archivo .xlsx, .xls o .csv que deseas cargar.</p>
                    <input
                        id="import-falta-archivo"
                        type="file"
                        name="archivo"
                        accept=".xlsx,.xls,.csv"
                        class="corp-input corp-input--file"
                        required
                        aria-describedby="import-falta-archivo-hint"
                        data-error="import-falta-archivo-error"
                    >
                    <p id="import-falta-archivo-error" class="corp-field-error">Selecciona un archivo Excel o CSV válido.</p>
                </div>

                <footer class="corp-dialog-footer">
                    <a
                        class="corp-btn corp-btn--secondary import-download-link"
                        href="{{ route('procesos.importar.plantilla') }}"
                    >
                        Descargar plantilla CSV
                    </a>
                    <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-importar-faltas" data-close-dialog>Cancelar</button>
                    <button type="submit" class="corp-btn corp-btn--primary">Importar faltas</button>
                </footer>
            </form>
        </dialog>
    @endif

    {{-- MODAL 6: DESACTIVAR FALTA DISCIPLINARIA --}}
    @if ($canDelete)
        <dialog
            id="modal-eliminar-falta"
            class="corp-dialog corp-dialog--compact"
            closedby="any"
            aria-labelledby="modal-eliminar-falta-title"
        >
            <header class="corp-dialog-header corp-dialog-header--danger">
                <h1 id="modal-eliminar-falta-title" class="corp-dialog-title">Desactivar falta disciplinaria</h1>
                <button
                    type="button"
                    class="corp-dialog-close"
                    aria-label="Cerrar ventana"
                    command="request-close"
                    commandfor="modal-eliminar-falta"
                    data-close-dialog
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </header>

            <form
                id="form-eliminar-falta"
                class="corp-dialog-body"
                method="POST"
                action=""
                data-action-template="{{ route('faltas_disciplinarias.destroy', '__ID__') }}"
                aria-labelledby="modal-eliminar-falta-title"
            >
                @csrf
                @method('DELETE')

                <p class="corp-confirm-summary">
                    ¿Estás seguro de que deseas desactivar esta falta disciplinaria? Dejará de mostrarse en el listado activo. Esta acción es una baja lógica.
                </p>

                <div class="corp-confirm-target">
                    <strong id="delete-falta-trabajador"></strong><br>
                    <span id="delete-falta-documento"></span>
                </div>

                <footer class="corp-dialog-footer">
                    <button
                        type="button"
                        class="corp-btn corp-btn--secondary"
                        command="request-close"
                        commandfor="modal-eliminar-falta"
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
    @endif

    <dialog
        id="modal-documentos-proceso"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-documentos-proceso-title"
    >
        <header class="corp-dialog-header">
            <div>
                <h1 id="modal-documentos-proceso-title" class="corp-dialog-title">Documentos del proceso</h1>
                <p id="print-documents-worker" style="margin: 0.3rem 0 0; color: #ffffff;">—</p>
            </div>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-documentos-proceso" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 0.75rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 700; color: var(--corp-text); cursor: pointer;">
                    <input id="print-documents-select-all" type="checkbox">
                    Seleccionar todos
                </label>
                <span id="print-documents-count" class="table-pill table-pill--sky">0 documentos</span>
            </div>

            <div id="print-documents-list" style="display: flex; flex-direction: column; gap: 0.65rem;"></div>
            <p class="corp-hint" style="margin-top: 0.9rem;">
                Al descargar varios documentos, el navegador puede solicitar permiso para realizar múltiples descargas.
            </p>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-documentos-proceso" data-close-dialog>Cerrar</button>
            <button type="button" id="print-documents-download-selected" class="corp-btn corp-btn--primary">Descargar seleccionados</button>
        </footer>
    </dialog>

    {{-- MODAL 7: LLAMADOS DE ATENCIÓN DEL TRABAJADOR --}}
    <dialog
        id="modal-llamados-trabajador"
        class="corp-dialog corp-dialog--wide"
        closedby="any"
        aria-labelledby="modal-llamados-trabajador-title"
    >
        <header class="corp-dialog-header">
            <h1 id="modal-llamados-trabajador-title" class="corp-dialog-title">Llamados de atención del trabajador</h1>
            <button type="button" class="corp-dialog-close" aria-label="Cerrar ventana" command="request-close" commandfor="modal-llamados-trabajador" data-close-dialog>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <div class="corp-dialog-body">
            <div class="view-empleado-head">
                <span id="llamados-worker-avatar" class="table-user-avatar view-empleado-avatar" aria-hidden="true">L</span>
                <div class="view-empleado-head-copy">
                    <h2 id="llamados-worker-name" class="view-empleado-name">—</h2>
                    <p id="llamados-worker-doc" class="view-empleado-sub">—</p>
                </div>
            </div>

            <div class="import-columns">
                <table class="import-columns-table">
                    <thead>
                        <tr>
                            <th scope="col">Contrato</th>
                            <th scope="col">Clase</th>
                            <th scope="col">Asunto</th>
                            <th scope="col">Fecha notif.</th>
                            <th scope="col">Estado</th>
                            <th scope="col">PDF</th>
                        </tr>
                    </thead>
                    <tbody id="llamados-worker-tbody"></tbody>
                </table>
            </div>
        </div>

        <footer class="corp-dialog-footer corp-dialog-footer--padded">
            <button type="button" class="corp-btn corp-btn--secondary" command="request-close" commandfor="modal-llamados-trabajador" data-close-dialog>Cerrar</button>
            <a id="llamados-worker-link" href="{{ route('llamados_atencion.index') }}" class="corp-btn corp-btn--primary">Ver en Llamados y Recordatorios</a>
        </footer>
    </dialog>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            (() => {
                const viewDialog = document.getElementById('modal-ver-falta');
                const editDialog = document.getElementById('modal-editar-falta');
                const manageDialog = document.getElementById('modal-gestionar-falta');
                const deleteDialog = document.getElementById('modal-eliminar-falta');
                const printDocumentsDialog = document.getElementById('modal-documentos-proceso');
                const workerLlamadosDialog = document.getElementById('modal-llamados-trabajador');

                const editForm = document.getElementById('form-editar-falta');
                const manageForm = document.getElementById('form-gestionar-falta');
                const deleteForm = document.getElementById('form-eliminar-falta');
                const bulkForm = document.getElementById('form-finalizar-faltas-masivamente');

                const editTemplate = editForm?.dataset.actionTemplate || '';
                const deleteTemplate = deleteForm?.dataset.actionTemplate || '';

                let currentViewData = @json($managePayload);

                const normalizeSearchText = (value) => String(value || '')
                    .toLocaleLowerCase('es')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');

                if (bulkForm) {
                    const bulkRows = Array.from(bulkForm.querySelectorAll('.bulk-finalization-row'));
                    const bulkCandidates = Array.from(bulkForm.querySelectorAll('[data-bulk-candidate]'));
                    const searchInput = document.getElementById('bulk-finalization-search');
                    const masterCheckbox = document.getElementById('bulk-select-master');
                    const selectVisibleButton = document.getElementById('bulk-select-visible');
                    const clearButton = document.getElementById('bulk-clear-selection');
                    const visibleLabel = document.getElementById('bulk-finalization-visible');
                    const countLabel = document.getElementById('bulk-finalization-count');
                    const submitButton = document.getElementById('bulk-finalization-submit');
                    const emptyRow = document.getElementById('bulk-finalization-empty');

                    const syncBulkSelection = () => {
                        const selected = bulkCandidates.filter((checkbox) => checkbox.checked);
                        const visible = bulkRows.filter((row) => !row.hidden);
                        const visibleCandidates = visible
                            .map((row) => row.querySelector('[data-bulk-candidate]'))
                            .filter(Boolean);
                        const selectedVisible = visibleCandidates.filter((checkbox) => checkbox.checked);

                        if (masterCheckbox) {
                            masterCheckbox.checked = visibleCandidates.length > 0
                                && selectedVisible.length === visibleCandidates.length;
                            masterCheckbox.indeterminate = selectedVisible.length > 0
                                && selectedVisible.length < visibleCandidates.length;
                        }

                        if (countLabel) {
                            countLabel.textContent = `${selected.length} seleccionado${selected.length === 1 ? '' : 's'}`;
                        }
                        if (submitButton) {
                            submitButton.disabled = selected.length === 0;
                        }
                    };

                    const filterBulkRows = () => {
                        const term = normalizeSearchText(searchInput?.value || '');
                        let visibleCount = 0;

                        bulkRows.forEach((row) => {
                            const matches = !term
                                || normalizeSearchText(row.dataset.bulkSearch).includes(term);
                            row.hidden = !matches;
                            if (matches) visibleCount += 1;
                        });

                        if (emptyRow) {
                            emptyRow.hidden = visibleCount !== 0;
                        }
                        if (visibleLabel) {
                            visibleLabel.textContent = term
                                ? `${visibleCount} de ${bulkRows.length} procesos visibles`
                                : `${bulkRows.length} procesos disponibles`;
                        }

                        syncBulkSelection();
                    };

                    searchInput?.addEventListener('input', filterBulkRows);
                    masterCheckbox?.addEventListener('change', () => {
                        bulkRows
                            .filter((row) => !row.hidden)
                            .forEach((row) => {
                                const checkbox = row.querySelector('[data-bulk-candidate]');
                                if (checkbox) checkbox.checked = masterCheckbox.checked;
                            });
                        syncBulkSelection();
                    });
                    selectVisibleButton?.addEventListener('click', () => {
                        bulkRows
                            .filter((row) => !row.hidden)
                            .forEach((row) => {
                                const checkbox = row.querySelector('[data-bulk-candidate]');
                                if (checkbox) checkbox.checked = true;
                            });
                        syncBulkSelection();
                    });
                    clearButton?.addEventListener('click', () => {
                        bulkCandidates.forEach((checkbox) => {
                            checkbox.checked = false;
                        });
                        syncBulkSelection();
                    });
                    bulkCandidates.forEach((checkbox) => {
                        checkbox.addEventListener('change', syncBulkSelection);
                    });
                    bulkForm.addEventListener('submit', (event) => {
                        const selectedCount = bulkCandidates.filter((checkbox) => checkbox.checked).length;
                        const decisionSelect = document.getElementById('bulk-decision-final');
                        const decisionLabel = decisionSelect?.selectedOptions?.[0]?.textContent?.trim() || '';
                        const message = `Vas a pasar ${selectedCount} proceso${selectedCount === 1 ? '' : 's'} a Decisión final con "${decisionLabel}". Esta acción quedará registrada. ¿Deseas continuar?`;

                        if (!window.confirm(message)) {
                            event.preventDefault();
                        }
                    });

                    filterBulkRows();
                }

                const parseJsonAttr = (raw) => {
                    try {
                        return JSON.parse(raw || '{}');
                    } catch (error) {
                        return {};
                    }
                };

                const openDialog = (dialog) => {
                    if (!dialog) return;
                    dialog.removeAttribute('data-closing');
                    if (!dialog.open) dialog.showModal();
                };

                const renderPrintDocuments = (data) => {
                    const list = document.getElementById('print-documents-list');
                    const selectAll = document.getElementById('print-documents-select-all');
                    const downloadButton = document.getElementById('print-documents-download-selected');
                    const documents = Array.isArray(data.print_documents) ? data.print_documents : [];
                    const subtitle = [
                        data.nombre_trabajador || 'Trabajador',
                        data.numero_documento_trabajador ? `Cédula ${data.numero_documento_trabajador}` : '',
                        data.codigo ? `Proceso #${data.codigo}` : '',
                    ].filter(Boolean).join(' · ');

                    setText('print-documents-worker', subtitle);
                    setText('print-documents-count', `${documents.length} ${documents.length === 1 ? 'documento' : 'documentos'}`);
                    list?.replaceChildren();

                    const updateSelection = () => {
                        const checkboxes = Array.from(list?.querySelectorAll('[data-print-document]') || []);
                        const selected = checkboxes.filter((checkbox) => checkbox.checked);
                        if (selectAll) {
                            selectAll.checked = checkboxes.length > 0 && selected.length === checkboxes.length;
                            selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;
                        }
                        if (downloadButton) {
                            downloadButton.disabled = selected.length === 0;
                            downloadButton.textContent = selected.length
                                ? `Descargar seleccionados (${selected.length})`
                                : 'Descargar seleccionados';
                        }
                    };

                    documents.forEach((documentItem) => {
                        const row = document.createElement('article');
                        row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:0.85rem 1rem;border:1px solid rgba(20,72,34,.14);border-radius:14px;background:rgba(255,255,255,.76);';

                        const info = document.createElement('label');
                        info.style.cssText = 'display:flex;align-items:flex-start;gap:.7rem;min-width:0;cursor:pointer;';
                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.dataset.printDocument = documentItem.key || '';
                        checkbox.dataset.downloadUrl = documentItem.download_url || '';
                        checkbox.style.marginTop = '0.25rem';
                        checkbox.addEventListener('change', updateSelection);
                        const copy = document.createElement('span');
                        const name = document.createElement('strong');
                        name.style.cssText = 'display:block;color:var(--corp-text);';
                        name.textContent = documentItem.name || 'Documento';
                        const date = document.createElement('small');
                        date.style.cssText = 'display:block;margin-top:.18rem;color:var(--corp-text-muted);';
                        date.textContent = documentItem.date || 'Fecha no registrada';
                        copy.append(name, date);
                        info.append(checkbox, copy);

                        const actions = document.createElement('div');
                        actions.style.cssText = 'display:flex;flex-wrap:wrap;gap:.45rem;flex-shrink:0;';
                        const viewLink = document.createElement('a');
                        viewLink.href = documentItem.view_url || '#';
                        viewLink.target = '_blank';
                        viewLink.rel = 'noopener';
                        viewLink.className = 'corp-btn corp-btn--secondary';
                        viewLink.textContent = 'Ver';
                        const downloadLink = document.createElement('a');
                        downloadLink.href = documentItem.download_url || '#';
                        downloadLink.className = 'corp-btn corp-btn--primary';
                        downloadLink.textContent = 'Descargar';
                        actions.append(viewLink, downloadLink);
                        row.append(info, actions);
                        list?.appendChild(row);
                    });

                    if (selectAll) {
                        selectAll.disabled = documents.length === 0;
                        selectAll.checked = false;
                        selectAll.indeterminate = false;
                        selectAll.onchange = () => {
                            list?.querySelectorAll('[data-print-document]').forEach((checkbox) => {
                                checkbox.checked = selectAll.checked;
                            });
                            updateSelection();
                        };
                    }
                    updateSelection();
                    return documents.length > 0;
                };

                const openPrintDocuments = (data) => {
                    if (renderPrintDocuments(data)) {
                        openDialog(printDocumentsDialog);
                    }
                };

                document.getElementById('print-documents-download-selected')?.addEventListener('click', () => {
                    const selected = Array.from(
                        document.querySelectorAll('#print-documents-list [data-print-document]:checked')
                    );

                    selected.forEach((checkbox) => {
                        const url = checkbox.dataset.downloadUrl;
                        if (!url) return;
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = '';
                        link.style.display = 'none';
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                    });
                });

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

                const formatAcciones = (data) => {
                    const items = [];
                    if (Number(data.compromiso) === 1) items.push('Compromiso');
                    if (Number(data.descargo) === 1) items.push('Descargo');
                    if (Number(data.llamado_atencion) === 1) items.push('Llamado de atención');
                    if (Number(data.sancion) === 1) items.push('Sanción');
                    if (Number(data.suspencion) === 1) items.push('Suspensión');
                    if (Number(data.suspencion) === 5) items.push('Cerrado sin sanción');
                    if (Number(data.terminacion_contrato) === 1) items.push('Terminación de contrato');
                    if (data.resultado_final_label) items.push(`Resultado: ${data.resultado_final_label}`);
                    return items.length ? items.join(' · ') : 'Sin medidas registradas';
                };

                const fillView = (data) => {
                    setText('view-falta-trabajador', data.nombre_trabajador);
                    setText('view-falta-subtitle', data.numero_documento_trabajador ? `Documento ${data.numero_documento_trabajador} · ${data.labor || 'Sin labor'}` : '—');

                    const estadoBadge = document.getElementById('view-falta-estado');
                    if (estadoBadge) {
                        estadoBadge.textContent = data.estado_label || 'Proceso';
                        estadoBadge.className = `table-pill ${data.estado_class || 'table-pill--sky'}`;
                    }

                    const avatar = document.getElementById('view-falta-avatar');
                    if (avatar) avatar.textContent = data.initials || 'F';

                    setText('view-falta-codigo', data.codigo);
                    setText('view-falta-documento', data.numero_documento_trabajador);
                    setText('view-falta-labor', data.labor);
                    setText('view-falta-cantidad', data.cantidad);

                    setText('view-falta-tipo', data.tipo_falta);
                    setText('view-falta-clase', data.clase_falta);
                    setText('view-falta-fecha-falta', [formatDate(data.fecha_falta), data.hora_falta].filter((v) => v && v !== '—').join(' ') || '—');
                    setText('view-falta-fecha-reporte', [formatDate(data.fecha_reporte), data.hora_reporte].filter((v) => v && v !== '—').join(' ') || '—');
                    setText('view-falta-descripcion', data.descripcion_falta);
                    setText('view-falta-testigo', data.nombre_testigo);
                    setText('view-falta-cargo-testigo', data.cargo_testigo);
                    setText('view-falta-adicionales', [data.evidencias_adicionales, data.comentarios_adicionales].filter(Boolean).join(' · ') || '—');

                    setText('view-falta-gh', data.comentarios_gestion_humana);
                    setText('view-falta-citacion', data.fecha_citacion ? [formatDate(data.fecha_citacion), data.hora_citacion].filter(Boolean).join(' ') : 'Sin citación');
                    setText('view-falta-descargos', data.comentarios_descargos);

                    const docsContainer = document.getElementById('view-falta-documentos');
                    if (docsContainer) {
                        docsContainer.replaceChildren();
                        const links = [];
                        if (data.pdf_evidencia_url) {
                            links.push({ href: data.pdf_evidencia_url, label: 'Evidencia PDF' });
                        }
                        if (data.pdf_descargo_url) {
                            links.push({ href: data.pdf_descargo_url, label: 'Descargo PDF' });
                        }
                        if (data.ver_descargos_url) {
                            links.push({ href: data.ver_descargos_url, label: 'Acta descargos' });
                        }
                        if (data.resultado_final === 'attention_call' && data.llamados_url) {
                            links.push({ href: data.llamados_url, label: 'Llamados del trabajador' });
                        }
                        if (links.length === 0) {
                            docsContainer.textContent = 'Sin archivos adjuntos';
                        } else {
                            links.forEach((item) => {
                                const anchor = document.createElement('a');
                                anchor.href = item.href;
                                anchor.target = '_blank';
                                anchor.rel = 'noopener';
                                anchor.className = 'table-doc-link';
                                anchor.textContent = item.label;
                                docsContainer.appendChild(anchor);
                            });
                        }
                    }

                    setText('view-falta-acciones', formatAcciones(data));
                    setText('view-falta-apelo', data.apelo === 1 ? 'Sí' : (data.apelo === 0 ? 'No' : '—'));
                    setText('view-falta-respondio', data.respondio_apelacion === 1 ? 'Sí' : (data.respondio_apelacion === 0 ? 'No' : '—'));
                    setText('view-falta-comentario-apelacion', data.comentario_apelacion);
                    setText('view-falta-respuesta-apelacion', data.respuesta_apelacion);

                    const avisoLink = document.getElementById('view-falta-aviso-link');
                    if (avisoLink) avisoLink.href = data.aviso_url || '#';

                    const processLink = document.getElementById('view-falta-process-link');
                    if (processLink) processLink.href = data.workflow_url || '#';

                    const manageBtn = document.getElementById('view-falta-manage-btn');
                    if (manageBtn) {
                        const estadoNum = Number(data.estado);
                        manageBtn.hidden = !(estadoNum >= 1 && estadoNum <= 5);
                    }
                    const editBtn = document.getElementById('view-falta-edit-btn');
                    if (editBtn) {
                        editBtn.hidden = Number(data.estado) === 0;
                    }
                };

                const fillEdit = (data) => {
                    if (!editForm) return;
                    editForm.action = editTemplate.replace('__ID__', data.id || '');
                    setValue('edit-documento', data.numero_documento_trabajador);
                    setValue('edit-codigo', data.codigo);
                    setValue('edit-trabajador', data.nombre_trabajador);
                    setValue('edit-labor', data.labor);
                    setValue('edit-fecha-reporte', data.fecha_reporte);
                    setValue('edit-hora-reporte', data.hora_reporte);
                    setValue('edit-fecha-falta', data.fecha_falta);
                    setValue('edit-hora-falta', data.hora_falta);
                    setValue('edit-tipo-falta', data.tipo_falta);
                    setValue('edit-clase-falta', data.clase_falta);
                    setValue('edit-cantidad', data.cantidad ?? 1);
                    setValue('edit-descripcion', data.descripcion_falta);
                    setValue('edit-testigo', data.nombre_testigo);
                    setValue('edit-cargo-testigo', data.cargo_testigo);
                    setValue('edit-evidencias-adicionales', data.evidencias_adicionales);
                    setValue('edit-comentarios-adicionales', data.comentarios_adicionales);
                    editForm.querySelectorAll('.corp-dialog-server-errors').forEach((element) => {
                        element.hidden = true;
                    });
                };

                const fase1EstadoSelect = document.getElementById('manage-fase1-estado');
                const fase1CitacionWrap = document.getElementById('manage-fase1-citacion');
                const fase1FechaInput = document.getElementById('manage-fecha-citacion');
                const fase1HoraInput = document.getElementById('manage-hora-citacion');

                const syncFase1Citacion = () => {
                    if (!fase1EstadoSelect || !fase1CitacionWrap) return;
                    const needsCitacion = fase1EstadoSelect.value === '2';
                    fase1CitacionWrap.hidden = !needsCitacion;
                    if (fase1FechaInput) fase1FechaInput.required = needsCitacion;
                    if (fase1HoraInput) fase1HoraInput.required = needsCitacion;
                };

                fase1EstadoSelect?.addEventListener('change', syncFase1Citacion);

                const apeloSi = document.getElementById('manage-apelo-si');
                const apeloNo = document.getElementById('manage-apelo-no');
                const apeloWrap = document.getElementById('manage-apelar-comentario-wrap');
                const syncApeloWrap = () => {
                    if (!apeloWrap) return;
                    apeloWrap.hidden = !(apeloSi && apeloSi.checked);
                };
                apeloSi?.addEventListener('change', syncApeloWrap);
                apeloNo?.addEventListener('change', syncApeloWrap);

                const respondioSi = document.getElementById('manage-respondio-si');
                const respondioNo = document.getElementById('manage-respondio-no');
                const respuestaWrap = document.getElementById('manage-respuesta-texto-wrap');
                const syncRespuestaWrap = () => {
                    if (!respuestaWrap) return;
                    respuestaWrap.hidden = !(respondioSi && respondioSi.checked);
                };
                respondioSi?.addEventListener('change', syncRespuestaWrap);
                respondioNo?.addEventListener('change', syncRespuestaWrap);

                const fillManage = (data) => {
                    if (!manageForm || !data || !data.id) return;
                    const stage = Number(data.estado || 1);

                    setText('manage-falta-trabajador', data.nombre_trabajador);
                    setText('manage-falta-subtitle', `${data.numero_documento_trabajador || '—'} · ${data.clase_falta || 'Sin clase'} · ${formatDate(data.fecha_falta)}`);
                    const avatar = document.getElementById('manage-falta-avatar');
                    if (avatar) avatar.textContent = data.initials || 'F';

                    const badge = document.getElementById('manage-falta-estado');
                    if (badge) {
                        badge.textContent = data.estado_label || 'Etapa';
                        badge.className = `table-pill ${data.estado_class || 'table-pill--amber'}`;
                    }

                    const templateMap = {
                        1: manageForm.dataset.fase1Template,
                        2: manageForm.dataset.fase2Template,
                        3: manageForm.dataset.decisionTemplate,
                        4: manageForm.dataset.apelarTemplate,
                        5: manageForm.dataset.respuestaTemplate,
                    };
                    manageForm.action = (templateMap[stage] || '').replace('__ID__', data.id);

                    const titleEl = document.getElementById('modal-gestionar-falta-title');
                    const submitBtn = document.getElementById('manage-submit-btn');
                    const stageTitles = {
                        1: 'Gestionar falta (Citar a descargos / Avanzar)',
                        2: 'Registrar descargos del trabajador',
                        3: 'Tomar decisión disciplinaria',
                        4: 'Registrar apelación (Primera decisión)',
                        5: 'Responder apelación (Decisión final)',
                    };
                    if (titleEl) titleEl.textContent = stageTitles[stage] || 'Gestionar proceso disciplinario';
                    if (submitBtn) submitBtn.textContent = stage === 5 ? 'Finalizar proceso' : 'Guardar etapa';

                    manageForm.querySelectorAll('[data-manage-stage]').forEach((block) => {
                        const isActive = Number(block.dataset.manageStage) === stage;
                        block.hidden = !isActive;
                        block.querySelectorAll('input, select, textarea').forEach((field) => {
                            field.disabled = !isActive;
                        });
                        block.querySelectorAll('[data-stage-required]').forEach((field) => {
                            field.required = isActive;
                        });
                    });

                    if (stage === 1) {
                        setValue('manage-fase1-gh', data.comentarios_gestion_humana);
                        setValue('manage-fase1-estado', '');
                        setValue('manage-fecha-citacion', data.fecha_citacion);
                        setValue('manage-hora-citacion', data.hora_citacion);
                        syncFase1Citacion();
                    } else if (stage === 2) {
                        setValue('manage-fase2-gh', data.comentarios_gestion_humana);
                        setValue('manage-fase2-descargos', data.comentarios_descargos);
                        const formDescLink = document.getElementById('manage-link-formulario-descargos');
                        if (formDescLink) formDescLink.href = data.formulario_descargos_url || '#';
                        const cuestLink = document.getElementById('manage-link-cuestionario');
                        if (cuestLink) {
                            cuestLink.href = data.cuestionario_show_url || data.cuestionario_create_url || '#';
                            cuestLink.textContent = data.cuestionario_show_url ? 'Ver / responder cuestionario' : 'Crear cuestionario';
                        }
                        const verDescLink = document.getElementById('manage-link-ver-descargos');
                        if (verDescLink) {
                            verDescLink.hidden = !data.ver_descargos_url;
                            verDescLink.href = data.ver_descargos_url || '#';
                        }
                    } else if (stage === 3) {
                        setText('manage-decision-descargos-preview', data.comentarios_descargos || 'Sin observaciones de descargos.');
                        setValue('manage-decision-gh', data.comentarios_gestion_humana);
                        const setChk = (id, checked) => {
                            const el = document.getElementById(id);
                            if (el) el.checked = Boolean(checked);
                        };
                        setChk('manage-chk-compromiso', Number(data.compromiso) === 1);
                        setChk('manage-chk-llamado', Number(data.llamado_atencion) === 1);
                        setChk('manage-chk-sancion', Number(data.sancion) === 1);
                        setChk('manage-chk-suspencion', Number(data.suspencion) === 1);
                        setChk('manage-chk-sin-sancion', Number(data.suspencion) === 5);
                        setChk('manage-chk-terminacion', Number(data.terminacion_contrato) === 1);
                    } else if (stage === 4) {
                        setText('manage-apelar-acciones-preview', formatAcciones(data));
                        if (apeloSi && apeloNo) {
                            apeloSi.checked = Number(data.apelo) === 1;
                            apeloNo.checked = Number(data.apelo) !== 1;
                        }
                        setValue('manage-comentario-apelacion', data.comentario_apelacion);
                        syncApeloWrap();
                    } else if (stage === 5) {
                        setText('manage-respuesta-apelacion-preview', data.comentario_apelacion || 'Sin comentarios de apelación.');
                        if (respondioSi && respondioNo) {
                            respondioSi.checked = true;
                            respondioNo.checked = false;
                        }
                        setValue('manage-respuesta-apelacion', data.respuesta_apelacion);
                        syncRespuestaWrap();
                    }
                };

                if (currentViewData && manageDialog?.hasAttribute('data-auto-open')) {
                    fillManage(currentViewData);
                }

                // Autocompletado de empleado por documento en el modal de creación
                const createDocInput = document.getElementById('create-documento');
                const createLookupBtn = document.querySelector('[data-lookup-btn="create"]');
                const createLookupStatus = document.getElementById('create-lookup-status');

                const lookupEmpleado = async () => {
                    const documento = (createDocInput?.value || '').trim();
                    if (!documento) return;

                    if (createLookupStatus) {
                        createLookupStatus.textContent = 'Buscando trabajador...';
                        createLookupStatus.style.color = '';
                    }

                    try {
                        const response = await fetch(`/buscar-empleado/${encodeURIComponent(documento)}`);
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
                        } else {
                            if (createLookupStatus) {
                                createLookupStatus.textContent = 'No existe un empleado con ese documento. Regístralo primero en Empleados.';
                                createLookupStatus.style.color = '#b91c1c';
                            }
                        }
                    } catch (error) {
                        if (createLookupStatus) {
                            createLookupStatus.textContent = 'No se pudo consultar el empleado.';
                            createLookupStatus.style.color = '#b91c1c';
                        }
                    }
                };

                createDocInput?.addEventListener('change', lookupEmpleado);
                createLookupBtn?.addEventListener('click', lookupEmpleado);

                document.addEventListener('click', (event) => {
                    const printDocumentsButton = event.target.closest('[data-print-documents]');
                    if (printDocumentsButton) {
                        openPrintDocuments(parseJsonAttr(printDocumentsButton.dataset.record));
                        return;
                    }

                    const printCurrentButton = event.target.closest('[data-print-current]');
                    if (printCurrentButton && currentViewData) {
                        viewDialog?.close();
                        openPrintDocuments(currentViewData);
                        return;
                    }

                    const toggleCasesBtn = event.target.closest('[data-toggle-cases]');
                    if (toggleCasesBtn) {
                        const key = toggleCasesBtn.dataset.toggleCases;
                        const row = document.getElementById(`cases-${key}`);
                        if (row) {
                            const willOpen = row.hidden;
                            row.hidden = !willOpen;
                            document.querySelectorAll(`[data-toggle-cases="${key}"]`).forEach((btn) => {
                                btn.setAttribute('aria-expanded', String(willOpen));
                            });
                        }
                        return;
                    }

                    const workerLlamadosBtn = event.target.closest('[data-view-llamados-worker]');
                    if (workerLlamadosBtn) {
                        const data = parseJsonAttr(workerLlamadosBtn.dataset.llamados);
                        setText('llamados-worker-name', data.trabajador);
                        setText('llamados-worker-doc', data.documento ? `Cédula ${data.documento}` : '—');
                        const avatar = document.getElementById('llamados-worker-avatar');
                        if (avatar) {
                            avatar.textContent = (data.trabajador || 'L').trim().split(/\s+/).slice(0, 2).map((p) => p.charAt(0).toUpperCase()).join('') || 'L';
                        }
                        const link = document.getElementById('llamados-worker-link');
                        if (link && data.search_url) link.href = data.search_url;

                        const tbody = document.getElementById('llamados-worker-tbody');
                        if (tbody) {
                            tbody.replaceChildren();
                            (data.items || []).forEach((item) => {
                                const tr = document.createElement('tr');
                                const cells = [
                                    `#${item.codigo || '—'}`,
                                    item.clase_falta || '—',
                                    item.asunto || '—',
                                    item.fecha || '—',
                                    item.estado || '—',
                                ];
                                cells.forEach((text) => {
                                    const td = document.createElement('td');
                                    td.textContent = text;
                                    tr.appendChild(td);
                                });
                                const pdfTd = document.createElement('td');
                                const pdfA = document.createElement('a');
                                pdfA.href = item.pdf_url || '#';
                                pdfA.target = '_blank';
                                pdfA.rel = 'noopener';
                                pdfA.className = 'table-doc-link';
                                pdfA.textContent = 'PDF';
                                pdfTd.appendChild(pdfA);
                                tr.appendChild(pdfTd);
                                tbody.appendChild(tr);
                            });
                        }
                        openDialog(workerLlamadosDialog);
                        return;
                    }

                    const viewButton = event.target.closest('[data-view-falta]');
                    if (viewButton) {
                        currentViewData = parseJsonAttr(viewButton.dataset.record);
                        fillView(currentViewData);
                        openDialog(viewDialog);
                        return;
                    }

                    const manageButton = event.target.closest('[data-manage-falta]');
                    if (manageButton) {
                        currentViewData = parseJsonAttr(manageButton.dataset.record);
                        fillManage(currentViewData);
                        openDialog(manageDialog);
                        return;
                    }

                    const viewManageBtn = event.target.closest('[data-view-manage]');
                    if (viewManageBtn && currentViewData) {
                        viewDialog?.close();
                        fillManage(currentViewData);
                        openDialog(manageDialog);
                        return;
                    }

                    const viewEditBtn = event.target.closest('[data-view-edit]');
                    if (viewEditBtn && currentViewData) {
                        viewDialog?.close();
                        fillEdit(currentViewData);
                        openDialog(editDialog);
                        document.getElementById('edit-trabajador')?.focus();
                        return;
                    }

                    const editButton = event.target.closest('[data-edit-falta]');
                    if (editButton) {
                        currentViewData = parseJsonAttr(editButton.dataset.record);
                        fillEdit(currentViewData);
                        openDialog(editDialog);
                        document.getElementById('edit-trabajador')?.focus();
                        return;
                    }

                    const deleteButton = event.target.closest('[data-delete-falta]');
                    if (deleteButton) {
                        const data = parseJsonAttr(deleteButton.dataset.falta);
                        if (deleteForm) {
                            deleteForm.action = deleteTemplate.replace('__ID__', data.id || '');
                            setText('delete-falta-trabajador', data.nombre_trabajador);
                            setText('delete-falta-documento', data.numero_documento_trabajador ? `Documento ${data.numero_documento_trabajador} · #${data.codigo || '—'}` : '—');
                            openDialog(deleteDialog);
                        }
                    }
                });
            })();
        </script>
    @endpush
</x-app-layout>
