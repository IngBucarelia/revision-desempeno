<x-guest-layout title="Iniciar sesión | Revisión de Desempeño" :legacy-styles="false" lang="es">
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/login-glass.css') }}?v={{ filemtime(public_path('css/login-glass.css')) }}">
    @endpush

    <div class="login-scene">
        <div class="login-ambient" aria-hidden="true">
            <span class="login-orb login-orb--primary"></span>
            <span class="login-orb login-orb--secondary"></span>
        </div>

        <section class="login-glass-card" aria-labelledby="login-title">
            <header class="login-header">
                <img
                    src="{{ asset('images/logo.png') }}"
                    alt="Palmas Oleaginosas Bucarelia S.A.S."
                    class="login-brand-logo"
                    width="3068"
                    height="937"
                    fetchpriority="high"
                >
                <h1 id="login-title" class="login-title">Revisión de Desempeño</h1>
                <p class="login-subtitle">Ingresa tus credenciales para acceder al sistema</p>
            </header>

            @if (session('status'))
                <div class="login-status" role="status">
                    <svg class="login-error-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form
                id="login-form"
                class="login-form"
                method="POST"
                action="{{ route('login') }}"
                aria-labelledby="login-title"
                novalidate
            >
                @csrf

                <div class="login-field">
                    <label for="email" class="login-label">Correo electrónico</label>
                    <div class="login-input-wrap">
                        <input
                            id="email"
                            class="login-input"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nombre@bucarelia.com.co"
                            required
                            autofocus
                            autocomplete="username"
                            spellcheck="false"
                            autocorrect="off"
                            autocapitalize="none"
                            enterkeyhint="next"
                            @if ($errors->has('email'))
                                aria-invalid="true"
                                data-server-error="true"
                                aria-describedby="email-server-error email-client-error"
                            @else
                                aria-describedby="email-client-error"
                            @endif
                        >
                    </div>

                    @if ($errors->has('email'))
                        <div id="email-server-error" class="login-error" role="alert">
                            <svg class="login-error-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ $errors->first('email') }}</span>
                        </div>
                    @endif

                    <div id="email-client-error" class="login-error" role="alert" aria-live="polite" hidden>
                        <svg class="login-error-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                        </svg>
                        <span data-error-text></span>
                    </div>
                </div>

                <div class="login-field">
                    <label for="password" class="login-label">Contraseña</label>
                    <div class="login-input-wrap">
                        <input
                            id="password"
                            class="login-input login-input--password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            enterkeyhint="done"
                            @if ($errors->has('password'))
                                aria-invalid="true"
                                data-server-error="true"
                                aria-describedby="password-server-error password-client-error"
                            @else
                                aria-describedby="password-client-error"
                            @endif
                        >
                        <button
                            id="toggle-password"
                            type="button"
                            class="password-toggle"
                            aria-pressed="false"
                            aria-label="Mostrar contraseña"
                            aria-describedby="toggle-password-warning"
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
                    <span id="toggle-password-warning" class="visually-hidden">
                        Advertencia: esto mostrará tu contraseña en la pantalla.
                    </span>

                    @if ($errors->has('password'))
                        <div id="password-server-error" class="login-error" role="alert">
                            <svg class="login-error-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ $errors->first('password') }}</span>
                        </div>
                    @endif

                    <div id="password-client-error" class="login-error" role="alert" aria-live="polite" hidden>
                        <svg class="login-error-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                        </svg>
                        <span data-error-text></span>
                    </div>
                </div>

                <div class="login-options">
                    <label for="remember_me" class="remember-control">
                        <input
                            id="remember_me"
                            type="checkbox"
                            name="remember"
                            class="remember-checkbox"
                            @checked(old('remember'))
                        >
                        <span class="remember-text">Recordarme</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="forgot-link">
                            ¿Olvidaste tu contraseña?
                        </a>
                    @endif
                </div>

                <button id="login-submit" type="submit" class="login-submit-btn">
                    Ingresar al sistema
                </button>
            </form>
        </section>
    </div>

    @push('scripts')
        <script src="{{ asset('js/login-glass.js') }}?v={{ filemtime(public_path('js/login-glass.js')) }}" defer></script>
    @endpush
</x-guest-layout>
