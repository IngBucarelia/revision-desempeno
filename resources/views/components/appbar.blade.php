@once('app-shell-assets')
    <link rel="stylesheet" href="{{ asset('css/app-shell.css') }}?v={{ filemtime(public_path('css/app-shell.css')) }}">
    <script src="{{ asset('js/app-shell.js') }}?v={{ filemtime(public_path('js/app-shell.js')) }}" defer></script>
@endonce

@php
    $user = Auth::user();
    $userName = $user->name ?? 'Usuario';
    $userEmail = $user->email ?? '';
    $userRole = $user->role->nombre ?? 'Sin rol';
    $nameParts = preg_split('/\s+/', trim($userName)) ?: [];
    $initials = collect($nameParts)->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    if ($initials === '') {
        $initials = 'U';
    }
    $roleId = (int) ($user->role_id ?? 0);
@endphp

<header class="app-topbar">
    <div class="app-topbar-left">
        <button
            id="mobile-drawer-open"
            type="button"
            class="topbar-menu-btn"
            aria-label="Abrir menú lateral"
            aria-expanded="false"
            aria-controls="app-sidebar"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <line x1="4" y1="6" x2="20" y2="6" />
                <line x1="4" y1="12" x2="20" y2="12" />
                <line x1="4" y1="18" x2="20" y2="18" />
            </svg>
        </button>

        <div class="topbar-breadcrumb">
            <span class="topbar-section-pill">{{ $resolvedSection }}</span>
            <p class="topbar-page-title">{{ $resolvedTitle }}</p>
        </div>
    </div>

    <div class="app-topbar-center">
        @if (session('success'))
            <div class="topbar-toast topbar-toast--success" role="status">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('success') }}</span>
                <button type="button" class="topbar-toast-close" aria-label="Cerrar aviso">×</button>
            </div>
        @endif

        @if (session('error'))
            <div class="topbar-toast topbar-toast--error" role="alert">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('error') }}</span>
                <button type="button" class="topbar-toast-close" aria-label="Cerrar error">×</button>
            </div>
        @endif
    </div>

    <div class="app-topbar-right">
        <button
            id="user-menu-trigger"
            type="button"
            class="topbar-user-trigger"
            popovertarget="user-menu-popover"
            popovertargetaction="toggle"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="user-menu-popover"
        >
            <span class="topbar-avatar" aria-hidden="true">{{ $initials }}</span>
            <span class="topbar-user-meta">
                <span class="topbar-user-name">{{ $userName }}</span>
                <span class="topbar-user-role">{{ $userRole }}</span>
            </span>
            <svg class="topbar-user-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </button>

        <div id="user-menu-popover" class="user-menu-popover" popover="auto">
            <div class="user-menu-header">
                <p class="user-menu-header-name">{{ $userName }}</p>
                @if ($userEmail !== '')
                    <p class="user-menu-header-email">{{ $userEmail }}</p>
                @endif
            </div>

            <div class="user-menu-list" focusgroup="menu nomemory" aria-labelledby="user-menu-trigger">
                <a href="{{ route('dashboard') }}" class="user-menu-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
                    </svg>
                    <span>Panel General</span>
                </a>

                @if (in_array($roleId, [1, 2, 12], true) && Route::has('empleado.perfil'))
                    <a href="{{ route('empleado.perfil') }}" class="user-menu-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 20a8 8 0 0 1 16 0" />
                        </svg>
                        <span>Mi Perfil Laboral</span>
                    </a>
                @endif

                @if (Route::has('profile.edit'))
                    <a href="{{ route('profile.edit') }}" class="user-menu-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" />
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                        </svg>
                        <span>Configurar Cuenta</span>
                    </a>
                @endif

                <hr class="user-menu-separator" aria-hidden="true">

                <button
                    type="submit"
                    form="appbar-logout-form"
                    class="user-menu-item user-menu-item--danger"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                    <span>Salir del Sistema</span>
                </button>
            </div>
        </div>

        <form id="appbar-logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            @csrf
        </form>
    </div>
</header>
