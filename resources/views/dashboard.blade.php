@php
    $user = Auth::user();
    $roleId = (int) ($user->role_id ?? 0);
    $roleName = $user->role->nombre ?? 'Usuario';
    $fechaHoy = ucfirst(\Carbon\Carbon::now()->locale('es')->translatedFormat('l, j \d\e F'));

    $canRevision = in_array($roleId, [1, 2, 3, 4, 5, 9, 10, 11, 12, 13], true);
    $canFaltas = in_array($roleId, [1, 2, 7, 9, 10, 11, 12, 13], true);
    $canLlamados = in_array($roleId, [1, 2, 7, 9, 10, 11, 12, 13], true);
    $canPersonal = in_array($roleId, [1, 2, 12], true);
    $canGestacion = in_array($roleId, [1, 12], true);

    // Ruta de bandeja pendiente según rol
    $pendingRevisionRoute = match (true) {
        $roleId === 2 => route('revision_desempeno.index', ['etapa' => 'gh']),
        in_array($roleId, [3, 11, 13], true) => route('revision_desempeno.index', ['etapa' => 'sst']),
        in_array($roleId, [4, 10], true) => route('revision_desempeno.index', ['etapa' => 'jefe']),
        $roleId === 5 => route('revision_desempeno.index', ['etapa' => 'gerencia']),
        default => route('revision_desempeno.index'),
    };
@endphp

<x-app-layout title="Panel General | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/dashboard-modern.css') }}?v={{ filemtime(public_path('css/dashboard-modern.css')) }}">
    @endpush

    <x-appbar section="Talento Humano" title="Panel General | Revisión de Desempeño" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-dashboard">
            {{-- HERO CORPORATIVO --}}
            <section class="corp-hero" aria-labelledby="dashboard-hero-title">
                <div class="corp-hero-grid">
                    <div>
                        <span class="corp-hero-badge">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2L2 7l10 5 10-5-10-5z" />
                                <path d="M2 17l10 5 10-5" />
                                <path d="M2 12l10 5 10-5" />
                            </svg>
                            <span>Gestión Corporativa · Palmas Oleaginosas Bucarelia S.A.S.</span>
                        </span>

                        <h1 id="dashboard-hero-title" class="corp-hero-title">
                            ¿Qué deseas gestionar hoy?
                        </h1>

                        <p class="corp-hero-subtitle">
                            Bienvenido, {{ $user->name ?? 'Usuario' }}. Accede de forma directa a las evaluaciones de desempeño, procesos disciplinarios y administración de talento humano.
                        </p>
                    </div>

                    <div class="corp-hero-controls">
                        <div class="corp-hero-chips">
                            <span class="corp-hero-chip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" />
                                    <line x1="16" y1="2" x2="16" y2="6" />
                                    <line x1="8" y1="2" x2="8" y2="6" />
                                    <line x1="3" y1="10" x2="21" y2="10" />
                                </svg>
                                <span>{{ $fechaHoy }}</span>
                            </span>

                            <span class="corp-hero-chip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                                <span>{{ $roleName }}</span>
                            </span>
                        </div>

                        <search class="hero-search">
                            <div class="hero-search-box">
                                <svg class="hero-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8" />
                                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                </svg>
                                <input
                                    id="dashboard-search"
                                    type="search"
                                    class="hero-search-input"
                                    placeholder="Buscar módulo o acción (revisiones, faltas, empleados...)"
                                    aria-label="Buscar módulo o acción"
                                    autocomplete="off"
                                    spellcheck="false"
                                >
                                <button
                                    id="dashboard-search-clear"
                                    type="button"
                                    class="hero-search-clear"
                                    aria-label="Limpiar búsqueda"
                                    hidden
                                >
                                    ×
                                </button>
                            </div>
                        </search>
                    </div>
                </div>
            </section>

            {{-- ACCESOS RÁPIDOS --}}
            <section id="quick-access-section" class="corp-section" aria-labelledby="quick-access-heading">
                <div class="corp-section-header">
                    <h2 id="quick-access-heading" class="corp-section-title">Accesos Rápidos</h2>
                    <p class="corp-section-meta">Consulta inmediata de uso diario</p>
                </div>

                <div class="corp-quick-grid">
                    @if ($canPersonal)
                        <a href="{{ route('revision_desempeno.create') }}" class="corp-quick-card" data-quick-card data-search-terms="nueva revision desempeno crear evaluacion">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 5v14" />
                                    <path d="M5 12h14" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Nueva Revisión</span>
                        </a>
                    @endif

                    @if ($canRevision)
                        <a href="{{ $pendingRevisionRoute }}" class="corp-quick-card" data-quick-card data-search-terms="pendientes revisiones gh sst jefe gerencia evaluar">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="8" y="2" width="8" height="4" rx="1" />
                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                    <path d="m9 14 2 2 4-4" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Pendientes Revisión</span>
                        </a>
                    @endif

                    @if ($canFaltas)
                        <a href="{{ route('faltas_disciplinarias.create') }}" class="corp-quick-card" data-quick-card data-search-terms="reportar falta disciplinaria descargos proceso">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                                    <line x1="12" y1="9" x2="12" y2="13" />
                                    <line x1="12" y1="17" x2="12.01" y2="17" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Reportar Falta</span>
                        </a>
                    @endif

                    @if ($canLlamados)
                        <a href="{{ route('llamados_atencion.create') }}" class="corp-quick-card" data-quick-card data-search-terms="nuevo llamado atencion recordatorio">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Llamado de Atención</span>
                        </a>
                    @endif

                    @if ($canPersonal)
                        <a href="{{ route('empleados.index') }}" class="corp-quick-card" data-quick-card data-search-terms="empleados colaboradores trabajadores cedula">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Empleados</span>
                        </a>
                    @endif

                    @if ($canGestacion)
                        <a href="{{ route('gestacion.index') }}" class="corp-quick-card" data-quick-card data-search-terms="zona gestacion embarazo licencia maternidad">
                            <span class="corp-quick-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 21s-7-4.35-9-9.5C1.5 7.7 4.2 4 8 4c2 0 3.4 1 4 2.2C12.6 5 14 4 16 4c3.8 0 6.5 3.7 5 7.5C19 16.65 12 21 12 21z" />
                                </svg>
                            </span>
                            <span class="corp-quick-label">Zona Gestación</span>
                        </a>
                    @endif
                </div>
            </section>

            {{-- MÓDULOS DE GESTIÓN --}}
            <section class="corp-section" aria-labelledby="modules-heading">
                <div class="corp-section-header">
                    <h2 id="modules-heading" class="corp-section-title">Módulos de Gestión</h2>
                    <p id="modules-count-label" class="corp-section-meta" role="status"></p>
                </div>

                <div class="corp-modules-grid">
                    @if ($canRevision)
                        <article class="corp-module-card" data-module-card data-search-terms="revision desempeno evaluacion gh sst jefe gerencia reporte filtros movimientos">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="8" y="2" width="8" height="4" rx="1" />
                                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                            <path d="m9 14 2 2 4-4" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Revisión de Desempeño</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--emerald">Activo</span>
                            </header>

                            <ul class="module-links-list">
                                @if ($canPersonal)
                                    <li>
                                        <a href="{{ route('revision_desempeno.index') }}" class="module-action-link">
                                            <span>Ver todas las revisiones</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('revision_desempeno.create') }}" class="module-action-link">
                                            <span>Crear nueva revisión</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                @endif

                                <li>
                                    <a href="{{ $pendingRevisionRoute }}" class="module-action-link">
                                        <span>Bandeja de pendientes</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>

                                @if ($canPersonal)
                                    <li>
                                        <a href="{{ route('revision_desempeno.reporte') }}" class="module-action-link">
                                            <span>Búsqueda y reportes PDF</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                @endif
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('revision_desempeno.index') }}" class="module-hub-link">
                                    <span>Abrir bandeja del módulo</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>
                    @endif

                    @if ($canFaltas)
                        <article class="corp-module-card" data-module-card data-search-terms="faltas disciplinarias descargos cuestionarios apelacion sancion reporte">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                                            <line x1="12" y1="9" x2="12" y2="13" />
                                            <line x1="12" y1="17" x2="12.01" y2="17" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Faltas Disciplinarias</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--amber">Procesos</span>
                            </header>

                            <ul class="module-links-list">
                                <li>
                                    <a href="{{ route('faltas_disciplinarias.create') }}" class="module-action-link">
                                        <span>Registrar nueva falta</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                @if (in_array($roleId, [1, 2], true))
                                    <li>
                                        <a href="{{ route('faltas_disciplinarias.index') }}" class="module-action-link">
                                            <span>Por gestionar</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('faltas_disciplinarias.enDescargos') }}" class="module-action-link">
                                            <span>En descargos</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('faltas.reporte') }}" class="module-action-link">
                                            <span>Búsqueda y reportes PDF</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                @endif
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('FaltasDisciplinarias') }}" class="module-hub-link">
                                    <span>Abrir zona disciplinaria</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>
                    @endif

                    @if ($canLlamados)
                        <article class="corp-module-card" data-module-card data-search-terms="llamados atencion recordatorios recibido importar csv historial">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Llamados y Recordatorios</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--sky">Control</span>
                            </header>

                            <ul class="module-links-list">
                                <li>
                                    <a href="{{ route('llamados_atencion.create') }}" class="module-action-link">
                                        <span>Crear llamado de atención</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                @if (in_array($roleId, [1, 2], true))
                                    <li>
                                        <a href="{{ route('llamados_atencion.index') }}" class="module-action-link">
                                            <span>Listado de llamados</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('llamados_atencion.buscar') }}" class="module-action-link">
                                            <span>Buscar por trabajador</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('llamados.reporte') }}" class="module-action-link">
                                            <span>Búsqueda y reportes PDF</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                @endif
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('llamados_atencion.index') }}" class="module-hub-link">
                                    <span>Ver llamados y recordatorios</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>
                    @endif

                    @if ($canPersonal)
                        <article class="corp-module-card" data-module-card data-search-terms="empleados colaboradores usuarios perfil rol importar">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Colaboradores y Empleados</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--emerald">Personal</span>
                            </header>

                            <ul class="module-links-list">
                                <li>
                                    <a href="{{ route('empleados.index') }}" class="module-action-link">
                                        <span>Ver empleados</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('empleados.create') }}" class="module-action-link">
                                        <span>Registrar nuevo empleado</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('empleado.perfil') }}" class="module-action-link">
                                        <span>Mi perfil laboral</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('usuarios.index') }}" class="module-action-link">
                                        <span>Colaboradores</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('EmpleadosColaboradores') }}" class="module-hub-link">
                                    <span>Abrir gestión de personal</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>

                        <article class="corp-module-card" data-module-card data-search-terms="otrosi novedades contrato prorrogas inasistencias suspensiones">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                            <polyline points="14 2 14 8 20 8" />
                                            <line x1="16" y1="13" x2="8" y2="13" />
                                            <line x1="16" y1="17" x2="8" y2="17" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Contratos y Novedades</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--teal">Contratos</span>
                            </header>

                            <ul class="module-links-list">
                                <li>
                                    <a href="{{ route('otrosis.index') }}" class="module-action-link">
                                        <span>Listado de Otrosí</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                @if ($canGestacion)
                                    <li>
                                        <a href="{{ route('novedades_contrato.index') }}" class="module-action-link">
                                            <span>Novedades de contrato</span>
                                            <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <a href="{{ route('prorrogas.index') }}" class="module-action-link">
                                        <span>Prórrogas</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('inasistencias.index') }}" class="module-action-link">
                                        <span>Inasistencias y ausencias</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('suspensiones.index') }}" class="module-hub-link">
                                    <span>Ver suspensiones</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>
                    @endif

                    @if ($canGestacion)
                        <article class="corp-module-card" data-module-card data-search-terms="zona gestacion maternidad embarazo licencia">
                            <header class="module-card-header">
                                <div class="module-card-title-wrap">
                                    <span class="module-card-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 21s-7-4.35-9-9.5C1.5 7.7 4.2 4 8 4c2 0 3.4 1 4 2.2C12.6 5 14 4 16 4c3.8 0 6.5 3.7 5 7.5C19 16.65 12 21 12 21z" />
                                        </svg>
                                    </span>
                                    <h3 class="module-card-title">Zona de Gestación</h3>
                                </div>
                                <span class="module-status-pill module-status-pill--emerald">Bienestar</span>
                            </header>

                            <ul class="module-links-list">
                                <li>
                                    <a href="{{ route('gestacion.index') }}" class="module-action-link">
                                        <span>Ver registros activos</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('gestacion.create') }}" class="module-action-link">
                                        <span>Registrar nuevo estado</span>
                                        <svg class="module-action-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                                    </a>
                                </li>
                            </ul>

                            <footer class="module-card-footer">
                                <a href="{{ route('gestacion.index') }}" class="module-hub-link">
                                    <span>Ir a Zona Gestación</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </footer>
                        </article>
                    @endif
                </div>

                <div id="dashboard-empty-state" class="dashboard-empty-state" role="status" aria-live="polite" hidden>
                    <p>No se encontraron módulos ni accesos que coincidan con tu búsqueda.</p>
                    <button id="dashboard-reset-search" type="button" class="dashboard-reset-btn">
                        Mostrar todos los módulos
                    </button>
                </div>
            </section>
        </div>
    </div>

    <x-footer :legacy-styles="false" />

    @push('scripts')
        <script src="{{ asset('js/dashboard-modern.js') }}?v={{ filemtime(public_path('js/dashboard-modern.js')) }}" defer></script>
    @endpush
</x-app-layout>
