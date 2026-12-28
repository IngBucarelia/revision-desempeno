@php
    $resolvedJefe = $jefeNombre ?? 'No asignado';
    $usuarioFirma = $usuario->firma ?? null;
    $openSignatureTab = session('success') || $errors->has('firma');
    $llamadosCount = $llamados->count();
    $faltasCount = $faltas->count();
    $suspencionesCount = $suspenciones->count();
    $inasistenciasCount = $sanciones->count();
@endphp

<x-app-layout title="Mi Perfil Laboral | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
    @endpush

    <x-appbar section="Personal" title="Mi Perfil Laboral" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO PERFIL LABORAL LIQUID GLASS --}}
            <section class="module-hero" aria-labelledby="perfil-hero-title">
                <div class="module-hero-copy">
                    <h1 id="perfil-hero-title" class="module-hero-title">{{ $empleado->nombre }}</h1>
                    <p class="module-hero-subtitle">
                        {{ $empleado->labor ?: 'Colaborador' }} · {{ $empleado->rol ?: 'Rol no asignado' }}
                    </p>

                    <div class="module-hero-meta">
                        <span class="module-hero-chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                <path d="M7 9h5" />
                                <path d="M7 13h10" />
                            </svg>
                            <span>Código / Cédula: {{ $empleado->codigo }}</span>
                        </span>

                        <span class="module-hero-chip">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                            </svg>
                            <span>Contrato N.° {{ $empleado->numero_contrato ?: 'N/A' }}</span>
                        </span>
                    </div>
                </div>
            </section>

            {{-- RESUMEN DE HISTORIAL LABORAL --}}
            <section class="module-stats-grid" aria-label="Resumen de historial laboral">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Llamados de atención</p>
                        <p class="module-stat-value">{{ $llamadosCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Faltas disciplinarias</p>
                        <p class="module-stat-value">{{ $faltasCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Suspensiones</p>
                        <p class="module-stat-value">{{ $suspencionesCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Inasistencias</p>
                        <p class="module-stat-value">{{ $inasistenciasCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                        </svg>
                    </span>
                </article>
            </section>

            {{-- PANEL PRINCIPAL CON PESTAÑAS --}}
            <section class="module-panel module-tabs" data-module-tabs aria-label="Detalle del perfil laboral">
                <div class="module-tablist" focusgroup="tablist nomemory" aria-label="Secciones de Mi Perfil">
                    <button type="button" id="tab-info" class="module-tab" aria-selected="{{ $openSignatureTab ? 'false' : 'true' }}" @if (! $openSignatureTab) focusgroupstart @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                        <span>Información Personal</span>
                    </button>

                    <button type="button" id="tab-firma" class="module-tab" aria-selected="{{ $openSignatureTab ? 'true' : 'false' }}" @if ($openSignatureTab) focusgroupstart @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9" />
                            <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                        </svg>
                        <span>Mi Firma</span>
                    </button>

                    <button type="button" id="tab-llamados" class="module-tab" aria-selected="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span>Llamados de Atención</span>
                        <span class="module-tab-badge">{{ $llamadosCount }}</span>
                    </button>

                    <button type="button" id="tab-faltas" class="module-tab" aria-selected="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                        <span>Faltas Disciplinarias</span>
                        <span class="module-tab-badge">{{ $faltasCount }}</span>
                    </button>

                    <button type="button" id="tab-suspensiones" class="module-tab" aria-selected="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                        </svg>
                        <span>Suspensiones</span>
                        <span class="module-tab-badge">{{ $suspencionesCount }}</span>
                    </button>

                    <button type="button" id="tab-inasistencias" class="module-tab" aria-selected="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <line x1="16" y1="2" x2="16" y2="6" />
                            <line x1="8" y1="2" x2="8" y2="6" />
                            <line x1="3" y1="10" x2="21" y2="10" />
                        </svg>
                        <span>Inasistencias</span>
                        <span class="module-tab-badge">{{ $inasistenciasCount }}</span>
                    </button>
                </div>

                <div class="module-tabpanels">
                    {{-- PANEL 1: INFORMACIÓN PERSONAL --}}
                    <div id="panel-info" role="tabpanel" aria-labelledby="tab-info" tabindex="0" @if ($openSignatureTab) hidden="until-found" @endif>
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Información Personal y Contractual</h2>
                                <p class="module-tabpanel-meta">Datos registrados en nómina y evaluación</p>
                            </div>

                            <div class="profile-sections-grid">
                                <article class="profile-group-card">
                                    <h3 class="profile-group-title">Identificación y Contacto</h3>
                                    <dl class="profile-dl">
                                        <div class="profile-fact-item">
                                            <dt>Código / Cédula</dt>
                                            <dd class="table-mono">{{ $empleado->codigo ?: 'No registrado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Nombre completo</dt>
                                            <dd>{{ $empleado->nombre ?: 'No registrado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Correo electrónico</dt>
                                            <dd>{{ $empleado->correo ?: 'No registrado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Teléfono</dt>
                                            <dd class="table-mono">{{ $empleado->telefono ?: 'No registrado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Estado civil</dt>
                                            <dd>{{ $empleado->estado_civil ?: 'No registrado' }}</dd>
                                        </div>
                                    </dl>
                                </article>

                                <article class="profile-group-card">
                                    <h3 class="profile-group-title">Información Contractual y Cargo</h3>
                                    <dl class="profile-dl">
                                        <div class="profile-fact-item">
                                            <dt>Labor / Cargo</dt>
                                            <dd>{{ $empleado->labor ?: 'No registrado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Rol</dt>
                                            <dd>{{ $empleado->rol ?: 'No asignado' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Número de contrato</dt>
                                            <dd class="table-mono">{{ $empleado->numero_contrato ?: 'N/A' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Fecha de ingreso</dt>
                                            <dd class="table-mono">{{ $empleado->fecha_ingreso ?: 'N/A' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Periodo de prueba</dt>
                                            <dd class="table-mono">{{ $empleado->periodo_prueba ?: 'N/A' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Fecha de terminación</dt>
                                            <dd class="table-mono">{{ $empleado->fecha_terminacion ?? 'N/A' }}</dd>
                                        </div>
                                        <div class="profile-fact-item">
                                            <dt>Jefe inmediato</dt>
                                            <dd>{{ $resolvedJefe }}</dd>
                                        </div>
                                    </dl>
                                </article>
                            </div>
                        </div>
                    </div>

                    {{-- PANEL FIRMA DIGITAL --}}
                    <div id="panel-firma" role="tabpanel" aria-labelledby="tab-firma" @if (! $openSignatureTab) hidden="until-found" @endif>
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Firma digital</h2>
                                <p class="module-tabpanel-meta">Imagen utilizada en documentos que requieren tu firma</p>
                            </div>

                            @if (session('success'))
                                <div class="profile-signature-alert" role="status">{{ session('success') }}</div>
                            @endif

                            @if ($errors->any())
                                <div class="profile-signature-alert profile-signature-alert--error" role="alert">
                                    @foreach ($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <article class="profile-group-card profile-signature-card">
                                <h3 class="profile-group-title">Firma actual</h3>

                                <div class="signature-preview-wrap">
                                    @if ($usuarioFirma)
                                        <img
                                            id="profile-signature-preview"
                                            src="{{ asset($usuarioFirma) }}"
                                            alt="Firma registrada de {{ $usuario->name }}"
                                        >
                                    @else
                                        <span id="profile-signature-empty">Sin firma registrada</span>
                                        <img id="profile-signature-preview" src="" alt="Vista previa de la nueva firma" hidden>
                                    @endif
                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('empleado.perfil.signature') }}"
                                    enctype="multipart/form-data"
                                    class="profile-signature-form"
                                >
                                    @csrf
                                    <div class="corp-field">
                                        <label for="profile-firma" class="corp-label">
                                            {{ $usuarioFirma ? 'Cambiar firma' : 'Subir firma' }}
                                            <span aria-hidden="true">*</span>
                                        </label>
                                        <p class="corp-hint">JPG o PNG, máximo 2 MB.</p>
                                        <input
                                            id="profile-firma"
                                            type="file"
                                            name="firma"
                                            class="corp-input corp-input--file"
                                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                            required
                                        >
                                    </div>
                                    <button type="submit" class="corp-btn corp-btn--primary">
                                        {{ $usuarioFirma ? 'Guardar nueva firma' : 'Subir firma' }}
                                    </button>
                                </form>
                            </article>
                        </div>
                    </div>

                    {{-- PANEL 2: LLAMADOS DE ATENCIÓN --}}
                    <div id="panel-llamados" role="tabpanel" aria-labelledby="tab-llamados" hidden="until-found">
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Historial de Llamados de Atención</h2>
                                <p class="module-tabpanel-meta">{{ $llamadosCount }} {{ $llamadosCount === 1 ? 'registro' : 'registros' }}</p>
                            </div>

                            @if ($llamados->isNotEmpty())
                                <div tabindex="0" role="region" aria-labelledby="llamados-table-caption" class="module-table-wrapper">
                                    <table
                                        class="module-table"
                                        style="--col-label-2: 'Fecha notificación'; --col-label-3: 'Fecha falta'; --col-label-4: 'Observaciones'; --col-label-5: 'Descripción'; --col-label-6: 'Adjunto';"
                                    >
                                        <caption id="llamados-table-caption" class="visually-hidden">
                                            Llamados de atención del colaborador
                                        </caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">Asunto</th>
                                                <th scope="col">Fecha notificación</th>
                                                <th scope="col">Fecha falta</th>
                                                <th scope="col">Observaciones</th>
                                                <th scope="col">Descripción</th>
                                                <th scope="col">Adjunto</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($llamados as $llamado)
                                                <tr>
                                                    <th scope="row">{{ $llamado->asunto ?: 'Sin asunto' }}</th>
                                                    <td class="table-mono">{{ $llamado->fecha_notificacion ?: '—' }}</td>
                                                    <td class="table-mono">{{ $llamado->fecha_falta ?: '—' }}</td>
                                                    <td class="table-cell-wrap">{{ $llamado->observaciones ?: '—' }}</td>
                                                    <td class="table-cell-wrap">{{ $llamado->descripcion_falta ?: '—' }}</td>
                                                    <td class="table-actions-cell">
                                                        @if (! empty($llamado->pdf_evidencia))
                                                            <a href="{{ $llamado->pdf_evidencia }}" target="_blank" rel="noopener noreferrer" class="table-doc-link">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                                                    <polyline points="14 2 14 8 20 8" />
                                                                </svg>
                                                                <span>Ver documento</span>
                                                            </a>
                                                        @else
                                                            <span class="table-pill table-pill--slate">Sin archivo</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="module-empty-state">
                                    <p>No hay llamados de atención registrados para este colaborador.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- PANEL 3: FALTAS DISCIPLINARIAS --}}
                    <div id="panel-faltas" role="tabpanel" aria-labelledby="tab-faltas" hidden="until-found">
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Historial de Faltas Disciplinarias</h2>
                                <p class="module-tabpanel-meta">{{ $faltasCount }} {{ $faltasCount === 1 ? 'registro' : 'registros' }}</p>
                            </div>

                            @if ($faltas->isNotEmpty())
                                <div tabindex="0" role="region" aria-labelledby="faltas-table-caption" class="module-table-wrapper">
                                    <table
                                        class="module-table"
                                        style="--col-label-2: 'Tipo de falta'; --col-label-3: 'Fecha reporte'; --col-label-4: 'Descripción'; --col-label-5: 'Evidencias'; --col-label-6: 'Adjunto';"
                                    >
                                        <caption id="faltas-table-caption" class="visually-hidden">
                                            Faltas disciplinarias del colaborador
                                        </caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">Clase de falta</th>
                                                <th scope="col">Tipo de falta</th>
                                                <th scope="col">Fecha reporte</th>
                                                <th scope="col">Descripción</th>
                                                <th scope="col">Evidencias</th>
                                                <th scope="col">Adjunto</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($faltas as $falta)
                                                <tr>
                                                    <th scope="row">
                                                        <span class="table-pill table-pill--amber">{{ $falta->clase_falta ?: 'No definida' }}</span>
                                                    </th>
                                                    <td>
                                                        <span class="table-pill table-pill--slate">{{ $falta->tipo_falta ?: '—' }}</span>
                                                    </td>
                                                    <td class="table-mono">{{ $falta->fecha_reporte ?: '—' }}</td>
                                                    <td class="table-cell-wrap">{{ $falta->descripcion_falta ?: '—' }}</td>
                                                    <td class="table-cell-wrap">{{ $falta->evidencias_adicionales ?: '—' }}</td>
                                                    <td class="table-actions-cell">
                                                        @if (! empty($falta->pdf_evidencia))
                                                            <a href="{{ $falta->pdf_evidencia }}" target="_blank" rel="noopener noreferrer" class="table-doc-link">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                                                    <polyline points="14 2 14 8 20 8" />
                                                                </svg>
                                                                <span>Ver documento</span>
                                                            </a>
                                                        @else
                                                            <span class="table-pill table-pill--slate">Sin archivo</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="module-empty-state">
                                    <p>No hay faltas disciplinarias registradas.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- PANEL 4: SUSPENSIONES --}}
                    <div id="panel-suspensiones" role="tabpanel" aria-labelledby="tab-suspensiones" hidden="until-found">
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Historial de Suspensiones</h2>
                                <p class="module-tabpanel-meta">{{ $suspencionesCount }} {{ $suspencionesCount === 1 ? 'registro' : 'registros' }}</p>
                            </div>

                            @if ($suspenciones->isNotEmpty())
                                <div tabindex="0" role="region" aria-labelledby="suspensiones-table-caption" class="module-table-wrapper">
                                    <table
                                        class="module-table"
                                        style="--col-label-2: 'Fecha fin'; --col-label-3: 'Total de días';"
                                    >
                                        <caption id="suspensiones-table-caption" class="visually-hidden">
                                            Suspensiones del colaborador
                                        </caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">Fecha inicio</th>
                                                <th scope="col">Fecha fin</th>
                                                <th scope="col">Total de días</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($suspenciones as $suspension)
                                                <tr>
                                                    <th scope="row" class="table-mono">{{ $suspension->fecha_inicio ?: '—' }}</th>
                                                    <td class="table-mono">{{ $suspension->fecha_fin ?: '—' }}</td>
                                                    <td class="table-actions-cell">
                                                        <span class="table-pill table-pill--amber table-mono">{{ $suspension->total_dias ?? 0 }} días</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="module-empty-state">
                                    <p>No hay suspensiones registradas.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- PANEL 5: INASISTENCIAS --}}
                    <div id="panel-inasistencias" role="tabpanel" aria-labelledby="tab-inasistencias" hidden="until-found">
                        <div class="module-tabpanel-inner">
                            <div class="module-tabpanel-header">
                                <h2 class="module-tabpanel-title">Historial de Inasistencias</h2>
                                <p class="module-tabpanel-meta">{{ $inasistenciasCount }} {{ $inasistenciasCount === 1 ? 'registro' : 'registros' }}</p>
                            </div>

                            @if ($sanciones->isNotEmpty())
                                <div tabindex="0" role="region" aria-labelledby="inasistencias-table-caption" class="module-table-wrapper">
                                    <table
                                        class="module-table"
                                        style="--col-label-2: 'Fecha fin'; --col-label-3: 'Total de días';"
                                    >
                                        <caption id="inasistencias-table-caption" class="visually-hidden">
                                            Inasistencias del colaborador
                                        </caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">Fecha inicio</th>
                                                <th scope="col">Fecha fin</th>
                                                <th scope="col">Total de días</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($sanciones as $inasistencia)
                                                <tr>
                                                    <th scope="row" class="table-mono">{{ $inasistencia->fecha_inicio ?: '—' }}</th>
                                                    <td class="table-mono">{{ $inasistencia->fecha_fin ?: '—' }}</td>
                                                    <td class="table-actions-cell">
                                                        <span class="table-pill table-pill--sky table-mono">{{ $inasistencia->total_dias ?? 0 }} días</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="module-empty-state">
                                    <p>No hay inasistencias registradas.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/module-crud.js') }}?v={{ filemtime(public_path('js/module-crud.js')) }}" defer></script>
        <script>
            document.addEventListener('change', (event) => {
                if (event.target.id !== 'profile-firma') return;

                const file = event.target.files?.[0];
                const preview = document.getElementById('profile-signature-preview');
                const empty = document.getElementById('profile-signature-empty');
                if (!file || !preview) return;

                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
                if (empty) empty.hidden = true;
            });
        </script>
    @endpush
</x-app-layout>
