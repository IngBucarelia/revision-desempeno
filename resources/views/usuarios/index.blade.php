@php
    $authUserId = (int) Auth::id();
    $totalUsers = $usuarios->count();
    $adminCount = $usuarios->where('role_id', 1)->count();
    $gestionCount = $usuarios->whereIn('role_id', [2, 3, 5, 8, 11, 12, 13])->count();
    $assignedRolesCount = $usuarios->pluck('role_id')->filter()->unique()->count();

    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $createBag = $viewErrors->getBag('create');
    $editBag = $viewErrors->getBag('edit');
    $openCreateModal = $createBag->any();
    $editUserId = session('edit_user_id');
    $openEditModal = $editBag->any() && ! empty($editUserId);
    $editUser = $editUserId ? $usuarios->firstWhere('id', (int) $editUserId) : null;
@endphp

<x-app-layout title="Gestión de Colaboradores | Revisión de Desempeño" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/module-crud.css') }}?v={{ filemtime(public_path('css/module-crud.css')) }}">
    @endpush

    <x-appbar section="Personal" title="Gestión de Colaboradores" />

    <div class="contenedor-dashboard">
        <x-sidebar />

        <div class="app-module-page">
            {{-- HERO DEL MÓDULO --}}
            <section class="module-hero" aria-labelledby="colaboradores-hero-title">
                <div class="module-hero-copy">
                    <h1 id="colaboradores-hero-title" class="module-hero-title">Gestión de Colaboradores</h1>
                    <p class="module-hero-subtitle">
                        Administra cuentas del sistema, cédulas, roles asignados y permisos de acceso desde una vista centralizada.
                    </p>
                </div>

                <div class="module-hero-actions">
                    <button
                        id="btn-nuevo-colaborador"
                        type="button"
                        class="module-hero-cta"
                        command="show-modal"
                        commandfor="modal-crear-colaborador"
                        data-open-dialog="modal-crear-colaborador"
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
            <section class="module-stats-grid" aria-label="Resumen de colaboradores">
                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Total registrados</p>
                        <p class="module-stat-value">{{ $totalUsers }}</p>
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
                        <p class="module-stat-label">Administradores</p>
                        <p class="module-stat-value">{{ $adminCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Gestión / Jefatura</p>
                        <p class="module-stat-value">{{ $gestionCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <polyline points="22 4 12 14.01 9 11.01" />
                        </svg>
                    </span>
                </article>

                <article class="module-stat-card">
                    <div class="module-stat-copy">
                        <p class="module-stat-label">Roles asignados</p>
                        <p class="module-stat-value">{{ $assignedRolesCount }}</p>
                    </div>
                    <span class="module-stat-icon module-stat-icon--sky" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <path d="M7 8h10" />
                            <path d="M7 12h6" />
                            <path d="M7 16h8" />
                        </svg>
                    </span>
                </article>
            </section>

            {{-- PANEL DE FILTROS Y TABLA --}}
            <section class="module-panel" data-module-table data-page-size="12" aria-labelledby="colaboradores-table-caption">
                <search class="module-toolbar" aria-label="Filtros de colaboradores">
                    <div class="module-search-wrap">
                        <svg class="module-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <input
                            type="search"
                            class="module-filter-input"
                            data-table-search
                            placeholder="Buscar por nombre, correo, cédula o rol..."
                            aria-label="Buscar colaboradores por nombre, correo, cédula o rol"
                            autocomplete="off"
                            spellcheck="false"
                        >
                        <button
                            type="button"
                            class="module-search-clear"
                            data-table-clear-search
                            aria-label="Limpiar búsqueda"
                            hidden
                        >
                            ×
                        </button>
                    </div>

                    <select class="module-filter-select" data-table-filter="role" aria-label="Filtrar por rol">
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}">{{ $rol->nombre }}</option>
                        @endforeach
                    </select>

                    <select class="module-filter-select" data-table-filter="group" aria-label="Filtrar por nivel de acceso">
                        <option value="">Todos los accesos</option>
                        <option value="admin">Administrador</option>
                        <option value="gestion">Gestión / Jefatura</option>
                        <option value="estandar">Estándar</option>
                    </select>

                    <div class="module-toolbar-meta">
                        <button type="button" class="module-reset-link" data-table-reset hidden>
                            Limpiar filtros
                        </button>
                        <span data-table-count role="status">Mostrando {{ $totalUsers }} de {{ $totalUsers }}</span>
                    </div>
                </search>

                <div tabindex="0" role="region" aria-labelledby="colaboradores-table-caption" class="module-table-wrapper">
                    <table
                        class="module-table"
                        style="--col-label-2: 'Cédula'; --col-label-3: 'Correo'; --col-label-4: 'Rol / Área'; --col-label-5: 'Acceso'; --col-label-6: 'Acciones';"
                    >
                        <caption id="colaboradores-table-caption" class="visually-hidden">
                            Listado de colaboradores registrados en el sistema
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Colaborador</th>
                                <th scope="col">Cédula</th>
                                <th scope="col">Correo</th>
                                <th scope="col">Rol / Área</th>
                                <th scope="col">Acceso</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($usuarios as $colaborador)
                                @php
                                    $rId = (int) ($colaborador->role_id ?? 0);
                                    $rName = optional($colaborador->role)->nombre ?? 'Sin rol';

                                    if ($rId === 1) {
                                        $roleGroup = 'admin';
                                        $accessLabel = 'Administrador';
                                        $accessPill = 'table-pill--amber';
                                        $rolePill = 'table-pill--emerald';
                                    } elseif (in_array($rId, [2, 3, 5, 8, 11, 12, 13], true)) {
                                        $roleGroup = 'gestion';
                                        $accessLabel = 'Gestión / Jefatura';
                                        $accessPill = 'table-pill--emerald';
                                        $rolePill = 'table-pill--sky';
                                    } else {
                                        $roleGroup = 'estandar';
                                        $accessLabel = 'Estándar';
                                        $accessPill = 'table-pill--slate';
                                        $rolePill = 'table-pill--emerald';
                                    }

                                    $parts = preg_split('/\s+/', trim($colaborador->name ?? '')) ?: [];
                                    $colabInitials = collect($parts)->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'C';
                                    $isCurrentUser = (int) $colaborador->id === $authUserId;
                                @endphp

                                <tr
                                    data-row
                                    data-role-id="{{ $rId }}"
                                    data-role-group="{{ $roleGroup }}"
                                    data-search="{{ $colaborador->name }} {{ $colaborador->cedula }} {{ $colaborador->email }} {{ $rName }} {{ $accessLabel }}"
                                >
                                    <th scope="row">
                                        <div class="table-user-cell">
                                            <span class="table-user-avatar" aria-hidden="true">{{ $colabInitials }}</span>
                                            <div class="table-user-name-wrap">
                                                <span class="module-cell-ellipsis" title="{{ $colaborador->name }}">
                                                    {{ $colaborador->name }}
                                                </span>
                                                @if ($isCurrentUser)
                                                    <span class="table-self-tag">Tú</span>
                                                @endif
                                            </div>
                                        </div>
                                    </th>

                                    <td class="table-mono">{{ $colaborador->cedula ?: '—' }}</td>

                                    <td>
                                        <span class="module-cell-ellipsis" title="{{ $colaborador->email }}">
                                            {{ $colaborador->email }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="table-pill {{ $rolePill }}">{{ $rName }}</span>
                                    </td>

                                    <td>
                                        <span class="table-pill {{ $accessPill }}">{{ $accessLabel }}</span>
                                    </td>

                                    <td class="table-actions-cell">
                                        <div class="table-actions-group">
                                            <button
                                                type="button"
                                                class="table-action-btn table-action-btn--edit"
                                                aria-label="Editar colaborador {{ $colaborador->name }}"
                                                title="Editar colaborador"
                                                data-edit-user
                                                data-user-id="{{ $colaborador->id }}"
                                                data-user-name="{{ $colaborador->name }}"
                                                data-user-cedula="{{ $colaborador->cedula }}"
                                                data-user-email="{{ $colaborador->email }}"
                                                data-user-role-id="{{ $rId }}"
                                                data-user-firma="{{ $colaborador->firma ? asset($colaborador->firma) : '' }}"
                                            >
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 20h9" />
                                                    <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z" />
                                                </svg>
                                            </button>

                                            <button
                                                type="button"
                                                class="table-action-btn table-action-btn--delete"
                                                aria-label="Eliminar colaborador {{ $colaborador->name }}"
                                                title="{{ $isCurrentUser ? 'No puedes eliminar tu usuario activo' : 'Eliminar colaborador' }}"
                                                data-delete-user
                                                data-user-id="{{ $colaborador->id }}"
                                                data-user-name="{{ $colaborador->name }}"
                                                data-user-email="{{ $colaborador->email }}"
                                                @if ($isCurrentUser) disabled @endif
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

                <div class="module-empty-state" data-table-empty role="status" aria-live="polite" hidden>
                    <p>No se encontraron colaboradores que coincidan con los filtros aplicados.</p>
                    <button type="button" class="corp-btn corp-btn--secondary" data-table-empty-reset>
                        Restablecer filtros
                    </button>
                </div>

                <div class="module-pagination-bar" data-table-pagination hidden>
                    <span data-pagination-info></span>
                    <div class="module-pagination-controls" data-pagination-controls aria-label="Paginación de tabla"></div>
                </div>
            </section>
        </div>
    </div>

    {{-- MODAL 1: CREAR NUEVO COLABORADOR --}}
    <dialog
        id="modal-crear-colaborador"
        class="corp-dialog"
        closedby="any"
        aria-labelledby="modal-crear-title"
        @if ($openCreateModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-crear-title" class="corp-dialog-title">Crear nuevo colaborador</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-crear-colaborador"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-crear-colaborador"
            class="corp-dialog-body"
            method="POST"
            action="{{ route('usuarios.store') }}"
            data-module-form
            aria-labelledby="modal-crear-title"
        >
            @csrf

            @if ($openCreateModal)
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>Revisa los datos ingresados:</strong>
                    <ul>
                        @foreach ($createBag->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="corp-field">
                <label for="create-name" class="corp-label">Nombre completo <span aria-hidden="true">*</span></label>
                <input
                    id="create-name"
                    type="text"
                    name="name"
                    class="corp-input"
                    value="{{ $openCreateModal ? old('name') : '' }}"
                    required
                    autofocus
                    autocomplete="name"
                    enterkeyhint="next"
                    data-error="create-name-error"
                >
                <p id="create-name-error" class="corp-field-error">Ingresa el nombre completo del colaborador.</p>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="create-cedula" class="corp-label">Cédula <span aria-hidden="true">*</span></label>
                    <p id="create-cedula-hint" class="corp-hint">Solo dígitos numéricos.</p>
                    <input
                        id="create-cedula"
                        type="text"
                        name="cedula"
                        class="corp-input"
                        value="{{ $openCreateModal ? old('cedula') : '' }}"
                        required
                        inputmode="numeric"
                        pattern="[0-9]{1,10}"
                        maxlength="10"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                        aria-describedby="create-cedula-hint"
                        data-error="create-cedula-error"
                    >
                    <p id="create-cedula-error" class="corp-field-error">Ingresa entre 1 y 10 dígitos numéricos.</p>
                </div>

                <div class="corp-field">
                    <label for="create-role-id" class="corp-label">Rol / Área <span aria-hidden="true">*</span></label>
                    <p class="corp-hint">Define sus módulos disponibles.</p>
                    <select
                        id="create-role-id"
                        name="role_id"
                        class="corp-select"
                        required
                        data-error="create-role-error"
                    >
                        <option value="" disabled @selected(! $openCreateModal || ! old('role_id'))>Selecciona un rol</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" @selected($openCreateModal && (int) old('role_id') === (int) $rol->id)>
                                {{ $rol->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <p id="create-role-error" class="corp-field-error">Selecciona un rol de acceso.</p>
                </div>
            </div>

            <div class="corp-field">
                <label for="create-email" class="corp-label">Correo institucional <span aria-hidden="true">*</span></label>
                <p id="create-email-hint" class="corp-hint">Formato: nombre@bucarelia.com.co</p>
                <input
                    id="create-email"
                    type="email"
                    name="email"
                    class="corp-input"
                    value="{{ $openCreateModal ? old('email') : '' }}"
                    required
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    aria-describedby="create-email-hint"
                    data-error="create-email-error"
                >
                <p id="create-email-error" class="corp-field-error">Ingresa un correo electrónico válido.</p>
            </div>

            <div class="corp-field">
                <label for="create-password" class="corp-label">Contraseña inicial <span aria-hidden="true">*</span></label>
                <p id="create-password-hint" class="corp-hint">Mínimo 8 caracteres.</p>
                <div class="corp-input-wrap">
                    <input
                        id="create-password"
                        type="password"
                        name="password"
                        class="corp-input corp-input--password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        enterkeyhint="next"
                        aria-describedby="create-password-hint"
                        data-password-main
                        data-error="create-password-error"
                    >
                    <button
                        type="button"
                        class="corp-password-toggle"
                        aria-pressed="false"
                        aria-label="Mostrar contraseña"
                        aria-describedby="create-password-toggle-warning"
                        aria-controls="create-password"
                    >
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" x2="22" y1="2" y2="22" />
                        </svg>
                    </button>
                </div>
                <span id="create-password-toggle-warning" class="visually-hidden">Advertencia: esto mostrará tu contraseña en la pantalla.</span>
                <p id="create-password-error" class="corp-field-error">Debe tener al menos 8 caracteres.</p>
            </div>

            <div class="corp-field">
                <label for="create-password-confirmation" class="corp-label">Confirmar contraseña <span aria-hidden="true">*</span></label>
                <div class="corp-input-wrap">
                    <input
                        id="create-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        class="corp-input corp-input--password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        enterkeyhint="done"
                        data-password-confirm
                        data-error="create-password-confirm-error"
                    >
                    <button
                        type="button"
                        class="corp-password-toggle"
                        aria-pressed="false"
                        aria-label="Mostrar confirmación de contraseña"
                        aria-describedby="create-password-toggle-warning"
                        aria-controls="create-password-confirmation"
                    >
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" x2="22" y1="2" y2="22" />
                        </svg>
                    </button>
                </div>
                <p id="create-password-confirm-error" class="corp-field-error">Debe coincidir con la contraseña ingresada.</p>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-crear-colaborador"
                    data-close-dialog
                >
                    Cancelar
                </button>
                <button type="submit" class="corp-btn corp-btn--primary">
                    Crear colaborador
                </button>
            </footer>
        </form>
    </dialog>

    {{-- MODAL 2: EDITAR COLABORADOR --}}
    <dialog
        id="modal-editar-colaborador"
        class="corp-dialog"
        closedby="any"
        aria-labelledby="modal-editar-title"
        @if ($openEditModal) data-auto-open="true" @endif
    >
        <header class="corp-dialog-header">
            <h1 id="modal-editar-title" class="corp-dialog-title">Editar colaborador</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-editar-colaborador"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-editar-colaborador"
            class="corp-dialog-body"
            method="POST"
            action="{{ $openEditModal ? route('usuarios.update', $editUserId) : '' }}"
            data-action-template="{{ route('usuarios.update', '__ID__') }}"
            data-module-form
            aria-labelledby="modal-editar-title"
            enctype="multipart/form-data"
        >
            @csrf
            @method('PUT')

            @if ($openEditModal)
                <div class="corp-dialog-server-errors" role="alert">
                    <strong>No se pudieron guardar los cambios:</strong>
                    <ul>
                        @foreach ($editBag->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="corp-field">
                <label for="edit-name" class="corp-label">Nombre completo <span aria-hidden="true">*</span></label>
                <input
                    id="edit-name"
                    type="text"
                    name="name"
                    class="corp-input"
                    value="{{ $openEditModal ? old('name') : '' }}"
                    required
                    autofocus
                    autocomplete="name"
                    data-error="edit-name-error"
                >
                <p id="edit-name-error" class="corp-field-error">Ingresa el nombre completo del colaborador.</p>
            </div>

            <div class="corp-form-row">
                <div class="corp-field">
                    <label for="edit-cedula" class="corp-label">Cédula <span aria-hidden="true">*</span></label>
                    <p id="edit-cedula-hint" class="corp-hint">Solo dígitos numéricos.</p>
                    <input
                        id="edit-cedula"
                        type="text"
                        name="cedula"
                        class="corp-input"
                        value="{{ $openEditModal ? old('cedula') : '' }}"
                        required
                        inputmode="numeric"
                        pattern="[0-9]{1,10}"
                        maxlength="10"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        aria-describedby="edit-cedula-hint"
                        data-error="edit-cedula-error"
                    >
                    <p id="edit-cedula-error" class="corp-field-error">Ingresa entre 1 y 10 dígitos numéricos.</p>
                </div>

                <div class="corp-field">
                    <label for="edit-role-id" class="corp-label">Rol / Área <span aria-hidden="true">*</span></label>
                    <p class="corp-hint">Nivel de acceso asignado.</p>
                    <select
                        id="edit-role-id"
                        name="role_id"
                        class="corp-select"
                        required
                        data-error="edit-role-error"
                    >
                        <option value="" disabled>Selecciona un rol</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->id }}" @selected($openEditModal && (int) old('role_id') === (int) $rol->id)>
                                {{ $rol->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <p id="edit-role-error" class="corp-field-error">Selecciona un rol de acceso.</p>
                </div>
            </div>

            <div class="corp-field">
                <label for="edit-email" class="corp-label">Correo institucional <span aria-hidden="true">*</span></label>
                <input
                    id="edit-email"
                    type="email"
                    name="email"
                    class="corp-input"
                    value="{{ $openEditModal ? old('email') : '' }}"
                    required
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    data-error="edit-email-error"
                >
                <p id="edit-email-error" class="corp-field-error">Ingresa un correo electrónico válido.</p>
            </div>

            <div class="corp-field">
                <label class="corp-label">Firma digital</label>
                <div class="signature-preview-wrap">
                    @if ($openEditModal && $editUser?->firma)
                        <img id="edit-signature-preview" src="{{ asset($editUser->firma) }}" alt="Firma actual de {{ $editUser->name }}">
                    @else
                        <img id="edit-signature-preview" src="" alt="Vista previa de la firma" hidden>
                    @endif
                    <span id="edit-signature-empty" @if ($openEditModal && $editUser?->firma) hidden @endif>Sin firma registrada</span>
                </div>
                <label for="edit-firma" class="corp-label">Nueva firma (JPG o PNG, máximo 2 MB)</label>
                <input
                    id="edit-firma"
                    type="file"
                    name="firma"
                    class="corp-input corp-input--file"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    data-error="edit-firma-error"
                >
                <p id="edit-firma-error" class="corp-field-error">Selecciona una imagen JPG o PNG de máximo 2 MB.</p>
            </div>

            <div class="corp-field">
                <label for="edit-password" class="corp-label">Nueva contraseña (opcional)</label>
                <p id="edit-password-hint" class="corp-hint">Déjala vacía para conservar la contraseña actual (mínimo 8 caracteres si la cambias).</p>
                <div class="corp-input-wrap">
                    <input
                        id="edit-password"
                        type="password"
                        name="password"
                        class="corp-input corp-input--password"
                        minlength="8"
                        autocomplete="new-password"
                        aria-describedby="edit-password-hint"
                        data-password-main
                        data-optional-password="true"
                        data-error="edit-password-error"
                    >
                    <button
                        type="button"
                        class="corp-password-toggle"
                        aria-pressed="false"
                        aria-label="Mostrar nueva contraseña"
                        aria-describedby="edit-password-toggle-warning"
                        aria-controls="edit-password"
                    >
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" x2="22" y1="2" y2="22" />
                        </svg>
                    </button>
                </div>
                <span id="edit-password-toggle-warning" class="visually-hidden">Advertencia: esto mostrará tu contraseña en la pantalla.</span>
                <p id="edit-password-error" class="corp-field-error">Si la cambias, debe tener al menos 8 caracteres.</p>
            </div>

            <div class="corp-field">
                <label for="edit-password-confirmation" class="corp-label">Confirmar nueva contraseña</label>
                <div class="corp-input-wrap">
                    <input
                        id="edit-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        class="corp-input corp-input--password"
                        autocomplete="new-password"
                        data-password-confirm
                        data-error="edit-password-confirm-error"
                    >
                    <button
                        type="button"
                        class="corp-password-toggle"
                        aria-pressed="false"
                        aria-label="Mostrar confirmación de contraseña"
                        aria-describedby="edit-password-toggle-warning"
                        aria-controls="edit-password-confirmation"
                    >
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" x2="22" y1="2" y2="22" />
                        </svg>
                    </button>
                </div>
                <p id="edit-password-confirm-error" class="corp-field-error">Debe coincidir con la nueva contraseña.</p>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-editar-colaborador"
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

    {{-- MODAL 3: CONFIRMAR ELIMINACIÓN --}}
    <dialog
        id="modal-eliminar-colaborador"
        class="corp-dialog corp-dialog--compact"
        closedby="any"
        aria-labelledby="modal-eliminar-title"
    >
        <header class="corp-dialog-header corp-dialog-header--danger">
            <h1 id="modal-eliminar-title" class="corp-dialog-title">Eliminar colaborador</h1>
            <button
                type="button"
                class="corp-dialog-close"
                aria-label="Cerrar ventana"
                command="request-close"
                commandfor="modal-eliminar-colaborador"
                data-close-dialog
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </header>

        <form
            id="form-eliminar-colaborador"
            class="corp-dialog-body"
            method="POST"
            action=""
            data-action-template="{{ route('usuarios.destroy', '__ID__') }}"
            aria-labelledby="modal-eliminar-title"
        >
            @csrf
            @method('DELETE')

            <p class="corp-confirm-summary">
                ¿Estás seguro de que deseas eliminar este colaborador? Esta acción revocará su acceso al sistema de forma permanente.
            </p>

            <div class="corp-confirm-target">
                <strong id="delete-user-name"></strong><br>
                <span id="delete-user-email"></span>
            </div>

            <footer class="corp-dialog-footer">
                <button
                    type="button"
                    class="corp-btn corp-btn--secondary"
                    command="request-close"
                    commandfor="modal-eliminar-colaborador"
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
    @endpush
</x-app-layout>
