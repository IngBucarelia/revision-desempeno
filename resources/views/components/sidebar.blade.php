@once('app-shell-assets')
    <link rel="stylesheet" href="{{ asset('css/app-shell.css') }}?v={{ filemtime(public_path('css/app-shell.css')) }}">
    <script src="{{ asset('js/app-shell.js') }}?v={{ filemtime(public_path('js/app-shell.js')) }}" defer></script>
@endonce

@php
    $user = Auth::user();
    $roleId = (int) ($user->role_id ?? 0);
    $roleBadge = match ($roleId) {
        1 => 'ADMIN',
        2 => 'GH',
        3 => 'SST',
        4 => 'JEFE',
        5 => 'GERENCIA',
        7 => 'GESTOR',
        default => mb_strtoupper(mb_substr($user->role->nombre ?? 'USER', 0, 8)),
    };

    $canRevision = in_array($roleId, [1, 2, 3, 4, 5, 9, 10, 11, 12, 13], true);
    $canFaltas = in_array($roleId, [1, 2, 7, 9, 10, 11, 12, 13], true);
    $canLlamados = in_array($roleId, [1, 2, 7, 9, 10, 11, 12, 13], true);
    $canGestacion = in_array($roleId, [1, 12], true);
    $canNovedades = in_array($roleId, [1, 12], true);
    $canTalento = in_array($roleId, [1, 2, 12], true);

    $openRevision = request()->routeIs('RevisionDesempeno', 'revision_desempeno.*', 'revision.*');
    $openFaltas = request()->routeIs('FaltasDisciplinarias', 'faltas_disciplinarias.*', 'faltas.*', 'procesos.*', 'cuestionarios.*', 'preguntas.*');
    $openLlamados = request()->routeIs('llamados_atencion.*', 'llamados.*', 'llamado.*');
    $openGestacion = request()->routeIs('gestacion.*');
    $openNovedades = request()->routeIs('novedades_contrato.*', 'novedades.*');
    $openOtrosi = request()->routeIs('otrosis.*', 'otrosi.*');
    $openEmpleados = request()->routeIs('EmpleadosColaboradores', 'empleados.*', 'empleado.*', 'prorrogas.*', 'inasistencias.*', 'suspensiones.*');
@endphp

<div id="sidebar-backdrop" class="sidebar-backdrop" hidden></div>

<aside id="app-sidebar" class="app-sidebar" aria-label="Navegación lateral">
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand-link" title="Ir al Panel General">
            <span class="sidebar-logo-frame">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Palmas Oleaginosas Bucarelia S.A.S."
                    class="sidebar-logo-img"
                    width="6000"
                    height="3375"
                >
            </span>
            <span class="sidebar-logo-mark" aria-hidden="true">B</span>
        </a>

        <span class="sidebar-role-badge">{{ $roleBadge }}</span>

        <button
            id="mobile-drawer-close"
            type="button"
            class="sidebar-drawer-close"
            aria-label="Cerrar menú lateral"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Menú principal">
        <a
            href="{{ route('dashboard') }}"
            class="sidebar-home-link"
            title="Panel General"
            @if (request()->routeIs('dashboard')) aria-current="page" @endif
        >
            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            <span class="sidebar-item-label">Panel General</span>
        </a>

        @if ($canRevision)
            <span class="sidebar-section-label">Operación y Desempeño</span>

            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Revisión de Desempeño"
                    aria-expanded="{{ $openRevision ? 'true' : 'false' }}"
                    aria-controls="nav-group-revision"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="8" y="2" width="8" height="4" rx="1" />
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                            <path d="m9 14 2 2 4-4" />
                        </svg>
                        <span class="sidebar-item-label">Revisión Desempeño</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-revision" class="sidebar-submenu" @if (! $openRevision) hidden @endif>
                    @if (in_array($roleId, [1, 2, 12], true))
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.index') }}" @if (request()->routeIs('revision_desempeno.index')) aria-current="page" @endif>Ver Lista</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.create') }}" @if (request()->routeIs('revision_desempeno.create')) aria-current="page" @endif>Crear Nuevo</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.gh') }}" @if (request()->routeIs('revision_desempeno.lista.gh')) aria-current="page" @endif>Pendientes GH</a></li>
                    @endif

                    @if (in_array($roleId, [1, 3, 11, 12, 13], true))
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.sst') }}" @if (request()->routeIs('revision_desempeno.lista.sst')) aria-current="page" @endif>Pendientes SST</a></li>
                    @endif

                    @if (in_array($roleId, [1, 2, 4, 10, 12, 13], true))
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.jefe') }}" @if (request()->routeIs('revision_desempeno.lista.jefe')) aria-current="page" @endif>Pendientes Jefe</a></li>
                    @endif

                    @if (in_array($roleId, [1, 5, 12], true))
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.gerencia') }}" @if (request()->routeIs('revision_desempeno.lista.gerencia')) aria-current="page" @endif>Revisa Gerencia</a></li>
                    @endif

                    @if (in_array($roleId, [1, 2, 12], true))
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.terminados') }}" @if (request()->routeIs('revision_desempeno.lista.terminados')) aria-current="page" @endif>Sí Cumple</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.lista.terminadosNo') }}" @if (request()->routeIs('revision_desempeno.lista.terminadosNo')) aria-current="page" @endif>No Cumple</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.movimiento_revision') }}" @if (request()->routeIs('revision_desempeno.movimiento_revision')) aria-current="page" @endif>Movimientos</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('revision_desempeno.reporte') }}" @if (request()->routeIs('revision_desempeno.reporte')) aria-current="page" @endif>Búsqueda por Filtros</a></li>
                    @endif

                    @if (in_array($roleId, [1, 2], true))
                        <li>
                            <form action="{{ route('revision.enviar.recordatorios') }}" method="POST" class="sidebar-reminder-form">
                                @csrf
                                <button type="submit" class="sidebar-reminder-btn">
                                    <span>📧 Enviar recordatorio</span>
                                </button>
                            </form>
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        @if ($canFaltas || $canLlamados)
            <span class="sidebar-section-label">Procesos Disciplinarios</span>
        @endif

        @if ($canFaltas)
            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Faltas Disciplinarias"
                    aria-expanded="{{ $openFaltas ? 'true' : 'false' }}"
                    aria-controls="nav-group-faltas"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                        <span class="sidebar-item-label">Faltas Disciplinarias</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-faltas" class="sidebar-submenu" @if (! $openFaltas) hidden @endif>
                    <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.create') }}" @if (request()->routeIs('faltas_disciplinarias.create')) aria-current="page" @endif>Crear Nuevo</a></li>

                    @if (in_array($roleId, [1, 2], true))
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.index') }}" @if (request()->routeIs('faltas_disciplinarias.index')) aria-current="page" @endif>Por Gestionar</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.enDescargos') }}" @if (request()->routeIs('faltas_disciplinarias.enDescargos')) aria-current="page" @endif>En Descargos</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.pordesicion') }}" @if (request()->routeIs('faltas_disciplinarias.pordesicion')) aria-current="page" @endif>Por Tomar Decisión</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.primeraDesicion') }}" @if (request()->routeIs('faltas_disciplinarias.primeraDesicion')) aria-current="page" @endif>Primera Decisión</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.apelacion') }}" @if (request()->routeIs('faltas_disciplinarias.apelacion')) aria-current="page" @endif>En Apelación</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.gestionados') }}" @if (request()->routeIs('faltas_disciplinarias.gestionados')) aria-current="page" @endif>Decisión Final</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.buscar') }}" @if (request()->routeIs('faltas_disciplinarias.buscar')) aria-current="page" @endif>Buscar</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas.reporte') }}" @if (request()->routeIs('faltas.reporte')) aria-current="page" @endif>Búsqueda por Filtros</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('faltas_disciplinarias.movimiento_faltas') }}" @if (request()->routeIs('faltas_disciplinarias.movimiento_faltas')) aria-current="page" @endif>Historial</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('procesos.importar.form') }}" @if (request()->routeIs('procesos.importar.form')) aria-current="page" @endif>Importar CSV</a></li>
                    @endif
                </ul>
            </div>
        @endif

        @if ($canLlamados)
            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Llamados y Recordatorios"
                    aria-expanded="{{ $openLlamados ? 'true' : 'false' }}"
                    aria-controls="nav-group-llamados"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span class="sidebar-item-label">Llamados y Recordatorios</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-llamados" class="sidebar-submenu" @if (! $openLlamados) hidden @endif>
                    <li><a class="sidebar-sublink" href="{{ route('llamados_atencion.create') }}" @if (request()->routeIs('llamados_atencion.create')) aria-current="page" @endif>Crear Nuevo</a></li>

                    @if (in_array($roleId, [1, 2], true))
                        <li><a class="sidebar-sublink" href="{{ route('llamados_atencion.index') }}" @if (request()->routeIs('llamados_atencion.index')) aria-current="page" @endif>Ver Lista</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('llamados_atencion.buscar') }}" @if (request()->routeIs('llamados_atencion.buscar')) aria-current="page" @endif>Buscar</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('llamados.reporte') }}" @if (request()->routeIs('llamados.reporte')) aria-current="page" @endif>Búsqueda por Filtros</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('llamados_atencion.movimiento_llamados') }}" @if (request()->routeIs('llamados_atencion.movimiento_llamados')) aria-current="page" @endif>Historial</a></li>
                        <li><a class="sidebar-sublink" href="{{ route('llamados.importar.form') }}" @if (request()->routeIs('llamados.importar.form')) aria-current="page" @endif>Importar CSV</a></li>
                    @endif
                </ul>
            </div>
        @endif

        @if ($canGestacion || $canNovedades || $canTalento)
            <span class="sidebar-section-label">Talento y Contratos</span>
        @endif

        @if ($canGestacion)
            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Zona Gestación"
                    aria-expanded="{{ $openGestacion ? 'true' : 'false' }}"
                    aria-controls="nav-group-gestacion"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21s-7-4.35-9-9.5C1.5 7.7 4.2 4 8 4c2 0 3.4 1 4 2.2C12.6 5 14 4 16 4c3.8 0 6.5 3.7 5 7.5C19 16.65 12 21 12 21z" />
                        </svg>
                        <span class="sidebar-item-label">Zona Gestación</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-gestacion" class="sidebar-submenu" @if (! $openGestacion) hidden @endif>
                    <li><a class="sidebar-sublink" href="{{ route('gestacion.index') }}" @if (request()->routeIs('gestacion.index')) aria-current="page" @endif>Ver Lista</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('gestacion.create') }}" @if (request()->routeIs('gestacion.create')) aria-current="page" @endif>Registrar</a></li>
                </ul>
            </div>
        @endif

        @if ($canNovedades)
            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Novedades de Contrato"
                    aria-expanded="{{ $openNovedades ? 'true' : 'false' }}"
                    aria-controls="nav-group-novedades"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="16" y1="13" x2="8" y2="13" />
                            <line x1="16" y1="17" x2="8" y2="17" />
                        </svg>
                        <span class="sidebar-item-label">Novedades Contrato</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-novedades" class="sidebar-submenu" @if (! $openNovedades) hidden @endif>
                    <li><a class="sidebar-sublink" href="{{ route('novedades_contrato.index') }}" @if (request()->routeIs('novedades_contrato.index')) aria-current="page" @endif>Ver Lista</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('novedades_contrato.movimiento_novedades') }}" @if (request()->routeIs('novedades_contrato.movimiento_novedades')) aria-current="page" @endif>Movimientos</a></li>
                </ul>
            </div>
        @endif

        @if ($canTalento)
            <div class="sidebar-group">
                <a
                    href="{{ route('otrosis.index') }}"
                    class="sidebar-link"
                    title="Otrosí"
                    @if (request()->routeIs('otrosis.*', 'otrosi.*')) aria-current="page" @endif
                >
                    <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                    </svg>
                    <span class="sidebar-item-label">Otrosí</span>
                </a>
            </div>

            <div class="sidebar-group">
                <button
                    type="button"
                    class="sidebar-group-trigger"
                    title="Empleados"
                    aria-expanded="{{ $openEmpleados ? 'true' : 'false' }}"
                    aria-controls="nav-group-empleados"
                >
                    <span class="sidebar-trigger-main">
                        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="7" width="20" height="14" rx="2" />
                            <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2" />
                        </svg>
                        <span class="sidebar-item-label">Empleados</span>
                    </span>
                    <svg class="sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <ul id="nav-group-empleados" class="sidebar-submenu" @if (! $openEmpleados) hidden @endif>
                    <li><a class="sidebar-sublink" href="{{ route('empleado.perfil') }}" @if (request()->routeIs('empleado.perfil')) aria-current="page" @endif>Mi Perfil</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('empleados.index') }}" @if (request()->routeIs('empleados.index', 'empleados.create', 'empleados.edit')) aria-current="page" @endif>Ver empleados</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('prorrogas.index') }}" @if (request()->routeIs('prorrogas.*')) aria-current="page" @endif>Prórrogas</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('inasistencias.index') }}" @if (request()->routeIs('inasistencias.*')) aria-current="page" @endif>Inasistencias</a></li>
                    <li><a class="sidebar-sublink" href="{{ route('suspensiones.index') }}" @if (request()->routeIs('suspensiones.*')) aria-current="page" @endif>Suspensiones</a></li>
                </ul>
            </div>

            <a
                href="{{ route('usuarios.index') }}"
                class="sidebar-link"
                title="Colaboradores"
                @if (request()->routeIs('usuarios.*', 'register')) aria-current="page" @endif
            >
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <span class="sidebar-item-label">Colaboradores</span>
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <button
            id="sidebar-collapse-btn"
            type="button"
            class="sidebar-collapse-btn"
            aria-expanded="true"
            aria-label="Colapsar menú lateral"
            title="Colapsar o expandir menú"
        >
            <svg class="sidebar-collapse-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="11 17 6 12 11 7" />
                <polyline points="18 17 13 12 18 7" />
            </svg>
            <span class="sidebar-collapse-label">Colapsar</span>
        </button>

        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            @csrf
        </form>

        <button
            type="submit"
            form="logout-form"
            class="sidebar-logout-btn"
            title="Salir del sistema"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <polyline points="16 17 21 12 16 7" />
                <line x1="21" y1="12" x2="9" y2="12" />
            </svg>
            <span class="sidebar-item-label">Salir del Sistema</span>
        </button>
    </div>
</aside>
